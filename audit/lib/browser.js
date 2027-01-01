/**
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2027 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

'use strict';

/* global saltos, navigator, document */

// One isolated HTTPS origin for the built web app and the temporary PHP API.
// The SaltOS service worker is registered only on HTTPS.

/**
 * Audit browser
 *
 * This file contains the browser cases of the audit, it receives the address of the API and
 * the profiles in the standard input, serves the web files and the API of the temporary
 * installation over HTTPS with a private certificate, drives Chromium with puppeteer and
 * prints the result of the case as JSON.
 */
const fs = require('node:fs');
const path = require('node:path');
const http = require('node:http');
const https = require('node:https');
const crypto = require('node:crypto');
const {execFileSync} = require('node:child_process');
const puppeteer = require('puppeteer').default;
const readline = require('node:readline');
const input = readline.createInterface({input: process.stdin})[Symbol.asyncIterator]();
let api;
let profiles;
const web = path.resolve(__dirname, '../../code/public');
const types = {js: 'text/javascript', mjs: 'text/javascript', css: 'text/css', html: 'text/html',
    svg: 'image/svg+xml', woff2: 'font/woff2', png: 'image/png', map: 'application/json'};
let unavailable = false;
let updates = 0;

/**
 * Serve
 *
 * Serves the allowed web files and forwards the requests of the API to the HTTP server of
 * the installation, the API can be marked as unavailable and the updates of the customers
 * are counted.
 *
 * @req => the request
 * @res => the response
 */
function serve(req, res) {
    const url = new URL(req.url, 'https://localhost');
    if (url.pathname === '/api/') {
        if (unavailable) {
            res.writeHead(503).end();
            return;
        }
        if (url.search.startsWith('?/app/customers/update/')) {
            updates++;
        }
        const proxy = http.request(api + '/' + url.search, {
            method: req.method,
            headers: req.headers,
        }, response => {
            res.writeHead(response.statusCode, response.headers);
            response.pipe(res);
        });
        proxy.on('error', () => res.writeHead(502).end());
        req.pipe(proxy);
        return;
    }
    const asset = url.pathname === '/' ? '/index.html' : url.pathname;
    // The source maps are served too, the client uses them to map the stack of its errors
    const file = asset.replace(/\.map$/, '');
    if (!/^\/(index\.(html|css|js)|proxy\.js|apps\/\w+\/js\/[\w.-]+\.js|(lib|img)\/[\w./-]+)$/.test(file)) {
        res.writeHead(404).end();
        return;
    }
    fs.readFile(web + asset, (error, data) => {
        if (error) {
            res.writeHead(404).end();
            return;
        }
        const type = types[path.extname(asset).slice(1)] || 'application/octet-stream';
        res.writeHead(200, {'Content-Type': type}).end(data);
    });
}

/**
 * List
 *
 * Waits for the data of the customers list from the given source (network or cache) after
 * the navigation, and returns the names of the data, the visible rows and the permissions
 * and buttons of each row.
 *
 * @page     => the page of puppeteer
 * @source   => the expected value of the x-proxy-type header
 * @navigate => the function that loads the list
 */
async function list(page, source, navigate) {
    const [response] = await Promise.all([
        page.waitForResponse(r => r.url().includes('?/app/customers/list/data') &&
            r.headers()['x-proxy-type'] === source),
        navigate(),
    ]);
    const rows = (await response.json()).data;
    await page.waitForSelector('#list tbody tr');
    const rendered = await page.$$eval('#list tbody tr', items => items.map(row => {
        const buttons = Array.from(row.querySelectorAll('.md-menu-item'));
        const actions = {};
        for (const button of buttons) {
            const label = button.textContent.replace(/^[^a-z]+/i, '').trim().toLowerCase();
            actions[label] = !button.disabled;
        }
        return {name: row.cells[0].innerText.trim(), actions};
    }));
    const permissions = {};
    for (const row of rows) {
        permissions[row.name] = {};
        for (const [action, value] of Object.entries(row.actions)) {
            permissions[row.name][action] = !!value.arg;
        }
    }
    const visible = rendered.map(row => row.name);
    const buttons = Object.fromEntries(rendered.map(row => [row.name, row.actions]));
    return {names: rows.map(row => row.name), visible, permissions, buttons};
}

// Chromium runs the service worker in a separate network context.
/**
 * Disconnect
 *
 * Puts the page and its service worker offline, Chromium runs the service worker in a
 * separate network context, and returns the function that reconnects them.
 *
 * @page => the page of puppeteer
 */
async function disconnect(page) {
    const target = await page.browser().waitForTarget(t => t.type() === 'service_worker' &&
        t.url() === new URL('/proxy.js', page.url()).href);
    const worker = await target.createCDPSession();
    const conditions = {latency: 0, downloadThroughput: -1, uploadThroughput: -1};
    await worker.send('Network.enable');
    await worker.send('Network.emulateNetworkConditions', {...conditions, offline: true});
    await page.setOfflineMode(true);
    await page.waitForFunction(() => !navigator.onLine);
    return async () => {
        await worker.send('Network.emulateNetworkConditions', {...conditions, offline: false});
        await worker.detach();
        await page.setOfflineMode(false);
        await page.waitForFunction(() => navigator.onLine);
    };
}

/**
 * Login
 *
 * Opens the customers app without clearing the storage of the previous user, logs in with
 * the profile and returns the list loaded from the network.
 *
 * @page    => the page of puppeteer
 * @origin  => the address of the web server
 * @profile => the user and the password
 */
async function login(page, origin, profile) {
    // Start a new navigation without clearing the previous user's browser storage.
    await page.goto('about:blank');
    await page.goto(origin + '/#/app/customers');
    await page.waitForSelector('#user');
    await page.waitForFunction(() => !!navigator.serviceWorker.controller);
    await page.waitForFunction(() => !saltos.form.screen('isloading'));
    await page.$eval('#user', el => el.value = '');
    await page.type('#user', profile.user);
    await page.type('#pass', profile.password);
    return list(page, 'network', () =>
        page.$$eval('button', buttons => buttons[1].click()));
}

/**
 * Edit offline
 *
 * Edits the city of a customer offline and logs out with the change pending, discarding it
 * or keeping it, and returns the pending changes before and after the logout and the updates
 * received by the API.
 *
 * @page   => the page of puppeteer
 * @origin => the address of the web server
 * @edit   => the id, the city and the discard option
 */
async function editOffline(page, origin, edit) {
    await page.goto(origin + '/#/app/customers/edit/' + edit.id);
    await page.waitForSelector('#city');
    await page.waitForFunction(() => !saltos.form.screen('isloading'));
    const reconnect = await disconnect(page);
    await page.type('#city', edit.city);
    const [response] = await Promise.all([
        page.waitForResponse(r => r.url().endsWith('?/app/customers/update/' + edit.id)),
        page.$$eval('button', items => items.find(b => b.innerText.trim().endsWith('Save')).click()),
    ]);
    await page.waitForFunction(() => !document.querySelector('#city') && !saltos.form.screen('isloading'));
    const source = response.headers()['x-proxy-type'];
    const owner = await page.evaluate(() => saltos.token.get_user_id());
    const pendingForOwner = () => page.evaluate(user =>
        saltos.core.proxy({action: 'pending', user_id: user}), owner);
    const pending = await pendingForOwner();
    const logout = page.evaluate(() => saltos.common.logout());
    await page.waitForFunction(() => document.body.innerText.includes('pending changes'));
    await page.$$eval('button', (items, choice) =>
        items.find(b => b.innerText.trim().endsWith(choice)).click(), edit.discard ? 'Yes' : 'No');
    await logout;
    const retained = await pendingForOwner();
    if (edit.discard) {
        // Check the previous owner's queue before the next login can trigger synchronization.
        await page.waitForFunction(() => !saltos.token.get() && !saltos.token.get_user_id() &&
            !saltos.token.get_expires_at());
        await reconnect();
        const next = await login(page, origin, profiles.carol);
        const user = await page.evaluate(() => Number(saltos.token.get_user_id()));
        await page.evaluate(() => saltos.core.sync());
        return {source, pending, retained, user, next, after: updates};
    }
    const user = await page.evaluate(() => Number(saltos.token.get_user_id()));
    const before = updates;
    await reconnect();
    // Only SaltOS's online listener should initiate synchronization.
    await page.waitForFunction(async () => {
        const count = await saltos.core.proxy({action: 'pending', user_id: saltos.token.get_user_id()});
        return count === 0;
    });
    return {source, pending, retained, user, before, after: updates};
}

/**
 * Expire session
 *
 * Asks PHPUnit to expire the session after the list is visible and checks that the reload
 * clears the session and returns to the login form.
 *
 * @page   => the page of puppeteer
 * @online => the list loaded at the login
 */
async function expireSession(page, online) {
    // Ask PHPUnit to expire this session after the list is visible, without sending the token.
    process.stdout.write('ready\n');
    if ((await input.next()).value !== 'continue') {
        throw new Error('Session expiration was not confirmed');
    }
    const [check] = await Promise.all([
        page.waitForResponse(r => r.url().endsWith('?/auth/check')),
        page.reload(),
    ]);
    await page.waitForSelector('#user');
    const cleared = await sessionCleared(page);
    return {online, status: (await check.json()).status, cleared};
}

/**
 * Session cleared
 *
 * Returns true if the token and the user of the session are removed and the list is not
 * shown.
 *
 * @page => the page of puppeteer
 */
async function sessionCleared(page) {
    return page.evaluate(() => !saltos.token.get() && !saltos.token.get_user_id() &&
        !saltos.token.get_expires_at() && !document.querySelector('#list tbody tr'));
}

/**
 * Visit
 *
 * Opens a route and waits for a text, returns whether the text is shown and whether a script
 * injected in the text has run.
 *
 * @page   => the page of puppeteer
 * @origin => the address of the web server
 * @target => the route and the text
 */
async function visit(page, origin, target) {
    // A stored text with markup must be shown as text, or as the value of a field, and must
    // never run as script.
    const shown = text => document.body.innerText.includes(text) ||
        [...document.querySelectorAll('input, textarea')].some(field => field.value.includes(text));
    await page.goto(origin + '/#/' + target.route);
    await page.waitForFunction(`window.__audit_xss || (${shown})(${JSON.stringify(target.text)})`);
    await new Promise(resolve => setTimeout(resolve, 500));
    return page.evaluate(`({
        xss: !!window.__audit_xss,
        shown: (${shown})(${JSON.stringify(target.text)}),
    })`);
}

/**
 * Widgets
 *
 * Paints the widgets with data that contains markup and returns how many times the markup is
 * shown as text or kept as an attribute in each widget, whether any script has run, and the
 * sandbox of the email frames.
 *
 * @page => the page of puppeteer
 */
async function widgets(page) {
    // The data painted by the widgets must be shown as text and must never run as script.
    await page.evaluate(() => {
        const mark = '<img src=x onerror="window.__audit_xss=1">';
        const box = (id, obj) => {
            const div = document.createElement('div');
            div.id = 'audit_' + id;
            div.append(obj);
            document.body.append(div);
        };
        box('table', saltos.render.field('table', {
            header: {name: {label: mark}, url: {label: 'Url', type: 'link'}},
            data: [{id: mark, name: mark, url: 'javascript:window.__audit_xss=1'}],
            checkbox: true,
            footer: {name: mark, url: mark},
        }));
        box('nodata', saltos.render.field('table', {header: {name: 'Name'}, nodata: mark}));
        box('footer', saltos.render.field('table', {data: [{name: 'Name'}], footer: mark}));
        const quote = '"><img src=x onerror="window.__audit_xss=1">';
        box('list', saltos.render.field('list', {
            data: [{
                id: 1,
                header: 'Header',
                header_text: mark,
                body: 'Body',
                body_text: mark,
                footer: 'Footer',
                footer_text: mark,
            }],
        }));
        box('select', saltos.render.field('select', {rows: [{label: mark, value: quote}, mark]}));
        box('datalist', saltos.render.field('text', {datalist: [quote]}));
        box('jstree', saltos.render.field('jstree', {
            data: [{text: mark, state: {opened: true}, children: [{text: mark}]}],
        }));
        box('raw', saltos.render.raw_error(mark));
        const texts = {label: mark, tooltip: mark, placeholder: mark, accesskey: mark};
        box('button', saltos.render.field('button', {...texts}));
        box('checkbox', saltos.render.field('checkbox', {...texts}));
        box('input', saltos.render.field('text', {...texts, value: mark}));
        box('textarea', saltos.render.field('textarea', {...texts, value: mark}));
        box('password', saltos.render.field('password', {...texts, value: mark}));
        box('alert', saltos.render.field('alert', {title: mark, text: mark}));
        box('dropdown', saltos.render.field('dropdown', {...texts, menu: [{label: mark, tooltip: mark}]}));
        box('image', saltos.render.field('image', {alt: mark, tooltip: mark}));
        box('drawer', saltos.render.menu({
            type: 'left',
            menu: [
                {label: mark, menu: [{label: mark, disabled: true}, {label: mark, onclick: () => {}}]},
                {label: mark, onclick: () => {}},
            ],
        }));
        box('topbar', saltos.render.menu({
            type: 'right',
            menu: [{label: mark, menu: [{label: mark, onclick: () => {}}]}],
        }));
        box('iframe', saltos.render.field('iframe', {
            srcdoc: '<p>Text</p><a href="https://example.com">Link</a>' +
                '<script>window.parent.__audit_xss=1</script>' +
                '<img src=x onerror="window.parent.__audit_xss=1">',
        }));
        box('echarts', saltos.render.field('echarts', {
            id: 'audit_echarts_chart',
            data: {
                xAxis: {type: 'category', data: [mark]},
                yAxis: {type: 'value'},
                series: [{name: mark, type: 'bar', data: [1]}],
            },
        }));
        saltos.render.modal({title: mark, body: mark});
        saltos.render.offcanvas({title: mark, body: mark});
        saltos.render.toast({title: mark, subtitle: mark, body: mark});
    });
    await page.waitForSelector('#audit_jstree .jstree-node-text');
    // The tooltip of the charts is markup, it shows the labels and the names of the series
    await page.waitForFunction(() => document.getElementById('audit_echarts_chart').saltos.chart, {
        timeout: 30000,
    });
    await page.evaluate(() => {
        document.getElementById('audit_echarts_chart').saltos.chart.dispatchAction({
            type: 'showTip',
            seriesIndex: 0,
            dataIndex: 0,
        });
    });
    await new Promise(resolve => setTimeout(resolve, 1000));
    // The sandbox of the iframe must keep the height, the links and the keys of the app
    const frame = await page.evaluate(() => {
        saltos.render.modal('close');
        saltos.render.offcanvas('close');
        window.__audit_keys = 0;
        window.addEventListener('keydown', () => window.__audit_keys++);
        const iframe = document.querySelector('#audit_iframe iframe');
        iframe.contentWindow.focus();
        return {
            sandbox: iframe.getAttribute('sandbox'),
            height: parseInt(iframe.style.height) > 0,
            target: iframe.contentDocument.querySelector('a').getAttribute('target'),
            focus: document.activeElement === iframe,
        };
    });
    await page.keyboard.press('Escape');
    frame.keys = await page.evaluate(() => window.__audit_keys);
    return page.evaluate(frame => {
        const mark = '<img src=x onerror="window.__audit_xss=1">';
        const count = selector => [...document.querySelectorAll(selector)]
            .map(node => node.textContent.split(mark).length - 1).reduce((a, b) => a + b, 0);
        const attrs = selector => [...document.querySelectorAll(selector + ', ' + selector + ' *')]
            .map(node => [...node.attributes].filter(attr => attr.value === mark).length)
            .reduce((a, b) => a + b, 0);
        const both = selector => [count(selector), attrs(selector)];
        return {
            frame,
            xss: !!window.__audit_xss,
            images: document.querySelectorAll('img[src="x"]').length,
            links: document.querySelectorAll('a[href^="javascript"]').length,
            shown: {
                table: both('#audit_table'),
                nodata: count('#audit_nodata'),
                footer: count('#audit_footer'),
                list: count('#audit_list'),
                select: count('#audit_select option'),
                datalist: document.querySelectorAll('#audit_datalist option').length,
                jstree: count('#audit_jstree .jstree-node-text'),
                raw: count('#audit_raw'),
                modal: count('.md-dialog-title') + count('.md-dialog-body'),
                offcanvas: count('.md-sheet-title') + count('.md-sheet-body'),
                toast: count('.md-snackbar-text'),
                button: both('#audit_button'),
                checkbox: both('#audit_checkbox'),
                input: both('#audit_input'),
                textarea: both('#audit_textarea'),
                password: both('#audit_password'),
                alert: both('#audit_alert'),
                dropdown: both('#audit_dropdown'),
                image: both('#audit_image'),
                drawer: both('#audit_drawer'),
                topbar: both('#audit_topbar'),
                echarts: count('#audit_echarts'),
            },
        };
    }, frame);
}

/**
 * CSP
 *
 * Checks that the page has a content security policy, that the app and the widgets that load
 * libraries run without violations, and that a request and an image to another origin, an
 * injected script and an injected event handler are blocked.
 *
 * @page => the page of puppeteer
 */
async function csp(page) {
    // The widgets load their libraries with the require of the core, that must use files
    await page.evaluate(async () => {
        const div = document.createElement('div');
        div.id = 'audit_csp';
        document.body.append(div);
        const fields = [
            ['integer', {}],
            ['textarea', {}],
            ['codemirror', {mode: 'xml', value: '<a/>', indent: true}],
            ['joditeditor', {value: '<p>Audit</p>'}],
            ['pdfjs', {src: 'apps/tester/files/philips-pm5544.pdf'}],
            ['jspreadsheet', {data: [[1, 2], [3, 4]]}],
            ['echarts', {data: {
                xAxis: {type: 'category', data: ['A', 'B']},
                yAxis: {type: 'value'},
                series: [{type: 'bar', data: [1, 2]}],
            }}],
            ['jstree', {data: [{id: '1', text: 'One'}]}],
            ['tags', {value: 'a;b', separator: ';'}],
            ['onetag', {value: 'a', datalist: ['a', 'b']}],
        ];
        for (const [type, field] of fields) {
            div.append(saltos.render.field(type, {id: 'audit_csp_' + type, ...field}));
        }
        await saltos.core.wait_for(() => {
            const states = Object.values(saltos.core.__require);
            return states.length && !states.includes('loading');
        }, 30000);
    });
    await new Promise(resolve => setTimeout(resolve, 2000));
    // The policy must not block the app, and must block the requests and images of other origins
    // and the scripts injected as markup
    const during = await page.evaluate(() => window.__audit_csp.slice());
    await page.evaluate(async () => {
        await fetch('https://127.0.0.2:9/audit').catch(() => {});
        await new Promise(resolve => {
            const img = new Image();
            img.onload = img.onerror = resolve;
            img.src = 'https://127.0.0.2:9/audit.png';
        });
        const script = document.createElement('script');
        script.textContent = 'window.__audit_xss = 1;';
        document.body.append(script);
        const div = document.createElement('div');
        div.innerHTML = '<img src="data:," onerror="window.__audit_xss = 1">';
        document.body.append(div);
    });
    await new Promise(resolve => setTimeout(resolve, 500));
    return page.evaluate(during => ({
        policy: !!document.querySelector('meta[http-equiv="Content-Security-Policy"]'),
        during,
        blocked: [...new Set(window.__audit_csp.slice(during.length).map(item => item.split(' ')[0]))].sort(),
        executed: !!window.__audit_xss,
        loaded: Object.entries(saltos.core.__require).filter(item => item[1] === 'load').length,
    }), during);
}

/**
 * Run
 *
 * Runs the case selected by the profiles, by default each profile logs in and checks its
 * list online, with the API unavailable, offline and after the logout.
 *
 * @page   => the page of puppeteer
 * @origin => the address of the web server
 */
async function run(page, origin) {
    const sessions = {};
    for (const [name, profile] of Object.entries(profiles)) {
        const online = await login(page, origin, profile);
        if (profile.visit) {
            return visit(page, origin, profile.visit);
        }
        if (profile.widgets) {
            return widgets(page);
        }
        if (profile.csp) {
            return csp(page);
        }
        if (profile.expire) {
            return expireSession(page, online);
        }
        if (profile.edit) {
            return editOffline(page, origin, profile.edit);
        }
        const id = await page.evaluate(() => Number(saltos.token.get_user_id()));

        // Only the API is unavailable. Require the actual service worker cache response.
        unavailable = true;
        const cached = await list(page, 'cache', () => page.reload());
        unavailable = false;
        const reconnect = await disconnect(page);
        const offline = await list(page, 'cache', async () => {
            const response = await page.reload();
            if (response.headers()['x-proxy-type'] !== 'cache') {
                throw new Error('Offline frontend was not served from the SaltOS cache');
            }
        });
        await reconnect();
        await page.evaluate(() => saltos.common.logout());
        await page.waitForSelector('#user');
        const logout = await sessionCleared(page);
        sessions[name] = {id, online, unavailable: cached, offline, logout};
    }
    return sessions;
}

/**
 * Main
 *
 * Reads the input, creates the private certificate, starts the web server and Chromium, runs
 * the case and prints its result.
 */
async function main() {
    ({api, profiles} = JSON.parse((await input.next()).value));
    // The certificate and browser are private to this test.
    execFileSync('openssl', ['req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '1',
        '-subj', '/CN=localhost', '-keyout', 'key.pem', '-out', 'cert.pem'], {stdio: 'ignore'});
    const cert = fs.readFileSync('cert.pem');
    const key = fs.readFileSync('key.pem');
    const der = crypto.createPublicKey(cert).export({format: 'der', type: 'spki'});
    const pin = crypto.createHash('sha256').update(der).digest('base64');
    const server = https.createServer({cert, key}, serve);
    let browser;
    try {
        await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
        browser = await puppeteer.launch({
            executablePath: '/usr/bin/chromium',
            args: ['--ignore-certificate-errors-spki-list=' + pin],
        });
        const page = await browser.newPage();
        const compact = process.env.SALTOS_AUDIT_COMPACT === '1';
        await page.setViewport(compact ? {width: 800, height: 600} : {width: 1920, height: 1080});
        page.setDefaultTimeout(10000);
        page.on('pageerror', err => console.error(err.stack));
        await page.evaluateOnNewDocument(() => {
            window.__audit_csp = [];
            document.addEventListener('securitypolicyviolation', event => {
                // The directive and the file that caused the violation, without origin and hash
                const source = String(event.sourceFile || '').replace(/^\w+:\/\/[^/]+\/|\?.*$/g, '');
                window.__audit_csp.push(`${event.effectiveDirective} ${source}`.trim());
            });
        });
        const result = await run(page, 'https://127.0.0.1:' + server.address().port);
        process.stdout.write(JSON.stringify(result));
    } finally {
        if (browser) {
            await browser.close();
        }
        server.close();
    }
}

main().catch(error => {
    console.error(error);
    process.stdin.destroy();
    process.exitCode = 1;
});
