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
 * Material icons module
 *
 * The apps and the backend use the neutral names of the icons vocabulary of SaltOS, this file
 * maps these names to the Material Symbols subset included in lib/symbols, the unknown names
 * throw an error
 */

/**
 * Icons
 *
 * This object maps the names of the icons vocabulary to the names of the Material Symbols
 */
saltos.material.__icons = {
    'badge':           'badge',
    'bell':            'notifications',
    'bookmark':        'bookmark',
    'bookmark-add':    'bookmark_add',
    'bookmark-check':  'bookmark_added',
    'bookmark-remove': 'bookmark_remove',
    'bookmarks':       'bookmarks',
    'box':             'inventory_2',
    'boxes':           'category',
    'bug':             'bug_report',
    'building':        'domain',
    'calendar':        'event',
    'cart':            'shopping_cart',
    'chart':           'bar_chart',
    'check':           'check',
    'checklist':       'checklist',
    'close':           'close',
    'cloud':           'cloud',
    'cloud-upload':    'cloud_upload',
    'code':            'code',
    'collection':      'collections_bookmark',
    'credit-card':     'credit_card',
    'document':        'description',
    'double-left':     'keyboard_double_arrow_left',
    'double-right':    'keyboard_double_arrow_right',
    'external':        'open_in_new',
    'file':            'request_quote',
    'filter':          'filter_alt',
    'filter-off':      'filter_alt_off',
    'folder':          'folder',
    'folder-add':      'create_new_folder',
    'folder-move':     'drive_file_move',
    'folder-remove':   'folder_off',
    'forward':         'forward',
    'gear':            'settings',
    'group':           'groups',
    'hierarchy':       'account_tree',
    'history':         'schedule',
    'home':            'home',
    'key':             'key',
    'label':           'label',
    'login':           'login',
    'logout':          'logout',
    'mail':            'mail',
    'menu':            'menu',
    'move':            'open_with',
    'paperclip':       'attach_file',
    'pdf':             'picture_as_pdf',
    'pencil':          'edit',
    'people':          'group',
    'percent':         'percent',
    'person':          'person',
    'person-add':      'person_add',
    'plug':            'power',
    'plus':            'add',
    'question':        'help',
    'receipt':         'receipt_long',
    'reply':           'reply',
    'reply-all':       'reply_all',
    'save':            'save',
    'search':          'search',
    'sliders':         'tune',
    'sync':            'sync',
    'tags':            'sell',
    'tools':           'build',
    'trash':           'delete',
    'truck':           'local_shipping',
    'verified':        'verified',
};

/**
 * Symbols
 *
 * This object contains the codepoint of each symbol of the subset, see lib/symbols/names.txt
 */
saltos.material.__symbols = {
    account_tree:                '\u{e97a}',
    add:                         '\u{e145}',
    apps:                        '\u{e5c3}',
    arrow_back:                  '\u{e5c4}',
    arrow_downward:              '\u{e5db}',
    arrow_drop_down:             '\u{e5c5}',
    arrow_drop_up:               '\u{e5c7}',
    arrow_forward:               '\u{e5c8}',
    arrow_upward:                '\u{e5d8}',
    attach_file:                 '\u{e226}',
    badge:                       '\u{ea67}',
    bar_chart:                   '\u{e26b}',
    bookmark:                    '\u{e8e7}',
    bookmark_add:                '\u{e598}',
    bookmark_added:              '\u{e599}',
    bookmark_remove:             '\u{e59a}',
    bookmarks:                   '\u{e98b}',
    bug_report:                  '\u{e868}',
    build:                       '\u{f8cd}',
    calendar_today:              '\u{e935}',
    cancel:                      '\u{e888}',
    category:                    '\u{e72c}',
    check:                       '\u{e668}',
    check_box:                   '\u{e9de}',
    check_box_outline_blank:     '\u{e835}',
    check_circle:                '\u{f0be}',
    checklist:                   '\u{e6b1}',
    chevron_left:                '\u{e5cb}',
    chevron_right:               '\u{e5cc}',
    close:                       '\u{e5cd}',
    cloud:                       '\u{f15c}',
    cloud_off:                   '\u{e2c1}',
    cloud_upload:                '\u{e2c3}',
    code:                        '\u{e86f}',
    collections_bookmark:        '\u{e431}',
    content_copy:                '\u{e14d}',
    contrast:                    '\u{eb37}',
    create_new_folder:           '\u{e2cc}',
    credit_card:                 '\u{e8a1}',
    dark_mode:                   '\u{e51c}',
    delete:                      '\u{e92e}',
    description:                 '\u{e873}',
    domain:                      '\u{e7ee}',
    download:                    '\u{f090}',
    drag_indicator:              '\u{e945}',
    drive_file_move:             '\u{e9a1}',
    edit:                        '\u{f097}',
    error:                       '\u{f8b6}',
    event:                       '\u{e878}',
    expand_less:                 '\u{e5ce}',
    expand_more:                 '\u{e5cf}',
    filter_alt:                  '\u{ef4f}',
    filter_alt_off:              '\u{eb32}',
    filter_list:                 '\u{e152}',
    folder:                      '\u{e2c7}',
    folder_off:                  '\u{eb83}',
    forward:                     '\u{f57a}',
    group:                       '\u{ea21}',
    groups:                      '\u{f233}',
    help:                        '\u{e8fd}',
    history:                     '\u{e8b3}',
    home:                        '\u{e9b2}',
    info:                        '\u{e88e}',
    inventory_2:                 '\u{e1a1}',
    key:                         '\u{e73c}',
    keyboard_double_arrow_left:  '\u{eac3}',
    keyboard_double_arrow_right: '\u{eac9}',
    label:                       '\u{e893}',
    light_mode:                  '\u{e518}',
    link:                        '\u{e250}',
    list:                        '\u{e896}',
    list_alt:                    '\u{e0ee}',
    local_shipping:              '\u{e558}',
    location_on:                 '\u{f1db}',
    login:                       '\u{ea77}',
    logout:                      '\u{e9ba}',
    mail:                        '\u{e159}',
    menu:                        '\u{e5d2}',
    more_horiz:                  '\u{e5d3}',
    more_vert:                   '\u{e5d4}',
    notes:                       '\u{e26c}',
    notifications:               '\u{e7f5}',
    open_in_new:                 '\u{e89e}',
    open_with:                   '\u{e89f}',
    palette:                     '\u{e40a}',
    payments:                    '\u{ef63}',
    percent:                     '\u{eb58}',
    person:                      '\u{f0d3}',
    person_add:                  '\u{ea4d}',
    picture_as_pdf:              '\u{e415}',
    power:                       '\u{e63c}',
    print:                       '\u{e8ad}',
    radio_button_checked:        '\u{e837}',
    radio_button_unchecked:      '\u{e836}',
    receipt_long:                '\u{ef6e}',
    refresh:                     '\u{e5d5}',
    reply:                       '\u{e15e}',
    reply_all:                   '\u{e15f}',
    request_quote:               '\u{f1b6}',
    save:                        '\u{e161}',
    schedule:                    '\u{efd6}',
    search:                      '\u{ef7a}',
    sell:                        '\u{f05b}',
    settings:                    '\u{e8b8}',
    shopping_cart:               '\u{e8cc}',
    smart_button:                '\u{f1c1}',
    star:                        '\u{f09a}',
    sync:                        '\u{e627}',
    toggle_off:                  '\u{e9f5}',
    toggle_on:                   '\u{e9f6}',
    tune:                        '\u{e429}',
    upload_file:                 '\u{e9fc}',
    verified:                    '\u{ef76}',
    visibility:                  '\u{e8f4}',
    visibility_off:              '\u{e8f5}',
    warning:                     '\u{f083}',
};

/**
 * Symbol html
 *
 * This function returns the html code of a symbol of the subset, it is used by the render to
 * paint its own icons, as the arrows of the menus or the close buttons
 *
 * @symbol => the name of the Material Symbol
 * @name   => the name of the icon of the icons vocabulary, stored in the data-icon attribute
 */
saltos.material.__symbol_html = (symbol, name = '') => {
    if (!(symbol in saltos.material.__symbols)) {
        throw new Error(`Symbol ${symbol} not found`);
    }
    const data = name !== '' ? ` data-icon="${name}"` : '';
    return `<span class="md-icon" aria-hidden="true"${data}>${saltos.material.__symbols[symbol]}</span>`;
};

/**
 * Icon html
 *
 * This function returns the html code of an icon of the icons vocabulary, the element contains
 * the name of the icon in the data-icon attribute, used by the diagrams of the screens
 *
 * @name => the name of the icon
 */
saltos.material.__icon_html = name => {
    if (!(name in saltos.material.__icons)) {
        throw new Error(`Icon ${name} not found`);
    }
    return saltos.material.__symbol_html(saltos.material.__icons[name], name);
};

/**
 * Icon
 *
 * This function returns an icon element using the name of the icon of the icons vocabulary
 *
 * @name => the name of the icon
 */
saltos.material.icon = name => {
    return saltos.core.html(saltos.material.__icon_html(name));
};
