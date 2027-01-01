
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
 * Login application
 *
 * This application implements the tipical features associated to login
 */

/**
 * Main object
 *
 * This object contains all SaltOS code
 */
saltos.login = {};

/**
 * Init login function
 *
 * This function fills the user and pass fields using the params of the url, and restores the
 * about panel, the only panel that can be restored without a valid token
 */
saltos.login.init = () => {
    const params = new URLSearchParams(window.location.search);
    document.getElementById('user').value = params.get('user') || '';
    document.getElementById('pass').value = params.get('pass') || '';
    if (saltos.hash.get(true).params.panel === 'about') {
        saltos.common.__panel_restore('about');
    }
};

/**
 * Authenticate login function
 *
 * This function tries to authenticate the user using the user and pass fields of the form, to do
 * it uses the authenticate function that send data to the authtoken action
 *
 * If the response of the authtoken action contains the expired flag, this function switches the screen to
 * the renew box instead of showing the usual access denied message, allowing the user to set
 * a new password without needing a valid session, and if it contains the twofactor flag, it
 * switches the screen to the two-factor box to ask the code of the authenticator app
 */
saltos.login.authenticate = async () => {
    if (!saltos.app.check_required()) {
        return;
    }
    const data = saltos.app.get_data(true);
    const response = await saltos.authenticate.authtoken(data.user, data.pass);
    if (response && response.status === 'ok') {
        saltos.login.__success();
        return;
    }
    if (response && 'expired' in response && saltos.core.eval_bool(response.expired)) {
        saltos.render.set_visible(document.getElementById('login-box'), false);
        saltos.render.set_visible(document.getElementById('renew-box'), true);
        document.getElementById('newpass').focus();
        return;
    }
    if (response && 'twofactor' in response) {
        saltos.login.__twofactor(response);
        return;
    }
    saltos.app.modal('Access denied', 'Incorrect user or password, try again', {color: 'danger'});
};

/**
 * Success helper
 *
 * This function goes to the dashboard when the login screen was the requested screen, and
 * sends the saltos.app.login event that loads the screen with the new session
 */
saltos.login.__success = () => {
    if (['', 'app/login'].includes(saltos.hash.get())) {
        saltos.hash.set('app/dashboard');
    }
    saltos.window.send('saltos.app.login');
};

/**
 * Two-factor box helper
 *
 * This function shows the two-factor box, with the alert of the registration, the QR code
 * and the secret key when the response contains the enroll data, because the user must
 * register the secret, or with the alert that asks for the code otherwise, the secret is
 * kept to be sent with the code, and the code is cleared and focused
 *
 * @response => the response of the authtoken or authrenew actions with the twofactor flag
 */
saltos.login.__twofactor = response => {
    const enroll = response.enroll || null;
    saltos.login.__secret = enroll ? enroll.secret : '';
    const qrcode = document.getElementById('twofactor_qrcode');
    const secret = document.getElementById('twofactor_secret');
    if (enroll) {
        qrcode.setAttribute('src', enroll.qrcode);
        secret.value = enroll.secret.match(/.{1,4}/g).join(' ');
    }
    const visible = {
        twofactor_enroll: !!enroll,
        twofactor_verify: !enroll,
        twofactor_qrcode: !!enroll,
        twofactor_secret: !!enroll,
    };
    for (const id in visible) {
        const obj = document.getElementById(id);
        saltos.render.set_visible(saltos.render.get_wrapper(obj), visible[id]);
    }
    saltos.render.set_visible(document.getElementById('login-box'), false);
    saltos.render.set_visible(document.getElementById('renew-box'), false);
    saltos.render.set_visible(document.getElementById('twofactor-box'), true);
    const code = document.getElementById('twofactor_code');
    code.value = '';
    code.focus();
};

/**
 * Two-factor function
 *
 * This function is intended to be used by the two-factor box, it sends the user, the
 * password and the code, with the secret when the user is registering it, to the authtoken
 * action, that returns a valid token when the code is right, a wrong code keeps the box,
 * and any other error returns to the login box
 */
saltos.login.twofactor = async () => {
    const data = saltos.app.get_data(true);
    if (data.twofactor_code === '') {
        document.getElementById('twofactor_code').focus();
        return;
    }
    const response = await saltos.authenticate.authtoken(
        data.user, data.pass, data.twofactor_code, saltos.login.__secret);
    if (response && response.status === 'ok') {
        saltos.login.__success();
        return;
    }
    if (response && 'twofactor' in response) {
        saltos.login.__twofactor(response);
        saltos.app.modal('Access denied', 'Incorrect code, try again', {color: 'danger'});
        return;
    }
    saltos.render.set_visible(document.getElementById('twofactor-box'), false);
    saltos.render.set_visible(document.getElementById('login-box'), true);
    saltos.app.modal('Access denied', 'Incorrect user or password, try again', {color: 'danger'});
};

/**
 * Renew function
 *
 * This function is intended to be used by the renew box shown after an expired login
 * attempt, it collects the new password and its confirmation and, together with the user
 * and the expired password (still held by the hidden user/pass fields of the login box),
 * tries to renew the password using the authrenew action, that returns a valid token on
 * success
 *
 * Note: the success message uses saltos.app.toast instead of saltos.app.modal, because it
 * is immediately followed by the saltos.app.login event, which fires a hashchange, and
 * every hashchange unconditionally closes any open modal (see hash.js) - a modal here
 * would close itself before ever being seen. The error case above has no screen change
 * after it, so a modal is fine there
 */
saltos.login.renew = async () => {
    const data = saltos.app.get_data(true);
    const response = await saltos.authenticate.authrenew(data.user, data.pass, data.newpass, data.renewpass);
    if (response && 'twofactor' in response) {
        // The password is changed, the login continues with the new password and the code
        document.getElementById('pass').value = data.newpass;
        saltos.app.toast('Response', 'Password updated successfully');
        saltos.login.__twofactor(response);
        return;
    }
    if (!response || response.status !== 'ok') {
        return;
    }
    saltos.app.toast('Response', 'Password updated successfully');
    saltos.login.__success();
};

/**
 * Actions
 *
 * These actions are the ones used by the layouts of this app
 */
saltos.actions.register('login.init', () => saltos.login.init());
saltos.actions.register('login.authenticate', () => saltos.login.authenticate());
saltos.actions.register('login.renew', () => saltos.login.renew());
saltos.actions.register('login.twofactor', () => saltos.login.twofactor());
