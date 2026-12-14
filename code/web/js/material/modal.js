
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
 * Modal constructor helper object
 *
 * This object is used to store the element and the instance of the modal
 */
saltos.material.__modal = {};

/**
 * Modal constructor helper
 *
 * This function creates a Material dialog (modal) and open it, offers two ways of usage:
 *
 * 1) you can pass a string to get a quick action
 *
 * @close   => this string close the current modal
 * @isopen  => this string is used to check if some modal is open at the moment
 * @body    => this string returns the body element of the current modal, or null
 * @title   => this string returns the title element of the current modal, or null
 * @onhide  => this string, with a callback as second argument, executes the callback when
 *             the current modal starts to close
 * @onhidden => this string, with a callback as second argument, executes the callback when
 *              the current modal is closed and removed
 *
 * 2) you can pass an object with the follow items, intended to open a new modal
 *
 * @id      => the id used by the object
 * @modal_size => the size of the modal, xl for the extra large modals, void for the default
 * @title   => title used by the modal
 * @close   => text used in the close button for aria purposes
 * @body    => the content used in the modal's body
 * @footer  => the content used in the modal's footer
 * @static  => forces the modal to be static (prevent close by clicking outside the modal or
 *             by pressing the escape key)
 * @color   => the color of the widget (primary, secondary, success, danger, warning, info, none)
 *
 * Returns a boolean that indicates if the modal can be open or not
 *
 * Notes:
 *
 * This modal will be destroyed (instance and element) when it closes, too is important
 * to undestand that only one modal is allowed at each moment.
 *
 * Body and footer allow to use a string containing a html fragment or an object, and
 * the footer too detects that the string contains something different to void, and if
 * void content is detected, then the footer is removed.
 *
 * As an extra bonus, this widget has some tricks to improve the style of the footer, as
 * you can see in the md-dialog-footer part by removing the border and the top padding.
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.modal = (args, callback) => {
    // Helper actions
    if (args === 'close') {
        const bool = typeof saltos.material.__modal.instance === 'object';
        if (bool) {
            saltos.material.__modal.instance.hide();
        }
        return bool;
    }
    if (args === 'isopen') {
        return typeof saltos.material.__modal.instance === 'object';
    }
    if (['onhide', 'onhidden'].includes(args)) {
        if (typeof saltos.material.__modal.obj === 'object') {
            const event = args === 'onhide' ? 'md.hide' : 'md.hidden';
            saltos.material.__modal.obj.addEventListener(event, callback);
        }
        return;
    }
    if (['body', 'title'].includes(args)) {
        if (typeof saltos.material.__modal.obj !== 'object') {
            return null;
        }
        return saltos.material.__modal.obj.querySelector(`.md-dialog-${args}`);
    }
    // Additional check
    if (typeof saltos.material.__modal.instance === 'object') {
        return false;
    }
    // Normal operation
    saltos.material.__reject_class_style(args, 'modal');
    saltos.core.check_params(args, ['id', 'modal_size', 'title', 'close', 'body',
                                    'footer', 'static', 'color', 'shadow', 'rounded']);
    const size = saltos.material.__widget_class('modal', args.modal_size);
    if (!args.color) {
        args.color = 'primary';
    }
    saltos.material.__check_color(args.color);
    const obj = saltos.core.html(`
        <dialog class="md-dialog" id="${args.id}" aria-labelledby="${args.id}_label">
            <div class="md-dialog-box ${size}">
                <div class="md-dialog-content">
                    <div class="md-dialog-header">
                        <h1 class="md-dialog-title" id="${args.id}_label">${args.title}</h1>
                        <button type="button" class="md-icon-btn" data-md-dismiss="modal"
                            aria-label="${args.close}">${saltos.material.__icon_html('close')}</button>
                    </div>
                    <div class="md-dialog-body">
                    </div>
                    <div class="md-dialog-footer">
                    </div>
                </div>
            </div>
        </dialog>
    `);
    document.body.append(obj);
    if (typeof args.body === 'string') {
        if (args.body !== '') {
            obj.querySelector('.md-dialog-body').append(saltos.core.html(args.body));
        }
    } else if (saltos.core.is_iterable(args.body)) {
        obj.querySelector('.md-dialog-body').append(...args.body);
    } else {
        obj.querySelector('.md-dialog-body').append(args.body);
    }
    if (typeof args.footer === 'string') {
        if (args.footer !== '') {
            obj.querySelector('.md-dialog-footer').append(saltos.core.html(args.footer));
        } else {
            obj.querySelector('.md-dialog-footer').remove();
        }
    } else {
        obj.querySelector('.md-dialog-footer').append(args.footer);
    }
    const instance = saltos.material.__overlay(obj, saltos.core.eval_bool(args.static));
    saltos.material.__modal.obj = obj;
    saltos.material.__modal.instance = instance;
    obj.addEventListener('md.shown', event => {
        obj.querySelectorAll('[autofocus]').forEach(item => {
            item.focus();
        });
        const buttons = obj.querySelectorAll('button');
        if (buttons.length > 1) {
            obj.addEventListener('keydown', event => {
                let focusedIndex = Array.from(buttons).indexOf(document.activeElement);
                const key = saltos.core.get_keyname(event);
                if (event.altKey || event.ctrlKey || event.shiftKey) {
                    // Nothing to do
                } else if (key === 'rightArrow') {
                    const nextIndex = focusedIndex + 1;
                    if (nextIndex < buttons.length) {
                        event.preventDefault();
                        buttons[nextIndex].focus();
                    }
                } else if (key === 'leftArrow') {
                    if (focusedIndex < 0) {
                        focusedIndex = buttons.length;
                    }
                    const prevIndex = focusedIndex - 1;
                    if (prevIndex >= 0) {
                        event.preventDefault();
                        buttons[prevIndex].focus();
                    }
                }
            });
        }
    });
    obj.addEventListener('md.hide', event => {
        obj.querySelectorAll('[autoclose]').forEach(item => {
            item.click();
        });
    });
    obj.addEventListener('md.hidden', event => {
        saltos.material.__modal.instance.dispose();
        saltos.core.destroy(saltos.material.__modal.obj);
        saltos.material.__modal.obj.remove();
        delete saltos.material.__modal.instance;
        delete saltos.material.__modal.obj;
    });
    instance.show();
    return true;
};
