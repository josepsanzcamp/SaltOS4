
/**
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
 * Material helper module
 *
 * This file contains useful functions related to the Material widgets, allow to create widgets and
 * other plugins such as plots or rich editors
 *
 * @table       => id, type, header, data, footer, value, label, color
 */

/**
 * Table constructor helper
 *
 * Returns a table using the follow params:
 *
 * @id       => the id used to set the reference for to the object
 * @type     => the type of the table, used to get the extra classes of the table
 * @header   => array with the header to use
 * @data     => 2D array with the data used to mount the body table
 * @footer   => array with the footer to use
 * @checkbox => add a checkbox in the first cell of each row, for mono or multi selection
 * @dropdown => a boolean value to force the usage of the dropdown feature, void for auto detection
 * @label    => this parameter is used as text for the label
 * @color    => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @nodata   => text used when no data is found
 * @actions  => each row of the data can contain an array with the actions of each row
 * @onorder  => the callback executed when the user clicks the order buttons of the header, it
 *              receives the new order (field ASC or field DESC)
 *
 * Each action can contain:
 *
 * @app     => the application that must be used to check the permissions
 * @action  => the accion that must to be used to check the permissions
 * @value   => the text used as label in the button of the action
 * @icon    => the icon used in the button of the action
 * @tooltip => the tooltip used in the button of the action
 * @onclick => the onclick function that receives as argument the arg to access the action
 *
 * Notes:
 *
 * This function defines the yellow color used for the hover and active rows.
 *
 * The header field must be an object with the labels, types, aligns, ..., of each field,
 * if the header is ommited, then the data will be painted using the default order of the
 * data without filters, the recomendation is to use header to specify which fields must
 * to be painted, the order, the type and the alignment.
 *
 * The actions will be added using a dropdown menu if more than one action appear in the
 * the row data, the idea of this feature is to prevent that the icons uses lot of space
 * of the row data, and for this reason, it will define the dropdown variable that enables
 * or not the contraction feature
 *
 * The elements of the data cells can contains an object with the widget as key and the field
 * specification used by the saltos.material.field constructor as value, for example
 * {text: {id: 'name', value: 'John'}}, it is useful to convert some fields to inputs
 * instead of simple text, too is able to use the type attribute in the header specification
 * to identify if you want to use a column with some special type as for example, the icons,
 * the types are text (default), icon (the value is the name of the icon), boolean (the value
 * is 1 for true and other values for false, painted as a green check or a red cross), html
 * and link, the color attribute in the header specification contains the name of the data
 * field that contains the background color of the cell, and the nowrap attribute paints the
 * cells of the column without line breaks
 */
saltos.material.__field.table = field => {
    saltos.core.check_params(field, ['type', 'id', 'checkbox', 'dropdown',
                                     'color', 'nodata', 'shadow', 'rounded', 'onorder']);
    saltos.core.check_params(field, ['header', 'data', 'footer', 'actions'], []);
    saltos.core.check_params(field, ['first_action'], true);
    if (field.checkbox !== '') {
        field.checkbox = saltos.core.eval_bool(field.checkbox);
    }
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    const type = saltos.material.__widget_class('table', field.type);
    // This creates a responsive table (a table inside a div with md-table-box class)
    // We are using the same div to put inside the overlodaded styles of the table
    let shadow = 'md-flat';
    if (field.shadow !== '') {
        shadow = field.shadow;
    }
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let obj = saltos.core.html(`
        <div id="${field.id}" class="md-field md-table-box ${rounded} p-0 ${shadow}">
            <table class="md-table md-table-hover ${type} mb-0">
            </table>
        </div>
    `);
    obj.saltos = {};
    obj.querySelector('table').append(saltos.core.html('table', `
        <thead>
            <tr>
            </tr>
        </thead>
    `));
    if (Object.keys(field.header).length) {
        if (field.checkbox) {
            obj.querySelector('thead tr').append(saltos.core.html(
                'tr',
                `<th class="md-th" style="width: 1%"><input type="checkbox" /></th>`
            ));
            obj.querySelector('thead input[type=checkbox]').addEventListener('change', event => {
                const item = event.target;
                obj.querySelectorAll('tbody input[type=checkbox]').forEach(item2 => {
                    if (item2.checked !== item.checked) {
                        item2.click();
                    }
                });
            });
            obj.querySelector('thead input[type=checkbox]').addEventListener('click', event => {
                event.stopPropagation();
            });
            obj.querySelector('thead input[type=checkbox]').parentElement.addEventListener('click', event => {
                event.target.querySelector('input[type=checkbox]').click();
                event.stopPropagation();
            });
        }
        for (const key in field.header) {
            field.header[key] = saltos.core.join_attr_value(field.header[key]);
            const val = field.header[key];
            let th;
            if (typeof val === 'object' && val !== null) {
                th = saltos.core.html('tr', `<th class="md-th"></th>`);
                th.append(val.label);
                if ('align' in val) {
                    th.classList.add('text-' + val.align);
                }
                if ('nowrap' in val && saltos.core.eval_bool(val.nowrap)) {
                    th.classList.add('text-nowrap');
                }
                if ('order' in val && saltos.core.eval_bool(val.order)) {
                    th.classList.add('text-nowrap');
                    const active_asc = field.order === `${key} ASC` ? 'aria-pressed="true"' : '';
                    const active_desc = field.order === `${key} DESC` ? 'aria-pressed="true"' : '';
                    th.append(saltos.core.html(`
                        <span class="md-sort">
                            <button class="md-sort-btn" ${active_asc} aria-label="Ascending">
                                ${saltos.material.__symbol_html('arrow_drop_up')}</button>
                            <button class="md-sort-btn" ${active_desc} aria-label="Descending">
                                ${saltos.material.__symbol_html('arrow_drop_down')}</button>
                        </span>`));
                    const buttons = th.querySelectorAll('button');
                    buttons[0].addEventListener('click', () => {
                        if (typeof field.onorder === 'function') {
                            field.onorder(`${key} ASC`);
                        }
                    });
                    buttons[1].addEventListener('click', () => {
                        if (typeof field.onorder === 'function') {
                            field.onorder(`${key} DESC`);
                        }
                    });
                }
                if ('width' in val) {
                    th.style.width = val.width;
                }
            } else {
                th = saltos.core.html('tr', `<th class="md-th"></th>`);
                th.append(val);
            }
            obj.querySelector('thead tr').append(th);
        }
        if (Object.keys(field.actions).length) {
            const th = saltos.core.html('tr', `<th class="md-th" style="width: 1%"></th>`);
            obj.querySelector('thead tr').append(th);
        }
    } else {
        obj.querySelector('thead tr').append(saltos.core.html(
            'tr',
            `<th class="md-th text-center" colspan="100">&nbsp;</th>`
        ));
    }
    obj.querySelector('table').append(saltos.core.html('table', `
        <tbody>
        </tbody>
    `));
    if (field.data.length) {
        // This function close all dropdowns
        const dropdown_close = () => {
            obj.querySelectorAll('.md-popover:popover-open').forEach(item => {
                item.hidePopover();
            });
        };
        for (const key in field.data) {
            const val = field.data[key];
            const row = document.createElement('tr');
            row.className = 'align-middle';
            const id2 = `${field.id}_${val.id}`.replaceAll('/', '_');
            row.setAttribute('id', id2);
            if (field.checkbox) {
                const td = saltos.core.html('tr', `<td><input type="checkbox" /></td>`);
                const checkbox = td.querySelector('input');
                checkbox.setAttribute('value', val.id);
                row.append(td);
                checkbox.addEventListener('change', event => {
                    if (event.target.checked) {
                        row.setAttribute('aria-selected', 'true');
                    } else {
                        row.removeAttribute('aria-selected');
                    }
                    dropdown_close();
                });
                checkbox.addEventListener('click', event => {
                    // Here program the multiple selection feature using the ctrlKey
                    if (!event.altKey && !event.ctrlKey && !event.shiftKey) {
                        // First state, sets the id1
                        saltos.material.__checkbox_id1 = event.target.value;
                        saltos.material.__checkbox_id2 = null;
                    } else {
                        // Second state, sets the id2
                        saltos.material.__checkbox_id2 = event.target.value;
                    }
                    if (saltos.material.__checkbox_id1 && saltos.material.__checkbox_id2) {
                        const obj = event.target.parentElement.parentElement.parentElement;
                        const nodes = obj.querySelectorAll('input[type=checkbox][value]');
                        const ids = [saltos.material.__checkbox_id1, saltos.material.__checkbox_id2];
                        // Check that the two ids are presents
                        let count = 0;
                        nodes.forEach(item => {
                            if (ids.includes(item.value)) {
                                count++;
                            }
                        });
                        // If the two ids are present, then apply
                        if (count === 2) {
                            let found = false;
                            nodes.forEach(item => {
                                if (ids.includes(item.value)) {
                                    found = !found;
                                }
                                if (found) {
                                    if (!item.checked) {
                                        item.click();
                                    }
                                }
                            });
                        }
                        // Reset the ids to restart the state machine
                        saltos.material.__checkbox_id1 = null;
                        saltos.material.__checkbox_id2 = null;
                    }
                    event.stopPropagation();
                });
                row.addEventListener('click', event => {
                    const obj = event.target.parentElement.querySelector('input[type=checkbox]');
                    if (obj) {
                        // ctrlKey propagation is important to allow the multiple selection feature
                        obj.dispatchEvent(new MouseEvent('click', {
                            altKey: event.altKey,
                            ctrlKey: event.ctrlKey,
                            shiftKey: event.shiftKey,
                        }));
                    }
                    event.stopPropagation();
                });
            }
            // This is to allow to use tables with data and without header
            let iterator = field.header;
            if (!Object.keys(iterator).length) {
                iterator = val;
            }
            for (const key2 in iterator) {
                let val2 = val[key2];
                const td = document.createElement('td');
                if (typeof val2 === 'object' && val2 !== null) {
                    const widget = Object.keys(val2)[0];
                    if (Object.keys(val2).length === 1) {
                        const temp = saltos.material.field(widget, val2[widget]);
                        td.append(temp);
                    } else {
                        const temp = `object without widget`;
                        td.append(temp);
                    }
                } else {
                    if (val2 !== null) {
                        val2 = saltos.core.toString(val2);
                    }
                    let type = 'text';
                    if (typeof iterator[key2] === 'object' && 'type' in iterator[key2]) {
                        type = iterator[key2].type;
                    }
                    switch (type) {
                        case 'icon':
                            if (val2) {
                                const temp = saltos.material.icon(val2);
                                td.append(temp);
                            }
                            break;
                        case 'boolean':
                            if (val2 === '1') {
                                const icon = saltos.material.__symbol_html('check');
                                td.append(saltos.core.html(
                                    `<span class="md-bool md-bool-true">${icon}</span>`));
                            } else {
                                const icon = saltos.material.__symbol_html('close');
                                td.append(saltos.core.html(
                                    `<span class="md-bool md-bool-false">${icon}</span>`));
                            }
                            break;
                        case 'html':
                            if (val2) {
                                const temp = saltos.core.html(val2);
                                td.append(temp);
                            }
                            break;
                        case 'link':
                            if (val2) {
                                td.append(saltos.material.__table_link(val2));
                            }
                            break;
                        case 'text':
                            if (val2) {
                                td.append(val2);
                            }
                            break;
                        default:
                            const temp = `unknown type ${type}`;
                            td.append(temp);
                            break;
                    }
                }
                if (typeof iterator[key2] === 'object' && 'align' in iterator[key2]) {
                    td.classList.add('text-' + iterator[key2].align);
                }
                if (typeof iterator[key2] === 'object' && 'nowrap' in iterator[key2]) {
                    if (saltos.core.eval_bool(iterator[key2].nowrap)) {
                        td.classList.add('text-nowrap');
                    }
                }
                if (typeof iterator[key2] === 'object' && 'color' in iterator[key2]) {
                    if (iterator[key2].color in val) {
                        if (val[iterator[key2].color] !== '') {
                            const color = saltos.material.__check_color(val[iterator[key2].color]);
                            td.classList.add(`bg-${color}-container`, `text-on-${color}-container`);
                        }
                    }
                }
                row.append(td);
            }
            if (Object.keys(field.actions).length) {
                const td = saltos.core.html('tr', `<td class="p-0 text-nowrap"></td>`);
                let dropdown = Object.keys(field.actions).length > 1;
                if (field.dropdown !== '') {
                    dropdown = saltos.core.eval_bool(field.dropdown);
                }
                if (dropdown) {
                    td.append(saltos.core.html(`
                        <div>
                            <button class="md-row-menu" type="button" aria-label="Actions"
                                aria-expanded="false">
                                ${saltos.material.__symbol_html('more_vert')}
                            </button>
                            <ul class="md-menu">
                            </ul>
                        </div>
                    `));
                    saltos.material.__menu_popover(
                        td.querySelector('.md-row-menu'), td.querySelector('ul'), true);
                }
                let first_action = saltos.core.eval_bool(field.first_action);
                if (!('actions' in val)) {
                    val.actions = {};
                }
                for (const key2 in field.actions) {
                    const val2 = {
                        ...saltos.core.join_attr_value(field.actions[key2]),
                        ...val.actions[key2],
                    };
                    if (!('arg' in val2) || val2.arg === '') {
                        val2.disabled = true;
                    } else {
                        if (typeof val2.onclick !== 'function') {
                            throw new Error('Table onclick not found');
                        }
                        const fn = val2.onclick;
                        const arg = val2.arg;
                        val2.onclick = () => fn(arg);
                    }
                    if (first_action) {
                        if (typeof val2.onclick === 'function') {
                            const fn = val2.onclick;
                            row.addEventListener('dblclick', event => {
                                fn();
                                if (window.getSelection) {
                                    window.getSelection().removeAllRanges();
                                }
                            });
                        }
                        first_action = false;
                    }
                    if ('color' in val2) {
                        val2.class = `text-${saltos.material.__check_color(val2.color)}`;
                    }
                    val2.color = 'none';
                    val2.rounded = 'rounded-0';
                    const button = saltos.material.__button_helper(val2).querySelector('button');
                    if (dropdown) {
                        // The button becomes an item of the menu, without the classes of the buttons
                        [...button.classList].forEach(item => {
                            if (item === 'md-btn' || item.startsWith('md-btn-')) {
                                button.classList.remove(item);
                            }
                        });
                        button.classList.add('md-menu-item');
                        // This close all dropdowns when click an option inside a dropdown
                        button.addEventListener('click', dropdown_close);
                        const li = document.createElement('li');
                        li.append(button);
                        td.querySelector('ul').append(li);
                    } else {
                        button.classList.add('border-0');
                        td.append(button);
                    }
                }
                row.append(td);
            }
            obj.querySelector('tbody').append(row);
        }
    } else {
        if (field.nodata === '') {
            field.nodata = '\u00a0';
        }
        const tr = saltos.core.html('tbody', `
            <tr class="align-middle text-center">
                <td colspan="100"></td>
            </tr>
        `);
        tr.querySelector('td').append(field.nodata);
        obj.querySelector('tbody').append(tr);
    }
    if (Object.keys(field.footer).length) {
        obj.querySelector('table').append(saltos.core.html('table', `
            <tfoot>
                <tr>
                </tr>
            </tfoot>
        `));
        if (typeof field.footer === 'object') {
            if (Object.keys(field.header).length !== Object.keys(field.footer).length) {
                throw new Error('Table field.header.length !== field.footer.length');
            }
            if (field.checkbox) {
                obj.querySelector('tfoot tr').append(saltos.core.html(
                    'tr',
                    `<td class="md-th border-0"></td>`
                ));
            }
            // This is to allow to use tables with footer and without header
            let iterator = field.header;
            if (!Object.keys(iterator).length) {
                iterator = field.footer;
            }
            for (const key in iterator) {
                field.footer[key] = saltos.core.join_attr_value(field.footer[key]);
                const val = field.footer[key];
                const td = saltos.core.html('tr', `<td class="md-th border-0"></td>`);
                if (typeof val === 'object' && val !== null) {
                    td.append(val.value);
                } else {
                    td.append(val);
                }
                if (typeof iterator[key] === 'object' && 'align' in iterator[key]) {
                    td.classList.add('text-' + iterator[key].align);
                }
                obj.querySelector('tfoot tr').append(td);
            }
            if (Object.keys(field.actions).length) {
                obj.querySelector('tfoot tr').append(saltos.core.html(
                    'tr',
                    `<td class="md-th border-0"></td>`
                ));
            }
        }
        if (typeof field.footer === 'string') {
            const td = saltos.core.html('tr', `<td colspan="100" class="text-center md-th border-0"></td>`);
            td.append(field.footer);
            obj.querySelector('tfoot tr').append(td);
        }
    }
    // The follow code allow to fix a button size issue with small tables
    obj.append(saltos.core.html(`
        <style>
            .md-table-small button {
                padding-top: 0;
                padding-bottom: 0;
            }
        </style>
    `));
    // Program the set_value and the add_value in the table
    // Mark the row with the id as active, a void id unmark all the rows
    obj.saltos.set_active = id => {
        obj.querySelectorAll('tbody tr').forEach(item => {
            item.removeAttribute('aria-current');
            item.removeAttribute('aria-selected');
        });
        const row = document.getElementById(`${field.id}_${id}`.replaceAll('/', '_'));
        if (id !== '' && row) {
            row.setAttribute('aria-current', 'true');
        }
    };
    // Returns true if the table does not contain any text in the body
    obj.saltos.is_empty = () => {
        return !obj.querySelector('tbody').innerText.trim().length;
    };
    obj.saltos.set_value = value => {
        const temp = saltos.material.__field.table({...field, ...value});
        obj.replaceWith(temp);
    };
    obj.saltos.add_value = value => {
        const suma = {...field, ...value, data: [...field.data, ...value.data]};
        const temp = saltos.material.__field.table(suma);
        obj.replaceWith(temp);
    };
    // Continue
    obj = saltos.material.__label_combine(field, obj);
    return obj;
};

/**
 * Table link
 *
 * This function returns the element used by the cells of the link type, the url is painted as
 * text and only is used as link when it uses the http, https or mailto protocols, to prevent
 * the execution of code using urls as javascript:
 *
 * @url => the url of the cell
 */
saltos.material.__table_link = url => {
    let protocol = '';
    try {
        protocol = new URL(url, window.location.href).protocol;
    } catch (error) {
        return document.createTextNode(url);
    }
    if (!['http:', 'https:', 'mailto:'].includes(protocol)) {
        return document.createTextNode(url);
    }
    const obj = document.createElement('a');
    obj.href = url;
    obj.target = '_blank';
    obj.textContent = url;
    return obj;
};
