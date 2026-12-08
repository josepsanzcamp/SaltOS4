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
 * Material icons module
 *
 * The apps and the backend use the names of the Bootstrap Icons set, this file maps these
 * names to the Material Symbols subset included in lib/symbols, the names without mapping
 * use the Bootstrap Icons font as fallback
 */

/**
 * Icons
 *
 * This object maps the names of the Bootstrap Icons to the names of the Material Symbols
 */
saltos.material.__icons = {
    'after':                'arrow_forward',
    'arrow-clockwise':      'refresh',
    'arrows-move':          'open_with',
    'bar-chart':            'bar_chart',
    'before':               'arrow_back',
    'bell':                 'notifications',
    'bookmark':             'bookmark',
    'bookmark-check':       'bookmark_added',
    'bookmark-plus':        'bookmark_add',
    'bookmark-x':           'bookmark_remove',
    'bookmarks':            'bookmarks',
    'box-arrow-in-right':   'login',
    'box-arrow-right':      'logout',
    'box-arrow-up-right':   'open_in_new',
    'box-seam':             'inventory_2',
    'boxes':                'category',
    'bug':                  'bug_report',
    'building':             'domain',
    'button':               'smart_button',
    'calendar':             'calendar_today',
    'calendar-event':       'event',
    'caret-down':           'arrow_drop_down',
    'caret-down-fill':      'arrow_drop_down',
    'caret-up':             'arrow_drop_up',
    'caret-up-fill':        'arrow_drop_up',
    'cart':                 'shopping_cart',
    'check-lg':             'check',
    'chevron-double-left':  'keyboard_double_arrow_left',
    'chevron-double-right': 'keyboard_double_arrow_right',
    'clock':                'schedule',
    'clock-history':        'schedule',
    'cloud':                'cloud',
    'cloud-upload':         'cloud_upload',
    'collection':           'collections_bookmark',
    'copy':                 'content_copy',
    'credit-card':          'credit_card',
    'diagram-3':            'account_tree',
    'download':             'download',
    'envelope':             'mail',
    'exclamation-triangle': 'warning',
    'eye':                  'visibility',
    'eye-slash':            'visibility_off',
    'file-earmark-text':    'request_quote',
    'file-text':            'description',
    'filetype-pdf':         'picture_as_pdf',
    'folder':               'folder',
    'folder-plus':          'create_new_folder',
    'folder-symlink':       'drive_file_move',
    'folder-x':             'folder_off',
    'forward':              'forward',
    'funnel':               'filter_alt',
    'gear':                 'settings',
    'grid':                 'apps',
    'grid-3x3-gap':         'apps',
    'house':                'home',
    'info-circle':          'info',
    'key':                  'key',
    'link':                 'link',
    'list':                 'menu',
    'list-check':           'checklist',
    'moon':                 'dark_mode',
    'palette':              'palette',
    'paperclip':            'attach_file',
    'patch-check':          'verified',
    'patch-question':       'help',
    'pencil':               'edit',
    'people':               'group',
    'people-fill':          'groups',
    'percent':              'percent',
    'person':               'person',
    'person-badge':         'badge',
    'person-plus':          'person_add',
    'plug':                 'power',
    'plus-lg':              'add',
    'printer':              'print',
    'receipt':              'receipt_long',
    'reply':                'reply',
    'reply-all':            'reply_all',
    'save':                 'save',
    'search':               'search',
    'sliders':              'tune',
    'star':                 'star',
    'sun':                  'light_mode',
    'tags':                 'sell',
    'three-dots':           'more_horiz',
    'three-dots-vertical':  'more_vert',
    'tools':                'build',
    'trash':                'delete',
    'truck':                'local_shipping',
    'upload':               'upload_file',
    'x-lg':                 'close',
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
 * Icon html
 *
 * This function returns the html code of an icon, the name can be a Bootstrap Icons name or a
 * Material Symbols name, the unknown names use the Bootstrap Icons font
 *
 * @name => the name of the icon
 */
saltos.material.__icon_html = name => {
    const symbol = name in saltos.material.__icons ? saltos.material.__icons[name] : name;
    if (symbol in saltos.material.__symbols) {
        return `<span class="md-icon" aria-hidden="true">${saltos.material.__symbols[symbol]}</span>`;
    }
    return `<i class="bi bi-${name}"></i>`;
};

/**
 * Icon
 *
 * This function returns an icon element using the name of the icon.
 *
 * @name => the name of the icon
 */
saltos.material.icon = name => {
    return saltos.core.html(saltos.material.__icon_html(name));
};
