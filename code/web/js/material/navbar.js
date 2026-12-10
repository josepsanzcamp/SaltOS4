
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
 * Material navbar module
 *
 * This file contains the navbar of the Material render: a top app bar with the toggle of the
 * navigation drawer, the brand, the title of the screen and the actions (the right menus), and
 * a navigation drawer with the left menus, where the dropdowns are shown as sections.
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
 * @items => contains an array with the objects that will be added to the navbar, the menus
 *           of type left go to the navigation drawer and the other items go to the top bar
 *
 * The class and style arguments are not allowed, an error is thrown if they are found.
 */
saltos.material.navbar = args => {
    saltos.core.check_params(args, ['brand'], {});
    saltos.material.__reject_class_style(args, 'navbar');
    saltos.material.__reject_class_style(args.brand, 'navbar brand');
    saltos.core.check_params(args, ['id', 'color', 'pos', 'shadow']);
    saltos.core.check_params(args.brand, ['label', 'image', 'alt', 'width', 'height', 'onclick']);
    saltos.core.check_params(args, ['items'], []);
    const obj = saltos.core.html(`
        <div class="md-navbar" id="${args.id}">
            <header class="md-topbar">
                <div class="md-topbar-brand"></div>
                <h1 class="md-topbar-title"></h1>
                <div class="md-topbar-extra"></div>
                <div class="md-topbar-actions"></div>
            </header>
            <nav class="md-drawer" aria-label="Navigation"></nav>
            <div class="md-drawer-scrim"></div>
        </div>
    `);
    const brand = obj.querySelector('.md-topbar-brand');
    if (args.brand.image !== '') {
        // The brand image is used as a mask painted with the primary color of the theme
        const img = saltos.core.html(`
            <span class="md-brand" role="img" aria-label="${args.brand.alt}"></span>
        `);
        img.style.maskImage = `url("${args.brand.image}")`;
        img.style.webkitMaskImage = `url("${args.brand.image}")`;
        // The proportion of the brand is the proportion of the image
        const probe = new Image();
        probe.onload = () => {
            img.style.aspectRatio = `${probe.naturalWidth} / ${probe.naturalHeight}`;
        };
        probe.src = args.brand.image;
        brand.append(img);
        if (args.brand.onclick !== '') {
            saltos.material.__onclick_helper(img, args.brand.onclick);
            img.style.cursor = 'pointer';
        }
    }
    if (args.brand.label !== '') {
        brand.append(saltos.core.html(`<span>${args.brand.label}</span>`));
    }
    const drawer = obj.querySelector('.md-drawer');
    const actions = obj.querySelector('.md-topbar-actions');
    for (const key in args.items) {
        const val = args.items[key];
        if (val.classList.contains('md-drawer-menu')) {
            drawer.append(val);
        } else {
            actions.append(val);
        }
    }
    if (drawer.children.length) {
        const toggle = saltos.material.__button_helper({
            class: 'md-topbar-toggle',
            color: 'none',
            icon: 'menu',
            onclick: () => saltos.material.__drawer_toggle(),
        }).querySelector('button');
        toggle.setAttribute('aria-label', 'Menu');
        obj.querySelector('.md-topbar').prepend(toggle);
        obj.querySelector('.md-drawer-scrim').addEventListener('click', () => {
            saltos.material.__drawer_toggle('closed');
        });
        saltos.material.__drawer_toggle(saltos.material.__drawer_default());
    } else {
        drawer.remove();
        obj.querySelector('.md-drawer-scrim').remove();
    }
    return obj;
};

/**
 * Drawer default helper
 *
 * This function returns the initial state of the navigation drawer: in the narrow screens the
 * drawer is modal and starts closed, in the wide screens the drawer is open or collapsed as a
 * navigation rail, using the state stored by the user, by default open only in the very wide
 * screens to keep the space of the screens with columns.
 */
saltos.material.__drawer_default = () => {
    if (!saltos.material.__drawer_wide()) {
        return 'closed';
    }
    const state = saltos.storage.getItem('saltos.material.drawer');
    if (state === 'open' || state === 'rail') {
        return state;
    }
    return window.matchMedia('(min-width: 1600px)').matches ? 'open' : 'rail';
};

/**
 * Drawer wide helper
 *
 * This function returns true if the screen is wide enough to show the drawer beside the contents.
 */
saltos.material.__drawer_wide = () => {
    return window.matchMedia('(min-width: 1200px)').matches;
};

/**
 * Drawer toggle helper
 *
 * This function changes the state of the navigation drawer, in the wide screens the drawer
 * switches between open and rail and the state is stored, in the narrow screens the drawer
 * switches between open and closed, without argument it toggles the current state.
 *
 * @state => open, rail or closed, undefined to toggle
 */
saltos.material.__drawer_toggle = state => {
    const wide = saltos.material.__drawer_wide();
    if (!['open', 'rail', 'closed'].includes(state)) {
        const open = document.body.classList.contains('md-drawer-open');
        state = open ? (wide ? 'rail' : 'closed') : 'open';
    }
    if (!wide && state === 'rail') {
        state = 'closed';
    }
    document.body.classList.toggle('md-drawer-open', state === 'open');
    document.body.classList.toggle('md-drawer-rail', state === 'rail');
    if (wide) {
        saltos.storage.setItem('saltos.material.drawer', state);
        // The widgets that follow the size of the window (charts, dashboard) must be updated
        window.dispatchEvent(new Event('resize'));
    }
};

/**
 * Initials helper
 *
 * This function returns the initials of a label, used by the items of the navigation drawer
 * that do not have an icon: the first letter of the first two words, or the first two letters
 * of the label if it only contains one word.
 *
 * @label => the label of the item
 */
saltos.material.__initials = label => {
    const words = label.replace(/<[^>]*>/g, '').trim().split(/\s+/).filter(item => item !== '');
    if (words.length > 1) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    if (words.length === 1) {
        return words[0].charAt(0).toUpperCase() + words[0].charAt(1).toLowerCase();
    }
    return '';
};

/**
 * Menu constructor helper
 *
 * This function creates a menu intended to be used in the navbar, the menus of type left are
 * shown in the navigation drawer, where the dropdowns are shown as sections that start with a
 * divider and the disabled items without onclick are shown as subheaders, the other menus are
 * shown in the top bar.
 *
 * @type      => the type of the menu (left or right)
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
saltos.material.menu = args => {
    saltos.material.__reject_class_style(args, 'menu');
    saltos.core.check_params(args, ['type', 'shadow', 'rounded']);
    saltos.core.check_params(args, ['menu'], []);
    if (args.type === 'left') {
        return saltos.material.__drawer_menu(args.menu);
    }
    return saltos.material.__topbar_menu(args.menu);
};

/**
 * Nav item helper
 *
 * This function returns an item of the navigation drawer
 *
 * @item => the item of the menu
 */
saltos.material.__nav_item = item => {
    saltos.core.check_params(item, ['label', 'icon', 'disabled', 'active', 'onclick', 'id', 'color']);
    let disabled = '';
    if (saltos.core.eval_bool(item.disabled)) {
        disabled = 'disabled';
    }
    let active = '';
    if (saltos.core.eval_bool(item.active)) {
        active = 'active';
    }
    const obj = saltos.core.html(`
        <button type="button" id="${item.id}" class="md-nav-item ${active}" ${disabled}>
            <span class="md-nav-label">${item.label}</span>
        </button>
    `);
    if (active) {
        obj.setAttribute('aria-current', 'page');
    }
    // The badge contains the icon of the item or its initials, using the color of the item
    let content = saltos.material.__initials(item.label);
    if (item.icon) {
        content = saltos.material.__icon_html(item.icon);
    }
    const badge = saltos.core.html(`<span class="md-nav-initials" aria-hidden="true">${content}</span>`);
    // The color of the app uses the same variants than the buttons of the dashboard
    if (item.color !== '') {
        const [color, opacity] = saltos.material.__check_color(item.color).split('-');
        badge.classList.add(saltos.material.__button_variant(color).replace('md-btn-', 'md-nav-'));
        if (opacity) {
            badge.style.opacity = opacity / 100;
        }
    }
    obj.prepend(badge);
    obj.setAttribute('data-bs-title', obj.querySelector('.md-nav-label').textContent.trim());
    saltos.material.__tooltip_helper(obj);
    if (!disabled) {
        saltos.material.__onclick_helper(obj, item.onclick);
        obj.addEventListener('click', () => {
            if (!saltos.material.__drawer_wide()) {
                saltos.material.__drawer_toggle('closed');
            }
        });
    }
    return obj;
};

/**
 * Drawer menu helper
 *
 * This function returns the contents of a left menu for the navigation drawer
 *
 * @menu => the array with the items of the menu
 */
saltos.material.__drawer_menu = menu => {
    const obj = saltos.core.html(`<div class="md-drawer-menu"></div>`);
    for (const key in menu) {
        const val = menu[key];
        saltos.core.check_params(val, ['label', 'onclick', 'disabled']);
        saltos.core.check_params(val, ['menu'], []);
        if (!val.menu.length) {
            obj.append(saltos.material.__nav_item(val));
            continue;
        }
        // The label of the dropdown is replaced by a divider, the subheaders name the groups
        const section = saltos.core.html(`
            <div class="md-nav-section" role="group" aria-label="${val.label}">
                <hr class="md-nav-divider"/>
            </div>
        `);
        for (const key2 in val.menu) {
            const val2 = val.menu[key2];
            saltos.core.check_params(val2, ['label', 'onclick', 'disabled', 'divider']);
            if (saltos.core.eval_bool(val2.divider)) {
                section.append(saltos.core.html(`<hr class="md-nav-divider"/>`));
            } else if (saltos.core.eval_bool(val2.disabled) && val2.onclick === '') {
                section.append(saltos.core.html(`<div class="md-nav-subheader">${val2.label}</div>`));
            } else {
                section.append(saltos.material.__nav_item(val2));
            }
        }
        obj.append(section);
    }
    return obj;
};

/**
 * Top bar menu helper
 *
 * This function returns the contents of a right menu for the top bar, the items with a menu
 * are shown as a button that opens a dropdown menu
 *
 * @menu => the array with the items of the menu
 */
saltos.material.__topbar_menu = menu => {
    const obj = saltos.core.html(`<div class="md-topbar-menu"></div>`);
    for (const key in menu) {
        const val = menu[key];
        saltos.core.check_params(val, ['label', 'icon',
            'disabled', 'active', 'onclick', 'menu_align', 'id']);
        saltos.core.check_params(val, ['menu'], []);
        if (!val.menu.length) {
            obj.append(saltos.material.__button_helper({
                id: val.id,
                label: val.label,
                icon: val.icon,
                color: 'none',
                disabled: val.disabled,
                onclick: val.onclick,
            }));
            continue;
        }
        const menu_end = saltos.material.__widget_class('menu_align', val.menu_align);
        const temp = saltos.core.html(`
            <div class="dropdown">
                <ul class="dropdown-menu md-menu ${menu_end}"></ul>
            </div>
        `);
        const button = saltos.material.__button_helper({
            id: val.id,
            label: val.label,
            icon: val.icon,
            color: 'none',
            disabled: val.disabled,
        }).querySelector('button');
        button.append(saltos.core.html(saltos.material.__symbol_html('arrow_drop_down')));
        temp.prepend(button);
        saltos.material.__menu_popover(button, temp.querySelector('ul'), menu_end !== '');
        for (const key2 in val.menu) {
            const val2 = val.menu[key2];
            saltos.core.check_params(val2, ['label', 'icon',
                'disabled', 'active', 'onclick', 'divider', 'id']);
            if (saltos.core.eval_bool(val2.divider)) {
                temp.querySelector('ul').append(saltos.core.html(`<li><hr class="dropdown-divider"/></li>`));
                continue;
            }
            let disabled2 = '';
            if (saltos.core.eval_bool(val2.disabled)) {
                disabled2 = 'disabled';
            }
            let active2 = '';
            if (saltos.core.eval_bool(val2.active)) {
                active2 = 'active';
            }
            const temp2 = saltos.core.html(`
                <li><button type="button" id="${val2.id}"
                    class="dropdown-item md-menu-item ${disabled2} ${active2}">
                    <span>${val2.label}</span>
                </button></li>`);
            if (val2.icon) {
                temp2.querySelector('button').prepend(saltos.material.icon(val2.icon));
            }
            if (!disabled2) {
                saltos.material.__onclick_helper(temp2, val2.onclick);
            }
            temp.querySelector('ul').append(temp2);
        }
        obj.append(temp);
    }
    return obj;
};

/**
 * Navbar title
 *
 * This function sets the title of the screen in the top bar, returns false if the navbar is
 * not found.
 *
 * @title => the text of the title, already translated
 */
saltos.material.navbar_title = title => {
    const navbar = document.getElementById('navbar');
    if (!navbar) {
        return false;
    }
    navbar.querySelector('.md-topbar-title').innerHTML = title;
    return true;
};

/**
 * Navbar extra
 *
 * This function sets the extra contents of the screen in the top bar, placed between the title
 * and the actions, the new contents replace the previous ones and the screen clear removes them,
 * returns false if the navbar is not found.
 *
 * @obj => the element used as extra contents, null to remove the current contents
 */
saltos.material.navbar_extra = obj => {
    const navbar = document.getElementById('navbar');
    if (!navbar) {
        return false;
    }
    saltos.core.destroy(navbar.querySelector('.md-topbar-extra'));
    navbar.querySelector('.md-topbar-extra').replaceChildren(...(obj ? [obj] : []));
    return true;
};
