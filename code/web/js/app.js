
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
 * Application helper module
 *
 * This fie contains useful functions related to the main application, at the end of this file you
 * can see the main code that launch the application to be executed from the browser
 */

/**
 * Application helper object
 *
 * This object stores all application functions and data
 */
saltos.app = {};

/**
 * Modal function
 *
 * This function tries to implement a modal box, the main difference between the tipical alert
 * is that this alert allow to you to specify the title and a more complex message, but it only
 * shows one button to close it.
 *
 * @title   => title of the modal dialog
 * @message => message of the modal dialog
 * @extra   => object with array of buttons and color
 */
saltos.app.modal = (title, message, extra = {}) => {
    if (!('buttons' in extra)) {
        extra.buttons = [{
            label: 'Close',
            color: 'success',
            icon: 'close',
            autofocus: true,
            onclick: () => {},
        }];
    }
    if (!('color' in extra)) {
        extra.color = 'primary';
    }
    return saltos.gettext.render.modal({
        title: title,
        close: 'Close',
        body: message,
        footer: (() => {
            const obj = saltos.core.html('<div></div>');
            for (const key in extra.buttons) {
                (button => {
                    saltos.core.check_params(button, ['label',
                        'color', 'icon', 'autofocus', 'onclick']);
                    obj.append(saltos.gettext.render.field('button', {
                        label: button.label,
                        type: 'modal',
                        color: button.color,
                        icon: button.icon,
                        autofocus: button.autofocus,
                        onclick: () => {
                            button.onclick();
                            saltos.render.modal('close');
                        }
                    }));
                })(extra.buttons[key]);
            }
            return obj;
        })(),
        color: extra.color,
    });
};

/**
 * Toast function
 *
 * This function tries to implement a toast notice.
 *
 * @title   => title of the toast
 * @message => message of the toast
 * @extra   => object with array of buttons and color
 */
saltos.app.toast = (title, message, extra = {}) => {
    if (!('color' in extra)) {
        extra.color = 'success';
    }
    return saltos.gettext.render.toast({
        title: title,
        body: message,
        color: extra.color,
    });
};

/**
 * Show error helper
 *
 * This function allow to show a modal dialog with de details of an error
 */
saltos.app.show_error = error => {
    if (typeof error !== 'object') {
        document.body.append(saltos.render.raw_error(error));
        return;
    }
    if (!saltos.app.modal('Error', error.text, {color: 'danger'})) {
        saltos.app.toast('Error', error.text, {color: 'danger'});
    }
    const red = 'color:white;background:red';
    const reset = 'color:inherit;background:inherit';
    const array = [`%c${error.code}%c ${error.text}`, red, reset];
    console.log(...array);
};

/**
 * Check response helper
 *
 * This function is intended to process the response received by ajax requests and returns
 * if an error is detected in the response.
 */
saltos.app.check_response = response => {
    if (typeof response !== 'object') {
        saltos.app.show_error(response);
        return false;
    }
    let bool = true;
    if ('error' in response && typeof response.error === 'object') {
        saltos.app.show_error(response.error);
        bool = false;
    }
    if ('logout' in response && saltos.core.eval_bool(response.logout)) {
        saltos.window.send('saltos.app.logout');
        bool = false;
    }
    return bool;
};

/**
 * Send request helper
 *
 * This function allow to send requests to the server and process the response
 */
saltos.app.send_request = hash => {
    saltos.app.ajax({
        url: hash,
        success: response => {
            saltos.app.prefetch_cache([response]);
        },
    });
};

/**
 * Data helper object
 *
 * This object allow to the app to store the data of the prefetch feature
 */
saltos.app.__cache = {};

/**
 * Prefetch cache helper
 *
 * A response can depend on a shared cache entry (navbar, app javascript...)
 * instead of embedding its own content. This function resolves those cache
 * keys recursively, fetching and appending any unresolved one to responses
 * and marking it as loading until it arrives, so a concurrent call for the
 * same val waits instead of requesting it again (see saltos.form.cache).
 * Once every key is resolved, process_response is called with responses[0].
 */
saltos.app.prefetch_cache = (responses) => {
    for (const i in responses) {
        const response = responses[i];
        for (const key in response) {
            const key2 = saltos.core.fix_key(key);
            if (key2 === 'cache') {
                const val = response[key];
                if (!(val in saltos.app.__cache)) {
                    saltos.app.__cache[val] = 'loading';
                    saltos.app.ajax({
                        url: val,
                        success: response2 => {
                            saltos.app.__cache[val] = response2;
                            responses.push(response2);
                            saltos.app.prefetch_cache(responses);
                        },
                        // Allow a new try and release the waiters of this val
                        error: () => {
                            delete saltos.app.__cache[val];
                        },
                        abort: () => {
                            delete saltos.app.__cache[val];
                        },
                    });
                    return;
                }
            }
        }
    }
    saltos.app.process_response(responses[0]);
};

/**
 * Process response helper
 *
 * Iterates the response items, each key identifies the saltos.form.*
 * function to execute with its value as argument, running it synchronously
 * or asynchronously (awaiting it) depending on the function's type.
 */
saltos.app.process_response = async response => {
    for (let key in response) {
        const val = response[key];
        key = saltos.core.fix_key(key);
        if (typeof saltos.form[key] !== 'function') {
            throw new Error(`Response type ${key} not found`);
        }
        if (saltos.form[key].constructor.name === 'AsyncFunction') {
            await saltos.form[key](val);
        } else {
            saltos.form[key](val);
        }
    }
};

/**
 * Get data
 *
 * This function retrieves the data of the fields in the current layout. to do this it uses
 * the saltos.form.__form.fields that contains the list of all used fields in the layout, this
 * function can retrieve all fields or only the fields that contains differences between the
 * original data and the current data.
 *
 * @full => boolean to indicate if you want the entire form or only the differences
 */
saltos.app.get_data = full => {
    let data = {};
    for (const i in saltos.form.__form.fields) {
        const field = saltos.form.__form.fields[i];
        const obj = document.getElementById(field.id);
        if (!obj || !('saltos' in obj) || !obj.saltos.is_input) {
            continue;
        }
        // This trick allow to ignore fields used only for presentation purposes
        if ('ignore' in field && saltos.core.eval_bool(field.ignore)) {
            continue;
        }
        // Continue
        const [val, old] = obj.saltos.get_data();
        if (typeof val === 'object' && typeof old === 'object') {
            if (JSON.stringify(val) !== JSON.stringify(old) || full) {
                data[field.id] = val;
            }
        } else {
            if (val != old || full) {
                data[field.id] = val;
            }
        }
    }
    // This trick allow to do more pretty the structure of some composed fields
    data = saltos.app.__get_data_parser_helper(data);
    return data;
};

/**
 * Get data parse helper
 *
 * This function allow to join in an object the values that share the same prefix part of
 * the key, for example, if you have an object with two ventries (a.a and a.b), then the
 * resulted value will be an object a with two entries (a and b).
 *
 * @data => the contents of the object with data
 *
 * Notes:
 *
 * This function is used to allow the specification of multiples parameters, for example,
 * in the navbar widget where the widget expects an object for the brand configuration, too
 * is used by get_data to separate in a more pretty structure some fields as the details used
 * in the invoices.
 */
saltos.app.__get_data_parser_helper = data => {
    for (const key in data) {
        const id = key.split('.');
        if (id.length === 2) {
            const id0 = id[0];
            const id1 = id[1];
            const val = data[key];
            if (!(id0 in data)) {
                data[id0] = {};
            }
            data[id0][id1] = val;
            delete data[key];
        }
        if (id.length === 3) {
            const id0 = id[0];
            const id1 = id[1];
            const id2 = id[2];
            const val = data[key];
            if (!(id0 in data)) {
                data[id0] = {};
            }
            if (!(id1 in data[id0])) {
                data[id0][id1] = {};
            }
            data[id0][id1][id2] = val;
            delete data[key];
        }
    }
    return data;
};

/**
 * Checkbox ids
 *
 * Retrieve the selected checkboxes contained in an obj, useful for the checkboxes
 * that appear in the table widget.
 *
 * @obj => the object that contains the checkboxes, generally the table widget
 */
saltos.app.checkbox_ids = obj => {
    return saltos.render.checkbox_ids(obj);
};

/**
 * Check form
 *
 * This function tries to check if all required fields contain data, if the required field are
 * right, the is-valid class will be applied to all required elements and true is returned,
 * otherwise the is-invalid class will be added to the void required elements and false is
 * returned.
 */
saltos.app.check_required = () => {
    let obj = null;
    for (const i in saltos.form.__form.fields) {
        const field = saltos.form.__form.fields[i];
        if (!saltos.core.eval_bool(field.required)) {
            continue;
        }
        const item = document.getElementById(field.id);
        if (!item || !('saltos' in item) || !item.saltos.is_input) {
            continue;
        }
        const check = item.saltos.check_required();
        const value = check.value;
        const obj_color = check.color;
        const obj_focus = check.focus;
        // continue;
        saltos.render.set_valid(obj_color, obj_focus, value !== '');
        if (value === '' && !obj) {
            obj = obj_focus;
        }
        // The extra feature allow to the widgets to colorize other elements
        if ('extra' in check) {
            check.extra(value);
        }
    }
    if (obj) {
        obj.focus();
        return false;
    }
    return true;
};

/**
 * Form disabled
 *
 * This function disables or enables all the data input fields of the form, the disabled fields
 * can not be used at all and are painted dimmed, the view screens use form_readonly instead
 *
 * @bool => true to disable the fields, false to enable them
 */
saltos.app.form_disabled = bool => {
    for (const i in saltos.form.__form.fields) {
        const field = saltos.form.__form.fields[i];
        const obj = document.getElementById(field.id);
        if (!obj || !('saltos' in obj) || !obj.saltos.is_input) {
            continue;
        }
        if (bool) {
            obj.setAttribute('disabled', '');
        } else {
            obj.removeAttribute('disabled');
        }
        obj.saltos.set_disabled(bool);
    }
};

/**
 * Form readonly
 *
 * This function sets or removes the readonly mode of all the data input fields of the form, the
 * readonly fields can not be modified but can be focused, selected and copied, and are painted
 * like the normal fields to be read easily, used by the view screens instead of form_disabled,
 * that is reserved to the fields that can not be used at all, when the readonly mode is set, the
 * fields disabled by the layout are enabled to show them as readonly like the other fields
 *
 * @bool => true to set the readonly mode, false to remove it
 */
saltos.app.form_readonly = bool => {
    for (const i in saltos.form.__form.fields) {
        const field = saltos.form.__form.fields[i];
        const obj = document.getElementById(field.id);
        if (!obj || !('saltos' in obj) || !obj.saltos.is_input) {
            continue;
        }
        if (bool && obj.hasAttribute('disabled')) {
            obj.removeAttribute('disabled');
            obj.saltos.set_disabled(false);
        }
        if (typeof obj.saltos.set_readonly === 'function') {
            obj.saltos.set_readonly(bool);
        }
    }
};

/**
 * Ajax helper
 *
 * This function uses the saltos.core.ajax to implement the ajax feature, and in
 * this scope, tries to simplify the needed configuration by provide a compound of
 * defined features and code, intended to process the responses, the errors, to
 * add the token, the lang.
 *
 * @url     => url of the ajax call
 * @success => callback function for the success action (optional), it receives the data and
 *             the response, the response allows to call check_about when reload is false
 * @error   => callback function for the error action (optional)
 * @abort   => callback function for the abort action (optional)
 * @data    => data used in the body of the request
 * @proxy   => add the Proxy header with the value passed, intended to be used by the SaltOS PROXY
 * @loading => enable or disable the loading feature, true by default
 * @reload  => false to not reload the page when a new version of the server is detected, used
 *             by the requests that return a new token, the caller must call check_about after
 *             processing the response
 */
saltos.app.ajax = args => {
    if (!('url' in args)) {
        throw new Error(`Url not found`);
    }
    saltos.core.check_params(args, ['loading'], true);
    const temp = {
        url: 'api/?/' + args.url,
        success: (data, response) => {
            if (args.loading) {
                saltos.form.screen('unloading');
            }
            const proxy = response.headers.get('x-proxy-type');
            if (proxy === 'cache') {
                if (navigator.onLine) {
                    saltos.app.toast(T('Warning'),
                        T('Content served from cache because there is an issue with the server'),
                        {color: 'danger'});
                } else {
                    saltos.app.toast(T('Warning'),
                        T('Content served from cache because navigator is offline'),
                        {color: 'danger'});
                }
            }
            if (!saltos.app.check_response(data)) {
                if (typeof args.error === 'function') {
                    args.error(data);
                }
                return;
            }
            if (typeof args.success === 'function') {
                args.success(data, response);
            }
        },
        error: error => {
            if (args.loading) {
                saltos.form.screen('unloading');
            }
            let text = 'unknown';
            if (error.status !== undefined && error.statusText !== undefined) {
                text = error.status + ' ' + error.statusText;
            } else if (error.name !== undefined && error.message !== undefined) {
                text = error.name + ' ' + error.message;
            }
            saltos.app.show_error({
                text: text,
                code: saltos.core.__get_code_from_file_and_line(error.fileName, error.lineNumber),
            });
            if (typeof args.error === 'function') {
                args.error(error);
            }
        },
        abort: error => {
            if (args.loading) {
                saltos.form.screen('unloading');
            }
            if (typeof args.abort === 'function') {
                args.abort(error);
            }
        },
        token: saltos.token.get(),
        user_id: saltos.token.get_user_id(),
        lang: saltos.gettext.get(),
        abortable: true,
    };
    if ('data' in args) {
        temp.data = JSON.stringify(args.data);
        temp.method = 'post';
        temp.content_type = 'application/json';
    }
    if ('proxy' in args) {
        temp.proxy = args.proxy;
    }
    if ('reload' in args) {
        temp.reload = args.reload;
    }
    if (args.loading) {
        saltos.form.screen('loading');
    }
    return saltos.core.ajax(temp);
};

/**
 * Online message
 *
 * This function show a message when navigator detects an online/offline change
 */
window.addEventListener('online', event => {
    saltos.app.toast(T('Warning'), T('Navigator is online'), {color: 'success'});
});

/**
 * Offline message
 *
 * This function show a message when navigator detects an online/offline change
 */
window.addEventListener('offline', event => {
    saltos.app.toast(T('Warning'), T('Navigator is offline'), {color: 'danger'});
});

/**
 * Main app code
 *
 * This is the code that must to be executed to initialize all requirements of this module
 */
window.addEventListener('load', async event => {
    // Theme part
    if (!saltos.render.check_mode(saltos.render.get_mode())) {
        saltos.render.set_mode('auto');
    } else {
        saltos.render.set_mode(saltos.render.get_mode());
    }
    saltos.render.set_theme(saltos.render.get_theme());
    // Lang part
    if (!saltos.gettext.get()) {
        saltos.gettext.set(navigator.language);
    } else {
        saltos.gettext.set(saltos.gettext.get());
    }
    // Token part
    if (saltos.token.get()) {
        await saltos.authenticate.checktoken();
    }
    // Add the auto logout feature
    saltos.window.set_listener('saltos.app.logout', event => {
        saltos.autosave.save('detail');
        saltos.autosave.purge('detail');
        saltos.token.unset();
        saltos.app.send_request('app/login');
        saltos.favicon.run();
    });
    // Add the auto login feature
    saltos.window.set_listener('saltos.app.login', event => {
        saltos.form.screen('clear');
        saltos.hash.trigger();
        saltos.favicon.run();
    });
    // Hash part
    saltos.hash.trigger();
});
