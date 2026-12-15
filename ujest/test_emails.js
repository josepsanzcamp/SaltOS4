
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
 * Emails unit tests
 *
 * This file contains the emails unit tests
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
 * the screen size and start the javascript coverage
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
});

/**
 * After All
 *
 * This function contains all code executed after all tests, in this case the
 * features provided by this function include the stop of the javsacript coverage
 * recording, the save feature to the desired storage path and the browser close
 */
afterAll(async () => {
    const jsCoverage = await page.coverage.stopJSCoverage();
    pti.write(jsCoverage, {storagePath: '/tmp/nyc_output/emails'});
    await browser.close();
});

/**
 * App Emails
 *
 * This test is intended to validate the correctness of the emails application by
 * execute the list, control+f, profile, help, filter, folders, create and view features and
 * validate with the expected screenshot
 */
describe('App Emails', () => {
    /**
     * Action List
     *
     * This action tries to sets the emails as new and not new of all emails that
     * appear in the screen
     */
    test('Action List', async () => {
        await page.goto('http://127.0.0.1:8080/#/app/emails');

        await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await page.waitForSelector('#user', timeout);
        await page.$eval('#user', el => el.value = 'admin');
        await page.$eval('#pass', el => el.value = 'admin');
        await page.$$eval('button', buttons => buttons[1].click());

        await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await page.waitForSelector('#list button', timeout);

        await page.evaluate(() => {
            saltos.app.ajax({
                url: 'app/emails/view/setter/90,91,92,93,94,95',
                proxy: 'network',
                data: {
                    'what': 'new=0',
                },
                success: response => {
                    saltos.window.send('saltos.emails.update');
                },
            });
        });
        await page.evaluate(() => {
            saltos.app.ajax({
                url: 'app/emails/view/setter/96,97,98,99,100',
                proxy: 'network',
                data: {
                    'what': 'new=1',
                },
                success: response => {
                    saltos.window.send('saltos.emails.update');
                },
            });
        });

        await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await page.waitForSelector('#list button', timeout);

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

    /**
     * Action Control F
     *
     * This part of the test tries to validate the control+f focus
     */
    test('Action Control F (first part)', async () => {
        await page.waitForSelector('#top input', timeout);
        await page.$$eval('#top input', inputs => inputs[1].blur()); // this blur the focus
        await mypause(page, 500);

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

    /**
     * Action Control F
     *
     * This part of the test tries to validate the control+f focus
     */
    test('Action Control F (second part)', async () => {
        await page.keyboard.down('Control');
        await page.keyboard.down('Shift');
        await page.keyboard.press('F');
        await page.keyboard.up('Shift');
        await page.keyboard.up('Control');

        await mypause(page, 500);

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

    /**
     * Action Profile
     *
     * This part of the test tries to load the profile screen
     */
    test('Action Profile', async () => {
        try {
            await page.waitForSelector('#username', timeout);
            await page.$eval('#username', element => element.click()); // this open the dropdown
            await page.$$eval('#username ~ ul button', buttons => buttons[0].click()); // this trigger profile

            await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
            await page.waitForSelector('#oldpass', timeout);

            const screenshot = await sharp(await page.screenshot()).png({
                compressionLevel: 9,
                palette: true,
            }).toBuffer();
            expect(screenshot).toMatchImageSnapshot({
                failureThreshold: 0.005,
                failureThresholdType: 'percent',
                customSnapshotsDir: `${__dirname}/snaps`,
            });
        } finally {
            await page.evaluate(() => { saltos.common.profile(); });
            await page.waitForFunction(() => !document.querySelector('#oldpass'), timeout);
        }
    });

    /**
     * Action Help
     *
     * This part of the test tries to load the help screen
     */
    test('Action Help', async () => {
        try {
            await page.waitForSelector('#username', timeout);
            await page.$eval('#username', element => element.click()); // this open the dropdown
            await page.$$eval('#username ~ ul button', buttons => buttons[1].click()); // this trigger help

            await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
            await page.waitForSelector('#pdfjs', timeout);

            // Special case to allow the pdf load
            await mypause(page, 500);

            const screenshot = await sharp(await page.screenshot()).png({
                compressionLevel: 9,
                palette: true,
            }).toBuffer();
            expect(screenshot).toMatchImageSnapshot({
                failureThreshold: 0.005,
                failureThresholdType: 'percent',
                customSnapshotsDir: `${__dirname}/snaps`,
            });
        } finally {
            await page.evaluate(() => { saltos.common.help(); });
            await page.waitForFunction(() => !document.querySelector('#pdfjs'), timeout);
        }
    });

    /**
     * Action About
     *
     * This part of the test tries to load the about screen
     */
    test('Action About', async () => {
        try {
            await page.waitForSelector('#username', timeout);
            await page.$eval('#username', element => element.click()); // this open the dropdown
            await page.$$eval('#username ~ ul button', buttons => buttons[2].click()); // this trigger about

            await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
            await page.waitForSelector('#legal', timeout);

            // Special case to allow the pdf load
            await mypause(page, 100);

            const screenshot = await sharp(await page.screenshot()).png({
                compressionLevel: 9,
                palette: true,
            }).toBuffer();
            expect(screenshot).toMatchImageSnapshot({
                failureThreshold: 0.005,
                failureThresholdType: 'percent',
                customSnapshotsDir: `${__dirname}/snaps`,
            });
        } finally {
            await page.evaluate(() => { saltos.common.help(); });
            await page.waitForFunction(() => !document.querySelector('#pdfjs'), timeout);
        }
    });

    /**
     * Action Filter
     *
     * This part of the test tries to load the filter screen
     */
    test('Action Filter', async () => {
        try {
            await page.waitForSelector('#top button', timeout);
            await page.$$eval('#top button', buttons => buttons[0].click()); // this trigger the filter action

            await page.waitForSelector('.md-sheet-dialog', timeout);
            await mypause(page, 500);

            const screenshot = await sharp(await page.screenshot()).png({
                compressionLevel: 9,
                palette: true,
            }).toBuffer();
            expect(screenshot).toMatchImageSnapshot({
                failureThreshold: 0.005,
                failureThresholdType: 'percent',
                customSnapshotsDir: `${__dirname}/snaps`,
            });
        } finally {
            await page.evaluate(() => { saltos.common.filter(); });
            await page.waitForFunction(() => !document.querySelector('.md-sheet-dialog'), timeout);
        }
    });

    /**
     * Action Folders
     *
     * This part of the test tries to load the folders screen
     */
    test('Action Folders', async () => {
        try {
            await page.waitForSelector('#top button', timeout);
            await page.$$eval('#top button', buttons => buttons[1].click()); // this trigger the folders

            await page.waitForSelector('.md-sheet-dialog #folders', timeout);
            await mypause(page, 500);

            const screenshot = await sharp(await page.screenshot()).png({
                compressionLevel: 9,
                palette: true,
            }).toBuffer();
            expect(screenshot).toMatchImageSnapshot({
                failureThreshold: 0.005,
                failureThresholdType: 'percent',
                customSnapshotsDir: `${__dirname}/snaps`,
            });
        } finally {
            await page.evaluate(() => { saltos.emails.folders_panel(); });
            await page.waitForFunction(() => !document.querySelector('.md-sheet-dialog'), timeout);
        }
    });

    /**
     * Action Create
     *
     * This part of the test tries to load the create screen
     */
    test('Action Create', async () => {
        await page.waitForSelector('#top button', timeout);
        await page.$$eval('#top button', buttons => buttons[2].click()); // this trigger the create action

        await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await page.waitForSelector('#from', timeout);

        // Special case to allow the joditeditor render
        await page.waitForFunction(() => document.getElementById('body').saltos.joditeditor, timeout);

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

    /**
     * Action View
     *
     * This part of the test tries to load the view screen
     */
    test('Action View', async () => {
        await page.waitForSelector('#list button', timeout);
        await page.$$eval('#list button', buttons => buttons[0].click()); // this trigger the view action

        await page.waitForFunction(() => !saltos.form.screen('isloading'), timeout);
        await page.waitForSelector('#from', timeout);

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
