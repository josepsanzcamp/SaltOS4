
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
 * Form helper module
 *
 * This module provides the needed tools to implement the form feature
 */

/**
 * Form constructor helper object
 *
 * This object allow to the constructor to use a rational structure for a quick access of each
 * helper
 */
saltos.form = {};

/**
 * Data helper object
 *
 * This object allow to the app to store the data of the fields map
 */
saltos.form.__form = {
    fields: [],
    loading: 0,
    timer: null,
};

/**
 * Form data helper
 *
 * This function sets the values of the request to the objects placed in the document, too as bonus
 * extra, it tries to search the field spec in the array to update the value of the field spec to
 * allow that the get_data can differ between the original data and the modified data.
 */
saltos.form.data = (data, sync = true) => {
    // Check that data is found
    if (data === null) {
        return;
    }
    // Check for the correctness of the data
    if (Array.isArray(data)) {
        throw new Error(`Data is an array instead of an object of key and val pairs`);
    }
    // Continue with the normal behaviour
    for (const key in data) {
        let val = data[key];
        if (val === null) {
            val = '';
        }
        // This updates the object
        const obj = document.getElementById(key);
        if (!obj) {
            continue;
        }
        // Check to prevent objects in value
        if (typeof val !== 'object') {
            obj.value = val;
        }
        // Special case for iframes
        if (obj.hasAttribute('src')) {
            obj.src = val;
        }
        if (obj.hasAttribute('srcdoc')) {
            obj.srcdoc = val;
        }
        // Special case for widgets with set
        if ('saltos' in obj && typeof obj.saltos.set_value === 'function') {
            obj.saltos.set_value(val);
        }
        if (!sync) {
            continue;
        }
        // This updates the original value of the data input fields
        if ('saltos' in obj && obj.saltos.is_input) {
            if (typeof val !== 'object') {
                obj.saltos.old_value = val;
            } else if (Array.isArray(val)) {
                obj.saltos.old_value = val;
            } else if ('data' in val) {
                obj.saltos.old_value = val.data;
            }
        }
        // This updates the field spec searching in all backups
        for (const i in saltos.backup.__forms) {
            saltos.backup.__forms[i].fields.forEach(item => {
                if (item.id === key) {
                    if ('value' in item && typeof val !== 'object') {
                        item.value = val;
                    }
                    if ('data' in item && typeof val === 'object') {
                        if (Array.isArray(val)) {
                            item.data = val;
                        } else if ('data' in val) {
                            item.data = val.data;
                        }
                    }
                }
            });
        }
    }
};

/**
 * Form layout helper
 *
 * This function process the layout command, its able to process nodes as container, row, col and div
 * and all form_field defined in the render.
 *
 * Each objects as container, rows and cols, have two modes of works:
 *
 * 1) normal mode => requires that the user specify all layout, container, row, col and fields.
 *
 * 2) auto mode => only requires set auto='true' to the container, row or col, and with this, all childrens
 * of the node are created inside the correct element, if the auto appear in the container then a container,
 * a row and one col for each field are created, if the auto appear in the row then a row with one col for
 * each field are created, if the auto appear in the col then one col for each field are created, this mode
 * allow to optimize and speedup the creation of each screen by allow to reduce the amount of xml needed
 * to define each screen but allowing to be a lot of specific and define from all to zero auto features.
 *
 * Notes:
 *
 * This function add the fields to the saltos.form.__form.fields, this allow to the saltos.app.get_data
 * can retrieve the desired information of the fields.
 */
saltos.form.layout = (layout, return_as_array) => {
    if (!return_as_array) {
        saltos.form.__form.fields = [];
    }
    // The append element contains the category of the contents, the render decides where
    // the contents are shown using the zone of the category
    let append = '';
    if (saltos.core.is_attr_value(layout) && 'append' in layout['#attr']) {
        append = layout['#attr'].append;
        layout = layout.value;
        if (!saltos.render.zone(append)) {
            throw new Error(`Layout append ${append} not found`);
        }
    }
    // Continue
    let arr = [];
    for (let key in layout) {
        let val = layout[key];
        key = saltos.core.fix_key(key);
        let attr = {};
        let value = val;
        if (saltos.core.is_attr_value(val)) {
            attr = val['#attr'];
            value = val.value;
        }
        if (
            ['container', 'col', 'row'].includes(key) &&
            'auto' in attr && saltos.core.eval_bool(attr.auto)
        ) {
            val = saltos.form.__layout_auto_helper[key](val);
            arr.push(...saltos.form.layout(val, true));
        } else if (['container', 'col', 'row', 'div'].includes(key)) {
            const obj = saltos.gettext.render.field(key, attr);
            obj.append(...saltos.form.layout(value, true));
            arr.push(obj);
        } else if (key === 'widget') {
            const obj = saltos.form.__widget_helper(attr);
            arr.push(obj);
        } else {
            if (typeof value === 'object') {
                // The repeated nodes (as actions#1 when the first actions is removed by its
                // ifeval) are named without suffix before resolving their actions
                for (const key2 in value) {
                    const key3 = saltos.core.fix_key(key2);
                    if (!(key3 in attr)) {
                        attr[key3] = value[key2];
                    }
                }
            } else if (!('value' in attr)) {
                attr.value = value;
            }
            saltos.core.check_params(attr, ['id']);
            if (attr.id === '') {
                attr.id = saltos.core.uniqid();
            }
            saltos.actions.resolve(attr);
            saltos.form.__form.fields.push(attr);
            const obj = saltos.gettext.render.field(key, attr);
            arr.push(obj);
        }
    }
    // Some extra features to allow that returns only the array
    if (return_as_array) {
        return arr;
    }
    // Defaut feature that add the div to the body's document
    let obj = null;
    if (append !== '') {
        // Do a backup of the fields using the append key
        saltos.backup.save(append);
        obj = saltos.render.zone(append);
        saltos.core.destroy(obj);
        obj.replaceChildren(...arr);
    } else {
        obj = document.body;
        obj.append(...arr);
    }
    obj.querySelectorAll('[autofocus]').forEach(item => {
        item.focus();
    });
};

/**
 * Form layout auto helper object
 *
 * This object stores the functions used as layout_auto_helper for containers, rows and cols
 */
saltos.form.__layout_auto_helper = {};

/**
 * Form layout auto helper for containers
 *
 * This functions implements the auto feature used by the layout function, allow to specify the
 * follow arguments:
 *
 * @id       => defines the id used by the container element
 * @type     => defines the type of the container, translated by the render
 * @row_type => defines the type of the row, translated by the render
 * @col_size => defines the default size of the cols, translated by the render
 * @col_type => defines the default type of the cols, translated by the render
 */
saltos.form.__layout_auto_helper.container = layout => {
    const attr = layout['#attr'];
    saltos.core.check_params(attr, ['id', 'type', 'row_type']);
    // Store and delete to prevent the id propagation to the next childrens
    const id = layout['#attr'].id;
    delete layout['#attr'].id;
    // Store and replace to use the row_type as the type of the row
    const type = layout['#attr'].type;
    layout['#attr'].type = layout['#attr'].row_type;
    delete layout['#attr'].row_type;
    const temp = saltos.form.__layout_auto_helper.row(layout);
    // This is the new layout object created with one container and the row inside
    layout = {
        container: {
            value: {},
            '#attr': {
                id: id,
                type: type,
            }
        }
    };
    for (const i in temp) {
        layout.container.value[i] = temp[i];
    }
    return layout;
};

/**
 * Form layout auto helper for rows
 *
 * This functions implements the auto feature used by the layout function, allow to specify the
 * follow arguments:
 *
 * @id       => defines the id used by the row element
 * @type     => defines the type of the row, translated by the render
 * @col_size => defines the default size of the cols, translated by the render
 * @col_type => defines the default type of the cols, translated by the render
 */
saltos.form.__layout_auto_helper.row = layout => {
    const attr = layout['#attr'];
    saltos.core.check_params(attr, ['id', 'type', 'col_size', 'col_type']);
    // Store and delete to prevent the id propagation to the next childrens
    const id = layout['#attr'].id;
    delete layout['#attr'].id;
    const temp = saltos.form.__layout_auto_helper.col(layout);
    // This is the new layout object created with one row and the cols inside
    layout = {
        row: {
            value: {},
            '#attr': {
                id: id,
                type: attr.type,
            }
        }
    };
    for (const i in temp) {
        layout.row.value[i] = temp[i];
    }
    return layout;
};

/**
 * Form layout auto helper for cols
 *
 * This functions implements the auto feature used by the layout function, allow to specify the
 * follow arguments:
 *
 * @col_size => defines the size of the col, translated by the render
 * @col_type => defines the type of the col, translated by the render
 *
 * Each field can define its own col_size or col_type, in this case, the field does not use
 * the col_size and the col_type of the row, to prevent mixing sizes and types that imply
 * a size, for example, a newline type with the size of the row.
 *
 * Notes:
 *
 * This function not allow to specify the id because in this functions, each object of the
 * layout is embedded inside of a col object and is not suitable to put an id attribute
 * to each col without repetitions.
 */
saltos.form.__layout_auto_helper.col = layout => {
    const attr = layout['#attr'];
    const value = layout.value;
    saltos.core.check_params(attr, ['col_size', 'col_type']);
    // This trick convert all entries of the object in an array with the keys and values
    const temp = [];
    for (const key in value) {
        temp.push([key, value[key]]);
    }
    // This is the new layout object created with one cols by each original field
    layout = {};
    let numcol = 0;
    while (temp.length) {
        const item = temp.shift();
        let col_size = attr.col_size;
        let col_type = attr.col_type;
        if (saltos.core.is_attr_value(item[1])) {
            const temp = item[1]['#attr'];
            if ('col_size' in temp || 'col_type' in temp) {
                col_size = 'col_size' in temp ? temp.col_size : '';
                col_type = 'col_type' in temp ? temp.col_type : '';
            }
        }
        // This trick allow to hide the hidden fields
        if (saltos.core.fix_key(item[0]) === 'hidden') {
            col_size = 'fill';
            col_type = 'none';
        }
        layout['col#' + numcol] = {
            value: {},
            '#attr': {
                size: col_size,
                type: col_type,
            }
        };
        layout['col#' + numcol].value[item[0]] = item[1];
        numcol++;
    }
    return layout;
};

/**
 * Widget helper
 *
 * This function is intended to provide an asynchronous sources for a widget fields, using the source
 * attribute, you can program an asynchronous ajax request to retrieve the data used to create the field.
 *
 * This function is used by the widget nodes of the layout, the call of this function is private and
 * is intended to be used as a helper from the layout builder opening another way to pass arguments.
 *
 * @id     => the id used to set the reference for to the object
 * @source => data source used to load asynchronously the contents of the table (header, data,
 *            footer and divider)
 * @height => the height used as style.height parameter
 * @label  => this parameter is used as text for the label
 *
 * Notes:
 *
 * At the end of the object replacement, the load event is triggered to the old object to notify
 * that the update was finished.
 */
saltos.form.__widget_helper = field => {
    saltos.core.check_params(field, ['id', 'source', 'height', 'label']);
    // Check for asynchronous load using the source param
    saltos.app.ajax({
        url: field.source,
        success: async response => {
            for (let key in response) {
                const val = response[key];
                key = saltos.core.fix_key(key);
                if (typeof saltos.form[key] !== 'function') {
                    throw new Error(`Response type ${key} not found`);
                }
                if (key === 'layout') {
                    const obj = document.getElementById(field.id);
                    saltos.core.destroy(obj);
                    obj.replaceWith(...saltos.form.layout(val, true));
                } else {
                    if (saltos.form[key].constructor.name === 'AsyncFunction') {
                        await saltos.form[key](val);
                    } else {
                        saltos.form[key](val);
                    }
                }
            }
        },
    });
    // Create the placeholder object with label
    const obj = saltos.gettext.render.field('placeholder', {
        id: field.id,
        height: field.height,
        label: field.label,
    });
    return obj;
};

/**
 * Style helper array
 *
 * This array allow to the require feature to control the loaded libraries
 */
saltos.form.__style = {};

/**
 * Form style helper
 *
 * This function allow to specify styles, you can use the inline of file key to specify
 * what kind of usage do you want to do.
 *
 * @data => the object that contains the styles requirements (can be file or inline)
 */
saltos.form.style = async data => {
    for (let key in data) {
        const val = data[key];
        key = saltos.core.fix_key(key);
        if (key === 'inline') {
            const style = document.createElement('style');
            style.textContent = val;
            document.head.append(style);
        }
        if (key === 'file') {
            if (val in saltos.form.__style) {
                continue;
            }
            saltos.form.__style[val] = 'loading';
            try {
                const response = await fetch(val, {
                    credentials: 'omit',
                    referrerPolicy: 'no-referrer',
                    mode: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error(`${response.status} ${response.statusText} loading ${val}`);
                }
                const data = await response.text();
                const style = document.createElement('style');
                style.textContent = data;
                document.head.append(style);
            } catch (error) {
                throw new Error(`${error.name} ${error.message} loading ${val}`);
            }
            saltos.form.__style[val] = 'load';
        }
    }
};

/**
 * Javascript helper array
 *
 * This array allow to the require feature to control the loaded libraries
 */
saltos.form.__javascript = {};

/**
 * Form javascript helper
 *
 * This function allow to load the javascript files using the file key, and to execute the
 * registered actions using the action key with the arg attribute as argument.
 *
 * @data => the object that contains the javascript requirements (can be file or action)
 */
saltos.form.javascript = async data => {
    for (let key in data) {
        const val = data[key];
        key = saltos.core.fix_key(key);
        if (!['action', 'file'].includes(key)) {
            throw new Error(`Javascript ${key} not found`);
        }
        if (key === 'action') {
            if (saltos.core.is_attr_value(val)) {
                saltos.actions.run(val.value, val['#attr'].arg);
            } else {
                saltos.actions.run(val);
            }
        }
        if (key === 'file') {
            if (val in saltos.form.__javascript) {
                continue;
            }
            saltos.form.__javascript[val] = 'loading';
            try {
                const response = await fetch(val, {
                    credentials: 'omit',
                    referrerPolicy: 'no-referrer',
                    mode: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error(`${response.status} ${response.statusText} loading ${val}`);
                }
                const data = await response.text();
                const script = document.createElement('script');
                script.textContent = data;
                document.head.append(script);
            } catch (error) {
                throw new Error(`${error.name} ${error.message} loading ${val}`);
            }
            saltos.form.__javascript[val] = 'load';
        }
    }
};

/**
 * Form title helper
 *
 * This function sets the document title, too it checks the existence of the About
 * header received in the ajax calls and stored in the saltos object to be used in the
 * last part of the title.
 *
 * @title => The title that you want to set in the page
 */
saltos.form.title = title => {
    if (saltos.core.is_attr_value(title)) {
        const attr = title['#attr'];
        if ('append' in attr) {
            // The title of the category, the render decides where it is shown
            const find = () => saltos.render.zone_title(attr.append);
            const obj = find();
            // The title can contain names of files or emails, so it is written as text
            if (obj) {
                obj.textContent = T(title.value);
                return;
            }
            // Wait for the target, if it never appears the title is discarded
            saltos.core.wait_for(find, 10000).then(ready => {
                if (ready) {
                    find().textContent = T(title.value);
                }
            });
            return;
        }
        throw new Error(`Unknown attr`);
    }

    // The title in the navbar
    saltos.render.navbar_title(T(title));

    // Continue with default behaviour
    if ('about' in saltos.core) {
        document.title = T(title) + ' - ' + saltos.core.about;
        return;
    }
    document.title = T(title);
};

/**
 * Form screen helper
 *
 * This function adds and removes the spinner to emulate the loading effect screen, too is able
 * to clear the screen by removing all contents of the body
 *
 * @action => use loading, unloading or clear to execute the desired action
 */
saltos.form.screen = action => {
    switch (action) {
        case 'loading': {
            clearTimeout(saltos.form.__form.timer);
            saltos.form.__form.loading++;
            saltos.render.loading('show');
            return true;
        }
        case 'unloading': {
            clearTimeout(saltos.form.__form.timer);
            saltos.form.__form.loading--;
            if (saltos.form.__form.loading < 0) {
                saltos.form.__form.loading = 0;
            }
            if (saltos.form.__form.loading > 0) {
                return false;
            }
            // This setTimeout allow to prevent the blinking effect caused by
            // consecutives loadings and unloadings by adding a delay in the
            // real unloading code
            saltos.form.__form.timer = setTimeout(() => {
                saltos.render.loading('hide');
            }, 300);
            return true;
        }
        case 'isloading': {
            return saltos.render.loading('isshown');
        }
        case 'clear':
            return saltos.render.screen_clear();
    }
    // The screens are built by the render using the action as preset
    return saltos.render.screen(action);
};

/**
 * Form navbar helper
 *
 * This function create a navbar with their menus on the top of the page, more
 * info about this feature in the render documentation
 *
 * @navbar
 */
saltos.form.navbar = navbar => {
    navbar['#attr'] = saltos.app.__get_data_parser_helper(navbar['#attr']);
    navbar = saltos.core.join_attr_value(navbar);
    if (document.getElementById(navbar.id)) {
        return;
    }
    if (typeof navbar.brand === 'object') {
        saltos.actions.resolve(navbar.brand);
    }
    if ('items' in navbar) {
        for (const key in navbar.items) {
            let val = navbar.items[key];
            if (saltos.core.fix_key(key) === 'menu') {
                let type = '';
                const menu = [];
                if (saltos.core.is_attr_value(val)) {
                    if ('type' in val['#attr']) {
                        type = val['#attr'].type;
                    }
                    val = val.value;
                }
                for (const key2 in val) {
                    const val2 = val[key2];
                    // Trick to allow to put attr in the value node intended to use the eval=true
                    { // This curly brackets allow to limit the scope of the temp const
                        const temp = ['label', 'id', 'icon', 'disabled',
                                      'active', 'onclick', 'menu_align'];
                        for (const i in temp) {
                            const j = temp[i];
                            if (typeof val2.value === 'object' &&
                                j in val2.value && !(j in val2['#attr'])) {
                                val2['#attr'][j] = val2.value[j];
                                delete val2.value[j];
                            }
                        }
                    } // Here the temp const disapear!!!
                    // Continue
                    saltos.actions.resolve(val2['#attr']);
                    if (typeof val2.value !== 'object' || !('menu' in val2.value)) {
                        menu.push(val2['#attr']);
                    } else {
                        const menu2 = [];
                        for (const key3 in val2.value.menu) {
                            const val3 = val2.value.menu[key3];
                            // Trick to allow to put attr in the value node intended to use the eval=true
                            const temp = ['label', 'id', 'icon', 'disabled', 'active', 'onclick', 'divider'];
                            for (const i in temp) {
                                const j = temp[i];
                                if (typeof val3.value === 'object' &&
                                    j in val3.value && !(j in val3['#attr'])) {
                                    val3['#attr'][j] = val3.value[j];
                                    delete val3.value[j];
                                }
                            }
                            // Continue
                            saltos.actions.resolve(val3['#attr']);
                            menu2.push(val3['#attr']);
                        }
                        menu.push({
                            ...val2['#attr'],
                            menu: menu2,
                        });
                    }
                }
                navbar.items[key] = saltos.gettext.render.menu({
                    type: type,
                    menu: menu,
                });
            } else if (saltos.core.fix_key(key) === 'form') {
                if (saltos.core.is_attr_value(val)) {
                    val = val.value;
                }
                const obj = saltos.core.html(`<form onsubmit='return false'></form>`);
                for (const key2 in val) {
                    const val2 = val[key2];
                    obj.append(saltos.gettext.render.field(saltos.core.fix_key(key2), val2['#attr']));
                }
                navbar.items[key] = obj;
            }
        }
    }
    const obj = saltos.render.navbar(navbar);
    if ('append' in navbar) {
        const obj2 = saltos.render.zone(navbar.append);
        if (!obj2) {
            throw new Error(`Navbar append ${navbar.append} not found`);
        }
        saltos.core.destroy(obj2);
        obj2.replaceChildren(obj);
    } else {
        document.body.append(obj);
    }
};

/**
 * Load gettext helper
 *
 * This function load the gettext data from the api to the cli sapi
 */
saltos.form.gettext = array => {
    saltos.gettext.cache = array;
};

/**
 * Form cache helper
 *
 * This function allow to use the cache feature
 *
 * @val => the requested cache
 *
 * Notes:
 *
 * This feature works in conjunction with the prefetch_cache function that
 * solves all caches before the real process_response, in order to explain
 * how it works, the main idea is to call to send_request, the response is
 * processed by prefetch_cache and when all caches are solved, then the
 * process_response is called.
 */
saltos.form.cache = async val => {
    if (!(val in saltos.app.__cache)) {
        throw new Error(`Cache ${val} not found`);
    }
    await saltos.core.wait_for(() => saltos.app.__cache[val] !== 'loading', 60000);
    if (!(val in saltos.app.__cache) || saltos.app.__cache[val] === 'loading') {
        throw new Error(`Error loading cache ${val}`);
    }
    const response = saltos.core.copy_object(saltos.app.__cache[val]);
    await saltos.app.process_response(response);
};
