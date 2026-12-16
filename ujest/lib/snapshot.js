/**
 *  ____        _ _    ___  ____    _  _    ___
 * / ___|  __ _| | |_ / _ \/ ___|  | || |  / _ \
 * \___ \ / _` | | __| | | \___ \  | || |_| | | |
 *  ___) | (_| | | |_| |_| |___) | |__   _| |_| |
 * |____/ \__,_|_|\__|\___/|____/     |_|(_)___/
 *
 * SaltOS: Framework to develop Rich Internet Applications
 * Copyright (C) 2007-2026 by Josep Sanz Campderrós
 * More information in https://www.saltos.org or info@saltos.org
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file in the project root for full license information.
 */

'use strict';

/**
 * Screenshot snapshot matcher
 *
 * This file contains the toMatchScreenshot matcher, it receives the png returned by the
 * page.screenshot of puppeteer and compares it with the snapshot stored as lossless webp,
 * the pixels are compared in raw and pixelmatch is only used when they differ, pixelmatch is
 * an ESM-only package loaded the first time that it is needed
 */

const fs = require('fs');
const path = require('path');
const sharp = require('sharp');
const load_esm = require('./puppeteer.setup.js');

/**
 * Describe names
 *
 * The names of the describe blocks are recorded to remove them of the names of the snapshots,
 * each test file uses one describe block and its name only repeats the name of the file
 */
const describes = [];
const describe_orig = global.describe;
global.describe = Object.assign((name, ...args) => {
    describes.push(name);
    return describe_orig(name, ...args);
}, describe_orig);

/**
 * Kebab helper
 *
 * This function converts the text to lowercase words joined by dashes, the letters and the
 * numbers are separated as different words
 *
 * @text => the text to convert
 */
const kebab = text => text
    .replace(/([a-z])([A-Z])/g, '$1 $2')
    .replace(/([a-zA-Z])([0-9])/g, '$1 $2')
    .replace(/([0-9])([a-zA-Z])/g, '$1 $2')
    .toLowerCase()
    .split(/[^a-z0-9]+/)
    .filter(item => item !== '')
    .join('-');

/**
 * Name helper
 *
 * This function returns the name of the snapshot using the name of the test file without the
 * test_ prefix and the name of the test without the describe block, the counter is added
 * only when the test takes more than one screenshot
 *
 * @test_path => the path of the test file
 * @test_name => the full name of the test, including the describe block
 * @counter   => the number of the screenshot inside the test
 */
const snapshot_name = (test_path, test_name, counter) => {
    const prefix = describes.find(item => test_name.startsWith(`${item} `));
    const title = prefix ? test_name.substr(prefix.length + 1) : test_name;
    const file = path.basename(test_path, '.js').replace(/^test_/, '');
    const suffix = counter > 1 ? `-${counter}` : '';
    return `${kebab(file)}-${kebab(title)}${suffix}`;
};

/**
 * Encode helper
 *
 * This function encodes the image as lossless webp, the effort 2 is the fastest level that
 * gets the small files
 *
 * @input => the buffer of the image
 * @file  => the path of the webp file
 */
const encode = (input, file) => sharp(input).webp({lossless: true, effort: 2}).toFile(file);

/**
 * Raw helper
 *
 * This function decodes an image to raw rgba pixels
 *
 * @input => the buffer or the path of the image
 */
const raw = async input => {
    const {data, info} = await sharp(input).ensureAlpha().raw().toBuffer({resolveWithObject: true});
    return {data: data, width: info.width, height: info.height};
};

/**
 * Diff helper
 *
 * This function writes the image with the snapshot, the diff and the received side by side
 *
 * @file     => the path of the diff image
 * @images   => the array of raw images to put side by side
 */
const write_diff = async (file, images) => {
    const width = images[0].width;
    const height = images[0].height;
    fs.mkdirSync(path.dirname(file), {recursive: true});
    await sharp({
        create: {
            width: width * images.length,
            height: height,
            channels: 4,
            background: {r: 0, g: 0, b: 0, alpha: 1},
        },
    }).composite(images.map((img, i) => ({
        input: img.data,
        raw: {width: img.width, height: img.height, channels: 4},
        left: width * i,
        top: 0,
    }))).png({compressionLevel: 1}).toFile(file);
};

/**
 * To Match Screenshot
 *
 * This matcher compares the screenshot with the stored snapshot, the snapshot is created when
 * it not exists, and in the update mode of jest (-u) the snapshot is updated when it differs,
 * in all cases that differs, the diff image is written to the __diff_output__ directory
 *
 * @received => the png buffer returned by page.screenshot
 * @options  => optional object with the snapshots dir (snaps of the tests by default) and the
 *              failure threshold as ratio of different pixels (0.005 by default)
 */
const toMatchScreenshot = async function(received, options = {}) {
    options = {
        dir: `${path.dirname(this.testPath)}/snaps`,
        threshold: 0.005,
        ...options,
    };
    const state = this.snapshotState;
    const counter = (state._counters.get(this.currentTestName) || 0) + 1;
    state._counters.set(this.currentTestName, counter);
    const name = snapshot_name(this.testPath, this.currentTestName, counter);
    const file = `${options.dir}/${name}.webp`;
    const update = state._updateSnapshot === 'all';

    if (!fs.existsSync(file)) {
        if (state._updateSnapshot === 'none') {
            state.unmatched++;
            return {pass: false, message: () => `New snapshot ${file} not written in CI mode`};
        }
        await encode(received, file);
        state.added++;
        return {pass: true, message: () => ''};
    }

    const current = await raw(received);
    const baseline = await raw(file);
    let ratio = 1;
    let diff = null;
    if (current.width === baseline.width && current.height === baseline.height) {
        if (current.data.equals(baseline.data)) {
            state.matched++;
            return {pass: true, message: () => ''};
        }
        diff = {
            data: Buffer.alloc(current.data.length),
            width: current.width,
            height: current.height,
        };
        const pixelmatch = await load_esm('pixelmatch');
        const count = pixelmatch(current.data, baseline.data, diff.data,
            current.width, current.height, {threshold: 0.01});
        ratio = count / (current.width * current.height);
        if (ratio <= options.threshold) {
            state.matched++;
            return {pass: true, message: () => ''};
        }
    }

    const images = diff ? [baseline, diff, current] : [current];
    await write_diff(`${options.dir}/__diff_output__/${name}.png`, images);
    if (update) {
        await encode(received, file);
        state.updated++;
        return {pass: true, message: () => ''};
    }
    state.unmatched++;
    return {
        pass: false,
        message: () => `Expected image to match the snapshot ${file}, ` +
            `${(ratio * 100).toFixed(4)}% of the pixels are different`,
    };
};

expect.extend({toMatchScreenshot});

module.exports = {kebab, snapshot_name};
