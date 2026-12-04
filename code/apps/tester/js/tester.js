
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
 * Tester application
 *
 * This application implements the typical features associated with a tester,
 * showcasing functionalities such as modals, toasts, and offcanvas elements.
 */

/**
 * Tester object
 *
 * This object stores all the functions used by the Tester application,
 * providing the necessary methods for interaction and testing features.
 */
saltos.tester = {};

/**
 * Campo 8: Alert functionality
 *
 * This function triggers a simple alert box when called, showcasing a button-click behavior.
 */
saltos.tester.campo8 = () => {
    alert('button onclick');
};

/**
 * Body helper
 *
 * This function returns the body used by the modal and offcanvas examples, it contains a text
 * as placeholder and a dropdown menu.
 */
saltos.tester.__body_helper = () => {
    const obj = saltos.core.html(`
        <div>
            <div>
                Some text as placeholder. In real life you can have the elements you have
                chosen. Like, text, images, lists, etc.
            </div>
        </div>
    `);
    obj.append(saltos.render.field('div', {
        type: 'spacer',
    }));
    obj.append(saltos.render.field('dropdown', {
        label: 'Dropdown button',
        color: 'secondary',
        menu: [
            {label: 'Action', onclick: () => console.log('Action')},
            {label: 'Another action', onclick: () => console.log('Another action')},
            {label: 'Something else here', onclick: () => console.log('Something else here')},
        ],
    }));
    return obj;
};

/**
 * Campo 9: Modal functionality
 *
 * This function displays a Bootstrap modal with a title, body, and footer. The modal includes:
 * - Text placeholders for content.
 * - A dropdown menu for additional options.
 * - Footer buttons to accept or cancel actions, with corresponding console logs.
 */
saltos.tester.campo9 = () => {
    saltos.render.modal({
        static: false,
        title: 'Title',
        close: 'Close',
        body: saltos.tester.__body_helper(),
        footer: (() => {
            const obj = saltos.core.html('<div></div>');
            obj.append(saltos.render.field('button', {
                label: 'Accept',
                onclick: () => {
                    console.log('OK');
                    saltos.render.modal('close');
                }
            }));
            obj.append(saltos.render.field('button', {
                label: 'Cancel',
                type: 'modal',
                onclick: () => {
                    console.log('KO');
                    saltos.render.modal('close');
                },
            }));
            return obj;
        })()
    });
};

/**
 * Campo 10: Offcanvas functionality
 *
 * This function displays a Bootstrap offcanvas element with a title and body content.
 * The body includes:
 * - Text placeholders for content.
 * - A dropdown menu for additional options.
 */
saltos.tester.campo10 = () => {
    saltos.render.offcanvas({
        static: false,
        //pos: 'start',
        title: 'Title',
        close: 'Close',
        body: saltos.tester.__body_helper(),
    });
};

/**
 * Campo 11: Toast functionality
 *
 * This function displays a Bootstrap toast notification with customizable attributes, including:
 * - A title and subtitle for context.
 * - Body content with dynamic timestamp information.
 */
saltos.tester.campo11 = () => {
    saltos.render.toast({
        //color: 'primary',
        close: 'Close',
        title: 'Hello World',
        subtitle: 'Well then',
        body: 'Well then, hello world ' + new Date(),
    });
};

/**
 * Campo 22: Open statistics page
 *
 * This function opens the SaltOS statistics page in a new browser tab or window.
 */
saltos.tester.campo23 = () => {
    window.open('https://www.saltos.org/portal/es/estadisticas');
};

/**
 * Actions
 *
 * These actions are the ones used by the layouts of this app
 */
saltos.actions.register('tester.alert', arg => alert(arg));
saltos.actions.register('tester.log', (arg, id, node) => console.log(node));
saltos.actions.register('tester.campo8', () => saltos.tester.campo8());
saltos.actions.register('tester.campo9', () => saltos.tester.campo9());
saltos.actions.register('tester.campo10', () => saltos.tester.campo10());
saltos.actions.register('tester.campo11', () => saltos.tester.campo11());
saltos.actions.register('tester.campo23', () => saltos.tester.campo23());
