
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
 * Profile application
 *
 * This application implements the typical features associated with user profiles,
 * such as managing themes, language settings, and authentication updates.
 */

/**
 * Main object
 *
 * Contains all the logic and code for the SaltOS framework related to the profile application.
 */
saltos.profile = {};

/**
 * Initialization of profile settings
 *
 * This method initializes the profile settings by setting the current color mode, theme and
 * language preferences in the respective input fields, the select of the themes is created
 * here because the themes are provided by the render.
 */
saltos.profile.init = arg => {
    document.getElementById('color_mode').value = saltos.render.get_mode();
    const theme = saltos.gettext.render.field('select', {
        id: 'color_theme',
        label: 'Theme style',
        rows: saltos.render.get_themes(),
        value: saltos.render.get_theme(),
        onchange: event => saltos.render.set_theme(event.target.value),
    });
    saltos.render.get_wrapper(document.getElementById('color_theme')).replaceChildren(theme);
    document.getElementById('lang').value = saltos.gettext.get();
    saltos.profile.__twofactor_status();
    saltos.profile.__sessions_list();
};

/**
 * Two-factor status helper
 *
 * This method requests the status of the two-factor authentication of the user and shows
 * the alert of that status: off and pending with the enable button, on with the disable
 * button, and forced without buttons, because it can not be disabled
 */
saltos.profile.__twofactor_status = async () => {
    saltos.profile.__twofactor_mode = 'none';
    saltos.profile.__twofactor_show();
    const response = await saltos.authenticate.twofactor('status');
    if (!response || response.status !== 'ok') {
        return;
    }
    saltos.profile.__twofactor_mode = response.twofactor;
    if (response.twofactor === 'on' && saltos.core.eval_bool(response.forced)) {
        saltos.profile.__twofactor_mode = 'forced';
    }
    saltos.profile.__twofactor_show();
};

/**
 * Two-factor show helper
 *
 * This method shows only the widgets of the current mode of the two-factor block: the
 * status modes (off, pending, on and forced) show their alert and button, the enable mode
 * shows the QR code, the secret key and the code, the disable mode shows the code, and both
 * show the confirm and cancel buttons, the code is cleared in each change, and the secret key
 * and the QR code when the mode is not enable
 */
saltos.profile.__twofactor_show = () => {
    const mode = saltos.profile.__twofactor_mode;
    const visible = {
        twofactor_off: mode === 'off',
        twofactor_pending: mode === 'pending',
        twofactor_on: mode === 'on',
        twofactor_forced: mode === 'forced',
        twofactor_enroll: mode === 'enable',
        twofactor_unroll: mode === 'disable',
        twofactor_qrcode: mode === 'enable',
        twofactor_secret: mode === 'enable',
        twofactor_code: ['enable', 'disable'].includes(mode),
        twofactor_setup: ['off', 'pending'].includes(mode),
        twofactor_disable: mode === 'on',
        twofactor_confirm: ['enable', 'disable'].includes(mode),
        twofactor_cancel: ['enable', 'disable'].includes(mode),
    };
    for (const id in visible) {
        const obj = document.getElementById(id);
        saltos.render.set_visible(saltos.render.get_wrapper(obj), visible[id]);
    }
    document.getElementById('twofactor_code').value = '';
    if (mode !== 'enable') {
        document.getElementById('twofactor_secret').value = '';
        document.getElementById('twofactor_qrcode').removeAttribute('src');
    }
};

/**
 * Two-factor setup
 *
 * This method requests a new secret with its QR code, that is not stored until the user
 * confirms it with a code of the authenticator app
 */
saltos.profile.twofactor_setup = async () => {
    const response = await saltos.authenticate.twofactor('setup');
    if (!response || response.status !== 'ok') {
        return;
    }
    saltos.profile.__twofactor_secret = response.secret;
    document.getElementById('twofactor_qrcode').setAttribute('src', response.qrcode);
    document.getElementById('twofactor_secret').value = response.secret.match(/.{1,4}/g).join(' ');
    saltos.profile.__twofactor_mode = 'enable';
    saltos.profile.__twofactor_show();
    document.getElementById('twofactor_code').focus();
};

/**
 * Two-factor disable
 *
 * This method shows the code with its explanation, the two-factor authentication is only
 * disabled when the user confirms it with a code of the authenticator app
 */
saltos.profile.twofactor_disable = () => {
    saltos.profile.__twofactor_mode = 'disable';
    saltos.profile.__twofactor_show();
    document.getElementById('twofactor_code').focus();
};

/**
 * Two-factor cancel
 *
 * This method cancels the enable or the disable of the two-factor authentication and shows
 * the current status again
 */
saltos.profile.twofactor_cancel = () => {
    delete saltos.profile.__twofactor_secret;
    saltos.profile.__twofactor_status();
};

/**
 * Two-factor confirm
 *
 * This method sends the code of the authenticator app, to confirm the new secret when the
 * mode is enable, or to disable the two-factor authentication when the mode is disable, and
 * shows the new status on success
 */
saltos.profile.twofactor = async () => {
    const mode = saltos.profile.__twofactor_mode;
    if (!['enable', 'disable'].includes(mode)) {
        return;
    }
    const code = document.getElementById('twofactor_code').value;
    if (code === '') {
        document.getElementById('twofactor_code').focus();
        return;
    }
    const data = {code: code};
    if (mode === 'enable') {
        data.secret = saltos.profile.__twofactor_secret;
    }
    const response = await saltos.authenticate.twofactor(mode, data);
    if (!response || response.status !== 'ok') {
        return;
    }
    if (mode === 'enable') {
        saltos.app.toast('Response', 'Two-factor authentication enabled');
    } else {
        saltos.app.toast('Response', 'Two-factor authentication disabled');
    }
    delete saltos.profile.__twofactor_secret;
    saltos.profile.__twofactor_status();
};

/**
 * Sessions list helper
 *
 * This method requests the active sessions of the user and paints them in a table, from the
 * newest to the oldest, each session has the action to close it except the current one, that
 * is closed by the logout, and the button to close the others is only enabled when there are
 * other sessions
 */
saltos.profile.__sessions_list = async () => {
    const response = await saltos.authenticate.sessions('list');
    if (!response || response.status !== 'ok') {
        return;
    }
    saltos.profile.__sessions_ids = [];
    const data = response.rows.map(row => {
        const current = saltos.core.eval_bool(row.current);
        if (!current) {
            saltos.profile.__sessions_ids.push(row.id);
        }
        return {
            user_agent: saltos.profile.__sessions_agent(row.user_agent),
            remote_addr: row.remote_addr,
            created_at: row.created_at,
            updated_at: row.updated_at,
            expires_at: row.expires_at,
            actions: {
                close: {
                    arg: current ? '' : row.id,
                },
            },
        };
    });
    const table = saltos.gettext.render.field('table', {
        id: 'sessions',
        label: 'Active sessions',
        header: {
            user_agent: {
                label: 'Browser',
                nowrap: true,
            },
            remote_addr: {
                label: 'Remote address',
                nowrap: true,
            },
            created_at: {
                label: 'Created',
                nowrap: true,
            },
            updated_at: {
                label: 'Updated',
                nowrap: true,
            },
            expires_at: {
                label: 'Expires',
                nowrap: true,
            },
        },
        data: data,
        actions: {
            close: {
                icon: 'logout',
                tooltip: 'Close this session',
                onclick: id => saltos.profile.__sessions_close([id]),
            },
        },
        dropdown: false,
    });
    saltos.render.get_wrapper(document.getElementById('sessions')).replaceChildren(table);
    const button = document.getElementById('sessions_others');
    button.saltos.set_disabled(!saltos.profile.__sessions_ids.length);
};

/**
 * Sessions agent helper
 *
 * This method returns a summary of the user agent of a session with the name and the major
 * version of the browser and the operating system, as Firefox 146 (Linux), the order of the
 * checks matters because the user agents also contain the names of other browsers, and the
 * user agents that are not detected, as the ones of the command line tools, are returned as is
 *
 * @agent => the user agent of the session
 */
saltos.profile.__sessions_agent = agent => {
    const browsers = [
        ['Edge', /Edg(?:e|A|iOS)?\/(\d+)/],
        ['Opera', /OPR\/(\d+)/],
        ['Samsung Internet', /SamsungBrowser\/(\d+)/],
        ['Firefox', /(?:Firefox|FxiOS)\/(\d+)/],
        ['Chrome', /(?:Chrome|CriOS)\/(\d+)/],
        ['Safari', /Version\/(\d+).*Safari\//],
    ];
    const systems = [
        ['Android', /Android/],
        ['iOS', /iPhone|iPad|iPod/],
        ['Windows', /Windows/],
        ['macOS', /Macintosh|Mac OS X/],
        ['ChromeOS', /CrOS/],
        ['Linux', /Linux/],
    ];
    const browser = browsers.find(item => item[1].test(agent));
    if (!browser) {
        return agent;
    }
    const system = systems.find(item => item[1].test(agent));
    let result = browser[0] + ' ' + agent.match(browser[1])[1];
    if (system) {
        result += ' (' + system[0] + ')';
    }
    return result;
};

/**
 * Sessions close helper
 *
 * This method closes the given sessions of the user and paints the active sessions again
 *
 * @ids => the ids of the sessions to close
 */
saltos.profile.__sessions_close = async ids => {
    if (!ids.length) {
        return;
    }
    const response = await saltos.authenticate.sessions('close', {ids: ids});
    if (!response || response.status !== 'ok') {
        return;
    }
    saltos.app.toast('Response', 'Sessions closed');
    saltos.profile.__sessions_list();
};

/**
 * Sessions others
 *
 * This method closes all the active sessions of the user except the current one
 */
saltos.profile.sessions_others = () => {
    saltos.profile.__sessions_close(saltos.profile.__sessions_ids || []);
};

/**
 * Update authentication settings
 *
 * This method restores the previous state of the application if necessary,
 * validates required fields, and then updates the authentication credentials
 * using the provided old password, new password, and its confirmation.
 *
 * A successful update replaces the current token with a fresh one, exactly as a new login
 * would, so besides the success message this also triggers the same saltos.app.login event
 * used by the login and renew screens, to refresh the current view with the new session.
 *
 * Note: the outcome must to be checked using the response status instead of the token
 * presence, because unlike login/renew, here a valid token already exists before calling
 * this function, so it would stay valid (and truthy) even when the update itself fails
 *
 * Note: the success message uses saltos.app.toast instead of saltos.app.modal, following
 * the same convention used elsewhere in the app (see driver.js) for successful actions;
 * every hashchange event unconditionally closes any open modal (see hash.js), and the
 * saltos.app.login event triggered right below fires exactly that, so a modal here would
 * close itself before ever being seen
 */
saltos.profile.authupdate = async () => {
    saltos.backup.restore('panel');
    if (!saltos.app.check_required()) {
        return;
    }
    const data = saltos.app.get_data(true);
    const response = await saltos.authenticate.authupdate(data.oldpass, data.newpass, data.renewpass);
    if (!response || response.status !== 'ok') {
        return;
    }
    saltos.app.toast('Response', 'Password updated successfully');
    if (['', 'app/login'].includes(saltos.hash.get())) {
        saltos.hash.set('app/dashboard');
    }
    saltos.window.send('saltos.app.login');
};

/**
 * Actions
 *
 * These actions are the ones used by the layouts of this app
 */
saltos.actions.register('profile.init', () => saltos.profile.init());
saltos.actions.register('profile.authupdate', () => saltos.profile.authupdate());
saltos.actions.register('profile.twofactor_setup', () => saltos.profile.twofactor_setup());
saltos.actions.register('profile.twofactor', () => saltos.profile.twofactor());
saltos.actions.register('profile.twofactor_disable', () => saltos.profile.twofactor_disable());
saltos.actions.register('profile.twofactor_cancel', () => saltos.profile.twofactor_cancel());
saltos.actions.register('profile.sessions_others', () => saltos.profile.sessions_others());
