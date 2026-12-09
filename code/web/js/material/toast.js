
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
 * Material helper module
 *
 * This file contains useful functions related to the Material widgets, allow to create widgets and
 * other plugins such as plots or rich editors
 */

/**
 * Toast constructor helper
 *
 * This function creates a Material snackbar (toast) and show it, and can accept the follow params:
 *
 * @id       => the id used by the object
 * @title    => title used by the toast
 * @subtitle => small text used by the toast
 * @close    => text used in the close button for aria purposes
 * @body     => the content used in the toast's body
 * @color    => the color of the widget (primary, secondary, success, danger, warning, info, none)
 *
 * Returns a boolean that indicates if the toast can be created (see the hash note)
 *
 * Notes:
 *
 * The toast will be destroyed (instance and element) when it closes.
 *
 * All toasts are added to a toast-container placed in the body of the document, this container
 * is created automatically if it not exists when the first toast need it.
 *
 * Each toast includes a hash to prevent the creation of repeated toasts.
 *
 * Body allow to use a string containing a html fragment or an object, as the modal body.
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.toast = args => {
    saltos.material.__reject_class_style(args, 'toast');
    saltos.core.check_params(args, ['id', 'close', 'title', 'subtitle', 'body', 'color', 'timeout']);
    if (document.querySelectorAll('.toast-container').length === 0) {
        // Remove border only for light mode
        document.body.append(saltos.core.html(`
            <div class="toast-container md-snackbars" popover="manual">
            </div>
        `));
    }
    // Check for repetitions
    const hash = md5(JSON.stringify(args));
    if (document.querySelector(`.toast[hash=x${hash}]`)) {
        return false;
    }
    // Continue
    if (!args.color) {
        args.color = 'primary';
    }
    saltos.material.__check_color(args.color);
    if (!args.timeout) {
        args.timeout = 5000;
    }
    // The snackbars of Material have no title, the color is shown as a leading icon and the
    // title is kept for the screen readers
    const icons = {
        danger: 'error',
        success: 'check_circle',
        warning: 'warning',
        info: 'info',
    };
    const icon = args.color in icons ? icons[args.color] : 'notifications';
    const obj = saltos.core.html(`
        <div id="${args.id}" class="toast md-snackbar md-snackbar-${args.color}" role="alert"
            aria-live="assertive" aria-atomic="true" hash="x${hash}">
            <span class="md-snackbar-icon">${saltos.material.__symbol_html(icon)}</span>
            <div class="md-snackbar-text">
                <span class="visually-hidden">${args.title}</span>
                <div class="toast-body"></div>
                <small>${args.subtitle}</small>
            </div>
            <button type="button" class="btn md-icon-btn" data-md-dismiss="toast"
                aria-label="${args.close}">${saltos.material.__symbol_html('close')}</button>
        </div>
    `);
    // The container is a popover to be shown over the open dialogs of the top layer
    const container = document.querySelector('.toast-container');
    container.append(obj);
    if (container.matches(':popover-open')) {
        container.hidePopover();
    }
    container.showPopover();
    if (typeof args.body === 'string') {
        if (args.body !== '') {
            obj.querySelector('.toast-body').append(saltos.core.html(args.body));
        }
    } else {
        obj.querySelector('.toast-body').append(args.body);
    }
    // The toast is shown and hidden by the render
    const toast = {
        show: () => obj.classList.add('show'),
        hide: () => {
            obj.classList.remove('show');
            obj.dispatchEvent(new CustomEvent('md.hidden'));
        },
    };
    obj.querySelector('[data-md-dismiss]').addEventListener('click', () => toast.hide());
    // The next code implements the autohide with visibility check
    let timer = null;
    const handleVisibility = () => {
        clearTimeout(timer);
        document.removeEventListener('visibilitychange', handleVisibility);
        if (!document.hidden) {
            timer = setTimeout(() => toast.hide(), args.timeout);
        } else {
            document.addEventListener('visibilitychange', handleVisibility);
        }
    };
    obj.addEventListener('md.hidden', event => {
        clearTimeout(timer);
        document.removeEventListener('visibilitychange', handleVisibility);
        obj.remove();
        if (!container.querySelector('.toast') && container.matches(':popover-open')) {
            container.hidePopover();
        }
    });
    toast.show();
    handleVisibility();
    return true;
};
