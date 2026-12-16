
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
 * Actions helper module
 *
 * This module decouples the event attributes of the layouts (onclick, onchange, onenter, onload
 * and onselection) from the javascript code executed, the layouts use the name of an action and
 * the optional arg attribute, and this module translates the name to the function that must be
 * executed.
 */

/**
 * Actions object
 *
 * This object contains the functions of the actions module
 */
saltos.actions = {};

/**
 * Register action
 *
 * This function adds a new action to the actions object
 *
 * @name => the name of the action used in the layouts
 * @fn   => the function executed with the arg, the id of the field and the arguments of the event
 */
saltos.actions.register = (name, fn) => {
    if (name in saltos.actions.__actions) {
        throw new Error(`Action ${name} already registered`);
    }
    saltos.actions.__actions[name] = fn;
};

/**
 * Actions storage
 *
 * This object stores the registered actions, the keys are the names used in the layouts and
 * the values are the functions executed with the arg and the id attributes as arguments,
 * followed by the arguments of the event sent by the render (as the node of the jstree).
 */
saltos.actions.__actions = {};

/**
 * Resolve actions
 *
 * This function replaces the names of the registered actions found in the event attributes, an
 * unknown action is an error
 * (onclick, onchange, onenter, the onload and onselection of the jspreadsheet and the onorder
 * of the table)
 * by the functions that the render can use directly, the arg attribute is removed because it
 * is only used by this module, the id of the field is passed to the action to allow it to
 * use the field, the actions of the rows receive the arg of each row instead of the arg
 * attribute, and the items of the menus (as the dropdown) are resolved too.
 *
 * @attr => the attributes of the field
 */
saltos.actions.resolve = attr => {
    const arg = attr.arg;
    const id = attr.id;
    for (const key of ['onclick', 'onchange', 'onenter', 'onload', 'onselection', 'onorder']) {
        if (typeof attr[key] !== 'string' || attr[key] === '') {
            continue;
        }
        const fn = saltos.actions.__get(attr[key]);
        attr[key] = (...args) => fn(arg, id, ...args);
    }
    delete attr.arg;
    // The actions of the rows (as the table and list) receive the arg of each row
    if (typeof attr.actions === 'object') {
        for (const key in attr.actions) {
            const item = attr.actions[key];
            const action = saltos.core.is_attr_value(item) ? item['#attr'] : item;
            if (typeof action.onclick !== 'string' || action.onclick === '') {
                continue;
            }
            const fn = saltos.actions.__get(action.onclick);
            action.onclick = row_arg => fn(row_arg, id);
        }
    }
    if (typeof attr.menu === 'object') {
        for (const key in attr.menu) {
            const item = attr.menu[key];
            saltos.actions.resolve(saltos.core.is_attr_value(item) ? item['#attr'] : item);
        }
    }
};

/**
 * Run action
 *
 * This function executes the registered action using the arg as argument, it is used by
 * the actions of the javascript part of the responses, an unknown action is an error.
 *
 * @name => the name of the action
 * @arg  => the argument of the action
 */
saltos.actions.run = (name, arg) => {
    saltos.actions.__get(name)(arg);
};

/**
 * Get action
 *
 * This function returns the function of the registered action, an unknown action is an error
 *
 * @name => the name of the action
 */
saltos.actions.__get = name => {
    if (!(name in saltos.actions.__actions)) {
        throw new Error(`Action ${name} not found`);
    }
    return saltos.actions.__actions[name];
};

/**
 * Core actions
 *
 * These actions are the ones used by the common layouts of the apps
 */
saltos.actions.register('search', arg => saltos.driver.search(arg));
saltos.actions.register('reset', arg => saltos.driver.reset(arg));
saltos.actions.register('more', arg => saltos.driver.more(arg));
saltos.actions.register('insert', arg => saltos.driver.insert(arg));
saltos.actions.register('update', arg => saltos.driver.update(arg));
saltos.actions.register('init', arg => saltos.driver.init(arg));
saltos.actions.register('open', arg => saltos.driver.open(arg));
saltos.actions.register('delete', arg => saltos.driver.delete(arg));
saltos.actions.register('cancel', arg => saltos.driver.cancel(arg));
saltos.actions.register('close', arg => saltos.driver.close(arg));
saltos.actions.register('filter', arg => saltos.common.filter(arg));
saltos.actions.register('create', arg => saltos.common.create(arg));
saltos.actions.register('edit', arg => saltos.common.edit(arg));
saltos.actions.register('version', arg => saltos.common.version(arg));
saltos.actions.register('log', arg => saltos.common.log(arg));
saltos.actions.register('viewpdf', arg => saltos.common.viewpdf(arg));
saltos.actions.register('download', arg => saltos.common.download(arg));
saltos.actions.register('viewpdf_checkbox', arg => saltos.common.viewpdf_checkbox(arg));
saltos.actions.register('download_checkbox', arg => saltos.common.download_checkbox(arg));
saltos.actions.register('remove', arg => saltos.common.delete(arg));
saltos.actions.register('allfiles', () => saltos.common.allfiles());
saltos.actions.register('allnotes', () => saltos.common.allnotes());
saltos.actions.register('help_open', () => {
    saltos.window.open(document.getElementById('help').src);
    saltos.common.help();
});
saltos.actions.register('profile', arg => saltos.common.profile(arg));
saltos.actions.register('help', arg => saltos.common.help(arg));
saltos.actions.register('about', arg => saltos.common.about(arg));
saltos.actions.register('logout', arg => saltos.common.logout(arg));
saltos.actions.register('filter.button', arg => saltos.filter.button(arg));
saltos.actions.register('window.open', arg => saltos.window.open(arg));
saltos.actions.register('render.set_mode', (arg, id) => {
    saltos.render.set_mode(arg !== undefined ? arg : document.getElementById(id).value);
});
saltos.actions.register('gettext.set', (arg, id) => {
    saltos.gettext.set(arg !== undefined ? arg : document.getElementById(id).value);
    window.location.reload();
});
saltos.actions.register('filter.load', (arg, id, node) => saltos.filter.load(node));
saltos.actions.register('app.form_disabled', arg => saltos.app.form_disabled(saltos.core.eval_bool(arg)));
saltos.actions.register('app.form_readonly', arg => saltos.app.form_readonly(saltos.core.eval_bool(arg)));

/**
 * Field actions
 *
 * These actions use the field that triggers the event, the arg attribute is the id of the
 * target field
 */
saltos.actions.register('copy', (arg, id) => {
    document.getElementById(arg).value = document.getElementById(id).value;
});
saltos.actions.register('copy_search', (arg, id) => {
    document.getElementById(arg).value = document.getElementById(id).value;
    saltos.driver.search();
});
saltos.actions.register('order', (arg, id, order) => {
    const obj = document.getElementById(arg);
    obj.value = order;
    obj.dispatchEvent(new Event('change'));
});
saltos.actions.register('focus', arg => document.getElementById(arg).focus());
saltos.actions.register('uncheck', arg => document.getElementById(arg).saltos.set_value(false));
saltos.actions.register('disable', arg => document.getElementById(arg).saltos.set_disabled(true));

/**
 * Widget update action
 *
 * This action reloads the widget when the update event of its app is sent, the arg is the
 * source of the widget (app/<app>/widget/<id>), the id of the widget is used as id of the
 * listener to allow several widgets of the same app
 */
saltos.actions.register('widget_update', arg => {
    const [, app, , id] = arg.split('/');
    saltos.window.set_listener(`saltos.${app}.update`, event => {
        saltos.form.__widget_helper({
            id: id,
            source: arg,
        });
        saltos.favicon.run();
    }, arg);
});
