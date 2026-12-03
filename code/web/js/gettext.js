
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
 * Gettext helper module
 *
 * This fie contains useful functions related to gettext funcionality, allow to manage the
 * SaltOS translations using a merged system of the unix locales and the old SaltOS translations
 * system.
 */

/**
 * Gettext helper object
 *
 * This object stores all gettext functions to get and set data using the localStorage
 */
saltos.gettext = {
    cache: {
        app: '',
        lang: '',
        locale: {},
    },
};

/**
 * Get gettext function
 *
 * This function returns the gettext stored in the localStorage
 */
saltos.gettext.get = () => {
    return saltos.storage.getItem('saltos.gettext.lang');
};

/**
 * Get Short gettext function
 *
 * This function returns the short version of gettext stored in the localStorage
 */
saltos.gettext.get_short = () => {
    return saltos.storage.getItem('saltos.gettext.short');
};

/**
 * Set gettext function
 *
 * This function sets the gettext stored in the localStorage
 *
 * @gettext      => the gettext that you want to store in the localStorage
 */
saltos.gettext.set = lang => {
    lang = lang.replace('-', '_');
    const short = lang.split('_').at(0);
    document.documentElement.setAttribute('lang', short);
    saltos.storage.setItem('saltos.gettext.lang', lang);
    saltos.storage.setItem('saltos.gettext.short', short);
};

/**
 * Unset gettext and expires_at
 *
 * This function removes the gettext and expires_at in the localStorage
 */
saltos.gettext.unset = () => {
    saltos.storage.removeItem('saltos.gettext.lang');
    saltos.storage.removeItem('saltos.gettext.short');
};

/**
 * Get Text function
 *
 * This function replaces the gettext abreviation _() using the SaltOS gettext
 * feature, is based in the original system of the old SaltOS with improvements
 * to do more open as the GNU gettext
 *
 * @text => The text that you want to translate
 *
 * Notes:
 *
 * This function uses multiples locales at same time, SaltOS provides a basic set of
 * usefull strings and each application can add and overwrite more strings, this is
 * the same feature that old SaltOS provides
 */
saltos.gettext.T = text => {
    if (typeof text !== 'string') {
        throw new Error('Unknown gettext typeof ' + typeof text);
    }
    const app = saltos.gettext.cache.app;
    const lang = saltos.gettext.cache.lang;
    const locale = saltos.gettext.cache.locale;
    const hash = saltos.core.encode_bad_chars(text);
    if (app in locale) {
        if (lang in locale[app]) {
            if (hash in locale[app][lang]) {
                return locale[app][lang][hash];
            }
        }
    }
    if (lang in locale) {
        if (hash in locale[lang]) {
            return locale[lang][hash];
        }
    }
    return text;
};

/**
 * T function
 *
 * This line allow to publish the saltos.gettext.T function in the global scope
 */
window.T = saltos.gettext.T;

/**
 * Bootstrap gettext object
 *
 * This object stores some bootstrap overloads that allow to other modules to
 * access to the bootstrap modules using the gettext feature and translating
 * texts.
 */
saltos.gettext.render = {};

/**
 * Bootstrap field overload
 *
 * This function overload the saltos.render.field funtion to add gettext
 * features to the arguments depending the widget.
 *
 * @widget => the name of the widget passed to the original render function
 * @field  => the specification of the widget passed to the original render function
 */
saltos.gettext.render.field = (widget, field) => {
    // The follow fix was copied from saltos.render.field
    // Fix when some attributes need the fix_key feature
    for (const key in field) {
        const new_key = saltos.core.fix_key(key);
        if (new_key !== key && !(new_key in field)) {
            field[new_key] = field[key];
            delete field[key];
        }
    }
    // For all general bootstrap widgers
    const props = ['label', 'tooltip', 'placeholder'];
    for (const i in props) {
        if (props[i] in field) {
            field[props[i]] = T(field[props[i]]);
        }
    }
    // Only for table widgets
    if (widget === 'table') {
        if ('header' in field) {
            for (const key in field.header) {
                field.header[key] = saltos.core.join_attr_value(field.header[key]);
                const val = field.header[key];
                if (typeof val === 'object' && val !== null) {
                    field.header[key].label = T(val.label);
                } else {
                    field.header[key] = T(val);
                }
            }
        }
        if ('actions' in field) {
            for (const key in field.actions) {
                field.actions[key] = saltos.core.join_attr_value(field.actions[key]);
                const val = field.actions[key];
                const props = ['label', 'tooltip'];
                for (const i in props) {
                    if (props[i] in val) {
                        field.actions[key][props[i]] =
                            T(field.actions[key][props[i]]);
                    }
                }
            }
        }
        if ('data' in field) {
            for (const key in field.data) {
                const val = field.data[key];
                if ('actions' in val) {
                    for (const key2 in val.actions) {
                        const val2 = val.actions[key2];
                        const props = ['label', 'tooltip'];
                        for (const i in props) {
                            if (props[i] in val2) {
                                field.data[key].actions[key2][props[i]] =
                                    T(field.data[key].actions[key2][props[i]]);
                            }
                        }
                    }
                }
            }
        }
        if ('footer' in field) {
            if (typeof field.footer === 'object') {
                for (const key in field.footer) {
                    const val = field.footer[key];
                    if (typeof val === 'object' && val !== null) {
                        field.footer[key].value = T(val.value);
                    } else {
                        field.footer[key] = T(val);
                    }
                }
            }
            if (typeof field.footer === 'string') {
                field.footer = T(field.footer);
            }
        }
    }
    // Only for table and list widgets
    if (['table', 'list', 'jstree'].includes(widget)) {
        const props = ['nodata'];
        for (const i in props) {
            if (props[i] in field) {
                field[props[i]] = T(field[props[i]]);
            }
        }
    }
    // Only for select and multiselect widgets
    if (['select', 'multiselect'].includes(widget)) {
        if ('rows' in field) {
            for (const key in field.rows) {
                field.rows[key] = saltos.core.join_attr_value(field.rows[key]);
                const val = field.rows[key];
                if ('label' in val) {
                    field.rows[key].label = T(val.label);
                }
            }
        }
    }
    // Only for jspreadsheet widgets
    if (widget === 'jspreadsheet') {
        if ('columns' in field) {
            for (const key in field.columns) {
                const val = field.columns[key];
                if (typeof val === 'object' && 'title' in val) {
                    field.columns[key].title = T(val.title);
                }
            }
        }
    }
    // Only for alert widgets
    if (widget === 'alert') {
        const props = ['title', 'text', 'body'];
        for (const i in props) {
            if (props[i] in field) {
                field[props[i]] = T(field[props[i]]);
            }
        }
    }
    // Only for dropdown widgets
    if (widget === 'dropdown') {
        if ('menu' in field) {
            for (const key in field.menu) {
                field.menu[key] = saltos.core.join_attr_value(field.menu[key]);
                const val = field.menu[key];
                const props = ['label', 'tooltip'];
                for (const i in props) {
                    if (props[i] in val) {
                        field.menu[key][props[i]] = T(field.menu[key][props[i]]);
                    }
                }
            }
        }
    }
    return saltos.render.field(widget, field);
};

/**
 * Bootstrap modal overload
 *
 * This function overload the saltos.render.modal funtion to add gettext
 * features to the arguments
 *
 * @arg => the argument passed to the original bootstrap function
 */
saltos.gettext.render.modal = args => {
    const props = ['title', 'close', 'body', 'footer'];
    for (const i in props) {
        if (props[i] in args) {
            if (typeof args[props[i]] === 'string') {
                args[props[i]] = T(args[props[i]]);
            }
        }
    }
    return saltos.render.modal(args);
};

/**
 * Bootstrap zone show overload
 *
 * This function overload the saltos.render.zone_show funtion to add gettext
 * features to the arguments
 *
 * @category => the category of contents
 * @args     => the texts used by the dialog, as the close text
 */
saltos.gettext.render.zone_show = (category, args = {}) => {
    if ('close' in args && typeof args.close === 'string') {
        args.close = T(args.close);
    }
    return saltos.render.zone_show(category, args);
};

/**
 * Bootstrap toast overload
 *
 * This function overload the saltos.render.toast funtion to add gettext
 * features to the arguments
 *
 * @arg => the argument passed to the original bootstrap function
 */
saltos.gettext.render.toast = args => {
    const props = ['title', 'subtitle', 'close', 'body'];
    for (const i in props) {
        if (props[i] in args) {
            if (typeof args[props[i]] === 'string') {
                args[props[i]] = T(args[props[i]]);
            }
        }
    }
    return saltos.render.toast(args);
};

/**
 * Bootstrap menu overload
 *
 * This function overload the saltos.render.menu funtion to add gettext
 * features to the arguments
 *
 * @arg => the argument passed to the original bootstrap function
 */
saltos.gettext.render.menu = args => {
    if ('menu' in args) {
        for (const key in args.menu) {
            const val = args.menu[key];
            if ('label' in val) {
                args.menu[key].label = T(val.label);
            }
            if ('menu' in val) {
                for (const key2 in val.menu) {
                    const val2 = val.menu[key2];
                    if ('label' in val2) {
                        args.menu[key].menu[key2].label = T(val2.label);
                    }
                }
            }
        }
    }
    return saltos.render.menu(args);
};

/**
 * Bootstrap offcanvas overload
 *
 * This function overload the saltos.render.offcanvas funtion to add gettext
 * features to the arguments
 *
 * @arg => the argument passed to the original bootstrap function
 */
saltos.gettext.render.offcanvas = args => {
    const props = ['title', 'close', 'body'];
    for (const i in props) {
        if (props[i] in args) {
            if (typeof args[props[i]] === 'string') {
                args[props[i]] = T(args[props[i]]);
            }
        }
    }
    return saltos.render.offcanvas(args);
};
