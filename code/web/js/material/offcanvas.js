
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
 * Offcanvas constructor helper object
 *
 * This object is used to store the element and the instance of the offcanvas
 */
saltos.material.__offcanvas = {};

/**
 * Offcanvas constructor helper
 *
 * This function creates a Material sheet (offcanvas) and open it, offers two ways of usage:
 *
 * 1) you can pass a string to get a quick action
 *
 * @close  => this string close the current offcanvas
 * @isopen => this string is used to check if some offcanvas is open at the moment
 * @body   => this string returns the body element of the current offcanvas, or null
 * @title  => this string returns the title element of the current offcanvas, or null
 * @onhide => this string, with a callback as second argument, executes the callback when
 *            the current offcanvas starts to close
 * @onhidden => this string, with a callback as second argument, executes the callback when
 *              the current offcanvas is closed and removed
 *
 * 2) you can pass an object with the follow items, intended to open a new offcanvas
 *
 * @id       => the id used by the object
 * @pos      => allow to specify the position of the offcanvac (start, end, top or bottom)
 * @title    => title used by the offcanvas
 * @close    => text used in the close button for aria purposes
 * @body     => the content used in the offcanvas's body
 * @static   => forces the offcanvas to be static (prevent close by clicking outside the
 *              offcanvas or by pressing the escape key)
 * @backdrop => to configure the backdrop feature (true or false)
 * @keyboard => to configure the keyboard feature (true or false)
 * @color    => the color of the widget (primary, secondary, success, danger, warning, info, none)
 *
 * Returns a boolean that indicates if the offcanvas can be open or not
 *
 * Notes:
 *
 * This offcanvas will be destroyed (instance and element) when it closes, too is important
 * to undestand that only one offcanvas is allowed at each moment.
 *
 * Body allow to use a string containing a html fragment or an object, as the modal body.
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.offcanvas = (args, callback) => {
    // Helper actions
    if (args === 'close') {
        const bool = typeof saltos.material.__offcanvas.instance === 'object';
        if (bool) {
            saltos.material.__offcanvas.instance.hide();
        }
        return bool;
    }
    if (args === 'isopen') {
        return typeof saltos.material.__offcanvas.instance === 'object';
    }
    if (['body', 'title'].includes(args)) {
        if (typeof saltos.material.__offcanvas.obj !== 'object') {
            return null;
        }
        return saltos.material.__offcanvas.obj.querySelector(`.offcanvas-${args}`);
    }
    if (['onhide', 'onhidden'].includes(args)) {
        if (typeof saltos.material.__offcanvas.obj === 'object') {
            const event = args === 'onhide' ? 'md.hide' : 'md.hidden';
            saltos.material.__offcanvas.obj.addEventListener(event, callback);
        }
        return;
    }
    // Additional check
    if (typeof saltos.material.__offcanvas.instance === 'object') {
        return false;
    }
    // Normal operation
    saltos.material.__reject_class_style(args, 'offcanvas');
    saltos.core.check_params(args, ['id', 'pos', 'title', 'close', 'body',
                                    'color', 'static', 'backdrop', 'keyboard']);
    const locked = saltos.core.eval_bool(args.static) || saltos.core.eval_bool(args.backdrop) ||
        saltos.core.eval_bool(args.keyboard);
    const valid_positions = ['start', 'end', 'top', 'bottom', 'left', 'right'];
    if (!valid_positions.includes(args.pos)) {
        args.pos = valid_positions[0];
    }
    if (args.pos === 'left') {
        args.pos = 'start';
    }
    if (args.pos === 'right') {
        args.pos = 'end';
    }
    if (!args.color) {
        args.color = 'primary';
    }
    saltos.material.__check_color(args.color);
    const obj = saltos.core.html(`
        <dialog class="md-sheet-dialog md-sheet-${args.pos}" id="${args.id}"
            aria-labelledby="${args.id}_label">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title" id="${args.id}_label">${args.title}</h5>
                <button type="button" class="btn md-icon-btn" data-md-dismiss="offcanvas"
                    aria-label="${args.close}">${saltos.material.__icon_html('close')}</button>
            </div>
            <div class="offcanvas-body"></div>
        </dialog>
    `);
    document.body.append(obj);
    if (typeof args.body === 'string') {
        if (args.body !== '') {
            obj.querySelector('.offcanvas-body').append(saltos.core.html(args.body));
        }
    } else {
        obj.querySelector('.offcanvas-body').append(args.body);
    }
    const instance = saltos.material.__overlay(obj, locked);
    saltos.material.__offcanvas.obj = obj;
    saltos.material.__offcanvas.instance = instance;
    obj.addEventListener('md.shown', event => {
        obj.querySelectorAll('[autofocus]').forEach(item => {
            item.focus();
        });
    });
    obj.addEventListener('md.hide', event => {
        obj.querySelectorAll('[autoclose]').forEach(item => {
            item.click();
        });
    });
    obj.addEventListener('md.hidden', event => {
        saltos.material.__offcanvas.instance.dispose();
        saltos.core.destroy(saltos.material.__offcanvas.obj);
        saltos.material.__offcanvas.obj.remove();
        delete saltos.material.__offcanvas.instance;
        delete saltos.material.__offcanvas.obj;
    });
    instance.show();
    return true;
};
