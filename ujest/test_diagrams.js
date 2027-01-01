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
 * Copyright (c) 2007-2027 Josep Sanz Campderrós
 * SPDX-License-Identifier: MIT
 * Licensed under the MIT License.
 * See the LICENSE file in the project root for full license information.
 */

'use strict';

/**
 * Diagrams unit tests
 *
 * This file contains the diagrams unit tests, each screen of the apps is measured using the
 * Material render and stored in the ujest/diagrams directory as a json with the structure of
 * the screen and as a minimalist svg used by the documentation, the json only changes when the
 * screen changes (widgets, texts or order) and the svg also changes when the styles change,
 * to update the diagrams of one app use make ujest file=diagrams name=invoices
 */

/**
 * Puppeteer setup
 *
 * This lines contain the needed setup for run puppeteer and measure the screens
 */
const fs = require('fs');
const timeout = {timeout: 3000};
const load_puppeteer = require('./lib/puppeteer.setup.js');
const diagram = require('./lib/diagram.js');
const {apps, langs, route} = require('./lib/screens.js');
const base = 'http://127.0.0.1:8080/';
const dir = `${__dirname}/diagrams`;
let puppeteer;
let browser;
let page;

/**
 * Before all
 *
 * This function launches the browser used by all the tests of this file and does the login
 */
beforeAll(async () => {
    puppeteer = await load_puppeteer();
    browser = await puppeteer.launch({
        executablePath: '/usr/bin/chromium',
        args: ['--ignore-certificate-errors'],
    });
    page = await browser.newPage();
    await page.setViewport({width: 1920, height: 1080});
    if (!fs.existsSync(dir)) {
        fs.mkdirSync(dir);
    }
    // The login is done here and not in a test to allow to filter the tests by name
    await page.goto(`${base}#/app/login`);
    await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
    await page.waitForSelector('#user', timeout);
    await page.$eval('#user', el => el.value = 'admin');
    await page.$eval('#pass', el => el.value = 'admin');
    await page.focus('#pass');
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
    await page.waitForSelector('.grid-stack', timeout);
}, 30000);

/**
 * After all
 *
 * This function closes the browser used by all the tests of this file
 */
afterAll(async () => {
    await browser.close();
});

/**
 * Diagrams
 *
 * This part of the test measures all the screens of all the apps in all the languages
 */
describe('Diagrams', () => {
    const screens = [];
    for (const lang of langs) {
        for (const group in apps) {
            for (const app in apps[group]) {
                for (const action of apps[group][app]) {
                    screens.push({group, app, action, lang});
                }
            }
        }
    }

    /**
     * Screens
     *
     * This part of the test measures each screen, writes the svg and compares the structure
     * with the stored json, the json is written when it does not exist or when the snapshots
     * are updated
     */
    test.each(screens)('$group $app $action $lang', async info => {
        await page.evaluate(`saltos.gettext.set('${info.lang}')`);
        await page.evaluate(`
            for (const i in localStorage) {
                if (i.includes('saltos.autosave')) {
                    localStorage.removeItem(i);
                }
            }
        `);
        await page.goto('about:blank');
        await page.goto(`${base}${route(info.app, info.action)}`);
        await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await mypause(page, 500);

        const category = ['list', ''].includes(info.action.split('/')[0]) ? 'list' : 'detail';
        const data = diagram.cut(await page.evaluate(`${diagram.measure}('${category}')`));
        if (info.app === 'dashboard' || (info.app === 'emails' && info.action === 'list')) {
            const list = data.focus.boxes.find(box => box.type === 'list');
            expect(list.rows.length).toBeGreaterThan(0);
            expect(list.y + list.h).toBeLessThanOrEqual(data.screen.height);
        }
        for (const sheet of data.focus.boxes.filter(box => box.type === 'sheet')) {
            expect(sheet.x + sheet.w).toBeLessThanOrEqual(data.focus.x + data.focus.w);
        }
        const action = info.action.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '') || 'main';
        const name = `${dir}/${info.app}-${action}-${info.lang.toLowerCase()}`;
        const svg = diagram.svg(data);
        expect(svg).toMatch(/<text\b/);
        expect(svg).toContain('class="focus"');
        fs.writeFileSync(`${name}.svg`, svg);

        const json = JSON.stringify(diagram.structure(data), null, 1) + '\n';
        const update = expect.getState().snapshotState._updateSnapshot === 'all';
        if (update || !fs.existsSync(`${name}.json`)) {
            fs.writeFileSync(`${name}.json`, json);
        }
        expect(json).toBe(fs.readFileSync(`${name}.json`, 'utf-8'));
    });
});
