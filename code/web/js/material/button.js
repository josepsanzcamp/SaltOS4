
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
 * @button      => id, type, DS, AF, AK, label, onclick, tooltip, color, autoclose
 * @link        => id, DS, AK, value, onclick, tooltip, label, color
 */

/**
 * Button constructor helper
 *
 * This function returns a button object, the extra classes of the button are computed by the
 * render using the type argument, the other arguments are the same of the button helper.
 *
 * @type => the type of the button, used to get the extra classes
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.__field.button = field => {
    saltos.core.check_params(field, ['type']);
    field.class = saltos.material.__widget_class('button', field.type);
    return saltos.material.__button_helper(field);
};

/**
 * Button helper
 *
 * This function returns a button object, it is used by the render to construct the buttons
 * of the widgets using the class argument, you can pass the follow arguments:
 *
 * @id        => the id used by the object
 * @class     => internal use of the render, allow to add more classes to the default btn class
 * @disabled  => this parameter raise the disabled flag
 * @autofocus => this parameter raise the autofocus flag
 * @label     => label to be used as text in the contents of the buttons
 * @onclick   => callback function that is executed when the button is pressed
 * @tooltip   => this parameter raise the title flag
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @addbr     => this special feature adds a void label with a new line tag to align the button with
 *               the other elements that are label+widget
 *
 * Notes:
 *
 * The buttons adds the focus-ring classes to use this new feature that solves issues suck as
 * hidden focus when you try to focus a button inside a modal, for example.
 */
saltos.material.__button_helper = field => {
    saltos.core.check_params(field, ['class', 'id', 'disabled', 'autofocus', 'autoclose',
                                     'onclick', 'tooltip', 'icon', 'label', 'accesskey',
                                     'color', 'addbr', 'shadow', 'rounded']);
    let disabled = '';
    if (saltos.core.eval_bool(field.disabled)) {
        disabled = 'disabled';
    }
    let autofocus = '';
    if (saltos.core.eval_bool(field.autofocus)) {
        autofocus = 'autofocus';
    }
    let autoclose = '';
    if (saltos.core.eval_bool(field.autoclose)) {
        autoclose = 'autoclose';
    }
    let color = 'primary';
    let opacity = '';
    if (field.color !== '') {
        if (field.color.includes('-')) {
            const temp = field.color.split('-');
            color = temp[0];
            opacity = `style="opacity: ${temp[1] / 100}"`;
        } else {
            color = field.color;
        }
    }
    let width = '';
    let height = '';
    if (field.class.includes('w-100')) {
        width = 'md-w-100';
    }
    if (field.class.includes('h-100')) {
        height = 'md-h-100';
    }
    let rounded = '';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let variant = saltos.material.__button_variant(color);
    if (field.class.includes('md-btn-')) {
        variant = '';
    }
    const obj = saltos.core.html(`
        <div class="md-btn-wrap ${width} ${height}">
            <button type="button" id="${field.id}" ${disabled} ${autofocus} ${autoclose}
                class="btn md-btn ${variant} ${rounded} ${field.class}" ${opacity}
                data-bs-accesskey="${field.accesskey}"
                data-bs-title="${field.tooltip}"><span class="md-btn-label">${field.label}</span></button>
        </div>
    `);
    const button = obj.querySelector('button');
    if (field.label === '') {
        button.querySelector('.md-btn-label').remove();
        button.classList.add('md-btn-icon');
    }
    button.saltos = {};
    if (field.icon !== '') {
        button.prepend(saltos.material.icon(field.icon));
    }
    if (field.tooltip !== '') {
        saltos.material.__tooltip_helper(button);
    }
    saltos.material.__onclick_helper(button, field.onclick);
    // Program the disabled feature
    button.saltos.set_disabled = bool => {
        if (bool) {
            button.setAttribute('disabled', '');
        } else {
            button.removeAttribute('disabled');
        }
    };
    if (saltos.core.eval_bool(field.addbr)) {
        const temp = saltos.core.html(`<div><label class="form-label">&nbsp;</label><br/></div>`);
        temp.append(obj);
        return temp;
    }
    return obj;
};

/**
 * Button variant helper
 *
 * This function maps the color argument of the buttons to the Material button variants: the
 * affirmative actions (success) use the tonal button, the default actions (primary) use the tonal
 * button with the primary container and the negative actions (danger) use the error tonal button,
 * the filled button is kept for the main action of a screen (as the login button)
 *
 * @color => the color of the button
 */
saltos.material.__button_variant = color => {
    const variants = {
        primary: 'md-btn-soft',
        secondary: 'md-btn-soft',
        success: 'md-btn-tonal',
        danger: 'md-btn-error',
        warning: 'md-btn-warning',
        info: 'md-btn-info',
        light: 'md-btn-soft',
        dark: 'md-btn-filled',
        none: 'md-btn-text',
        link: 'md-btn-text',
    };
    if (color in variants) {
        return variants[color];
    }
    return 'md-btn-soft';
};

/**
 * Link constructor helper
 *
 * This function creates a field similar of text but with the appearance of a link using a button,
 * the object can receive the follow arguments:
 *
 * @id        => the id used by the object
 * @class     => internal use of the render, allow to add more classes to the default form-select
 * @disabled  => this parameter raise the disabled flag
 * @autofocus => this parameter raise the autofocus flag
 * @label     => label to be used as text in the contents of the buttons
 * @onclick   => callback function that is executed when the button is pressed
 * @tooltip   => this parameter raise the title flag
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @addbr     => this special feature adds a void label with a new line tag to align the button with
 *               the other elements that are label+widget
 *
 * Notes:
 *
 * This object is not a real link, it's a button that uses the btn-link class to get the link
 * appearance
 */
saltos.material.__field.link = field => {
    field.color = 'link';
    const obj = saltos.material.__button_helper(field).querySelector('button');
    return obj;
};
