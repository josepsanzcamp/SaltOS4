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

module.exports = {
    // The root is the repository, the coverage only measures the files inside the root
    rootDir: '..',
    testEnvironment: 'jsdom',
    setupFiles: ['<rootDir>/ujest/lib/jest.setup.js'],
    roots: ['<rootDir>/ujest'],
    testMatch: ['**/test_*.js'],
    collectCoverage: true,
    // The babel provider does not instrument the files outside the current directory
    coverageProvider: 'v8',
    coverageReporters: ['json'],
    coverageDirectory: '/tmp/nyc_output/jest',
    maxWorkers: 1,
};
