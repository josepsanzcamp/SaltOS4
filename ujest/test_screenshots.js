
/**
 * @jest-environment node
 *
 *  ____        _ _    ___  ____  _  _
 * / ___|  __ _| | |_ / _ \/ ___|| || |
 * \___ \ / _` | | __| | | \___ \| || |_
 *  ___) | (_| | | |_| |_| |___) |__   _|
 * |____/ \__,_|_|\__|\___/|____/   |_|
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (c) 2007-2026 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

'use strict';

/**
 * Screenshots unit tests
 *
 * This file contains the screenshots unit tests
 */

/**
 * Puppeteer setup
 *
 * This lines contain the needed setup for run puppeteer and take screenshots
 */
const save_coverage = require('./lib/coverage.js');
require('./lib/snapshot.js');
const timeout = {timeout: 3000};
const load_puppeteer = require('./lib/puppeteer.setup.js');

/**
 * Global variables
 *
 * This variables contains the browser and page links
 */
let puppeteer;
let browser;
let page;

/**
 * Before All
 *
 * This function contains all code executed before all tests, in this case the
 * features provided by this function includes the launch of the browser, set
 * the screen size, start the javascript coverage and do the login, the login is done
 * here and not in a test to allow to filter the tests by name
 */
beforeAll(async () => {
    puppeteer = await load_puppeteer();
    browser = await puppeteer.launch({
        executablePath: '/usr/bin/chromium',
        args: ['--ignore-certificate-errors'],
    });
    page = await browser.newPage();
    await page.setViewport({width: 1920, height: 1080});
    // The reduced motion disables the transitions, the changes of the color mode are painted
    // without waiting for them
    await page.emulateMediaFeatures([{name: 'prefers-reduced-motion', value: 'reduce'}]);
    // The toasts of the online and offline events of the browser appear at random moments, they
    // are hidden in all the pages to keep them out of the screenshots
    await page.evaluateOnNewDocument(() => {
        document.addEventListener('DOMContentLoaded', () => {
            const style = document.createElement('style');
            style.textContent = '.md-snackbars { display: none !important; }';
            document.head.append(style);
        });
    });
    await page.coverage.startJSCoverage({
        resetOnNavigation: false,
        reportAnonymousScripts: false,
        includeRawScriptCoverage: true,
        useBlockCoverage: true,
    });
    await page.goto('http://127.0.0.1:8080/#/app/login');
    await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
    await page.waitForSelector('#user', timeout);
    await page.$eval('#user', el => el.value = 'admin');
    await page.$eval('#pass', el => el.value = 'admin');
    await page.$$eval('button', buttons => buttons[1].click());
    await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
    await page.waitForSelector('.grid-stack', timeout);
}, 30000);

/**
 * After All
 *
 * This function contains all code executed after all tests, in this case the
 * features provided by this function include the stop of the javsacript coverage
 * recording, the save feature to the desired storage path and the browser close
 */
afterAll(async () => {
    const jsCoverage = await page.coverage.stopJSCoverage();
    await save_coverage(jsCoverage, 'screenshots');
    await browser.close();
});

/**
 * App Customers
 *
 * This test is intended to validate the correctness of the customers application
 * by execute the list, more, reset, create, cancel, view, close, edit, back,
 * insert, update and delete features and validate with the expected screenshot
 */
describe('Screenshots', () => {
    /**
     * Login screen
     *
     * This part of the test takes the screenshot of the login screen, using a new browser
     * context without the session of the other tests
     */
    test('users login', async () => {
        const context = await browser.createBrowserContext();
        const login = await context.newPage();
        await login.setViewport({width: 1920, height: 1080});
        await login.emulateMediaFeatures([{name: 'prefers-reduced-motion', value: 'reduce'}]);
        await login.goto('http://127.0.0.1:8080/#/app/login');

        await login.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await login.waitForSelector('#user', timeout);

        await expect(await login.screenshot()).toMatchScreenshot();

        await context.close();
    });

    const {apps} = require('./lib/screens.js');

    // The modes are the inner loop, each screen is loaded once and the modes only change the
    // color mode of the loaded screen, the names of the tests and the snapshots are the same,
    // only one language is used because the translations are checked by the diagrams test
    const allApps = [];
    const modes = ['light', 'dark'];
    for (const group in apps) {
        for (const app in apps[group]) {
            for (const action in apps[group][app]) {
                for (const mode in modes) {
                    allApps.push({
                        group: group,
                        app: app,
                        action: apps[group][app][action],
                        lang: 'en_US',
                        mode: modes[mode],
                    });
                }
            }
        }
    }
    //~ console.log(allApps);

    let loaded = '';
    test.each(allApps)('$group $app $action $lang $mode', async (info) => {
        await page.evaluate(mode => { saltos.render.set_mode(mode); }, info.mode);
        const screen = `${info.lang} ${info.app} ${info.action}`;
        if (screen === loaded) {
            // The widgets repaint their contents when the color mode changes
            if (info.action.includes('viewpdf') || info.app.includes('dashboard')) {
                await mypause(page, 500);
            } else {
                await mysettle(page);
            }
        } else {
            await load_screen(info);
            loaded = screen;
        }

        await expect(await page.screenshot()).toMatchScreenshot();
    });
});

/**
 * Load screen
 *
 * This function loads the screen of the app and the action using the language of the info,
 * the list and the dashboard screens reload the page to start each app from a clean state
 *
 * @info => the object with the app, the action and the language of the screen
 */
const load_screen = async info => {
    if (['list', ''].includes(info.action)) {
        await page.evaluate(lang => { saltos.gettext.set(lang); }, info.lang);
        await page.goto('about:blank');
    }
    if (['create', 'edit/100', 'edit/10', 'edit/2', 'edit/1'].includes(info.action)) {
        await page.evaluate(() => {
            for (const i in localStorage) {
                if (i.includes('saltos.autosave')) {
                    localStorage.removeItem(i);
                }
            }
        });
    }

    const {route} = require('./lib/screens.js');
    await page.goto(`http://127.0.0.1:8080/${route(info.app, info.action)}`);
    await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);

    if (info.app === 'emails' && info.action === 'create') {
        await page.waitForFunction(id => document.getElementById(id).saltos.joditeditor, timeout, 'body');
        await mypause(page, 1);
    } else if (info.action.includes('viewpdf')) {
        await mypause(page, 500);
    } else if (info.app.includes('dashboard')) {
        await mypause(page, 500);
    } else if (info.app.includes('emails')) {
        await mypause(page, 500);
    } else {
        await mypause(page, 1);
    }
};
