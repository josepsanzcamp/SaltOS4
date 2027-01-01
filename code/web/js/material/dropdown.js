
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
 */

/**
 * Dropdown constructor helper
 *
 * This function returns a dropdown object, you can pass the follow arguments:
 *
 * @id        => the id used by the object
 * @class     => internal use of the render, allow to add more classes to the default md-btn-group
 * @disabled  => this parameter raise the disabled flag
 * @label     => label to be used as text in the contents of the buttons
 * @onclick   => callback function that is executed when the button is pressed
 * @split     => to use a split button instead of single button
 * @tooltip   => this parameter raise the title flag
 * @icon      => the icon used in the main button
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @menu      => with this option, you can specify an array with the contents of the dropdown menu
 * @keeplabel => keeps the label of the main button visible when the toolbar or the row of buttons
 *               only shows the icons because it does not fit in one line
 *
 * @label     => label of the menu
 * @icon      => icon of the menu
 * @disabled  => this boolean allow to disable this menu entry
 * @active    => this boolean marks the option as active
 * @onclick   => the callback used when the user select the menu
 * @divider   => you can set this boolean to true to convert the element into a divider
 * @tooltip   => this parameter raise the title flag
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the item (primary, secondary, success, danger, warning, info, none)
 *
 * Notes:
 *
 * The tooltip can not be applied to the dropdown button because causes an internal error,
 * in this case, the tooltip only are applied in the first button of the split button and
 * all items of the menu, as brief, tootip only can be applied in all real actions buttons
 * and not in the dropdown button that opens the real dropdown menu
 */
saltos.material.__field.dropdown = field => {
    saltos.core.check_params(field, ['id', 'class', 'disabled', 'label', 'onclick', 'split',
                                     'tooltip', 'icon', 'accesskey', 'color', 'shadow', 'rounded',
                                     'keeplabel']);
    saltos.core.check_params(field, ['menu'], []);
    // Check for main attributes
    let disabled = '';
    if (saltos.core.eval_bool(field.disabled)) {
        disabled = 'disabled';
    }
    let color = 'primary';
    if (field.color !== '') {
        color = saltos.material.__check_color(field.color);
    }
    // Create the main object
    const variant = saltos.material.__button_variant(color);
    let obj;
    if (!saltos.core.eval_bool(field.split)) {
        obj = saltos.core.html(`
            <div class="md-btn-group md-dropdown ${field.class}" id="${field.id}">
                <button type="button" ${disabled}
                    class="md-btn ${variant} md-dropdown-toggle" aria-expanded="false">
                        <span class="md-btn-label"></span>
                        ${saltos.material.__symbol_html('arrow_drop_down')}
                </button>
            </div>
        `);
        // The tooltip is not applied to the dropdown button: only one instance is allowed
        // per element, if the tooltip instance is created first, the dropdown instance is not
        // stored and the menu is not closed when the user selects an item or clicks outside
    } else {
        obj = saltos.core.html(`
            <div class="md-btn-group md-dropdown md-dropdown-split ${field.class}" id="${field.id}">
                <button type="button" ${disabled}
                    class="md-btn ${variant}">
                        <span class="md-btn-label"></span>
                </button>
                <button type="button" ${disabled} aria-label="Menu"
                    class="md-btn ${variant} md-btn-icon md-dropdown-toggle" aria-expanded="false">
                        ${saltos.material.__symbol_html('arrow_drop_down')}
                </button>
            </div>
        `);
        saltos.material.__onclick_helper(obj.querySelector('button'), field.onclick);
        if (field.tooltip !== '') {
            saltos.material.__tooltip_helper(obj.querySelector('button'));
        }
    }
    // Add the texts of the main button
    const main = obj.querySelector('button');
    main.setAttribute('data-md-accesskey', field.accesskey);
    main.setAttribute('data-md-title', field.tooltip);
    main.querySelector('.md-btn-label').append(field.label);
    if (saltos.core.eval_bool(field.keeplabel)) {
        main.classList.add('md-btn-keep');
    }
    // Add the icon and tooltip
    if (field.icon !== '') {
        obj.querySelector('button').prepend(saltos.material.icon(field.icon));
    }
    obj.append(saltos.core.html(`<ul class="md-menu"></ul>`));
    // Add the dropdown items
    for (const key in field.menu) {
        const val = field.menu[key];
        saltos.core.check_params(val, ['id', 'label', 'icon', 'disabled', 'active',
                                       'onclick', 'divider', 'tooltip', 'accesskey', 'color']);
        let disabled = '';
        if (saltos.core.eval_bool(val.disabled)) {
            disabled = 'disabled';
        }
        let active = '';
        if (saltos.core.eval_bool(val.active)) {
            active = 'aria-current="true"';
        }
        let color = '';
        if (val.color  !== '') {
            color = `text-${saltos.material.__check_color(val.color)}`;
        }
        let temp;
        if (saltos.core.eval_bool(val.divider)) {
            temp = saltos.core.html(`<li><hr class="md-menu-divider"></li>`);
        } else {
            temp = saltos.core.html(`
                <li><button id="${val.id}" class="md-menu-item ${color}" ${disabled} ${active}>
                        <span></span>
                </button></li>`);
            temp.querySelector('button').setAttribute('data-md-accesskey', val.accesskey);
            temp.querySelector('button').setAttribute('data-md-title', val.tooltip);
            temp.querySelector('span').append(val.label);
            if (val.icon) {
                temp.querySelector('button').prepend(
                    saltos.material.icon(val.icon));
            }
            if (val.tooltip !== '') {
                saltos.material.__tooltip_helper(temp.querySelector('button'));
            }
            if (!saltos.core.eval_bool(val.disabled)) {
                saltos.material.__onclick_helper(temp.querySelector('button'), val.onclick);
            }
        }
        obj.querySelector('ul').append(temp);
    }
    saltos.material.__menu_popover(obj.querySelector('.md-dropdown-toggle'), obj.querySelector('ul'), false);
    return obj;
};
