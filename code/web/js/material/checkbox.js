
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
 * @checkbox    => id, DS, RO, AK, label, value, tooltip, color, OC
 * @switch      => id, DS, RO, AK, label, value, tooltip, color, OC
 */

/**
 * Checkbox constructor helper
 *
 * This function returns a checkbox object, you can pass the follow arguments:
 *
 * @id        => the id used by the object
 * @class     => internal use of the render, allow to add more classes to the default form-check
 * @disabled  => this parameter raise the disabled flag
 * @readonly  => this parameter raise the readonly flag
 * @required  => this parameter raise the required flag
 * @label     => this parameter is used as label for the checkbox
 * @value     => this parameter is used to check or unckeck the checkbox, the value
 *               must contain a number that raise as true or false in the if condition
 * @tooltip   => this parameter raise the title flag
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @onchange  => the function executed when onchange event is detected
 *
 * Notes:
 *
 * This widget returns their value by setting a zero or one (0/1) value on the value of the input.
 */
saltos.material.__field.checkbox = field => {
    saltos.core.check_params(field, ['value', 'id', 'disabled', 'readonly', 'required', 'onchange',
                                     'label', 'tooltip', 'class', 'accesskey', 'color']);
    let disabled = '';
    if (saltos.core.eval_bool(field.disabled)) {
        disabled = 'disabled';
    }
    let readonly = '';
    if (saltos.core.eval_bool(field.readonly)) {
        readonly = 'readonly';
    }
    let required = '';
    if (saltos.core.eval_bool(field.required)) {
        required = 'required';
    }
    let value = 0;
    if (saltos.core.eval_bool(field.value)) {
        value = 1;
    }
    let checked = '';
    if (value) {
        checked = 'checked';
    }
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    let border = 'md-outline';
    if (field.color === 'none') {
        border = 'border-0';
    }
    const obj = saltos.core.html(`
        <div class="form-check ${field.class}">
            <input class="form-check-input ${border} ${color}" type="checkbox" id="${field.id}"
                value="${value}" ${disabled} ${readonly} ${required} ${checked}
                data-bs-accesskey="${field.accesskey}" data-bs-title="${field.tooltip}" />
            <label class="form-check-label" for="${field.id}"
                data-bs-title="${field.tooltip}">${field.label}</label>
        </div>
    `);
    const element = obj.querySelector('input');
    element.saltos = saltos.material.__saltos_helper(element, field);
    if (field.tooltip !== '') {
        obj.querySelectorAll('input, label').forEach(item => {
            saltos.material.__tooltip_helper(item);
        });
    }
    if (field.onchange !== '') {
        saltos.material.__onchange_helper(element, field.onchange);
    }
    element.addEventListener('change', event => {
        event.target.value = event.target.checked ? 1 : 0;
    });
    element.saltos.set_value = bool => {
        if (saltos.core.eval_bool(bool)) {
            element.checked = true;
            element.value = 1;
        } else {
            element.checked = false;
            element.value = 0;
        }
    };
    // Program the get_data feature
    element.saltos.get_data = () => {
        let val = parseInt(element.value, 10);
        let old = parseInt(element.saltos.old_value, 10);
        if (!saltos.core.is_number(val)) {
            val = 0;
        }
        if (!saltos.core.is_number(old)) {
            old = 0;
        }
        return [val, old];
    };
    // Program the check_required feature
    element.saltos.check_required = () => ({
        value: parseInt(element.value, 10),
        color: element,
        focus: element,
    });
    // This add the colorized feature to the checkbox and switch
    obj.append(saltos.core.html(`
        <style>
            .form-check-input:checked.primary {
                background-color: var(--md-sys-color-primary);
            }
            .form-check-input:checked.secondary {
                background-color: var(--md-sys-color-secondary);
            }
            .form-check-input:checked.success {
                background-color: var(--md-sys-color-success);
            }
            .form-check-input:checked.danger {
                background-color: var(--md-sys-color-error);
            }
            .form-check-input:checked.warning {
                background-color: var(--md-sys-color-warning);
            }
            .form-check-input:checked.info {
                background-color: var(--md-sys-color-info);
            }
            .form-check-input:disabled,
            .form-check-input[disabled],
            .form-check-input:disabled ~ .form-check-label,
            .form-check-input[disabled] ~ .form-check-label {
                opacity: 1;
            }
        </style>
    `));
    return obj;
};

/**
 * Switch constructor helper
 *
 * This function returns a switch object, you can pass the follow arguments:
 *
 * @id        => the id used by the object
 * @class     => internal use of the render, allow to add more classes to the default
 *               form-check and form-switch
 * @disabled  => this parameter raise the disabled flag
 * @readonly  => this parameter raise the readonly flag
 * @label     => this parameter is used as label for the switch
 * @value     => this parameter is used to check or unckeck the switch, the value
 *               must contain a number that raise as true or false in the if condition
 * @tooltip   => this parameter raise the title flag
 * @accesskey => the key used as accesskey parameter
 * @color     => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @onchange  => the function executed when onchange event is detected
 *
 * Notes:
 *
 * This widget uses the checkbox constructor
 */
saltos.material.__field.switch = field => {
    const obj = saltos.material.__field.checkbox(field);
    obj.classList.add('form-switch');
    obj.querySelector('input').setAttribute('role', 'switch');
    return obj;
};
