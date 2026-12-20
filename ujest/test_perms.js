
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
 * The HTTP profile test verifies the same row actions against the Customers API.
 */
const rows = require('../audit/files/customer_actions.json');
for (const file of ['core', 'material/material', 'material/native', 'material/icons',
    'material/button', 'material/table']) {
    require(`../code/web/js/${file}.js`);
}

test.each([
    ['alice', ['view', 'edit']],
    ['bob', ['view']],
    ['frank', ['view']],
    ['eva', ['view', 'edit', 'delete']],
])('Customer row actions for %s', (user, enabled) => {
    const click = jest.fn();
    const actions = {};
    for (const key of ['view', 'edit', 'delete']) {
        actions[key] = {label: key, onclick: click};
    }
    const table = saltos.material.field('table', {
        id: 'list',
        dropdown: true,
        header: {name: 'Name'},
        actions,
        data: [{id: 1, name: 'alice', actions: rows[user]}],
    });
    const buttons = table.querySelectorAll('tbody .md-menu-item');
    expect(buttons).toHaveLength(3);
    for (const button of buttons) {
        const key = button.textContent.trim();
        expect(button.disabled).toBe(!enabled.includes(key));
        button.click();
    }
    expect(click.mock.calls).toEqual(enabled.map(key => [`app/customers/${key}/1`]));
});
