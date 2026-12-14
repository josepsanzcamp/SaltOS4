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
 * Colors unit tests
 *
 * This file contains the unit tests of the colors vocabulary of both renders
 */

/**
 * Load all needed files of the project
 */
const files = [
    'core', 'bootstrap/bootstrap', 'bootstrap/button', 'bootstrap/dropdown',
    'material/material', 'material/icons', 'material/native', 'material/button', 'material/dropdown',
];
for (const file of files) {
    require(`../code/web/js/${file}.js`);
}

/**
 * Check color
 *
 * The void color and the names of the vocabulary are allowed, the rest of values,
 * including the old opacity suffixes, must throw an error
 */
describe.each(['bootstrap', 'material'])('saltos.%s.__check_color', render => {
    const check = color => saltos[render].__check_color(color);

    test('allows the void color', () => {
        expect(check('')).toBe('');
    });

    test.each(saltos[render].__colors)('allows %s', color => {
        expect(check(color)).toBe(color);
    });

    test.each(['primary-75', 'success-50', 'danger-100', 'red', 'Primary', 'primary '])(
        'rejects %s', color => {
            expect(() => check(color)).toThrow();
        });
});

/**
 * Button colors
 *
 * The buttons validate the color like the rest of widgets, except the link color that is
 * used internally by the link widget
 */
describe.each(['bootstrap', 'material'])('saltos.%s buttons', render => {
    const button = color => saltos[render].__button_helper({color: color, label: 'Test'});

    test.each(['', 'primary', 'danger', 'none'])('allows %s', color => {
        expect(() => button(color)).not.toThrow();
    });

    test.each(['purple', 'primary-75', 'light'])('rejects %s', color => {
        expect(() => button(color)).toThrow();
    });

    test('the link widget uses the link color', () => {
        expect(() => saltos[render].__field.link({label: 'Test'})).not.toThrow();
    });
});

/**
 * Dropdown colors
 *
 * The main button of the dropdowns validates the color like the buttons
 */
describe.each(['bootstrap', 'material'])('saltos.%s dropdowns', render => {
    const dropdown = color => saltos[render].__field.dropdown({color: color, label: 'Test', menu: []});

    test.each(['', 'primary', 'danger', 'none'])('allows %s', color => {
        expect(() => dropdown(color)).not.toThrow();
    });

    test.each(['purple', 'primary-75', 'dark'])('rejects %s', color => {
        expect(() => dropdown(color)).toThrow();
    });
});
