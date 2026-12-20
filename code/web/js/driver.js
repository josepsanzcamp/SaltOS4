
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
 * Driver module
 *
 * Intended to be used as an abstraction layer to allow multiple screens configurations
 */

/**
 * Driver object
 *
 * This object stores the functions used by the layouts widgets and must work with all screens
 */
saltos.driver = {};

/**
 * Driver init
 *
 * This function initialize the driver screen, detects and replaces the styles, compute
 * the paddings checking the contents of the top and bottom layouts, initialize the filter
 * and the autosave features, and executes the specific init function.
 *
 * @arg => the desired action to do
 */
saltos.driver.init = async arg => {
    // Update the screen after loading contents
    saltos.render.screen_update(saltos.hash.decode.public(saltos.hash.get()).app);
    // To check the list preferences
    if (arg === 'list') {
        await saltos.filter.init();
        saltos.filter.select();
        // The params of the hash have priority over the last filter
        const params = saltos.hash.get(true).params;
        delete params.panel;
        if (Object.keys(params).length) {
            saltos.filter.update('last', params);
        }
        saltos.filter.load('last');
    }
    // To check the autosave feature
    let restored = 0;
    if (['create', 'edit'].includes(arg)) {
        restored = saltos.autosave.restore('detail');
        saltos.autosave.init('detail');
    }
    // Specific init of the screen
    saltos.driver.__init(arg);
    // The warning is shown after the init because the init can close the dialogs
    if (restored) {
        saltos.app.modal('Attention', 'Data restored from the previous session', {color: 'danger'});
    }
    // To restore the panel stored in the params
    saltos.common.__panel_restore(saltos.hash.get(true).params.panel);
};

/**
 * Driver open
 *
 * This function launch the specific open action for the screen type
 *
 * @arg => this argument is bypassed to the destination
 */
saltos.driver.open = arg => {
    saltos.driver.__open(arg);
};

/**
 * Driver close
 *
 * This function close the current app using the history back if it is available,
 * otherwise use the specific close action for the screen type
 *
 * @arg => this argument forces to execute the specific driver close
 */
saltos.driver.close = arg => {
    if (arg !== undefined && saltos.core.eval_bool(arg)) {
        saltos.driver.__close(arg);
        return;
    }
    // Disable all autoclose
    saltos.driver.__disable_all_autoclose();
    // Continue
    const url1 = window.location.href;
    window.history.back();
    setTimeout(() => {
        const url2 = window.location.href;
        if (url1 === url2) {
            saltos.driver.__close(arg);
        }
    }, 100);
};

/**
 * Disable all autoclose attributes
 *
 * This function removes the autoclose attribute from all elements
 * that currently have it.
 */
saltos.driver.__disable_all_autoclose = () => {
    document.querySelectorAll('[autoclose]').forEach(item => {
        item.removeAttribute('autoclose');
    });
};

/**
 * Driver cancel
 *
 * This function works in conjuntion with the autosave module, and checks if the
 * current screen contains new data, in this case ask to the user if they want
 * continue.
 *
 * This function checks that modal is close, otherwise an old confirm is used
 * to ask to the user.
 *
 * If the user decides continue to close, then the saltos.driver.close is executed
 * bypassing the arg argument.
 *
 * @arg => this argument is bypassed to the destination
 */
saltos.driver.cancel = arg => {
    saltos.backup.restore('detail');
    const data = saltos.app.get_data();
    if (Object.keys(data).length) {
        if (saltos.render.modal('isopen')) {
            const bool = confirm('Do you want to close this screen???');
            if (bool) {
                saltos.autosave.clear('detail');
                saltos.driver.close(arg);
            }
            return;
        }
        saltos.app.modal('Close this screen???', 'Do you want to close this screen???', {
            buttons: [{
                label: 'Yes',
                color: 'success',
                icon: 'check',
                onclick: () => {
                    saltos.autosave.clear('detail');
                    saltos.driver.close(arg);
                },
            },{
                label: 'No',
                color: 'danger',
                icon: 'close',
                autofocus: true,
                onclick: () => {},
            }],
            color: 'danger',
        });
        return;
    }
    saltos.autosave.clear('detail');
    saltos.driver.close(arg);
};

/**
 * Driver search
 *
 * This function implement the search feature associated to tables and lists
 * using the filters fields
 *
 * @arg => 'params' to replace the hash instead of adding a new entry to the history
 */
saltos.driver.search = arg => {
    // A listener of a previous list can be triggered when the list is not loaded
    const page = document.getElementById('page');
    if (!page) {
        return;
    }
    page.value = '0';
    saltos.backup.restore('toolbar+list');
    const data = saltos.app.get_data(true);
    saltos.filter.update('last', data);
    const fn = arg === 'params' ? saltos.hash.set : saltos.hash.add;
    fn(null, {
        ...saltos.app.get_data(),
        panel: saltos.hash.get(true).params.panel,
    });
    const app = saltos.hash.decode.public(saltos.hash.get()).app;
    // Restore the more button
    const obj = document.getElementById('more');
    if (obj && 'saltos' in obj && typeof obj.saltos.set_disabled === 'function') {
        obj.saltos.set_disabled(false);
    }
    // Continue
    saltos.app.ajax({
        url: saltos.hash.encode.private({
            app,
            action: 'list',
            subaction: 'data',
        }),
        data: data,
        success: response => {
            document.getElementById('list').saltos.set_value(response);
            saltos.render.zone('list').scrollTop = 0;
        },
    });
};

/**
 * Driver reset
 *
 * This function implement the reset feature associated to the filters fields
 *
 * @arg => unused at this scope
 */
saltos.driver.reset = arg => {
    saltos.backup.restore('toolbar+list');
    saltos.driver.__reset_fields();
    saltos.driver.search();
};

/**
 * Driver params
 *
 * This function updates the filters fields using the params of the hash and executes the
 * search, and opens or closes the panel of the panel param, it is used when the history
 * changes the params but not the hash
 *
 * @arg => unused at this scope
 */
saltos.driver.params = arg => {
    const params = saltos.hash.get(true).params;
    // Filter part
    if (document.getElementById('list')) {
        saltos.backup.restore('toolbar+list');
        saltos.driver.__reset_fields();
        const data = {...params};
        delete data.panel;
        saltos.form.data(data, false);
        saltos.driver.search('params');
        saltos.window.send('saltos.filter.load', 'params', 'me');
    }
    // Panel part
    saltos.common.__panel_restore(params.panel);
};

/**
 * Driver reset fields helper
 *
 * This function restores the default values of the fields, it is used by reset and params
 */
saltos.driver.__reset_fields = () => {
    for (const i in saltos.form.__form.fields) {
        const field = saltos.form.__form.fields[i];
        const obj = document.getElementById(field.id);
        if (!obj || !('saltos' in obj) || !obj.saltos.is_input) {
            continue;
        }
        // Check to prevent objects in value
        if (typeof field.value !== 'object') {
            obj.value = field.value;
        }
        obj.saltos.set_value(field.value);
    }
};

/**
 * Driver more
 *
 * This function implement the more feature associated to tables and lists
 * using the filters fields
 *
 * @arg => unused at this scope
 */
saltos.driver.more = arg => {
    document.getElementById('page').value = parseInt(document.getElementById('page').value, 10) + 1;
    saltos.backup.restore('toolbar+list');
    const data = saltos.app.get_data(true);
    const app = saltos.hash.decode.public(saltos.hash.get()).app;
    saltos.app.ajax({
        url: saltos.hash.encode.private({
            app,
            action: 'list',
            subaction: 'data',
        }),
        data: data,
        success: response => {
            if (!response.data.length) {
                saltos.app.toast('Response', 'There is no more data', {color: 'warning'});
                // Disable the more button
                const obj = document.getElementById('more');
                if (obj && 'saltos' in obj && typeof obj.saltos.set_disabled === 'function') {
                    obj.saltos.set_disabled(true);
                }
                // Continue
                return;
            }
            document.getElementById('list').saltos.add_value(response);
        },
    });
};

/**
 * Driver insert
 *
 * This function implement the insert feature associated to the current app fields
 *
 * @arg => unused at this scope
 */
saltos.driver.insert = arg => {
    saltos.backup.restore('detail');
    if (!saltos.app.check_required()) {
        saltos.app.toast('Warning', 'Required fields not found', {color: 'danger'});
        return;
    }
    const data = saltos.app.get_data();
    if (!Object.keys(data).length) {
        saltos.app.toast('Warning', 'No data found', {color: 'danger'});
        return;
    }
    const app = saltos.hash.decode.public(saltos.hash.get()).app;
    saltos.app.ajax({
        url: saltos.hash.encode.private({app, action: 'insert'}),
        data: data,
        proxy: 'network,queue',
        success: response => {
            if (response.status === 'ok') {
                if ('text' in response) {
                    saltos.app.toast('Response', response.text);
                }
                saltos.window.send(`saltos.${app}.update`);
                saltos.autosave.clear('detail');
                saltos.driver.close();
                return;
            }
            if (response.status === 'ko') {
                if ('text' in response) {
                    saltos.app.toast('Response', response.text, {color: 'danger'});
                }
                return;
            }
            saltos.app.show_error(response);
        },
    });
};

/**
 * Driver update
 *
 * This function implement the update feature associated to the current app fields
 *
 * @arg => unused at this scope
 */
saltos.driver.update = arg => {
    saltos.backup.restore('detail');
    if (!saltos.app.check_required()) {
        saltos.app.toast('Warning', 'Required fields not found', {color: 'danger'});
        return;
    }
    const data = saltos.app.get_data();
    if (!Object.keys(data).length) {
        saltos.app.toast('Warning', 'No changes detected', {color: 'danger'});
        return;
    }
    const app = saltos.hash.decode.public(saltos.hash.get()).app;
    const id = saltos.hash.decode.public(saltos.hash.get()).id;
    saltos.app.ajax({
        url: saltos.hash.encode.private({
            app,
            action: 'update',
            id,
        }),
        data: data,
        proxy: 'network,queue',
        success: response => {
            if (response.status === 'ok') {
                if ('text' in response) {
                    saltos.app.toast('Response', response.text);
                }
                saltos.window.send(`saltos.${app}.update`);
                saltos.autosave.clear('detail');
                saltos.driver.close();
                return;
            }
            if (response.status === 'ko') {
                if ('text' in response) {
                    saltos.app.toast('Response', response.text, {color: 'danger'});
                }
                return;
            }
            saltos.app.show_error(response);
        },
    });
};

/**
 * Driver delete
 *
 * This function implement the delete feature associated to the current app register
 *
 * @arg => this field can contain the hash of the deletion
 */
saltos.driver.delete = async arg => {
    if (saltos.render.modal('isopen')) {
        // Disable all autoclose
        saltos.driver.__disable_all_autoclose();
        // Continue
        saltos.render.modal('close');
        // The render ignores the close while the modal is in transition, so it is repeated
        await saltos.core.wait_for(() => !saltos.render.modal('close'), 10000);
    }
    saltos.app.modal('Delete???', 'Do you want to delete this register???', {
        buttons: [{
            label: 'Yes',
            color: 'success',
            icon: 'check',
            autofocus: true,
            onclick: () => {
                let app = saltos.hash.decode.public(saltos.hash.get()).app;
                let id = saltos.hash.decode.public(saltos.hash.get()).id;
                if (typeof arg === 'string') {
                    app = saltos.hash.decode.private(arg).app;
                    id = saltos.hash.decode.private(arg).id;
                }
                saltos.app.ajax({
                    url: saltos.hash.encode.private({
                        app,
                        action: 'delete',
                        id,
                    }),
                    proxy: 'network',
                    success: response => {
                        if (response.status === 'ok') {
                            if ('text' in response) {
                                saltos.app.toast('Response', response.text);
                            }
                            saltos.window.send(`saltos.${app}.update`);
                            // arg has valid data when is called from the list, and in
                            // this case, it is improtant to don't close the current view
                            if (arg === undefined) {
                                saltos.driver.close();
                            }
                            return;
                        }
                        if (response.status === 'ko') {
                            if ('text' in response) {
                                saltos.app.toast('Response', response.text, {color: 'danger'});
                            }
                            return;
                        }
                        saltos.app.show_error(response);
                    },
                });
            },
        },{
            label: 'No',
            color: 'danger',
            icon: 'close',
            onclick: () => {},
        }],
        color: 'danger',
    });
};

/**
 * Driver search if needed
 *
 * This function launch the saltos.driver.search action if the action is the
 * same before and after the setTimeout, too is launched if action source and
 * the action destination complains with some pair of actions defined in the
 * arg argument.
 *
 * @arg => an array with pairs of actions
 */
saltos.driver.search_if_needed = arg => {
    const action1 = saltos.hash.decode.public(saltos.hash.get()).action;
    setTimeout(() => {
        const action2 = saltos.hash.decode.public(saltos.hash.get()).action;
        //~ console.log(action1 + ' => ' + action2);
        if (action1 === action2) {
            // Old feature
            saltos.driver.search();
            saltos.favicon.run();
            return;
        }
        for (const key in arg) {
            const val = arg[key];
            if (action1 === val[0] && action2 === val[1]) {
                // Old feature
                saltos.driver.search();
                saltos.favicon.run();
                return;
            }
        }
    }, 100);
};

/**
 * Driver category helper
 *
 * This function returns the category of contents of a route, the routes with an action of a
 * register use the detail category, and the routes that view a subaction of the register use
 * the extra category, if the extra category shares the zone of the detail category, then the
 * detail category is returned, the other routes use the list category.
 *
 * @route => the decoded route
 */
saltos.driver.__category = route => {
    if (!['create', 'view', 'edit'].includes(route.action)) {
        return 'list';
    }
    if (route.action === 'view' && route.subaction !== '') {
        if (saltos.render.zone('extra') !== saltos.render.zone('detail')) {
            return 'extra';
        }
    }
    return 'detail';
};

/**
 * Driver init helper
 *
 * This function initialize the screen for the arg requested, the behaviour depends on the
 * capabilities of the screen used by the render: if the detail can be shown at the same time
 * than the list, the zones of the list and of the detail are loaded and closed as needed,
 * otherwise each register uses its own window.
 *
 * @arg => the desired action to do
 */
saltos.driver.__init = arg => {
    const route = saltos.hash.decode.public(saltos.hash.get());
    const inline = saltos.render.zone_inline('detail');
    if (arg === 'list') {
        if (inline && !['create', 'view', 'edit'].includes(route.action)) {
            saltos.render.zone_close('detail');
            saltos.render.zone_close('extra');
        }
        // Program the update event
        saltos.window.set_listener(`saltos.${route.app}.update`, event => {
            if (!inline) {
                saltos.driver.search();
                saltos.favicon.run();
                return;
            }
            saltos.driver.search_if_needed([
                ['create', 'view'],
                ['edit', 'view'],
            ]);
        });
    }
    if (arg === 'view' && !inline) {
        // Program the update event
        saltos.window.set_listener(`saltos.${route.app}.update`, event => {
            saltos.hash.trigger();
            saltos.favicon.run();
        });
    }
    if (['create', 'view', 'edit'].includes(arg) && inline) {
        // Load the list if it is void
        if (saltos.render.zone_empty('list')) {
            saltos.app.send_request(saltos.hash.encode.public({app: route.app}));
        }
        // Load the detail if it is void and the extra uses its own zone
        const separated = saltos.render.zone('extra') !== saltos.render.zone('detail');
        if (separated && saltos.render.zone_empty('detail')) {
            saltos.app.send_request(saltos.hash.encode.public({
                app: route.app,
                action: route.action,
                id: route.id,
            }));
        }
        // Close the extra if the route does not use it
        if (separated && route.subaction === '') {
            saltos.render.zone_close('extra');
        }
        // Show the contents of the route
        saltos.gettext.render.zone_show(saltos.driver.__category(route), {close: 'Close'});
    }
    if (arg === 'view') {
        // This sets the fields as readonly, they can be read and copied but not modified
        saltos.backup.restore('detail');
        saltos.app.form_readonly(true);
    }
    if (['view', 'edit'].includes(arg) && inline) {
        const obj = document.getElementById('list');
        if (obj && obj.saltos && 'set_active' in obj.saltos) {
            obj.saltos.set_active(route.id);
        }
    }
};

/**
 * Driver open helper
 *
 * This function opens the url in the current screen if the category of the url can be shown at
 * the same time than the list, otherwise a new window is opened.
 *
 * @arg => the desired url
 */
saltos.driver.__open = arg => {
    const route = saltos.hash.decode.public(arg);
    const category = route.subaction !== '' ? 'extra' : 'detail';
    if (!saltos.render.zone_inline(category)) {
        saltos.window.open(arg);
        return;
    }
    saltos.autosave.save('detail');
    saltos.autosave.purge('detail');
    saltos.hash.add(arg);
    saltos.app.send_request(arg);
};

/**
 * Driver close helper
 *
 * This function closes the deepest category of contents of the current route, and updates the
 * hash to the previous level, if the category is not shown at the same time than the list, then
 * the window is closed.
 *
 * @arg => unused at this scope
 */
saltos.driver.__close = arg => {
    const route = saltos.hash.decode.public(saltos.hash.get());
    const category = saltos.driver.__category(route);
    if (!saltos.render.zone_inline(category)) {
        saltos.window.close();
        return;
    }
    saltos.render.zone_close(category);
    // Hash part
    if (category === 'extra') {
        saltos.hash.add(saltos.hash.encode.public({
            app: route.app,
            action: route.action,
            id: route.id,
        }));
        return;
    }
    saltos.hash.add(saltos.hash.encode.public({app: route.app}));
};
