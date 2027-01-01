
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
 * Screens
 *
 * This object contains the screens of each app used by the screenshots and the diagrams tests,
 * grouped by the group and the name of the app, each screen is the action of the hash route
 */
const apps = {
    'crm': {
        'customers': ['list', 'create', 'view/100', 'edit/100'],
        'leads': ['list', 'create', 'view/100', 'edit/100'],
        'meetings': ['list', 'create', 'view/100', 'edit/100', 'view/viewpdf/100'],
        'quotes': ['list', 'create', 'view/100', 'edit/100', 'view/viewpdf/100'],
        'customers_types': ['list', 'create', 'view/10', 'edit/10'],
        'leads_status': ['list', 'create', 'view/10', 'edit/10'],
        'quotes_status': ['list', 'create', 'view/10', 'edit/10']
    },
    'company': {
        'company': ['list', 'create', 'view/1', 'edit/1']
    },
    'sales': {
        'invoices': ['list', 'create', 'view/100', 'edit/100', 'view/viewpdf/100'],
        'products': ['list', 'create', 'view/100', 'edit/100'],
        'taxes': ['list', 'create', 'view/1', 'edit/1'],
        'workorders': ['list', 'create', 'view/100', 'edit/100', 'view/viewpdf/100'],
        'payment_methods': ['list', 'create', 'view/10', 'edit/10'],
        'invoices_status': ['list', 'create', 'view/10', 'edit/10'],
        'products_types': ['list', 'create', 'view/10', 'edit/10'],
        'products_categories': ['list', 'create', 'view/10', 'edit/10']
    },
    'dashboard': {
        'dashboard': [''],
    },
    'emails': {
        'emails': [
            'list', 'list/?/panel/filter', 'list/?/panel/folders',
            'create', 'view/100', 'view/viewpdf/100'
        ],
        'emails_accounts': ['list', 'create', 'edit/1', 'view/1']
    },
    'hr': {
        'employees': ['list', 'create', 'view/100', 'edit/100'],
        'departments': ['list', 'create', 'view/100', 'edit/100'],
        'employees_types': ['list', 'create', 'view/10', 'edit/10']
    },
    'users': {
        'users': ['list', 'create', 'view/2', 'edit/2'],
        'groups': ['list', 'create', 'view/1', 'edit/1']
    },
    'common': {
        'pushlog': ['list', 'view/1'],
        'cronlog': ['list', 'view/1'],
        'uploadlog': ['list', 'view/1'],
        'configlog': ['list', 'create', 'view/10', 'edit/10'],
        'trashlog': ['list', 'view/1'],
        'tokenslog': ['list', 'view/1'],
        'loginslog': ['list', 'view/1'],
        'fileslog': ['list', 'view/sample.log'],
        'dbstats': ['list', 'view/1']
    },
    'purchases': {
        'suppliers': ['list', 'create', 'view/100', 'edit/100'],
        'purchase': ['list', 'create', 'view/100', 'edit/100'],
        'suppliers_types': ['list', 'create', 'view/10', 'edit/10'],
        'purchase_status': ['list', 'create', 'view/10', 'edit/10']
    },
    'certs': {
        'certs': ['list', 'create', 'view/ab877d2027f7c71d9935999cce1b802b']
    }
};

/**
 * Languages
 *
 * This array contains the languages used by the screenshots and the diagrams tests
 */
const langs = ['en_US', 'ca_ES', 'es_ES'];

// The params added to the route of some screens, without changing the names of the tests and
// of their files, the lists of the logs only show the range of dates of the demo data, so the
// rows created by the logins of the tests are not shown
const params = {
    'loginslog list': '/?/date1/2026-10-01/date2/2026-11-30',
    'tokenslog list': '/?/date1/2026-10-01/date2/2026-11-30',
};

// This function returns the route of a screen, with its params
const route = (app, action) => `#/app/${app}/${action}${params[`${app} ${action}`] || ''}`;

module.exports = {apps, langs, route};
