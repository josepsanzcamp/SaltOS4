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
 * Bootstrap icons module
 *
 * The apps and the backend use the neutral names of the icons vocabulary of SaltOS, this file
 * maps these names to the Bootstrap Icons font included in lib/icons, the unknown names throw
 * an error
 */

/**
 * Icons
 *
 * This object maps the names of the icons vocabulary to the names of the Bootstrap Icons, the
 * Material render contains the same names in its own map
 */
saltos.bootstrap.__icons = {
    'badge':           'person-badge',
    'bell':            'bell',
    'bookmark':        'bookmark',
    'bookmark-add':    'bookmark-plus',
    'bookmark-check':  'bookmark-check',
    'bookmark-remove': 'bookmark-x',
    'bookmarks':       'bookmarks',
    'box':             'box-seam',
    'boxes':           'boxes',
    'bug':             'bug',
    'building':        'building',
    'calendar':        'calendar-event',
    'cart':            'cart',
    'chart':           'bar-chart',
    'check':           'check-lg',
    'checklist':       'list-check',
    'close':           'x-lg',
    'cloud':           'cloud',
    'cloud-upload':    'cloud-upload',
    'collection':      'collection',
    'credit-card':     'credit-card',
    'document':        'file-text',
    'double-left':     'chevron-double-left',
    'double-right':    'chevron-double-right',
    'external':        'box-arrow-up-right',
    'file':            'file-earmark-text',
    'filter':          'funnel',
    'folder':          'folder',
    'folder-add':      'folder-plus',
    'folder-move':     'folder-symlink',
    'folder-remove':   'folder-x',
    'forward':         'forward',
    'gear':            'gear',
    'group':           'people-fill',
    'hierarchy':       'diagram-3',
    'history':         'clock-history',
    'home':            'house',
    'key':             'key',
    'login':           'box-arrow-in-right',
    'mail':            'envelope',
    'menu':            'list',
    'move':            'arrows-move',
    'paperclip':       'paperclip',
    'pdf':             'filetype-pdf',
    'pencil':          'pencil',
    'people':          'people',
    'percent':         'percent',
    'person':          'person',
    'person-add':      'person-plus',
    'plug':            'plug',
    'plus':            'plus-lg',
    'question':        'patch-question',
    'receipt':         'receipt',
    'reply':           'reply',
    'reply-all':       'reply-all',
    'save':            'save',
    'search':          'search',
    'sliders':         'sliders',
    'tags':            'tags',
    'tools':           'tools',
    'trash':           'trash',
    'truck':           'truck',
    'verified':        'patch-check',
};

/**
 * Icon html
 *
 * This function returns the html code of an icon of the icons vocabulary, the element contains
 * the name of the icon in the data-icon attribute, used by the diagrams of the screens
 *
 * @name => the name of the icon
 */
saltos.bootstrap.__icon_html = name => {
    if (!(name in saltos.bootstrap.__icons)) {
        throw new Error(`Icon ${name} not found`);
    }
    return `<i class="bi bi-${saltos.bootstrap.__icons[name]}" data-icon="${name}"></i>`;
};

/**
 * Icon
 *
 * This function returns an icon element using the name of the icon of the icons vocabulary
 *
 * @name => the name of the icon
 */
saltos.bootstrap.icon = name => {
    return saltos.core.html(saltos.bootstrap.__icon_html(name));
};
