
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
 * @image       => id, type, value, alt, tooltip, width, height, label, color
 */

/**
 * Image constructor helper
 *
 * This function returns an image object, you can pass some arguments as:
 *
 * @id      => the id used to set the reference for to the object
 * @type    => the type of the image, used to get the classes of the img element
 * @value   => the value used as src parameter
 * @alt     => this parameter is used as text for the alt parameter
 * @tooltip => this parameter raise the title flag
 * @label   => this parameter is used as text for the label
 * @width   => this parameter is used as width for the image
 * @height  => this parameter is used as height for the image
 * @color   => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @invert  => enable the invert feature in the widget contents
 * @dimensions => width and height in pixels or auto, width also accepts 1% to 100%
 * @mask    => use the login image as a theme-colored mask by default
 * @onclick   => callback function that is executed when the button is pressed
 */
saltos.material.__field.image = field => {
    saltos.core.check_params(field, ['id', 'type', 'value', 'alt', 'tooltip', 'invert',
                                     'width', 'height', 'color', 'shadow', 'rounded', 'onclick']);
    const _class = saltos.material.__widget_class('image', field.type);
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    let shadow = 'md-flat';
    if (field.shadow !== '') {
        shadow = field.shadow;
    }
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let border = 'md-outline';
    if (field.color === 'none') {
        border = 'border-0';
    }
    let obj = saltos.core.html(`
        <div class="md-field ${rounded} p-0 ${shadow} ${border}">
            <img id="${field.id}" class="${rounded} ${_class}"
                width="${field.width}" height="${field.height}" />
        </div>
    `);
    const element = obj.querySelector('img');
    element.setAttribute('src', field.value);
    element.setAttribute('alt', field.alt);
    element.setAttribute('data-md-title', field.tooltip);
    if (field.type === 'login') {
        saltos.material.__brand_image(element, field.mask, field.dimensions);
    }
    if (field.tooltip !== '') {
        saltos.material.__tooltip_helper(element);
    }
    if (field.onclick !== '') {
        saltos.material.__onclick_helper(element, field.onclick);
        element.style.cursor = 'pointer';
    }
    // Fix for dark mode switch
    if (saltos.core.eval_bool(field.invert)) {
        saltos.core.check_params(field, ['label']);
        if (field.label === '') {
            field.label = '\u00a0';
        }
    }
    // Continue
    obj = saltos.material.__label_combine(field, obj);
    // Fix for dark mode feature
    if (saltos.core.eval_bool(field.invert)) {
        const button_id = field.id + '_dark';
        const button_value = saltos.material.__button_value_helper(field.id);
        if (button_value) {
            element.style.filter = 'invert(.9) hue-rotate(180deg)';
        }
        const button = saltos.material.__field.switch({
            id: button_id,
            class: 'float-end md-switch-small',
            color: color,
            value: button_value,
            onchange: event => {
                const bool = button.querySelector('input').checked;
                if (bool) {
                    element.style.filter = 'invert(.9) hue-rotate(180deg)';
                } else {
                    element.style.filter = '';
                }
                if (event.isTrusted) {
                    const button_key = saltos.material.__button_key_helper(field.id);
                    saltos.storage.setItem(button_key, bool);
                }
            },
        });
        button.querySelector('input').style.marginLeft = '0px';
        obj.prepend(button);
        const observer = new MutationObserver(() => {
            const button_value = saltos.material.__button_value_helper(field.id);
            button.querySelector('input').checked = button_value;
            button.querySelector('input').dispatchEvent(new Event('change'));
        });
        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['data-md-mode'],
        });
        saltos.core.on_destroy(element, () => {
            observer.disconnect();
        });
    }
    return obj;
};

/**
 * Apply the brand settings to an image in the login or the navbar.
 *
 * Leave missing dimensions to the stylesheet, an error is thrown if a dimension is invalid.
 *
 * @image      => image element with the source and alternative text
 * @mask       => paint the image with the theme color
 * @dimensions => width and height in pixels or auto, width also accepts 1% to 100%
 */
saltos.material.__brand_image = (image, mask, dimensions) => {
    for (const key of ['width', 'height']) {
        const value = dimensions ? dimensions[key] : undefined;
        if (value === 'auto' || (key === 'width' && /^(?:[1-9][0-9]?|100)%$/.test(value))) {
            image.style[key] = value;
        } else if (/^[1-9][0-9]*$/.test(value)) {
            image.style[key] = value + 'px';
        } else if (value !== undefined && value !== null && value !== '') {
            throw new Error(`Brand ${key} ${value} not valid`);
        }
    }
    if (mask === undefined || mask === null || mask === '' || saltos.core.eval_bool(mask)) {
        image.classList.add('md-brand-mask');
        image.style.maskImage = `url("${image.src}")`;
        image.style.webkitMaskImage = image.style.maskImage;
    }
};
