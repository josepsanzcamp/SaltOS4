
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
 * Authentication helper module
 *
 * This file contains all needed code to do authentications with all features suck as the
 * main authentication using a user and password pair, the checktoken and the deauthtoken
 * to control it.
 */

/**
 * Authentication helper object
 *
 * This object stores all authentication functions to get access, check tokens to maintain
 * the access and the deauthtoken to close the access
 */
saltos.authenticate = {};

/**
 * Authenticate token function
 *
 * This function uses the authtoken action to try to authenticate an user with the user/pass
 * credentials passed by argument.
 *
 * This function returns the response of the action, useful to detect the expired and the
 * twofactor flags of a 'ko' response, that require a different treatment than a plain
 * access denied
 *
 * @user   => username used to the authentication process
 * @pass   => password used to the authentication process
 * @code   => code of the authenticator app, when the user uses the two-factor authentication
 * @secret => secret returned by a previous attempt, when the user registers the two-factor
 *            authentication
 */
saltos.authenticate.authtoken = async (user, pass, code, secret) => {
    let result = null;
    await saltos.app.ajax({
        url: 'auth/login',
        proxy: 'no',
        reload: false,
        data: {
            user: user,
            pass: pass,
            code: code,
            secret: secret,
        },
        success: (response, http) => {
            result = response;
            if (response.status === 'ok') {
                saltos.token.set(response);
                // The token is stored before reloading the page with a new version
                if (saltos.core.check_about(http)) {
                    return;
                }
                saltos.core.sync();
                return;
            }
            if (response.status === 'ko') {
                saltos.token.unset();
                return;
            }
            saltos.app.show_error(response);
        },
    });
    return result;
};

/**
 * Check token function
 *
 * This function uses the checktoken action to check the validity of the current token.
 */
saltos.authenticate.checktoken = async () => {
    await saltos.app.ajax({
        url: 'auth/check',
        success: response => {
            if (response.status === 'ok') {
                saltos.token.set(response);
                return;
            }
            if (response.status === 'ko') {
                saltos.token.unset();
                return;
            }
            saltos.app.show_error(response);
        },
    });
};

/**
 * De-authenticate token function
 *
 * This function uses the deauthtoken action to try to de-authenticate an user with the token
 * credentials.
 */
saltos.authenticate.deauthtoken = async () => {
    await saltos.app.ajax({
        url: 'auth/logout',
        proxy: 'no',
        success: response => {
            if (response.status === 'ok') {
                saltos.token.unset();
                return;
            }
            if (response.status === 'ko') {
                saltos.token.unset();
                return;
            }
            saltos.app.show_error(response);
        },
    });
};

/**
 * Authenticate update function
 *
 * This function is intended to be used in the profile feature to allow the password change
 * by the user. On success, the response contains a fresh valid token, exactly as the
 * authtoken and authrenew functions do, so that changing the password always ends in the
 * same atomic outcome: a new session issued for the new password.
 *
 * @oldpass   => old password used to validate the correctness of the transaction
 * @newpass   => new password used to update the old password
 * @renewpass => repite the new password used to update the old password
 */
saltos.authenticate.authupdate = async (oldpass, newpass, renewpass) => {
    let result = null;
    await saltos.app.ajax({
        url: 'auth/update',
        proxy: 'no',
        reload: false,
        data: {
            oldpass: oldpass,
            newpass: newpass,
            renewpass: renewpass,
        },
        success: (response, http) => {
            result = response;
            if (response.status === 'ok') {
                saltos.token.set(response);
                // The token is stored before reloading the page with a new version
                saltos.core.check_about(http);
                return;
            }
            saltos.app.show_error(response);
        },
    });
    return result;
};

/**
 * Authenticate renew function
 *
 * This function is intended to be used in the login screen, exclusively after a login
 * attempt returns the expired flag, to allow setting a new password without an active
 * session, using the expired password as the proof of identity.
 *
 * On success, the response contains a valid token, exactly as the authtoken function does,
 * except when the user uses the two-factor authentication, then the password is changed and
 * the response contains the twofactor flag, and the login continues with the new password
 * and the code of the authenticator app.
 *
 * @user      => username used in the authentication process
 * @oldpass   => the expired password used to validate the transaction
 * @newpass   => new password used to update the old password
 * @renewpass => repeats the new password used to update the old password
 */
saltos.authenticate.authrenew = async (user, oldpass, newpass, renewpass) => {
    let result = null;
    await saltos.app.ajax({
        url: 'auth/renew',
        proxy: 'no',
        reload: false,
        data: {
            user: user,
            oldpass: oldpass,
            newpass: newpass,
            renewpass: renewpass,
        },
        success: (response, http) => {
            result = response;
            if (response.status === 'ok') {
                saltos.token.set(response);
                // The token is stored before reloading the page with a new version
                if (saltos.core.check_about(http)) {
                    return;
                }
                saltos.core.sync();
                return;
            }
            if (response.status === 'ko' && 'twofactor' in response) {
                return;
            }
            saltos.app.show_error(response);
        },
    });
    return result;
};

/**
 * Two-factor function
 *
 * This function is intended to be used in the profile feature to allow the user to manage
 * its own two-factor authentication, using the actions status, setup, enable and disable of
 * the twofactor action, the errors are shown and the response is returned to the caller.
 *
 * @action => status, setup, enable or disable
 * @data   => the code and the secret used by the enable and disable actions, null for
 *            the status and setup actions
 */
saltos.authenticate.twofactor = async (action, data = null) => {
    let result = null;
    const args = {
        url: 'auth/twofactor/' + action,
        proxy: 'no',
        success: response => {
            result = response;
            if (response.status === 'ok') {
                return;
            }
            saltos.app.show_error(response);
        },
    };
    // The actions without data are sent as GET requests, the API rejects an empty POST
    if (data) {
        args.data = data;
    }
    await saltos.app.ajax(args);
    return result;
};

/**
 * Sessions function
 *
 * This function is intended to be used in the profile feature to allow the user to manage
 * its own active sessions, using the actions list and close of the sessions action, the
 * errors are shown and the response is returned to the caller.
 *
 * @action => list or close
 * @data   => the ids of the sessions used by the close action, null for the list action
 */
saltos.authenticate.sessions = async (action, data = null) => {
    let result = null;
    const args = {
        url: 'auth/sessions/' + action,
        proxy: 'no',
        success: response => {
            result = response;
            if (response.status === 'ok') {
                return;
            }
            saltos.app.show_error(response);
        },
    };
    // The actions without data are sent as GET requests, the API rejects an empty POST
    if (data) {
        args.data = data;
    }
    await saltos.app.ajax(args);
    return result;
};
