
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
 * Bootstrap unit tests
 *
 * This file contains the bootstrap unit tests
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
    await page.coverage.startJSCoverage({
        resetOnNavigation: false,
        reportAnonymousScripts: false,
        includeRawScriptCoverage: false,
        useBlockCoverage: true,
    });
    await page.goto('http://127.0.0.1:8080/#/app/emails');
    await page.waitForFunction(() => document.getElementById('user'), timeout);
    // The custom widgets of the tester app are loaded to allow to create them
    const fs = require('fs');
    await page.addScriptTag({
        content: fs.readFileSync(`${__dirname}/../code/apps/tester/js/rating.js`, 'utf-8'),
    });
});

/**
 * After All
 *
 * This function contains all code executed after all tests
 */
afterAll(async () => {
    const jsCoverage = await page.coverage.stopJSCoverage();
    pti.write(jsCoverage, {storagePath: '/tmp/nyc_output/bootstrap'});
    await browser.close();
});

/**
 * Bootstrap
 *
 * This test contains the code needed to create all widgets and validate the
 * correctness of them
 */
describe('Bootstrap', () => {
    /**
     * Prepare the test.each iterator
     */
    const fs = require('fs');
    const json = JSON.parse(fs.readFileSync('/tmp/tester.json', 'utf-8'));
    const modes = ['light', 'dark'];
    const cases = json.flatMap(item => modes.map(mode => ({
        mode: mode,
        widget: Object.keys(item)[0],
        field: Object.values(item)[0],
        label: `${Object.values(item)[0].label} [${mode}]`,
    })));

    /**
     * Real test
     *
     * This function executes the real test for each json item, its able to
     * create a widget and validate the correctness of the widget comparing
     * the new widget screenshot to the backup widget screenshot
     */
    test.each(cases)('$label', async ({mode, widget, field, label}) => {
        await page.evaluate(({mode, widget, field}) => {
            saltos.bootstrap.set_bs_theme(mode);
            const obj = saltos.bootstrap.field(widget, field);
            const div = saltos.core.html('<div id="widget" style="width:600px; padding:1rem;" />');
            div.append(obj);
            document.body.innerHTML = '';
            document.body.append(div);
        }, {mode, widget, field});

        const id = field.id;
        if (widget === 'joditeditor') {
            await page.waitForFunction(id => document.getElementById(id).saltos.joditeditor, timeout, id);
            await mypause(page, 100);
        } else if (widget === 'codemirror') {
            await page.waitForFunction(id => document.getElementById(id).saltos.codemirror, timeout, id);
            await mypause(page, 100);
        } else if (['tags', 'onetag'].includes(widget)) {
            await page.waitForFunction(id => document.getElementById(id).saltos.tomselect, timeout, id);
        } else if (widget === 'jstree') {
            await page.waitForFunction(id => document.getElementById(id).saltos.instance, timeout, id);
        } else if (widget === 'jspreadsheet') {
            await page.waitForFunction(id => document.getElementById(id).saltos.jspreadsheet, timeout, id);
            await mypause(page, 100);
        } else if (widget === 'echarts') {
            await mypause(page, 1000);
        } else if (widget === 'gallery') {
            await mypause(page, 500);
        } else if (widget === 'image') {
            await mypause(page, 100);
        } else if (widget === 'pdfjs') {
            await page.waitForFunction(() => { return typeof pdfjsLib === 'object'; }, timeout);
            await mypause(page, 500);
        } else {
            await mypause(page, 1);
        }

        const element = await page.$('#widget');
        const screenshot = await sharp(await element.screenshot()).png({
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
