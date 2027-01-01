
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
 * Material helper object
 *
 * This object stores all Material functions and data, the design and the authorship of this render
 * are explained in the "Material render design and authorship" section of docs/devel.t2t
 */
saltos.material = {};

/**
 * Render object
 *
 * The rest of the system (the frontend logic and the apps) uses the render through this object,
 * this render defines it as an alias of saltos.material, to replace the render, another render
 * must define the saltos.render object with the same interface.
 */
saltos.render = saltos.material;

/**
 * Form fields constructor
 *
 * This function and their helpers, allow the creation of the interface using the Material
 * widgets, the widget argument is the name of the widget and the field argument contains the
 * specification of the widget, the widgets that can be called are the follow:
 *
 * @div         => id, type
 * @container   => id, type
 * @row         => id, type
 * @col         => id, size, type
 * @hr          => id, type
 * @label       => id, type, label, tooltip
 * @placeholder => id, color, height, label
 *
 * Notes:
 *
 * To do more small the previous list, we have used the follow abreviations:
 *
 * @PL => placeholder
 * @DS => disabled
 * @RO => readonly
 * @RQ => required
 * @AF => autofocus
 * @AK => accesskey
 * @OE => onenter
 * @OC => onchange
 *
 * The saltos.material.__field object is part of this constructor and act with the constructor
 * as a helper, the idea is that the user must to call the constructor and the helpers are
 * only for internal use.
 *
 * The class and style arguments are reserved to the render, the constructor throws an error if
 * they are found, the class arguments documented in the helpers are only used internally when
 * a widget is constructed by other widget of the render.
 */
saltos.material.field = (widget, field) => {
    // Remove the disable background color
    if (!saltos.material.__cssinit) {
        document.body.append(saltos.core.html(`
            <style>
                .md-field:disabled,
                .md-select:disabled,
                .disabled .ts-control {
                    background-color: inherit!important;
                    color: var(--md-sys-color-on-surface-variant);
                }
            </style>
        `));
        saltos.material.__cssinit = true;
    }
    // Fix when some attributes need the fix_key feature
    for (const key in field) {
        const new_key = saltos.core.fix_key(key);
        if (new_key !== key && !(new_key in field)) {
            field[new_key] = field[key];
            delete field[key];
        }
    }
    // Continue
    saltos.core.check_params(field, ['id']);
    if (field.id === '') {
        field.id = saltos.core.uniqid();
    }
    if (typeof saltos.material.__field[widget] !== 'function') {
        throw new Error(`Widget ${widget} not found`);
    }
    // The class and style arguments are reserved to the render
    saltos.material.__reject_class_style(field, widget);
    // The rounded and shadow arguments use neutral values translated by the render
    for (const key of ['rounded', 'shadow']) {
        if (key in field) {
            field[key] = saltos.material.__widget_class(key, field[key]);
        }
    }
    // The color argument uses the colors vocabulary
    if ('color' in field) {
        saltos.material.__check_color(field.color);
    }
    return saltos.material.__field[widget](field);
};

/**
 * Reject class and style helper
 *
 * This function throws an error if the arguments contain the class or the style attributes,
 * these attributes are reserved to the render, the apps and the frontend must use the neutral
 * attributes, as the *_type attributes, that are translated by the render.
 *
 * @args => the arguments of the widget or component
 * @name => the name of the widget or component, used in the error message
 */
saltos.material.__reject_class_style = (args, name) => {
    if ('class' in args || 'style' in args) {
        throw new Error(`Class and style are not allowed in the ${name} widget`);
    }
};

/**
 * Form_field constructor helper object
 *
 * This object allow to the constructor to use a rational structure for a quick access of each helper
 */
saltos.material.__field = {};

/**
 * Div constructor helper
 *
 * This function returns a div object, the class of the div is computed by the render using the
 * type argument.
 *
 * @id   => the id used by the object
 * @type => the type of the div, used to get the class
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.__field.div = field => {
    saltos.core.check_params(field, ['type']);
    field.class = saltos.material.__widget_class('div', field.type);
    return saltos.material.__div_helper(field);
};

/**
 * Div helper
 *
 * Create the div used by containers, rows and columns.
 *
 * @id    => the id of the element
 * @class => the CSS classes of the element
 * @style => the inline styles of the element
 *
 * Store additional field values as element properties for get_attr(), preserving their types.
 */
saltos.material.__div_helper = field => {
    saltos.core.check_params(field, ['class', 'id', 'style']);
    const obj = saltos.core.html(`
        <div class="${field.class}" id="${field.id}" style="${field.style}"></div>
    `);
    for (const i in field) {
        if (obj.hasAttribute(i)) {
            continue;
        }
        if (['type', 'size', 'row_type', 'col_size', 'col_type'].includes(i)) {
            continue;
        }
        obj[`data-md-${i}`] = field[i];
    }
    return obj;
};

/**
 * Container constructor helper
 *
 * This function returns a container object, the class and the style of the container are
 * computed by the render using the type argument.
 *
 * @id   => the id used by the object
 * @type => the type of the container, a list of the follow tokens separated by spaces:
 *
 * @(void) => default container that uses all the width
 * @login  => box used by the login screens
 * @none   => the container is hidden
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.__field.container = field => {
    saltos.core.check_params(field, ['type']);
    if (field.type === '') {
        field.class = 'container-fluid';
        field.style = '';
        return saltos.material.__div_helper(field);
    }
    const classes = [];
    let style = '';
    for (const token of field.type.trim().split(/\s+/)) {
        if (token === 'login') {
            classes.push('container m-auto md-login-box');
            style = 'max-width:400px';
        } else if (token === 'none') {
            classes.push('d-none');
        } else {
            throw new Error(`Container type ${token} not found`);
        }
    }
    field.class = classes.join(' ');
    field.style = style;
    return saltos.material.__div_helper(field);
};

/**
 * Row constructor helper
 *
 * This function returns a row object, the class of the row is computed by the render using
 * the type argument.
 *
 * @id   => the id used by the object
 * @type => the type of the row, one of the follow values:
 *
 * @(void)      => default row without gutters configuration
 * @form        => row used by the fields of the forms
 * @form-tester => row used by the first fields of the tester screen, the same than form
 *                 because the zones of this render already add the space at the top
 * @toolbar     => row used by the toolbars of the lists
 * @toolbar-top => row used by the toolbars placed in the top region of the screen
 * @buttons     => row used by the buttons of the forms
 * @flush       => row placed at the top of a zone that uses all its width, as the lists without
 *                 toolbar, the render removes the space of the zone at the top and at the sides
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.__field.row = field => {
    saltos.core.check_params(field, ['type']);
    const types = {
        '': 'row',
        form: 'row g-3 mb-3',
        'form-tester': 'row g-3 mb-3',
        toolbar: 'row g-1 mb-3 md-toolbar',
        'toolbar-top': 'row g-1 pt-1 pb-2 md-toolbar',
        buttons: 'row g-1 md-buttons',
        flush: 'row g-0 mb-3 md-flush',
    };
    if (!(field.type in types)) {
        throw new Error(`Row type ${field.type} not found`);
    }
    field.class = types[field.type];
    field.style = '';
    const obj = saltos.material.__div_helper(field);
    if (['toolbar', 'toolbar-top', 'buttons'].includes(field.type)) {
        saltos.material.__fit_row(obj);
    }
    return obj;
};

/**
 * Fit row helper
 *
 * This function keeps the toolbars and the rows of buttons in one line when they do not fit:
 * each time the width of the row changes, the row is measured in one line with the labels, if
 * it fits the row returns to its original layout, otherwise the buttons only show their icons
 * and the row scrolls when it still overflows, fading the sides that have hidden buttons.
 *
 * @obj => the row element
 *
 * Notes:
 *
 * The measure is done in the next animation frame, outside the callback of the observer, to
 * prevent the loop error of the observer when the classes change the height of the row, and
 * the changes of height are ignored because they come from the classes added here.
 */
saltos.material.__fit_row = obj => {
    let width = 0;
    const fade = () => {
        const max = obj.scrollWidth - obj.clientWidth;
        obj.classList.toggle('md-fade-start', obj.scrollLeft > 1);
        obj.classList.toggle('md-fade-end', obj.scrollLeft < max - 1);
    };
    obj.addEventListener('scroll', fade, {passive: true});
    const observer = new ResizeObserver(() => {
        window.requestAnimationFrame(() => {
            if (obj.clientWidth == width) {
                return;
            }
            width = obj.clientWidth;
            if (!width) {
                return;
            }
            obj.classList.remove('md-icons');
            obj.classList.add('md-nowrap');
            if (obj.scrollWidth > obj.clientWidth + 1) {
                obj.classList.add('md-icons');
            } else {
                obj.classList.remove('md-nowrap');
            }
            fade();
        });
    });
    observer.observe(obj);
    saltos.core.on_destroy(obj, () => {
        observer.disconnect();
    });
};

/**
 * Col constructor helper
 *
 * This function returns a col object, the class of the col is computed by the render using
 * the size and type arguments.
 *
 * @id   => the id used by the object
 * @size => the size of the col, used to get the class
 * @type => the type of the col, used to get the class
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.__field.col = field => {
    saltos.core.check_params(field, ['size', 'type']);
    field.class = saltos.material.__col_class(field.size, field.type);
    field.style = '';
    return saltos.material.__div_helper(field);
};

/**
 * Col class helper
 *
 * This function translates the size and type attributes of a col into the classes used by the
 * col element, if both are void, the default col class is used, it is used by the col widget.
 *
 * @size => the size of the col, a list of tokens separated by spaces, each token can be a
 *          value or a breakpoint and a value separated by a colon, the breakpoints are xs, sm,
 *          md, lg, xl and xxl, the default breakpoint is md for the numbers and xs for the
 *          words, the values are:
 *
 * @1..12 => the number of columns of the 12 columns of the row
 * @auto  => the col uses the width of its contents
 * @fill  => the col uses the available space
 *
 * @type => the type of the col, a list of tokens separated by spaces, without breakpoints,
 *          the values are:
 *
 * @none         => the col is hidden
 * @empty        => the col does not add vertical space, used with empty cols
 * @newline      => an empty col that uses all the row to break the line
 * @bottom       => the col is aligned to the bottom of the row
 * @login        => col used by the fields of the login box
 * @login-image  => col used by the image of the login box
 * @login-button => col used by the button of the login box
 *
 * Examples: size 3 => col-md-3, size xs:6 => col-6, size auto => col-auto,
 * size sm:6 md:4 lg:3 => col-sm-6 col-md-4 col-lg-3, type newline => col-12 m-0,
 * size xs:6 and type empty => col-6 m-0, size md:auto and type bottom => col-md-auto align-self-end
 *
 * A type without size and without its own width uses the automatic width, for example, type
 * bottom => col align-self-end.
 */
saltos.material.__col_class = (size, type) => {
    if (size === '' && type === '') {
        return 'col';
    }
    const breakpoints = ['xs', 'sm', 'md', 'lg', 'xl', 'xxl'];
    const types = {
        none: 'd-none',
        empty: 'm-0',
        newline: 'col-12 m-0',
        bottom: 'align-self-end',
        login: 'col-12 mb-3 px-5',
        'login-image': 'col-12 mb-4 px-5',
        'login-button': 'col-12 my-3 px-5 pb-4',
    };
    const classes = [];
    for (const token of size.trim().split(/\s+/).filter(item => item !== '')) {
        // Numbers without breakpoint start at md, words without breakpoint apply to all sizes
        const def = /^\d+$/.test(token) ? 'md' : 'xs';
        const [breakpoint, value] = token.includes(':') ? token.split(':') : [def, token];
        if (!breakpoints.includes(breakpoint)) {
            throw new Error(`Col size breakpoint ${breakpoint} not found`);
        }
        const infix = breakpoint === 'xs' ? '' : `-${breakpoint}`;
        if (value === 'fill') {
            classes.push(`col${infix}`);
        } else if (value === 'auto' || /^([1-9]|1[0-2])$/.test(value)) {
            classes.push(`col${infix}-${value}`);
        } else {
            throw new Error(`Col size value ${value} not found`);
        }
    }
    for (const token of type.trim().split(/\s+/).filter(item => item !== '')) {
        if (!(token in types)) {
            throw new Error(`Col type ${token} not found`);
        }
        classes.push(types[token]);
    }
    // A type without size and without its own width uses the automatic width
    const width = classes.join(' ').split(' ').some(item => {
        return item === 'col' || item.startsWith('col-') || item === 'd-none';
    });
    if (!width) {
        classes.unshift('col');
    }
    return classes.join(' ');
};

/**
 * HR constructor helper
 *
 * This function returns a hr object, the class of the hr is computed by the render using the
 * type argument.
 *
 * @id   => the id used by the object
 * @type => the type of the hr, used to get the class
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.__field.hr = field => {
    saltos.core.check_params(field, ['id', 'type']);
    const type = saltos.material.__widget_class('hr', field.type);
    const obj = saltos.core.html(`<hr class="${type}" id="${field.id}"/>`);
    return obj;
};

/**
 * Set visible
 *
 * This function shows or hides an element of the user interface, it is intended to be used by
 * the apps to change the visibility of the elements without knowing how the render does it.
 *
 * @element => the element to show or hide
 * @visible => true to show the element and false to hide it
 */
saltos.material.set_visible = (element, visible) => {
    if (visible) {
        element.classList.remove('d-none');
    } else {
        element.classList.add('d-none');
    }
};

/**
 * Get wrapper
 *
 * This function returns the element that wraps a widget, the col of the layout for the widgets
 * placed in a row, or the item of the menu for the options of a menu, it is intended to be used
 * by the apps to remove or hide a widget with its wrapper without knowing the structure used by
 * the render, returns null if the widget is not wrapped.
 *
 * @element => the element of the widget
 */
saltos.material.get_wrapper = element => {
    for (let node = element; node; node = node.parentElement) {
        if (node.tagName === 'LI') {
            return node;
        }
        for (const item of node.classList) {
            if (item === 'col' || item.startsWith('col-')) {
                return node;
            }
        }
    }
    return null;
};

/**
 * Checkbox ids
 *
 * This function returns the values of the selected checkboxes of the widgets that contain
 * checkboxes, like the list and the table widgets.
 *
 * @obj => the widget that contains the checkboxes
 */
saltos.material.checkbox_ids = obj => {
    const values = [];
    obj.querySelectorAll('input[type=checkbox]:checked[value]').forEach(item => {
        values.push(item.value);
    });
    return values;
};

/**
 * Set valid
 *
 * This function paints an element as valid or invalid, it is used by the check required feature
 * to show the state of the required fields.
 *
 * @color => the element to colorize
 * @focus => the element that receives the focus, if it is the same that the color element, the
 *           validation state of the input is used, otherwise a colored border is used
 * @valid => true for a valid field and false for an invalid field
 */
saltos.material.set_valid = (color, focus, valid) => {
    // The state is the aria-invalid attribute of the input, the other elements (as the boxes
    // of the editors) only show it with a colored border
    color.removeAttribute('aria-invalid');
    color.classList.remove('md-invalid');
    if (color === focus) {
        color.setAttribute('aria-invalid', valid ? 'false' : 'true');
    } else if (!valid) {
        color.classList.add('md-invalid');
    }
};

/**
 * Get attr
 *
 * This function returns an attribute of the specification of a container element, like the
 * title of a div used as panel, these attributes are stored by the render in the element when
 * it is created, returns null if the attribute is not found.
 *
 * @element => the element that contains the attribute
 * @key     => the name of the attribute
 */
saltos.material.get_attr = (element, key) => {
    if (!(`data-md-${key}` in element)) {
        return null;
    }
    return element[`data-md-${key}`];
};

/**
 * Raw error
 *
 * This function returns the element used to show an error that is not a JSON response, for
 * example, the raw output of a fatal error of the server, the text is painted as text.
 *
 * @text => the text of the error
 */
saltos.material.raw_error = text => {
    const obj = saltos.core.html(`<pre class="m-3"></pre>`);
    obj.append(text);
    return obj;
};

/**
 * Loading
 *
 * This function shows and hides the loading indicator of the user interface, the actions are:
 *
 * @show    => shows the loading indicator
 * @hide    => hides the loading indicator
 * @isshown => returns true if the loading indicator is shown
 *
 * @action => the desired action
 */
saltos.material.loading = action => {
    switch (action) {
        case 'show':
            if (!saltos.material.__loading_init) {
                topbar.config({
                    barColors: {
                        '0.0': '#0d6efd', // blue
                        '0.1': '#6610f2', // indigo
                        '0.2': '#6f42c1', // purple
                        '0.3': '#d63384', // pink
                        '0.4': '#dc3545', // red
                        '0.5': '#fd7e14', // orange
                        '0.6': '#ffc107', // yellow
                        '0.7': '#198754', // green
                        '0.8': '#20c997', // teal
                        '0.9': '#0dcaf0', // cyan
                    },
                    className: 'topbar',
                });
                saltos.material.__loading_init = true;
            }
            topbar.show();
            return true;
        case 'hide':
            topbar.hide();
            return true;
        case 'isshown': {
            const _topbar = document.querySelector('.topbar');
            return _topbar && _topbar.style.opacity > 0.05;
        }
    }
    throw new Error(`Loading action ${action} not found`);
};

/**
 * Dashboard cell
 *
 * This function decorates a cell of the dashboard depending on the type of its contents.
 *
 * @element => the element of the cell
 * @type    => the type of the widget contained in the cell
 */
saltos.material.dashboard_cell = (element, type) => {
    element.classList.add('md-dashboard-cell', `md-dashboard-${type}`);
};

/**
 * Colors
 *
 * This array contains the colors vocabulary of SaltOS, the apps and the backend use these names
 * and the render translates them to its own colors
 */
saltos.material.__colors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'none'];

/**
 * Check color helper
 *
 * Throws an error if the color is not in the colors vocabulary.
 * Empty string is allowed and means the default color of the widget.
 *
 * @color => the color to check
 */
saltos.material.__check_color = color => {
    if (color === '') {
        return color;
    }
    if (!saltos.material.__colors.includes(color)) {
        throw new Error(`Color ${color} not found`);
    }
    return color;
};

/**
 * Widget class helper
 *
 * This function translates the type attribute of a widget, for example the type attribute
 * of the hr widget, and the neutral values of the rounded and shadow arguments of all the
 * widgets, into the classes used by the widgets, the void value always means the default
 * of the widget, the types are:
 *
 * @hr      => form for the separators placed inside the rows of the forms, without margins
 *             because the row already adds the space
 * @table   => small for the compact tables
 * @menu    => left for the navbar menu placed at the left and right for the navbar menu
 *             placed at the right
 * @div     => panel for the hidden divs that contain the contents of a panel, spacer for the
 *             divs that add vertical space between blocks and login for the background of the
 *             login screen
 * @image   => login for the image of the login box
 * @label   => login-title and login-text for the title and the text of the login box
 * @button  => login for the button of the login box, modal for the buttons of the modals and
 *             dashboard for the buttons of the dashboard
 * @alert   => dashboard for the alerts of the dashboard, that use all the height of the cell
 * @modal   => xl for the extra large modals, used by the modal_size argument
 * @rounded => pill for the fully rounded corners and large for the large rounded corners
 * @shadow  => none to remove the default shadow of the widget
 * @menu_align => start or end, the side used to open the dropdown menus of the navbar
 *
 * @widget => the name of the widget or the argument
 * @type   => the type or the neutral value
 */
saltos.material.__widget_class = (widget, type) => {
    const types = {
        hr: {
            '': '',
            form: 'border-3 m-0',
        },
        table: {
            '': '',
            small: 'md-table-small',
        },
        menu: {
            '': '',
            left: 'me-auto',
            right: 'ms-auto',
        },
        div: {
            '': '',
            panel: 'd-none',
            spacer: 'mb-3',
            login: 'vh-100 d-flex md-login-bg',
        },
        image: {
            '': 'img-fluid',
            login: 'md-login-image img-fluid',
            qrcode: 'img-fluid d-block mx-auto',
        },
        label: {
            '': '',
            'login-title': 'md-login-title w-100 text-center',
            'login-text': 'md-login-text w-100 text-center mb-3',
        },
        button: {
            '': '',
            login: 'w-100 md-btn-filled',
            modal: 'ms-1',
            dashboard: 'w-100 h-100',
        },
        alert: {
            '': '',
            dashboard: 'h-100',
        },
        modal: {
            '': '',
            xl: 'md-dialog-xl',
        },
        rounded: {
            '': '',
            pill: 'rounded-pill',
            large: 'rounded-4',
        },
        shadow: {
            '': '',
            none: 'shadow-none',
        },
        menu_align: {
            '': '',
            start: '',
            end: 'md-menu-end',
        },
    };
    if (!(widget in types)) {
        throw new Error(`Widget ${widget} without types`);
    }
    if (!(type in types[widget])) {
        throw new Error(`Widget ${widget} type ${type} not found`);
    }
    return types[widget][type];
};

/**
 * Label constructor helper
 *
 * This function returns a label object, you can pass some arguments as:
 *
 * @id       => the id used to set the reference for to the object
 * @type     => the type of the label, used to get the extra classes of the label
 * @label    => this parameter is used as text for the label
 * @tooltip  => this parameter raise the title flag
 * @required => this parameter add a red bold asterisk to the end of the label
 */
saltos.material.__field.label = field => {
    saltos.core.check_params(field, ['id', 'type', 'label', 'tooltip', 'required']);
    const type = saltos.material.__widget_class('label', field.type);
    const obj = saltos.core.html(`
        <label for="${field.id}" class="md-label ${type}"></label>
    `);
    obj.setAttribute('data-md-title', field.tooltip);
    obj.append(field.label);
    if (saltos.core.eval_bool(field.required)) {
        obj.append(saltos.core.html('<span class="md-required">*</span>'));
    }
    if (field.tooltip !== '') {
        saltos.material.__tooltip_helper(obj);
    }
    return obj;
};

/**
 * Placeholder helper
 *
 * This function returns a grey area that uses all space with the placeholder glow effect
 *
 * @id     => id used in the original object, it must be replaced when the data will be available
 * @color  => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @height => the height used as style.height parameter
 * @label  => this parameter is used as text for the label
 */
saltos.material.__field.placeholder = field => {
    saltos.core.check_params(field, ['id', 'color', 'height', 'label', 'rounded']);
    let color = 'primary';
    if (field.color !== '') {
        color = field.color;
    }
    let rounded = 'rounded';
    if (field.rounded !== '') {
        rounded = field.rounded;
    }
    let obj = saltos.core.html(`
        <div id="${field.id}" class="w-100 h-100 placeholder-glow text-${color}"
             aria-hidden="true" style="height:${field.height}!important">
            <span class="w-100 h-100 placeholder ${rounded}"></span>
        </div>
    `);
    obj = saltos.material.__label_combine(field, obj);
    return obj;
};

/**
 * Determines whether the current color mode is the dark mode.
 *
 * @returns {boolean} True if the active mode is "dark", otherwise false.
 */
saltos.material.__is_dark_helper = () => {
    return document.documentElement.dataset.mdMode === 'dark';
};

/**
 * Returns the current UI mode based on the color mode.
 *
 * @returns {string} "dark" if dark mode is active, otherwise "light".
 */
saltos.material.__get_mode_helper = () => {
    return saltos.material.__is_dark_helper() ? 'dark' : 'light';
};

/**
 * Generates a storage key for a button based on its field ID and the current mode.
 *
 * @param {string} field_id - The unique identifier of the field.
 * @returns {string} A composed key in the format "field_id/mode".
 */
saltos.material.__button_key_helper = field_id => {
    const mode_id = saltos.material.__get_mode_helper();
    return `${field_id}/${mode_id}`;
};

/**
 * Retrieves the stored button value for the given field and current mode.
 * Falls back to the current theme mode if no stored value exists.
 *
 * @param {string} field_id - The unique identifier of the field.
 * @returns {boolean} The stored boolean value, or the current theme mode as default.
 */
saltos.material.__button_value_helper = field_id => {
    const key = saltos.material.__button_key_helper(field_id);
    let value = saltos.storage.getItem(key);
    if (value !== null) {
        value = saltos.core.eval_bool(value);
    } else {
        value = saltos.material.__is_dark_helper();
    }
    return value;
};

/**
 * Label helper
 *
 * This function is a helper for label field, it is intended to returns the label object
 * or a void string, this is because if no label is present in the field argument, then
 * an empty string is returned, in the reception of the result, generally this is added
 * to an object and it is ignored because an empty string is not an element, this thing
 * is used by the optimizer to removes the unnecessary envelopment
 *
 * @field => the field that contains the label to be added if needed
 */
saltos.material.__label_helper = field => {
    saltos.core.check_params(field, ['label']);
    if (field.label === '') {
        return '';
    }
    const temp = saltos.core.copy_object(field);
    delete temp.class;
    delete temp.style;
    delete temp.type;
    return saltos.material.__field.label(temp);
};

/**
 * Label Combine
 *
 * This function combine the label with the object, to do it, tries to create a new
 * container object to put the label and the passed object, and then tries to optimize
 * to detect if the label is void
 *
 * @field => the field that contains the label
 * @old   => the object
 *
 * Notes:
 *
 * This function acts as helper to add a label by the constructors that not implement
 * any specific label container, in the other cases, each constructor must to implement
 * their code because each case is different
 */
saltos.material.__label_combine = (field, old) => {
    let obj = document.createElement('div');
    obj.append(saltos.material.__label_helper(field), old);
    obj = saltos.core.optimize(obj);
    return obj;
};

/**
 * Onclick helper
 *
 * This function is a helper function that adds the onclick event listener to the obj,
 * the fn must be a function, a void string means that no event is added.
 *
 * @obj   => the object where you want to add the onclick event
 * @fn    => the function that must be executed when onclick
 */
saltos.material.__onclick_helper = (obj, fn) => {
    if (fn === '') {
        return;
    }
    if (typeof fn === 'function') {
        obj.addEventListener('click', fn);
        return;
    }
    throw new Error('Unknown onclick helper fn typeof ' + typeof fn);
};

/**
 * Onchange helper
 *
 * This function is a helper function that adds the onchange event listener to the obj,
 * the fn must be a function, a void string means that no event is added.
 *
 * @obj   => the object where you want to add the onchange event
 * @fn    => the function that must be executed when onchange
 */
saltos.material.__onchange_helper = (obj, fn) => {
    if (fn === '') {
        return;
    }
    if (typeof fn === 'function') {
        obj.addEventListener('change', fn);
        return;
    }
    throw new Error('Unknown onchange helper fn typeof ' + typeof fn);
};

/**
 * Onenter helper
 *
 * This function adds the event and detects the enter key in order to execute fn, the fn
 * must be a function, a void string means that no event is added.
 *
 * @obj => the object that you want to enable the onenter feature
 * @fn  => the function executed when the onenter is raised
 */
saltos.material.__onenter_helper = (obj, fn) => {
    if (fn === '') {
        return;
    }
    if (typeof fn !== 'function') {
        throw new Error('Unknown onenter helper fn typeof ' + typeof fn);
    }
    obj.addEventListener('keydown', event => {
        if (saltos.core.get_keycode(event) !== 13) {
            return;
        }
        fn();
    });
};

/**
 * Accesskey listener
 *
 * This function is intended to improve the default accesskey in the object by
 * adding features suck as combinations of keys like ctrl+shift+f or ctrl+delete
 *
 * @obj => the object that you want to enable the accesskey feature
 */
window.addEventListener('keydown', event => {
    document.querySelectorAll('[data-md-accesskey]:not([data-md-accesskey=""])').forEach(obj => {
        const temp = obj.dataset.mdAccesskey.split('+');
        let useAlt = false;
        let useCtrl = false;
        let useShift = false;
        let key = null;
        for (let i = 0,len = temp.length; i < len; i++) {
            switch (temp[i]) {
                case 'alt':
                    useAlt = true;
                    break;
                case 'ctrl':
                    useCtrl = true;
                    break;
                case 'shift':
                    useShift = true;
                    break;
                default:
                    key = temp[i];
                    break;
            }
        }
        let count = 0;
        if (useAlt && event.altKey) {
            count++;
        }
        if (!useAlt && !event.altKey) {
            count++;
        }
        if (useCtrl && event.ctrlKey) {
            count++;
        }
        if (!useCtrl && !event.ctrlKey) {
            count++;
        }
        if (useShift && event.shiftKey) {
            count++;
        }
        if (!useShift && !event.shiftKey) {
            count++;
        }
        if (key === saltos.core.get_keyname(event)) {
            count++;
        }
        if (count === 4) {
            if (['button', 'a'].includes(obj.tagName.toLowerCase())) {
                obj.click();
                event.preventDefault();
            }
            if (['input', 'select', 'textarea'].includes(obj.tagName.toLowerCase())) {
                obj.focus();
                event.preventDefault();
            }
        }
    });
});

/**
 * Private saltos object helper
 *
 * This function returns the saltos object of a data input field, this object must be stored in
 * element.saltos and is used to store all features and internals added by the widgets to the
 * element, the returned object marks the element as data input field and contains the original
 * value and the default features, that can be replaced by the widget.
 *
 * @element => the element that you want to mark as data input field
 * @field   => the field used to create the element, used to get the original value
 *
 * Notes:
 *
 * The data input fields are used by functions such as saltos.driver.reset, saltos.app.get_data,
 * saltos.app.check_required, saltos.app.form_disabled and saltos.app.form_readonly.
 *
 * The widgets that are not data input fields must not use this function, they only need to
 * create the saltos object using element.saltos = {}.
 *
 * The widgets that are constructed using other widgets must not use this function, because
 * the element already contains the saltos object and it would be replaced, losing the features
 * added by the original widget.
 *
 * The returned object contains:
 *
 * @is_input       => true, used to identify the data input fields
 * @old_value      => the original value, updated by saltos.form.data when sync is enabled
 * @set_value      => function that receives the value and sets it in the element
 * @set_disabled   => function that receives a boolean and enables or disables the element, a
 *                    disabled element can not be used and is painted dimmed
 * @set_readonly   => function that receives a boolean and sets or removes the readonly mode of the
 *                    element, a readonly element can not be modified but can be focused, selected
 *                    and copied, and is painted like a normal element to be read easily
 * @get_data       => function that returns the current and the original values as [val, old],
 *                    normalized to allow to saltos.app.get_data to compare both values in a
 *                    reliable way
 * @check_required => function used by saltos.app.check_required that returns an object with
 *                    value (the value to check), color (the element to colorize), focus (the
 *                    element to focus) and extra (an optional function that receives the value,
 *                    used to colorize other elements)
 */
saltos.material.__saltos_helper = (element, field) => {
    // The selects, checkboxes, radios, files and colors have no native readonly mode, the readonly
    // attribute is set anyway and the actions that change the value are canceled while it exists,
    // the element can get the focus with the keyboard and can be read like a normal element
    const types = ['checkbox', 'radio', 'file', 'color'];
    if (element.tagName === 'SELECT' || types.includes(element.type)) {
        const cancel = event => {
            if (!element.hasAttribute('readonly')) {
                return;
            }
            if (event.type === 'keydown' && ['Tab', 'Shift', 'Escape'].includes(event.key)) {
                return;
            }
            event.preventDefault();
        };
        ['mousedown', 'click', 'keydown', 'dragover', 'drop'].forEach(type => {
            element.addEventListener(type, cancel);
        });
    }
    return {
        is_input: true,
        old_value: 'value' in field ? field.value : '',
        set_value: value => {
            element.value = value;
        },
        set_disabled: bool => {
            if (bool) {
                element.setAttribute('disabled', '');
            } else {
                element.removeAttribute('disabled');
            }
        },
        set_readonly: bool => {
            if (bool) {
                element.setAttribute('readonly', '');
            } else {
                element.removeAttribute('readonly');
            }
        },
        get_data: () => [element.value, element.saltos.old_value.toString()],
        check_required: () => ({
            value: element.value,
            color: element,
            focus: element,
        }),
    };
};
