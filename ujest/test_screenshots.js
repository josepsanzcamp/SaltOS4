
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
const pti = require('puppeteer-to-istanbul');
const toMatchImageSnapshot = require('jest-image-snapshot').toMatchImageSnapshot;
expect.extend({toMatchImageSnapshot});
const timeout = {timeout: 3000};
const sharp = require('sharp');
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
    await page.coverage.startJSCoverage({
        resetOnNavigation: false,
        reportAnonymousScripts: false,
        includeRawScriptCoverage: false,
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
    pti.write(jsCoverage, {storagePath: '/tmp/nyc_output/screenshots'});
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
        await login.goto('http://127.0.0.1:8080/#/app/login');

        await login.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await login.waitForSelector('#user', timeout);

        const screenshot = await sharp(await login.screenshot()).png({
            compressionLevel: 9,
            palette: true,
        }).toBuffer();
        expect(screenshot).toMatchImageSnapshot({
            failureThreshold: 0.005,
            failureThresholdType: 'percent',
            customSnapshotsDir: `${__dirname}/snaps`,
        });

        await context.close();
    });

    const {apps, langs} = require('./lib/screens.js');

    const allApps = [];
    const modes = ['light', 'dark'];
    for (const lang in langs) {
        for (const mode in modes) {
            for (const group in apps) {
                for (const app in apps[group]) {
                    for (const action in apps[group][app]) {
                        allApps.push({
                            group: group,
                            app: app,
                            action: apps[group][app][action],
                            lang: langs[lang],
                            mode: modes[mode],
                        });
                    }
                }
            }
        }
    }
    //~ console.log(allApps);

    test.each(allApps)('$group $app $action $lang $mode', async (info) => {
        if (['list', ''].includes(info.action)) {
            await page.evaluate(lang => { saltos.gettext.set(lang); }, info.lang);
            await page.evaluate(mode => { saltos.bootstrap.set_mode(mode); }, info.mode);
            await page.goto('about:blank');
        }
        if (['create', 'edit/100', 'edit/10', 'edit/1'].includes(info.action)) {
            await page.evaluate(() => {
                for (const i in localStorage) {
                    if (i.includes('saltos.autosave')) {
                        localStorage.removeItem(i);
                    }
                }
            });
        }

        await page.goto(`http://127.0.0.1:8080/#/app/${info.app}/${info.action}`);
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

        const screenshot = await sharp(await page.screenshot()).png({
            compressionLevel: 9,
            palette: true,
        }).toBuffer();
        expect(screenshot).toMatchImageSnapshot({
            failureThreshold: 0.005,
            failureThresholdType: 'percent',
            customSnapshotsDir: `${__dirname}/snaps`,
        });
    });
});
