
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
 *
 * @tags        => id, PL, value, DS, RO, RQ, AF, AK, datalist, tooltip, label, color, OC
 * @onetag      => id, PL, value, DS, RO, RQ, AF, AK, datalist, tooltip, label, color, OC
 */

/**
 * Tags constructor helper
 *
 * This function creates a text input that allow to manage tags, each tag is paint as a badge
 * and each tag can be deleted, the result is stored in a text using a comma separated values
 *
 * @id          => the id used by the object
 * @value       => comma separated values
 * @datalist    => array with options for the datalist, used as autocomplete for the text input
 * @label       => this parameter is used as text for the label
 * @class       => internal use of the render, allow to add more classes to the default md-field
 * @placeholder => the text used as placeholder parameter
 * @disabled    => this parameter raise the disabled flag
 * @readonly    => this parameter raise the readonly flag
 * @required    => this parameter raise the required flag
 * @autofocus   => this parameter raise the autofocus flag
 * @tooltip     => this parameter raise the title flag
 * @accesskey   => the key used as accesskey parameter
 * @color       => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @separator   => the separator string used to split and join the tags
 * @onchange    => the function executed when onchange event is detected
 * @create      => allow to specify if the widget can create new items
 *
 * Notes:
 *
 * This widget contains a datalist with ajax autoload, this allow to send requests
 * to the desired path to retrieve the contents of the datalist for the autocomplete,
 * this request uses an historical keyword that can be retrieved in the json/term
 *
 * This widget uses the tom-select plugin, more info in their project website:
 * - https://tom-select.js.org/
 */
saltos.material.__field.tags = field => {
    saltos.core.check_params(field, ['separator'], ',');
    saltos.core.check_params(field, ['datalist', 'color', 'rounded']);
    saltos.core.check_params(field, ['create'], true);
    field.create = saltos.core.eval_bool(field.create);
    field.value = saltos.material.__value_helper(field.value, field.separator);
    const obj = saltos.material.__field.text(field);
    field.type = 'tags';
    const element = obj.querySelector('input');
    element.style.display = 'none';
    const fn = saltos.material.__datalist_helper(field.datalist);
    // Add the placeholder
    const placeholder = saltos.material.__field.placeholder({
        color: field.color,
    });
    obj.append(placeholder);
    // Prepare rounded
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    // Fix rounded-pill to the desired rounded
    obj.querySelectorAll('.rounded-pill').forEach(item => {
        item.classList.replace('rounded-pill', rounded);
    });
    // Continue
    saltos.core.require([
        'lib/tomselect/tom-select.min.css',
        'lib/tomselect/tom-select.complete.min.js',
    ], () => {
        placeholder.remove();
        const tags = new TomSelect(element, {
            delimiter: field.separator,
            preload: true,
            create: field.create,
            createOnBlur: true,
            persist: false,
            sortField: [{field: '$order'}, {field: '$score'}],
            closeAfterSelect: true,
            selectOnTab: true,
            openOnFocus: false,
            load: fn,
            score: fn ? fn.score : null,
            plugins: [
                'remove_button',
                'clear_button',
                'caret_position',
                'input_autogrow',
            ],
            onInitialize() {
                //~ this.wrapper.classList.add(rounded);
                this.control.classList.add(rounded);
            },
        });
        element.saltos.tomselect = tags;
        saltos.core.on_destroy(element, () => {
            tags.destroy();
        });
        // Apply the last values received while the instance was not ready
        if ('pending_value' in element.saltos) {
            const value = element.saltos.pending_value;
            delete element.saltos.pending_value;
            element.saltos.set_value(value);
        }
        if ('pending_disabled' in element.saltos) {
            const bool = element.saltos.pending_disabled;
            delete element.saltos.pending_disabled;
            element.saltos.set_disabled(bool);
        }
        if ('pending_readonly' in element.saltos) {
            const bool = element.saltos.pending_readonly;
            delete element.saltos.pending_readonly;
            element.saltos.set_readonly(bool);
        }
    });
    // Program the set_value in the input first
    element.saltos.set_value = value => {
        // Only the last value is stored until the instance is ready
        if (!('tomselect' in element.saltos)) {
            element.saltos.pending_value = value;
            return;
        }
        value = saltos.material.__value_helper(value, field.separator);
        element.value = value;
        element.saltos.tomselect.sync();
    };
    // Program the check_required feature
    element.saltos.check_required = () => ({
        value: element.value,
        color: element.nextElementSibling,
        focus: element.nextElementSibling.querySelector('input'),
    });
    // Program the disabled feature
    element.saltos.set_disabled = bool => {
        // Only the last value is stored until the instance is ready
        if (!('tomselect' in element.saltos)) {
            element.saltos.pending_disabled = bool;
            return;
        }
        if (bool) {
            element.saltos.tomselect.disable();
        } else {
            element.saltos.tomselect.enable();
        }
    };
    // Program the readonly feature, the values can be read and copied but not modified
    element.saltos.set_readonly = bool => {
        // Only the last value is stored until the instance is ready
        if (!('tomselect' in element.saltos)) {
            element.saltos.pending_readonly = bool;
            return;
        }
        element.saltos.tomselect.setReadOnly(bool);
    };
    return obj;
};

/**
 * One tag constructor helper
 *
 * This function creates a select that allow to be used as a text input like a select widget and allow
 * to create new items writing directly inside of the widget.
 *
 * @id          => the id used by the object
 * @value       => the value of this field
 * @datalist    => array with options for the datalist, used as autocomplete for the text input
 * @label       => this parameter is used as text for the label
 * @class       => internal use of the render, allow to add more classes to the default md-field
 * @placeholder => the text used as placeholder parameter
 * @disabled    => this parameter raise the disabled flag
 * @readonly    => this parameter raise the readonly flag
 * @required    => this parameter raise the required flag
 * @autofocus   => this parameter raise the autofocus flag
 * @tooltip     => this parameter raise the title flag
 * @accesskey   => the key used as accesskey parameter
 * @color       => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @onchange    => the function executed when onchange event is detected
 * @create      => allow to specify if the widget can create new items
 *
 * Notes:
 *
 * This widget contains a datalist with ajax autoload, this allow to send requests
 * to the desired path to retrieve the contents of the datalist for the autocomplete,
 * this request uses an historical keyword that can be retrieved in the json/term
 *
 * The get_option function of the element returns the item of the datalist used by the
 * selected option as is, with all its fields, or null if no option is selected
 *
 * This widget uses the tom-select plugin, more info in their project website:
 * - https://tom-select.js.org/
 */
saltos.material.__field.onetag = field => {
    saltos.core.check_params(field, ['datalist', 'color', 'value', 'rounded']);
    saltos.core.check_params(field, ['create'], true);
    field.create = saltos.core.eval_bool(field.create);
    if (field.value !== '')  {
        field.rows = [field.value];
    }
    const obj = saltos.material.__field.select(field);
    field.type = 'onetag';
    const element = obj.querySelector('select');
    // The get_data feature of the select is not used by this widget
    element.saltos.get_data = () => [element.value, element.saltos.old_value.toString()];
    element.style.display = 'none';
    const fn = saltos.material.__datalist_helper(field.datalist);
    // Program the get_option feature
    element.saltos.get_option = () => {
        if (element.value === '' || !fn || !fn.items.has(element.value)) {
            return null;
        }
        return fn.items.get(element.value);
    };
    // Add the placeholder
    const placeholder = saltos.material.__field.placeholder({
        color: field.color,
    });
    obj.append(placeholder);
    // Prepare rounded
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    // Continue
    saltos.core.require([
        'lib/tomselect/tom-select.min.css',
        'lib/tomselect/tom-select.complete.min.js',
    ], () => {
        placeholder.remove();
        const tags = new TomSelect(element, {
            preload: true,
            create: field.create,
            createOnBlur: true,
            persist: false,
            sortField: [{field: '$order'}, {field: '$score'}],
            closeAfterSelect: true,
            selectOnTab: true,
            openOnFocus: false,
            load: fn,
            score: fn ? fn.score : null,
            plugins: [
                'clear_button',
                'input_autogrow',
            ],
            onInitialize() {
                //~ this.wrapper.classList.add(rounded);
                this.control.classList.add(rounded);
            },
        });
        element.saltos.tomselect = tags;
        saltos.core.on_destroy(element, () => {
            tags.destroy();
        });
        // Apply the last values received while the instance was not ready
        if ('pending_value' in element.saltos) {
            const value = element.saltos.pending_value;
            delete element.saltos.pending_value;
            element.saltos.set_value(value);
        }
        if ('pending_disabled' in element.saltos) {
            const bool = element.saltos.pending_disabled;
            delete element.saltos.pending_disabled;
            element.saltos.set_disabled(bool);
        }
        if ('pending_readonly' in element.saltos) {
            const bool = element.saltos.pending_readonly;
            delete element.saltos.pending_readonly;
            element.saltos.set_readonly(bool);
        }
    });
    // Program the set_value in the input first
    element.saltos.set_value = value => {
        // Only the last value is stored until the instance is ready
        if (!('tomselect' in element.saltos)) {
            element.saltos.pending_value = value;
            return;
        }
        element.saltos.tomselect.addOption({
            text: value,
            value: value,
        });
        element.saltos.tomselect.addItem(value);
    };
    // Program the check_required feature
    element.saltos.check_required = () => ({
        value: element.value,
        color: element.nextElementSibling,
        focus: element.nextElementSibling.querySelector('input'),
    });
    // Program the disabled feature
    element.saltos.set_disabled = bool => {
        // Only the last value is stored until the instance is ready
        if (!('tomselect' in element.saltos)) {
            element.saltos.pending_disabled = bool;
            return;
        }
        if (bool) {
            element.saltos.tomselect.disable();
        } else {
            element.saltos.tomselect.enable();
        }
    };
    // Program the readonly feature, the values can be read and copied but not modified
    element.saltos.set_readonly = bool => {
        // Only the last value is stored until the instance is ready
        if (!('tomselect' in element.saltos)) {
            element.saltos.pending_readonly = bool;
            return;
        }
        element.saltos.tomselect.setReadOnly(bool);
    };
    return obj;
};

/**
 * Datalist helper
 *
 * This function is a helper function used by the tags and onetag widgets
 * and is intended to be used as load function by the tomselect library.
 *
 * @datalist => the original datalist that can be an string or an object
 *
 * Notes:
 *
 * When the datalist is an string, the server is who searches, so the returned
 * function contains a score function that only shows the options returned by
 * the server for the current query, instead of filtering them again by the
 * text and showing the options loaded by the previous queries.
 *
 * The returned function also contains the items map, that stores the original items
 * of the datalist by value, as are received, to be used by the get_option feature.
 */
saltos.material.__datalist_helper = datalist => {
    let fn = null;
    const items = new Map();
    if (typeof datalist === 'string' && datalist !== '') {
        const results = {};
        fn = (query, callback) => {
            if (!query) {
                results[query] = new Set();
                callback([]);
                return;
            }
            saltos.core.ajax({
                url: 'api/?/' + datalist,
                data: JSON.stringify({term: query}),
                method: 'post',
                content_type: 'application/json',
                success: response => {
                    if (!saltos.app.check_response(response)) {
                        return;
                    }
                    const array = [];
                    for (const key in response.data) {
                        const val = response.data[key];
                        if (typeof val === 'object') {
                            const temp = {};
                            if ('text' in val) {
                                temp.text = val.text;
                            } else if ('label' in val) {
                                temp.text = val.label;
                            } else if ('value' in val) {
                                temp.text = val.value;
                            }
                            if ('value' in val) {
                                temp.value = val.value;
                            } else if ('label' in val) {
                                temp.value = val.label;
                            } else if ('text' in val) {
                                temp.value = val.text;
                            }
                            array.push(temp);
                            items.set(String(temp.value), val);
                        } else {
                            array.push({
                                text: val,
                                value: val,
                            });
                            items.set(String(val), val);
                        }
                    }
                    results[query] = new Set(array.map(item => String(item.value)));
                    callback(array);
                },
                token: saltos.token.get(),
                user_id: saltos.token.get_user_id(),
                lang: saltos.gettext.get(),
                abortable: true,
            });
        };
        fn.score = query => item => query in results && results[query].has(String(item.value)) ? 1 : 0;
    }
    if (typeof datalist === 'object') {
        fn = (query, callback) => {
            const array = [];
            for (const key in datalist) {
                const val = datalist[key];
                if (typeof val === 'object') {
                    const temp = {};
                    if ('text' in val) {
                        temp.text = val.text;
                    } else if ('label' in val) {
                        temp.text = val.label;
                    } else if ('value' in val) {
                        temp.text = val.value;
                    }
                    if ('value' in val) {
                        temp.value = val.value;
                    } else if ('label' in val) {
                        temp.value = val.label;
                    } else if ('text' in val) {
                        temp.value = val.text;
                    }
                    array.push(temp);
                    items.set(String(temp.value), val);
                } else {
                    array.push({
                        text: val,
                        value: val,
                    });
                    items.set(String(val), val);
                }
            }
            callback(array);
        };
    }
    if (fn) {
        fn.items = items;
    }
    return fn;
};

/**
 * Value helper
 *
 * This function is a helper function used by the tags widget and is intended
 * to be used to convert a string into an array using the separator for split.
 *
 * @value     => the original value that must to be processed
 * @separator => the separator string used in the split
 */
saltos.material.__value_helper = (value, separator) => {
    value = value.toString().split(separator);
    let array = [];
    for (const key in value) {
        const val = value[key].trim();
        if (val.length) {
            array.push(val);
        }
    }
    value = array.join(separator);
    return value;
};
