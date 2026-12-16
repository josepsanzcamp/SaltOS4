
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
 * @joditeditor => id, PL, value, DS, RO, RQ, AF, AK, rows, label, color, height, OC
 */

/**
 * Joditeditor constructor helper
 *
 * This function returns a textarea object with the joditeditor plugin enabled
 *
 * @id          => the id used by the object
 * @class       => internal use of the render, allow to add more classes to the default md-field
 * @placeholder => the text used as placeholder parameter
 * @value       => the value used as value parameter
 * @disabled    => this parameter raise the disabled flag
 * @readonly    => this parameter raise the readonly flag
 * @required    => this parameter raise the required flag
 * @autofocus   => this parameter raise the autofocus flag
 * @tooltip     => this parameter raise the title flag
 * @accesskey   => the key used as accesskey parameter
 * @label       => this parameter is used as text for the label
 * @color       => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @height      => the height used as style.minHeight parameter
 * @onchange    => the function executed when onchange event is detected
 *
 * Notes:
 *
 * This widget requires the joditeditor library and can be loaded automatically using the require
 * feature:
 *
 * @lib/joditeditor/jodit.fat.min.css
 * @lib/joditeditor/jodit.fat.min.js
 *
 * The returned object contains a textarea with the saltos property that contains joditeditor and
 * set_value, the first contains the joditeditor object and the second is a function used to update
 * the value of the joditeditor, intended to load new data.
 */
saltos.material.__field.joditeditor = field => {
    saltos.core.check_params(field, ['height', 'color', 'disabled', 'readonly', 'rounded']);
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    const obj = saltos.core.html(`<div></div>`);
    obj.append(saltos.material.__label_helper(field));
    obj.append(saltos.material.__textarea_helper(saltos.core.copy_object(field)));
    const element = obj.querySelector('textarea');
    // Program the get_data feature using the textarea feature
    const get_data = element.saltos.get_data;
    element.saltos.get_data = () => {
        const [val, old] = get_data();
        if (val === '<p><br></p>') {
            return ['', old];
        }
        return [val, old];
    };
    element.style.display = 'none';
    // Add the placeholder
    const placeholder = saltos.material.__field.placeholder({
        color: color,
        height: field.height,
    });
    obj.append(placeholder);
    // Continue
    saltos.core.require([
        'lib/joditeditor/jodit.fat.min.css',
        'lib/joditeditor/jodit.fat.min.js',
    ], () => {
        placeholder.remove();
        const buttons = [
            'bold', 'italic', 'underline', 'strikethrough', '|',
            'ul', 'ol', '|',
            'outdent', 'indent', '|',
            'link', '|',
            'brush', '|',
            'undo', 'redo', '|',
            'image', 'paragraph', 'table', 'hr', '|',
            'source',
        ];
        // The wrapper is marked as editor to place the label above, like the code editor
        element.parentElement.classList.add('md-editor');
        const editor = new Jodit(element, {
            tabIndex: 0,
            toolbarAdaptive: true,
            toolbarSticky: true,
            uploader: {
                insertImageAsBase64URI: true
            },
            statusbar: false,
            buttons: buttons,
            buttonsMD: buttons,
            buttonsSM: buttons,
            buttonsXS: buttons,
            language: saltos.gettext.get_short(),
            minHeight: field.height,
            disabled: false,
            addNewLine: false,
        });
        element.saltos.joditeditor = editor;
        saltos.core.on_destroy(element, () => {
            editor.destruct();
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
    // Program the set_value feature
    element.saltos.set_value = value => {
        // Only the last value is stored until the instance is ready
        if (!('joditeditor' in element.saltos)) {
            element.saltos.pending_value = value;
            return;
        }
        element.saltos.joditeditor.value = value;
    };
    // Program the check_required feature
    element.saltos.check_required = () => ({
        value: element.value === '<p><br></p>' ? '' : element.value,
        color: element.previousElementSibling,
        focus: element.saltos.joditeditor,
    });
    // Program the disabled and readonly features, the disabled editor is dimmed and the readonly
    // editor allows to select and copy the text, the setDisabled of jodit is not used because it
    // does not restore the edition when the editor is enabled again
    let disabled = false;
    let readonly = false;
    const apply_state = () => {
        element.saltos.joditeditor.setReadOnly(disabled || readonly);
        element.saltos.joditeditor.container.classList.toggle('md-disabled', disabled);
        element.saltos.joditeditor.container.classList.toggle('md-readonly', readonly && !disabled);
    };
    element.saltos.set_disabled = bool => {
        // Only the last value is stored until the instance is ready
        if (!('joditeditor' in element.saltos)) {
            element.saltos.pending_disabled = bool;
            return;
        }
        disabled = bool;
        apply_state();
    };
    element.saltos.set_readonly = bool => {
        // Only the last value is stored until the instance is ready
        if (!('joditeditor' in element.saltos)) {
            element.saltos.pending_readonly = bool;
            return;
        }
        readonly = bool;
        apply_state();
    };
    if (saltos.core.eval_bool(field.disabled)) {
        element.saltos.set_disabled(true);
    }
    if (saltos.core.eval_bool(field.readonly)) {
        element.saltos.set_readonly(true);
    }
    // Fix for a rounded corners
    let rounded = 'var(--md-sys-shape-corner-extra-small)';
    if (saltos.core.is_number(field.rounded.replace('rounded-', ''))) {
        const index = parseInt(field.rounded.replace('rounded-', ''), 10);
        switch (index) {
            case 0:
                rounded = '0';
                break;
            case 1:
                rounded = 'var(--md-sys-shape-corner-extra-small)';
                break;
            case 2:
                rounded = 'var(--md-sys-shape-corner-extra-small)';
                break;
            case 3:
                rounded = 'var(--md-sys-shape-corner-small)';
                break;
            case 4:
                rounded = 'var(--md-sys-shape-corner-medium)';
                break;
            case 5:
                rounded = 'var(--md-sys-shape-corner-large)';
                break;
        }
    }
    obj.append(saltos.core.html(`
        <style>
            .jodit-container {
                --jd-border-radius-default: ${rounded};
            }
            .jodit-workplace {
                border-radius: 0 0 ${rounded} ${rounded};
            }
        </style>
    `));
    // Fix for border color
    if (color !== 'none') {
        obj.append(saltos.core.html(`
            <style>
                :root {
                    --jd-color-border: var(--md-sys-color-outline);
                }
            </style>
        `));
    }
    // Fix for dark mode
    obj.append(saltos.core.html(`
        <style>
            :root {
                --jd-color-background-light-gray: var(--md-sys-color-surface-container);
                --jd-color-background-default: var(--md-sys-color-surface);
                --jd-color-panel: var(--md-sys-color-surface-container);
                --jd-color-icon: var(--md-sys-color-on-surface-variant);
                --jd-color-text: var(--md-sys-color-on-surface);
            }
        </style>
    `));
    return obj;
};
