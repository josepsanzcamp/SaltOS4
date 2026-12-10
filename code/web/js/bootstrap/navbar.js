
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
 * Bootstrap helper module
 *
 * This fie contains useful functions related to the bootstrap widgets, allow to create widgets and
 * other plugins suck as plots or rich editors
 */

/**
 * Navbar constructor helper
 *
 * This component creates a navbar intended to be used as header
 *
 * @id    => the id used by the object
 * @brand => contains an object with the label, image, width, height and onclick to be used
 * @color => the color of the widget (primary, secondary, success, danger, warning, info, none)
 * @pos   => position of the navbar, can be fixed-top, fixed-bottom, sticky-top, sticky-bottom
 * @shadow => the shadow of the navbar, a neutral value
 *
 * @label  => text used in the brand
 * @image  => filename of the brand image
 * @alt    => alt text used in the brand image
 * @width  => width of the brand image
 * @height => height of the brand image
 * @onclick   => callback function that is executed when the button is pressed
 *
 * @items => contains an array with the objects that will be added to the collapse
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.bootstrap.navbar = args => {
    saltos.core.check_params(args, ['brand'], {});
    saltos.bootstrap.__reject_class_style(args, 'navbar');
    saltos.bootstrap.__reject_class_style(args.brand, 'navbar brand');
    saltos.core.check_params(args, ['id', 'color', 'pos', 'shadow']);
    saltos.core.check_params(args.brand, ['label', 'image', 'alt', 'width', 'height', 'onclick']);
    saltos.core.check_params(args, ['items'], []);
    if (!args.color) {
        args.color = 'primary';
    }
    saltos.bootstrap.__check_color(args.color);
    let shadow = 'shadow-sm';
    if (args.shadow) {
        shadow = saltos.bootstrap.__widget_class('shadow', args.shadow);
    }
    const obj = saltos.core.html(`
        <nav class="navbar navbar-expand-md ${shadow} py-0
            bg-${args.color}-subtle ${args.pos}">
            <div class="container-fluid ps-0">
                <div class="navbar-brand py-0 me-1"></div>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#${args.id}" aria-controls="${args.id}"
                    aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse ps-2 ps-md-0" id="${args.id}">
                </div>
            </div>
        </nav>
    `);
    if (args.brand.image !== '') {
        obj.querySelector('.navbar-brand').append(saltos.core.html(`
            <img src="${args.brand.image}" alt="${args.brand.alt}"
                width="${args.brand.width}" height="${args.brand.height}"
                class="bg-${args.color}"/>
        `));
        // The render adds the space around the brand, a quarter of the height of the box, and
        // the image is contained in the box to keep its proportion
        const brand = obj.querySelector('.navbar-brand img');
        brand.style.objectFit = 'contain';
        brand.style.padding = `${Math.round(args.brand.height / 4)}px`;
        if (args.brand.onclick !== '') {
            const img = obj.querySelector('img');
            saltos.bootstrap.__onclick_helper(img, args.brand.onclick);
            img.style.cursor = 'pointer';
        }
    }
    if (args.brand.label !== '') {
        obj.querySelector('.navbar-brand').append(saltos.core.html(`
            ${args.brand.label}
        `));
    }
    for (const key in args.items) {
        const val = args.items[key];
        obj.querySelector('.collapse').append(val);
    }
    return obj;
};

/**
 * Menu constructor helper
 *
 * This function creates a menu intended to be used in the navbar
 *
 * @type      => the type of the menu, used to get the class of the main ul element
 * @menu      => an array with the follow elements:
 *
 * @label             => label of the menu
 * @id                => id used in the button element
 * @icon              => icon of the menu
 * @disabled          => this boolean allow to disable this menu entry
 * @active            => this boolean marks the option as active
 * @onclick           => the callback used when the user select the menu
 * @menu_align        => alignment of the dropdown menu, start (default) or end to open it from
 *                      the end to the start
 * @menu              => with this option, you can specify an array with the contents of the dropdown menu
 *
 * @label    => label of the menu
 * @id       => id used in the button element
 * @icon     => icon of the menu
 * @disabled => this boolean allow to disable this menu entry
 * @active   => this boolean marks the option as active
 * @onclick  => the callback used when the user select the menu
 * @divider  => you can set this boolean to true to convert the element into a divider
 */
saltos.bootstrap.menu = args => {
    saltos.bootstrap.__reject_class_style(args, 'menu');
    saltos.core.check_params(args, ['type', 'shadow', 'rounded']);
    saltos.core.check_params(args, ['menu'], []);
    const type = saltos.bootstrap.__widget_class('menu', args.type);
    const obj = saltos.core.html(`<ul class="${type}"></ul>`);
    obj.append(saltos.core.html(`
        <style>
            .dropdown-menu-scroll {
                max-height: calc(100vh - 100px);
                overflow-y: auto;
            }
        </style>
    `));
    let shadow = 'shadow-sm';
    if (args.shadow) {
        shadow = saltos.bootstrap.__widget_class('shadow', args.shadow);
    }
    let rounded = 'rounded';
    if (args.rounded) {
        rounded = saltos.bootstrap.__widget_class('rounded', args.rounded);
    }
    for (const key in args.menu) {
        const val = args.menu[key];
        saltos.core.check_params(val, ['label', 'icon',
            'disabled', 'active', 'onclick', 'menu_align', 'id']);
        saltos.core.check_params(val, ['menu'], []);
        let disabled = '';
        if (saltos.core.eval_bool(val.disabled)) {
            disabled = 'disabled';
        }
        let active = '';
        if (saltos.core.eval_bool(val.active)) {
            active = 'active';
        }
        if (val.menu.length) {
            const menu_end = saltos.bootstrap.__widget_class('menu_align', val.menu_align);
            const temp = saltos.core.html(`
                <li class="nav-item dropdown">
                    <button id="${val.id}" class="nav-link dropdown-toggle ${disabled} ${active}"
                        role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        ${val.label}
                    </button>
                    <ul class="dropdown-menu ${rounded} ${shadow} ${menu_end} dropdown-menu-scroll">
                    </ul>
                </li>
            `);
            saltos.bootstrap.__dropdown_helper(temp.querySelector('button'));
            if (val.icon) {
                temp.querySelector('button').prepend(saltos.bootstrap.icon(val.icon));
            }
            if (val.label && val.icon) {
                temp.querySelector('i').classList.add('me-1');
            }
            for (const key2 in val.menu) {
                const val2 = val.menu[key2];
                saltos.core.check_params(val2, ['label', 'icon',
                    'disabled', 'active', 'onclick', 'divider', 'id']);
                let disabled2 = '';
                if (saltos.core.eval_bool(val2.disabled)) {
                    disabled2 = 'disabled';
                }
                let active2 = '';
                if (saltos.core.eval_bool(val2.active)) {
                    active2 = 'active';
                }
                if (saltos.core.eval_bool(val2.divider)) {
                    const temp2 = saltos.core.html(`<li><hr class="dropdown-divider"></li>`);
                    temp.querySelector('ul').append(temp2);
                } else {
                    const temp2 = saltos.core.html(`
                        <li><button id="${val2.id}" class="dropdown-item ${disabled2} ${active2}">
                            ${val2.label}
                        </button></li>`);
                    if (val2.icon) {
                        temp2.querySelector('button').prepend(
                            saltos.bootstrap.icon(val2.icon));
                    }
                    if (val2.label && val2.icon) {
                        temp2.querySelector('i').classList.add('me-1');
                    }
                    if (!saltos.core.eval_bool(val2.disabled)) {
                        saltos.bootstrap.__onclick_helper(temp2, val2.onclick);
                    }
                    temp.querySelector('ul').append(temp2);
                }
            }
            obj.append(temp);
        } else {
            const temp = saltos.core.html(`
                <li class="nav-item">
                    <button id="${val.id}" class="nav-link ${disabled} ${active}">${val.label}</button>
                </li>
            `);
            if (val.icon) {
                temp.querySelector('button').prepend(saltos.bootstrap.icon(val.icon));
            }
            if (val.label && val.icon) {
                temp.querySelector('i').classList.add('me-1');
            }
            if (!saltos.core.eval_bool(val.disabled)) {
                saltos.bootstrap.__onclick_helper(temp, val.onclick);
            }
            obj.append(temp);
        }
    }
    return obj;
};

/**
 * Navbar title
 *
 * This function sets the title of the screen in the navbar, the title is added in the middle
 * of the navbar using different sizes depending on the size of the screen, returns false if
 * the navbar is not found.
 *
 * @title => the text of the title, already translated
 */
saltos.bootstrap.navbar_title = title => {
    const navbar = document.getElementById('navbar');
    if (!navbar) {
        return false;
    }
    const obj = document.getElementById('title1');
    if (!obj) {
        const container = navbar.closest('.container-fluid');
        const brand = container.querySelector('.navbar-brand');
        const collapse = container.querySelector('.navbar-collapse');
        const extra = 'position-absolute top-50 start-50 translate-middle';
        const title1 = saltos.core.html(`
            <h4 id="title1" class="d-none d-xl-block ${extra} my-auto"/>
        `);
        const title2 = saltos.core.html(`
            <h5 id="title2" class="d-none d-md-block d-xl-none my-auto"/>
        `);
        const title3 = saltos.core.html(`
            <h6 id="title3" class="d-none d-sm-block d-md-none my-auto"/>
        `);
        container.insertBefore(title1, brand.nextSibling);
        collapse.insertBefore(title2, collapse.lastChild);
        container.insertBefore(title3, brand.nextSibling);
    }
    for (let i = 1; i <= 3; i++) {
        const obj = document.getElementById(`title${i}`);
        if (obj) {
            obj.innerHTML = title;
        }
    }
    return true;
};

/**
 * Navbar extra
 *
 * This function sets the extra contents of the screen in the navbar, placed as the first item
 * of the right menu, the new contents replace the previous ones and the screen clear removes
 * them, returns false if the navbar is not found.
 *
 * @obj => the element used as extra contents, null to remove the current contents
 */
saltos.bootstrap.navbar_extra = obj => {
    const navbar = document.getElementById('navbar');
    if (!navbar) {
        return false;
    }
    let extra = document.getElementById('extra1');
    if (!extra && !obj) {
        return true;
    }
    if (!extra) {
        extra = saltos.core.html(`
            <li id="extra1" class="nav-item d-flex align-items-center gap-3 me-3"></li>
        `);
        navbar.lastChild.prepend(extra);
    }
    saltos.core.destroy(extra);
    extra.replaceChildren(...(obj ? [obj] : []));
    if (obj) {
        obj.classList.add('d-flex', 'align-items-center', 'gap-3');
    }
    return true;
};
