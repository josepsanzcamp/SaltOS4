/**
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
 * Coverage helper
 *
 * This file contains the function that saves the coverage of the browser tests: the browser
 * runs the bundles of the public directory, so their coverage is translated to the original
 * files of code/web with the source maps of the bundles.
 */

const fs = require('fs');
const path = require('path');

/**
 * The libraries of the coverage are the ones used by Jest for its v8 provider
 */
const jest_dir = path.dirname(require.resolve('jest/package.json'));
const v8_to_istanbul = require(require.resolve('v8-to-istanbul', {paths: [jest_dir]}));
const istanbul = require(require.resolve('istanbul-lib-coverage', {paths: [jest_dir]}));

/**
 * The bundles of the public directory with the code of code/web/js
 */
const bundles = ['/index.js', '/proxy.js'];

/**
 * Save coverage
 *
 * Translates the raw coverage of the bundles to the original files and writes it in the
 * coverage-final.json file of /tmp/nyc_output/NAME, merged later by jest_coverage.php.
 *
 * @coverage => the result of page.coverage.stopJSCoverage() with the raw script coverage
 * @name     => the name of the test, used as directory
 */
module.exports = async (coverage, name) => {
    const root = path.resolve(__dirname, '../..');
    const map = istanbul.createCoverageMap({});
    for (const entry of coverage) {
        const url = new URL(entry.url);
        if (!bundles.includes(url.pathname)) {
            continue;
        }
        // The lines without ranges count as covered, so only the entries with the range of
        // the whole script are used, a reload gives a partial entry of the previous page
        const functions = entry.rawScriptCoverage.functions;
        if (!functions.some(item => item.ranges[0].startOffset === 0 &&
            item.ranges[0].endOffset >= entry.text.length)) {
            continue;
        }
        const file = path.join(root, 'code/public', url.pathname);
        const sourcemap = JSON.parse(fs.readFileSync(`${file}.map`, 'utf8'));
        // The sources of the source maps are relative to the root of the repository
        sourcemap.sources = sourcemap.sources.map(
            source => path.join(root, sourcemap.sourceRoot || '', source));
        delete sourcemap.sourceRoot;
        const converter = v8_to_istanbul(file, 0, {source: entry.text, sourceMap: {sourcemap}});
        await converter.load();
        converter.applyCoverage(functions);
        map.merge(converter.toIstanbul());
    }
    const dir = `/tmp/nyc_output/${name}`;
    fs.mkdirSync(dir, {recursive: true});
    fs.writeFileSync(`${dir}/coverage-final.json`, JSON.stringify(map.toJSON()));
};
