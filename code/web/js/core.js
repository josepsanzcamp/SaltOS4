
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
 * Core helper module
 *
 * This fie contains useful functions related to the core application, provides the low level features
 * for manage errors, logs, manipulates html and DOM objects, manage ajax requests, and more things
 */

/**
 * Core helper object
 *
 * This object stores all core functions and data
 */
saltos.core = {};

/**
 * Error management
 *
 * This function allow to SaltOS to log in server the javascript errors produced in the
 * client's browser
 *
 * @message => the error message
 * @source  => the filename where the error was triggered
 * @lineno  => the line number where the error was triggered
 * @colno   => the column number where the error was triggered
 * @stack   => the backtrace stack of all execution until the error
 *
 * Notes:
 *
 * This function is called from some addEventListeners, the original was the error event
 * but when change the ajax requests from xhr to fetch to setup the proxy feature, the
 * errors was mapped by the event unhandledrejection.
 */
saltos.core.adderror = async (message, source, lineno, colno, stack) => {
    const data = {
        jserror: message,
        details: `Error on file ${source}:${lineno}:${colno}, userAgent is ${navigator.userAgent}`,
        backtrace: 'unknown',
    };
    let finished = false;
    // Some errors have no stack, and the hash of the querystring of the files can contain
    // slashes, that break the paths of their source maps, so the hash is removed
    if (typeof stack === 'string' && stack !== '') {
        stack = stack.replace(/\?sha384-[\w+/=]+/g, '');
        window.sourceMappedStackTrace.mapStackTrace(stack, mappedStack => {
            mappedStack = mappedStack.map(line => line.trim());
            data.backtrace = mappedStack.join('\n');
            finished = true;
        }, {
            filter: line => !line.includes(' > '),
        });
    } else {
        finished = true;
    }
    // If the mapping never finishes, the error is sent with the unknown backtrace
    await saltos.core.wait_for(() => finished, 60000);
    saltos.core.ajax({
        url: 'api/?/add/error',
        data: JSON.stringify(data),
        method: 'post',
        content_type: 'application/json',
        proxy: 'network,queue',
        token: saltos.token.get(),
        user_id: saltos.token.get_user_id(),
        lang: saltos.gettext.get(),
    });
};

/**
 * Old error handler
 *
 * This code allow to capture the old errors triggered outside the fetch requests
 */
window.addEventListener('error', event => {
    let backtrace = 'unknown';
    if (event.error && 'stack' in event.error) {
        backtrace = event.error.stack;
    }
    saltos.core.adderror(
        event.message,
        event.filename,
        event.lineno,
        event.colno,
        backtrace
    );
});

/**
 * New error handler
 *
 * This code allow to capture the new errors triggered inside the fetch requests
 */
window.addEventListener('unhandledrejection', event => {
    let backtrace = 'unknown';
    if (event.reason && 'stack' in event.reason) {
        backtrace = event.reason.stack;
    }
    saltos.core.adderror(
        event.reason.name + ': ' + event.reason.message,
        event.reason.fileName,
        event.reason.lineNumber,
        event.reason.columnNumber,
        backtrace
    );
});

/**
 * Log management
 *
 * This function allow to send messages to the addlog of the server side, requires an argument:
 *
 * @msg => the message that do you want to log on the server log file
 */
saltos.core.addlog = msg => {
    const data = {
        msg: msg,
    };
    saltos.core.ajax({
        url: 'api/?/add/log',
        data: JSON.stringify(data),
        method: 'post',
        content_type: 'application/json',
        proxy: 'network,queue',
        token: saltos.token.get(),
        user_id: saltos.token.get_user_id(),
        lang: saltos.gettext.get(),
    });
};

/**
 * Check params
 *
 * This function allow to prepare parameters to be used by other functions, the main idea
 * is that the other functions can access to properties of an object without getting errors
 * caused by the nonexistence, to do this, checks for the existence of all params in the obj
 * and if some param is not found, then define it using the default value passed:
 *
 * @obj    => the object that contains the arguments, for example
 * @params => an array with the arguments that must to exists
 * @value  => the default value used if an argument doesn't exists
 */
saltos.core.check_params = (obj, params, value = '') => {
    for (const key in params) {
        if (!(params[key] in obj)) {
            obj[params[key]] = value;
        } else if (obj[params[key]] === undefined) {
            obj[params[key]] = value;
        }
    }
};

/**
 * UniqID
 *
 * This function generates an unique id formed by the word 'id' and a number that can take
 * values between 0 and 999999, useful when some widget requires an id and the user don't
 * provide it to the widget constructor
 */
saltos.core.uniqid = () => {
    return 'id' + Math.random().toString(36).substr(2);
};

/**
 * When visible
 *
 * This function allow to execute some code when the object is visible, useful for third part
 * widgets as joditeditor or codemirror that requires a rendered environemt to initialize their
 * code and paint the widget correctly
 *
 * @obj  => the object that do you want to monitorize the visibility
 * @fn   => the callback that you want to execute
 * @args => the arguments passed to the callback when execute it
 *
 * Notes:
 *
 * As an extra feature, the object can be an string containing the id of the object, intended
 * to be used when the object not exists at the moment to call this function
 */
saltos.core.when_visible = (obj, fn, args) => {
    let id;
    if (typeof obj === 'object') {
        // Check for the id existence
        if (!obj.getAttribute('id')) {
            obj.setAttribute('id', saltos.core.uniqid());
        }
        id = obj.getAttribute('id');
    } else if (typeof obj === 'string') {
        id = obj;
    } else {
        throw new Error('Unknown when_visible obj typeof ' + typeof obj);
    }
    // Launch the interval each millisecond, the idea is wait until found
    // the object and then, validate that not dissapear and wait until the
    // object is visible to execute the fn(args)
    // The wait until found has a limit, as in saltos.core.wait_for, but the
    // interval is maintained to keep this function synchronous
    let step = 1;
    const limit = Date.now() + 60000;
    const interval = setInterval(() => {
        const obj2 = document.getElementById(id);
        if (step === 1) {
            // Maintain the state machine in the first state until found
            // the object in the document
            if (obj2) {
                step++;
            } else if (Date.now() > limit) {
                // Here, the object never appeared, we can stop the timer
                clearInterval(interval);
                throw new Error(`#${id} not found`);
            }
        }
        if (step === 2) {
            // Here, the object is found in the document, we can continue
            if (!obj2) {
                // Here, the object has disappeared, we can stop the timer
                clearInterval(interval);
                throw new Error(`#${id} not found`);
            } else if (obj2.offsetParent) {
                // Here, the object is visible, we can finish our mission
                clearInterval(interval);
                fn(args);
            }
        }
    }, 1);
};

/**
 * Get keycode
 *
 * This function allow to get the keycode of a keyboard event detecting the browser
 *
 * @event => the event that contains the keyboard data
 */
saltos.core.get_keycode = event => {
    return event.keyCode || event.which || event.charCode || 0;
};

/**
 * Get keyname
 *
 * This function allow to get the keyname of a keyboard event detecting the browser
 *
 * @event => the event that contains the keyboard data
 */
saltos.core.get_keyname = event => {
    const keycodes = {
        8: 'backspace', 9: 'tab', 13: 'enter', 19: 'pauseBreak', 20: 'capsLock', 27: 'escape',
        32: 'space', 33: 'pageUp', 34: 'pageDown', 35: 'end', 36: 'home', 37: 'leftArrow',
        38: 'upArrow', 39: 'rightArrow', 40: 'downArrow', 45: 'insert', 46: 'delete',
        48: '0', 49: '1', 50: '2', 51: '3', 52: '4', 53: '5', 54: '6', 55: '7', 56: '8',
        57: '9', 65: 'a', 66: 'b', 67: 'c', 68: 'd', 69: 'e', 70: 'f', 71: 'g', 72: 'h',
        73: 'i', 74: 'j', 75: 'k', 76: 'l', 77: 'm', 78: 'n', 79: 'o', 80: 'p', 81: 'q',
        82: 'r', 83: 's', 84: 't', 85: 'u', 86: 'v', 87: 'w', 88: 'x', 89: 'y', 90: 'z',
        91: 'leftWindowKey', 92: 'rightWindowKey', 93: 'selectKey',
        96: 'numpad0', 97: 'numpad1', 98: 'numpad2', 99: 'numpad3', 100: 'numpad4',
        101: 'numpad5', 102: 'numpad6', 103: 'numpad7', 104: 'numpad8', 105: 'numpad9',
        106: 'multiply', 107: 'add', 109: 'subtract', 110: 'decimalPoint', 111: 'divide',
        112: 'f1', 113: 'f2', 114: 'f3', 115: 'f4', 116: 'f5', 117: 'f6',
        118: 'f7', 119: 'f8', 120: 'f9', 121: 'f10', 122: 'f11', 123: 'f12',
        144: 'numLock', 145: 'scrollLock', 186: 'semiColon', 187: 'equalSign', 188: 'comma',
        189: 'dash', 190: 'period', 191: 'forwardSlash', 192: 'graveAccent', 219: 'openBracket',
        220: 'backSlash', 221: 'closeBraket', 222: 'singleQuote'
    };
    return keycodes[saltos.core.get_keycode(event)] || '';
};

/**
 * HTML builder
 *
 * This function allow to create an DOM fragment from a string that contains html code, can
 * work with one or two arguments:
 *
 * @type => the type used when create the container element
 * @html => contains the html code that you want to use as template
 *
 * The main use is only using the html argument and omiting the type, in this case, the
 * type used will be a div, but if you want to create a fragment of object, for example
 * as tr or td, you need to specify that the coontainer type used to create the objects
 * must to be a table or tr, is you don't specify the type, the div container creates
 * a breaked portion of the element and they don't works as expected because the DOM
 * builded is bad, you can see this problem in action when work with tables and try to
 * create separate portions of the table as trs or tds.
 */
saltos.core.html = (...args) => {
    let type = 'div';
    let html = '';
    if (args.length === 1) {
        html = args[0];
    }
    if (args.length === 2) {
        type = args[0];
        html = args[1];
    }
    let obj = document.createElement(type);
    // This innerHTML feature is a low-level framework utility.
    // Input is trusted and intentionally allows scripts/styles.
    obj.innerHTML = html.trim();
    obj = saltos.core.optimize(obj);
    return obj;
};

/**
 * Ajax helper array
 *
 * This array allow to the ajax feature to manage the active request, intended to abort
 * if it is needed when onhashchange.
 */
saltos.core.__ajax = new Set();

/**
 * AJAX
 *
 * This function allow to use ajax using the same form that with jQuery without jQuery
 *
 * @url          => url of the ajax call
 * @data         => data used in the body of the request
 * @method       => the method of the request (can be GET or POST, GET by default)
 * @success      => callback function for the success action (optional)
 * @error        => callback function for the error action (optional)
 * @abort        => callback function for the abort action (optional)
 * @abortable    => boolean to enable or disable the abort feature (false by default)
 * @content_type => the content-type that you want to use in the transfer
 * @proxy        => add the Proxy header with the value passed, intended to be used by the SaltOS PROXY
 * @token        => add the Token header with the value passed, intended to be used by the SaltOS API
 * @user_id      => add the X-Proxy-User header with the value passed, intended to be used by the SaltOS PROXY
 * @lang         => add the Lang header with the value passed, intended to be used by the SaltOS API
 * @headers      => an object with the headers that you want to send
 * @reload       => false to not reload the page when the X-About shows a new version of the
 *                  server, the caller must process the response and call check_about itself
 *
 * The main idea of this function is to abstract the usage of the XMLHttpRequest in a simple
 * way as jQuery do but without using jQuery.
 *
 * The catch part is intended to control the errors caused during the ajax execution,
 * in this case is important to understand that the catch can be triggered by errors
 * caused by network errors or by other cases like a code error, a throw new error or
 * something similar like this, to fix it, the error and abort arguments will be used
 * only when abortError or typeError appear in the error.name
 */
saltos.core.ajax = args => {
    saltos.core.check_params(args, ['url', 'data', 'method', 'success', 'error',
        'abort', 'abortable', 'content_type', 'proxy', 'token', 'user_id', 'lang', 'headers', 'reload']);
    if (args.data === '') {
        args.data = null;
    }
    if (args.method === '') {
        args.method = 'GET';
    }
    args.method = args.method.toUpperCase();
    if (!['GET', 'POST'].includes(args.method)) {
        throw new Error(`Unknown ${args.method} method`);
    }
    if (args.headers === '') {
        args.headers = {};
    }
    if (args.content_type !== '') {
        args.headers['Content-Type'] = args.content_type;
    }
    if (args.proxy !== '') {
        args.headers['X-Proxy-Order'] = args.proxy;
    }
    if (args.token) {
        args.headers[`Authorization`] = 'Bearer ' + args.token;
    }
    if (args.user_id) {
        args.headers['X-Proxy-User'] = args.user_id;
    }
    if (args.lang !== '') {
        args.headers['Accept-Language'] = args.lang;
    }
    const options = {
        method: args.method,
        headers: args.headers,
        credentials: 'omit',
        referrerPolicy: 'no-referrer',
        mode: 'same-origin',
    };
    let controller = null;
    if (saltos.core.eval_bool(args.abortable)) {
        controller = new AbortController();
        saltos.core.__ajax.add(controller);
        options.signal = controller.signal;
    }
    if (args.method === 'POST') {
        options.body = args.data;
    }
    const start = Date.now();
    return fetch(args.url, options).then(async response => {
        const end = Date.now();
        let type = response.headers.get('content-type');
        type = saltos.core.toString(type).toUpperCase();
        // The errors of the API, as the 404 of the unknown requests, contain the JSON with
        // the text of the error, and are processed as the other answers
        if (!response.ok && !type.includes('JSON')) {
            args.error(response);
            return;
        }
        // Check for the about in the response header
        if (args.reload !== false && saltos.core.check_about(response)) {
            return;
        }
        // Process response
        let data;
        if (type.includes('JSON')) {
            data = await response.json();
        } else if (type.includes('XML')) {
            data = await response.text();
            const parser = new DOMParser();
            data = parser.parseFromString(data, 'application/xml');
        } else {
            data = await response.text();
        }
        // Add the trace if no proxy is set
        if (!response.headers.get('x-proxy-type')) {
            const url = new URL(args.url, window.location.href).href;
            const duration = end - start;
            const size = saltos.core.human_size(JSON.stringify([url, options]).length);
            const headers = JSON.stringify(Object.fromEntries([...response.headers]));
            const size2 = saltos.core.human_size(JSON.stringify([headers, data]).length);
            const black = 'color:white;background:dimgrey';
            const reset = 'color:inherit;background:inherit';
            const array = [
                `%cCORE%c fetch ${url} duration %c${duration}ms%c size %c${size}/${size2}%c`,
                black, reset, black, reset, black, reset,
            ];
            console.log(...array);
        }
        // Finish with success or return;
        if (typeof args.success === 'function') {
            args.success(data, response);
        }
    }).catch(error => {
        if (error.name === 'AbortError' && typeof args.abort === 'function') {
            args.abort(error);
        } else if (error.name === 'TypeError' && typeof args.error === 'function') {
            args.error(error);
        } else {
            throw error;
        }
    }).finally(() => {
        // Remove the element of the ajax request list
        if (saltos.core.eval_bool(args.abortable)) {
            saltos.core.__ajax.delete(controller);
        }
    });
};

/**
 * Abort all active AJAX requests
 *
 * This function aborts all active ajax requests stored in the queue
 * and clears the queue immediately to avoid duplicate abort calls.
 */
saltos.core.__abort_all_ajax = () => {
    for (const controller of saltos.core.__ajax) {
        controller.abort();
    }
    saltos.core.__ajax.clear();
};

/**
 * Fix key
 *
 * This function is intended to fix the keys of the objects, this is caused because you can not
 * have 2 repeated keys in an object, to have more entries with the same name, SaltOS add a suffix
 * by adding #num, with this trick, SaltOS is able to process XML files with the same node name
 * and convert it to an array structure, and when convert this to json, the same problem appear and
 * for this reason, exists this function here
 *
 * @arg => can be an string or an array of strings and returns the same structure with the keys fixed
 */
saltos.core.fix_key = arg => {
    if (typeof arg === 'object') {
        for (const key in arg) {
            arg[key] = saltos.core.fix_key(arg[key]);
        }
        return arg;
    }
    let pos = arg.indexOf('#');
    if (pos !== -1) {
        arg = arg.substr(0, pos);
    }
    return arg;
};

/**
 * Copy object
 *
 * This function is intended to do copies of objects using as intermediate a json file
 *
 * @arg => the object that you want to copy
 */
saltos.core.copy_object = arg => {
    return JSON.parse(JSON.stringify(arg));
};

/**
 * Optimizer object
 *
 * This function checks an object to see if only contains one children and in this case, returns
 * directly the children instead of the original object, otherwise nothing to do and returns the
 * original object
 *
 * @obj => the object to check and optimize
 */
saltos.core.optimize = obj => {
    if (obj.children.length === 1) {
        return obj.children[0];
    }
    return obj;
};

/**
 * Wait for
 *
 * This function waits until the fn returns true, checking it each millisecond, and
 * stops when the timeout is reached, to prevent infinite waits when the awaited
 * thing fails
 *
 * @fn      => the function that returns true when the wait must finish
 * @timeout => the maximum time to wait in milliseconds, it is required
 *
 * Returns true if the fn returns true, or false if the timeout is reached
 *
 * Notes:
 *
 * The timeout has no default value to force each caller to define it, and it is
 * validated because an undefined timeout would cause an infinite wait.
 *
 * The timeout uses Date.now() instead of an iteration counter because the browsers
 * clamp the delay of setTimeout (4 ms in nested calls and 1 s or more in background tabs)
 */
saltos.core.wait_for = async (fn, timeout) => {
    if (typeof timeout !== 'number') {
        throw new Error('Timeout not found');
    }
    const limit = Date.now() + timeout;
    while (!fn()) {
        if (Date.now() > limit) {
            return false;
        }
        await new Promise(resolve => setTimeout(resolve, 1));
    }
    return true;
};

/**
 * Check about
 *
 * This function compares the X-About header of a response of the API with the first one
 * received by the page, a different value means that the server was updated after loading the
 * page, and the page is reloaded to get the new version, the reloaded page takes the new value
 * as its first one, so the reload is never repeated, returns true when the page is reloaded
 *
 * @response => the response of the API
 */
saltos.core.check_about = response => {
    const about = response.headers.get('x-about');
    if (!about) {
        return false;
    }
    if (!('about' in saltos.core)) {
        saltos.core.about = about;
    }
    if (saltos.core.about !== about) {
        window.location.reload();
        return true;
    }
    return false;
};

/**
 * Require helper array
 *
 * This array allow to the require feature to control the loaded libraries
 */
saltos.core.__require = {};

/**
 * Require feature
 *
 * This function allow the other functions to declare their requirements to previously load the
 * desired file intead of create the object and throwing an error.
 *
 * @file => the file desired to be loaded
 *
 * Notes:
 *
 * This function loads styles (css files), javascript code (js files) and javascript modules
 * (mjs files) using tags with src or href, never with inline code, to be compatible with the
 * content security policy of the page. When the file contains the sha384 hash as querystring
 * argument (file.js?sha384-...), the same value is used as integrity of the tag, in this way
 * the hash allows to the browser to detect the new versions of the files and to check their
 * contents. The files are loaded in order and the callback is executed after all of them, too
 * returns the promise of the load to be awaited.
 */
saltos.core.require = (files, callback) => {
    return files.reduce((promiseChain, file) => {
        return promiseChain.then(async () => {
            // To prevent duplicates
            if (file in saltos.core.__require) {
                await saltos.core.wait_for(() => saltos.core.__require[file] !== 'loading', 60000);
                if (saltos.core.__require[file] !== 'load') {
                    throw new Error(`Error loading ${file}`);
                }
                return;
            }
            saltos.core.__require[file] = 'loading';
            // Continue
            try {
                await saltos.core.__require_tag(file);
                saltos.core.__require[file] = 'load';
            } catch (error) {
                // A wrong integrity can be an outdated client, the about of the API says if the
                // server was updated, then the page is reloaded and the load remains pending
                // until the reload, otherwise the error is thrown
                if (file.includes('?sha384-')) {
                    const check = await fetch('api/?/auth/check', {
                        headers: {'X-Proxy-Order': 'network'},
                        credentials: 'omit',
                        referrerPolicy: 'no-referrer',
                        mode: 'same-origin',
                    });
                    if (saltos.core.check_about(check)) {
                        return new Promise(() => {});
                    }
                }
                // Allow a new try and release the waiters of this file
                delete saltos.core.__require[file];
                throw new Error(`${error.name} ${error.message}`);
            }
        });
    }, Promise.resolve()).then(() => {
        callback();
    });
};

/**
 * Require tag helper
 *
 * This function adds the tag that loads the file, a link for the css files and a script for
 * the js and mjs files, and returns a promise resolved when the browser loads the file, the
 * sha384 hash of the querystring is used as integrity of the tag.
 *
 * @file => the file desired to be loaded
 */
saltos.core.__require_tag = file => {
    const pos = file.indexOf('?');
    const path = pos === -1 ? file : file.substr(0, pos);
    const hash = pos === -1 ? '' : file.substr(pos + 1);
    let tag;
    if (path.endsWith('.css')) {
        tag = document.createElement('link');
        tag.rel = 'stylesheet';
        tag.href = file;
    } else if (path.endsWith('.js') || path.endsWith('.mjs')) {
        tag = document.createElement('script');
        if (path.endsWith('.mjs')) {
            tag.type = 'module';
        }
        tag.src = file;
    } else {
        return Promise.reject(new Error(`Unknown type loading ${file}`));
    }
    if (hash.startsWith('sha384-')) {
        tag.setAttribute('integrity', hash);
    }
    tag.referrerPolicy = 'no-referrer';
    return new Promise((resolve, reject) => {
        tag.addEventListener('load', () => resolve());
        tag.addEventListener('error', () => {
            tag.remove();
            reject(new Error(`Error loading ${file}`));
        });
        document.head.append(tag);
    });
};

/**
 * On destroy feature
 *
 * This function adds a cleanup function to the destroy array of the element, used by the widgets
 * that create instances of libraries, observers or global listeners that must be released when
 * the element is removed from the DOM, the cleanups are executed by the destroy feature.
 *
 * @element => the element of the widget
 * @fn      => the cleanup function
 *
 * Notes:
 *
 * If the element was already destroyed, the cleanup is executed now, this happens when the
 * instance is created after the removal of the element, for example, when the require of the
 * library ends after the change of screen.
 */
saltos.core.on_destroy = (element, fn) => {
    if (!('saltos' in element)) {
        element.saltos = {};
    }
    if (element.saltos.destroyed) {
        fn();
        return;
    }
    if (!('destroy' in element.saltos)) {
        element.saltos.destroy = [];
    }
    element.saltos.destroy.push(fn);
};

/**
 * Destroy feature
 *
 * This function executes the cleanups registered by the on destroy feature in the element and
 * in all their descendants, in the order of registration, and marks them as destroyed, must be
 * called before removing or replacing contents of the DOM.
 *
 * @obj => the element that contains the widgets to destroy
 */
saltos.core.destroy = obj => {
    for (const item of [obj, ...obj.querySelectorAll('*')]) {
        if (!('saltos' in item) || item.saltos.destroyed) {
            continue;
        }
        item.saltos.destroyed = true;
        if ('destroy' in item.saltos) {
            item.saltos.destroy.forEach(fn => fn());
            delete item.saltos.destroy;
        }
    }
};

/**
 * Eval Bool
 *
 * This function returns a boolean depending on the input evaluation, the main idea
 * is to get an string, for example, and determine if must be considered true or false
 * otherwise returns the original argument and send a log message to the console.
 *
 * The valid inputs are the strings one, zero, void, true, false, on, off, yes and no
 *
 * @arg => the value that do you want to evaluates as boolean
 *
 * Notes:
 *
 * This function is the same feature that the same function proviced by the backend by the
 * php/autoload/xml2array.php file with more javascript details as type detection.
 */
saltos.core.eval_bool = arg => {
    if (arg === undefined) {
        return false;
    }
    if (arg === null) {
        return false;
    }
    if (typeof arg === 'boolean') {
        return arg;
    }
    if (typeof arg === 'number') {
        return arg ? true : false;
    }
    if (typeof arg === 'string') {
        if (arg === '') {
            return false;
        }
        const bools = {
            '1': true,
            '0': false,
            'true': true,
            'false': false,
            'on': true,
            'off': false,
            'yes': true,
            'no': false,
        };
        const bool = arg.toLowerCase();
        if (bool in bools) {
            return bools[bool];
        }
    }
    throw new Error('Unknown eval_bool typeof ' + typeof arg);
};

/**
 * toString function
 *
 * This function tries to convert to string from any other formats as boolean,
 * number, null, undefined or other type.
 */
saltos.core.toString = arg => {
    if (arg === undefined) {
        return 'undefined';
    }
    if (arg === null) {
        return 'null';
    }
    if (typeof arg === 'boolean') {
        return arg ? 'true' : 'false';
    }
    if (typeof arg === 'number') {
        return arg.toString();
    }
    if (typeof arg === 'string') {
        return arg;
    }
    throw new Error('Unknown toString typeof ' + typeof arg);
};

/**
 * Is attr value
 *
 * This function return true if the data argument is an object with #attr and value
 *
 * @data => the data that wants to check
 */
saltos.core.is_attr_value = data => {
    return (typeof data === 'object') && (data !== null) && ('#attr' in data) && ('value' in data);
};

/**
 * Join attr value
 *
 * This function return an object that contains all elements of the #attr and value
 *
 * @data => the data that wants to join
 *
 * Notes:
 *
 * If the content of value is only a string, then the result will be an array with the
 * elements of the #attr joined with a new element with the name value and with the contents
 * of the original value.
 */
saltos.core.join_attr_value = data => {
    if (saltos.core.is_attr_value(data)) {
        if (typeof data.value === 'string') {
            if (data.value.trim() === '') {
                data.value = {};
            } else {
                data.value = {value: data.value};
            }
        }
        data = {...data.value, ...data['#attr']};
    }
    return data;
};

/**
 * Encode Bar Chars
 *
 * This function tries to replace accender chars and other extended chars into
 * an ascii chars, to do it, they define an array with the pairs of chars to
 * do a quick replace, too is converted all to lower and are removed all chars
 * that are out of range (valid range are from 0-9 and from a-z), the function
 * allow to specify an extra parameter to add extra chars that must to be
 * allowed in the output, all other chars will be converted to the padding
 * argument, as a bonus extra, all padding repetitions will be removed to
 * only allow one pading char at time
 *
 * @cad   => the input string to encode
 * @pad   => the padding char using to replace the bar chars
 * @extra => the list of chars allowed to appear in the output
 */
saltos.core.encode_bad_chars = (cad, pad = '_', extra = '') => {
    const orig = [
        'á', 'à', 'ä', 'â', 'é', 'è', 'ë', 'ê', 'í', 'ì', 'ï', 'î',
        'ó', 'ò', 'ö', 'ô', 'ú', 'ù', 'ü', 'û', 'ñ', 'ç',
        'Á', 'À', 'Ä', 'Â', 'É', 'È', 'Ë', 'Ê', 'Í', 'Ì', 'Ï', 'Î',
        'Ó', 'Ò', 'Ö', 'Ô', 'Ú', 'Ù', 'Ü', 'Û', 'Ñ', 'Ç',
    ];
    const dest = [
        'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i',
        'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c',
        'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i',
        'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'n', 'c',
    ];
    cad = cad.replace(new RegExp(orig.join('|'), 'g'), (match) => dest[orig.indexOf(match)]);
    cad = cad.toLowerCase();
    for (let i = 0; i < cad.length; i++) {
        const letter = cad[i];
        let replace = true;
        if (letter >= 'a' && letter <= 'z') {
            replace = false;
        }
        if (letter >= '0' && letter <= '9') {
            replace = false;
        }
        if (extra.includes(letter)) {
            replace = false;
        }
        if (replace) {
            cad = cad.substring(0, i) + pad + cad.substring(i + 1);
        }
    }
    cad = saltos.core.prepare_words(cad, pad);
    return cad;
};

/**
 * Prepare Words
 *
 * This function allow to prepare words removing repetitions in the padding char
 *
 * @cad => the input string to prepare
 * @pad => the padding char using to replace the repetitions
 *
 * Notes:
 *
 * Apart of remove repetitions of the padding char, the function will try to
 * remove padding chars in the start and in the end of the string
 */
saltos.core.prepare_words = (cad, pad = ' ') => {
    let len1;
    let len2;
    do {
        len1 = cad.length;
        cad = cad.replace(new RegExp(pad + pad, 'g'), (match) => pad);
        len2 = cad.length;
    } while (len1 - len2 > 0);
    if (cad.startsWith(pad)) {
        cad = cad.substring(pad.length);
    }
    if (cad.endsWith(pad)) {
        cad = cad.substring(0, cad.length - pad.length);
    }
    return cad;
};

/**
 * Main core code
 *
 * This is the code that must to be executed to initialize all requirements of this module
 */
document.addEventListener('DOMContentLoaded', event => {
    if ('serviceWorker' in navigator && window.location.protocol === 'https:') {
        navigator.serviceWorker.register('./proxy.js', {
            updateViaCache: 'none',
        }).then(async registration => {
            await registration.update();
            saltos.core.sync();
        }).catch(async error => {
            if (!navigator.serviceWorker.controller) {
                return;
            }
            if (!navigator.onLine) {
                return;
            }
            const check = await saltos.core.check_network();
            if (!check.http || check.https) {
                return;
            }
            // In this scope, a certificate issue was found and a reload is neeced
            saltos.core.proxy({action: 'stop'});
            saltos.core.__abort_all_ajax();
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        });

        navigator.serviceWorker.addEventListener('message', event => {
            const black = 'color:white;background:dimgrey';
            const reset = 'color:inherit;background:inherit';
            let array;
            if (typeof event.data === 'object') {
                array = ['%cPROXY%c ' + event.data[0], black, reset, ...event.data.slice(1)];
            } else {
                array = ['%cPROXY%c %s', black, reset, event.data];
            }
            console.log(...array);
        });
    }
});

/**
 * Proxy feature
 *
 * This function sends a message to the proxy feature and returns a promise that is
 * resolved with the answer of the proxy, to do it, a MessageChannel is used and the
 * proxy answers using the port sent with the message
 *
 * @msg => the message that you want to send to the proxy, an object with the action
 *         and the data needed to do it, see the message binding in proxy.js
 *
 * Notes:
 *
 * The promise is resolved with null if there is no proxy or if the proxy does not
 * answer in 60 seconds
 */
saltos.core.proxy = msg => {
    return new Promise(resolve => {
        if (!('serviceWorker' in navigator) || !navigator.serviceWorker.controller) {
            resolve(null);
            return;
        }
        const channel = new MessageChannel();
        const timer = setTimeout(() => resolve(null), 60000);
        channel.port1.onmessage = event => {
            clearTimeout(timer);
            resolve(event.data);
        };
        navigator.serviceWorker.controller.postMessage(msg, [channel.port2]);
    });
};

/**
 * Sync feature
 *
 * This function sends a sync message to the proxy, using the current token and user_id,
 * intended to be used when the app starts, after a login and after an online change,
 * the returned promise is resolved when the sync is finished, if there are queued
 * requests, a toast shows how many of them have been sent, and the texts of the
 * requests rejected by the server are shown as toasts
 */
saltos.core.sync = async () => {
    const result = await saltos.core.proxy({
        action: 'sync',
        token: saltos.token.get(),
        user_id: saltos.token.get_user_id(),
    });
    if (typeof result !== 'object' || result === null) {
        return result;
    }
    if (result.total) {
        const color = result.count === result.total ? 'success' : 'warning';
        const text = T('Synchronized changes: %d of %d')
            .replace('%d', result.count)
            .replace('%d', result.total);
        saltos.app.toast('Response', text, {color: color});
    }
    if (Array.isArray(result.errors)) {
        for (const text of result.errors) {
            saltos.app.toast('Response', text, {color: 'danger'});
        }
    }
    return result;
};

/**
 * Online sync
 *
 * This function send a sync message to the proxy when navigator detects an online change
 */
window.addEventListener('online', event => {
    saltos.core.sync();
});

/**
 * Get code from file and line
 *
 * This function returns the string that contains the PATHINFO_FILENAME and the line to idenfify
 * the launcher of an error, for example
 *
 * @file => filename used to obtain the first part of the code
 * @line => line used to construct the last part of the code
 */
saltos.core.__get_code_from_file_and_line = (file = 'unknown', line = 'unknown') => {
    return file.split('/').pop().split('.').shift() + ':' + line;
};

/**
 * Timestamp helper
 *
 * This function is a helper to obtain the timestamp in seconds with the desidet offset
 *
 * @offset => offset added to the timestamp, negative to go back in the time
 */
saltos.core.timestamp = (offset = 0) => {
    return Date.now() / 1000 + offset;
};

/**
 * Human Size
 *
 * Return the human size (G, M, K or original value)
 *
 * @size  => the size that you want convert to human size
 * @pre  => string added between the number and the unit letter
 * post  => string added after the unit letter at the end
 */
saltos.core.human_size = (size, pre = '', post = '') => {
    if (size >= 1073741824) {
        size = (Math.round(size * 100 / 1073741824) / 100) + pre + 'G' + post;
    } else if (size >= 1048576) {
        size = (Math.round(size * 100 / 1048576) / 100) + pre + 'M' + post;
    } else if (size >= 1024) {
        size = (Math.round(size * 100 / 1024) / 100) + pre + 'K' + post;
    } else {
        size = (Math.round(size * 100) / 100) + pre + post;
    }
    return size;
};

/**
 * Check network
 *
 * This function checks the network state by sending a request over https and http
 * channels, this is usefull to detect certificate issues
 *
 * Notes:
 *
 * The first version uses fetch to the img/logo_saltos.svg but for securiry reasons,
 * the browser never send the request to http from https or viceversa, the unique trick
 * that I found to do it is to open a new window for each protocol and wait for the
 * expected result
 */
saltos.core.check_network = async () => {
    const check = {};
    const protocols = ['https', 'http'];
    for (const i in protocols) {
        const protocol = protocols[i];
        const url = new URL('html/ping.html', window.location.href);
        const uniqid = saltos.core.uniqid();
        url.protocol = protocol;
        url.search = uniqid;
        const options = 'popup,width=100,height=100,left=9999,top=9999';
        const win = window.open(url.toString(), uniqid, options);
        if (!win) {
            check[protocol] = false;
            continue;
        }
        let iter = 10;
        const timer = setInterval(() => {
            if (win.closed) {
                check[protocol] = true;
                clearInterval(timer);
                return;
            }
            iter--;
            if (!iter) {
                win.close();
                check[protocol] = false;
                clearInterval(timer);
                return;
            }
        }, 100);
    }
    await saltos.core.wait_for(() => Object.keys(check).length === 2, 2000);
    return check;
};

/**
 * Is Number
 *
 * This function checks that the str contains a valid number and is finite
 *
 * @arg => the argument to validate
 */
saltos.core.is_number = arg => {
    if (typeof arg === 'number') {
        return isFinite(arg);
    }
    if (typeof arg === 'string') {
        arg = arg.trim();
        if (arg === '') {
            return false;
        }
        return isFinite(Number(arg));
    }
    return false;
};

/**
 * Checks whether a value is an iterable object.
 *
 * An iterable is any non-null object that implements the Symbol.iterator
 * method (e.g. Array, String, Map, Set, NodeList, HTMLCollection, etc.).
 *
 * @arg => The value to evaluate.
 *
 * Returns true if the value is an iterable object, false otherwise.
 */
saltos.core.is_iterable = arg => {
    if (arg === null) {
        return false;
    }
    if (typeof arg !== 'object') {
        return false;
    }
    if (!(Symbol.iterator in arg)) {
        return false;
    }
    if (typeof arg[Symbol.iterator] !== 'function') {
        return false;
    }
    return true;
};

/**
 * Detects the current browser based on the user agent string.
 *
 * Returns the browser name in lowercase: 'firefox', 'edge', 'opera', 'chrome' or 'unknown'.
 */
saltos.core.get_browser = () => {
    const ua = navigator.userAgent;
    if (ua.includes('Firefox')) {
        return 'firefox';
    }
    if (ua.includes('Edg')) {
        return 'edge';
    }
    if (ua.includes('OPR') || ua.includes('Opera')) {
        return 'opera';
    }
    if (ua.includes('Chrome')) {
        return 'chrome';
    }
    return 'unknown';
};
