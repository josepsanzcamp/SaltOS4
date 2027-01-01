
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
 * @button      => id, type, DS, AF, AK, label, onclick, tooltip, color, autoclose, keeplabel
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
 * @class     => internal use of the render, allow to add more classes to the default md-btn class
 * @disabled  => this parameter raise the disabled flag
 * @autofocus => this parameter raise the autofocus flag
 * @label     => label to be used as text in the contents of the buttons
 * @onclick   => callback function that is executed when the button is pressed
 * @tooltip   => this parameter raise the title flag
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @addbr     => this special feature adds a void label with a new line tag to align the button with
 *               the other elements that are label+widget
 * @keeplabel => keeps the label visible when the toolbar or the row of buttons only shows the
 *               icons because it does not fit in one line
 *
 * Notes:
 *
 * The buttons adds the focus-ring classes to use this new feature that solves issues suck as
 * hidden focus when you try to focus a button inside a modal, for example.
 */
saltos.material.__button_helper = field => {
    saltos.core.check_params(field, ['class', 'id', 'disabled', 'autofocus', 'autoclose',
                                     'onclick', 'tooltip', 'icon', 'label', 'accesskey',
                                     'color', 'addbr', 'shadow', 'rounded', 'keeplabel']);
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
    // The link color is only used internally by the link widget
    if (field.color === 'link') {
        color = field.color;
    } else if (field.color !== '') {
        color = saltos.material.__check_color(field.color);
    }
    let width = '';
    let height = '';
    if (field.class.includes('w-100')) {
        width = 'w-100';
    }
    if (field.class.includes('h-100')) {
        height = 'h-100';
    }
    let rounded = '';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let variant = saltos.material.__button_variant(color);
    if (field.class.includes('md-btn-')) {
        variant = '';
    }
    let keep = '';
    if (saltos.core.eval_bool(field.keeplabel)) {
        keep = 'md-btn-keep';
    }
    const obj = saltos.core.html(`
        <div class="md-btn-wrap ${width} ${height}">
            <button type="button" id="${field.id}" class="md-btn ${variant} ${rounded} ${keep} ${field.class}"
                ${disabled} ${autofocus} ${autoclose}><span class="md-btn-label"></span></button>
        </div>
    `);
    const button = obj.querySelector('button');
    button.setAttribute('data-md-accesskey', field.accesskey);
    button.setAttribute('data-md-title', field.tooltip);
    button.querySelector('.md-btn-label').append(field.label);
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
        const temp = saltos.core.html(`<div><label class="md-label">&nbsp;</label><br/></div>`);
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
 * @class     => internal use of the render, allow to add more classes to the default md-select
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
