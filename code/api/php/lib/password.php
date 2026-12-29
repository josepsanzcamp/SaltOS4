<?php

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

declare(strict_types=1);

/**
 * Password helper module
 *
 * This fie contains useful functions related to password, as the password strength, the legacy
 * hashes and the encryption of the password fields
 */

/**
 * Password Strength
 *
 * This fucntion returns a number between 0 and 100 that try to categorize
 * the quality of the pass checked, this is useful to known if the new
 * password is a good option or maybe is needed to request another new
 * password
 *
 * @pass => password that do you want to check
 */
function password_strength($pass)
{
    require_once 'lib/zxcvbn/vendor/autoload.php';
    static $zxcvbn = null;
    if ($zxcvbn === null) {
        $zxcvbn = new \ZxcvbnPhp\Zxcvbn();
    }
    $result = $zxcvbn->passwordStrength($pass);
    return $result['score'] * 25;
}

/**
 * Verifies a password hash using the legacy PHPass framework.
 *
 * This function is designed for backward compatibility with older SaltOS3 versions
 * which used the external PHPass library for password hashing. Newer versions of SaltOS
 * rely on PHP's native password_hash() and password_verify() functions, but this function
 * is kept to ensure validation of legacy password hashes.
 *
 * @pass => The plain text password provided by the user.
 * @hash => The hashed password stored in the database (created with PHPass).
 *
 * Returns true if the given password matches the stored hash, false otherwise.
 *
 * Notes:
 *
 * - see https://www.openwall.com/phpass/ (Original PHPass project)
 */
function password_verify_phpass($pass, $hash)
{
    require_once 'lib/phpass/src/PasswordHash.php';
    static $t_hasher = null;
    if ($t_hasher === null) {
        $t_hasher = new PasswordHash(8, true);
    }
    $result = $t_hasher->CheckPassword($pass, $hash);
    return $result;
}

/**
 * Password key
 *
 * This function returns the key used to encrypt the password fields, derived from the
 * server/cryptkey of the config, or an empty string when the config has no key
 *
 * @text => the text of the key, the server/cryptkey of the config when it is null
 */
function __password_key($text = null)
{
    $key = strval($text ?? get_config('server/cryptkey'));
    if ($key === '') {
        return '';
    }
    return sodium_crypto_generichash($key, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
}

/**
 * Password open
 *
 * This function returns the decrypted value, or null when the value can not be decrypted
 * with the key, as a value that was not encrypted or a manipulated value
 *
 * @value => the value to decrypt
 * @key   => the key returned by __password_key
 */
function __password_open($value, $key)
{
    $data = base64_decode($value, true);
    if ($data === false || strlen($data) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return null;
    }
    $nonce = substr($data, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = substr($data, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);
    if ($plain === false) {
        return null;
    }
    return $plain;
}

/**
 * Password encrypt
 *
 * This function encrypts the value of a password field, using the server/cryptkey of the
 * config, the value is returned as is when the config has no key, when it is empty or when
 * it was already encrypted
 *
 * @value => the value to encrypt
 * @text  => the text of the key, the server/cryptkey of the config when it is null
 */
function password_encrypt($value, $text = null)
{
    $value = strval($value);
    $key = __password_key($text);
    if ($key === '' || $value === '' || __password_open($value, $key) !== null) {
        return $value;
    }
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return base64_encode($nonce . sodium_crypto_secretbox($value, $nonce, $key));
}

/**
 * Password decrypt
 *
 * This function decrypts the value of a password field, using the server/cryptkey of the
 * config, the value is returned as is when it can not be decrypted, as the values stored
 * before the key was set
 *
 * @value => the value to decrypt
 * @text  => the text of the key, the server/cryptkey of the config when it is null
 */
function password_decrypt($value, $text = null)
{
    $value = strval($value);
    $key = __password_key($text);
    if ($key === '' || $value === '') {
        return $value;
    }
    return __password_open($value, $key) ?? $value;
}

/**
 * Password version hash
 *
 * This function returns the hash of a password kept by the versions, a HMAC-SHA256 with a key
 * derived from the server/cryptkey of the config, the same hash while the password does not
 * change, the values of these fields are stored encrypted with the same key, so this hash
 * does not need the cost of the hashes of the passwords of the users
 *
 * @value => the value of the password
 * @text  => the text of the key, the server/cryptkey of the config when it is null
 */
function password_version_hash($value, $text = null)
{
    $key = sodium_crypto_generichash('versions', __password_key($text), SODIUM_CRYPTO_GENERICHASH_BYTES);
    return hash_hmac('sha256', strval($value), $key);
}

/**
 * Password decrypt row
 *
 * This function decrypts the fields marked as password in the dbschema of the table, used
 * by the screens that show the passwords to the users that can see the register
 *
 * @table => the table of the row
 * @row   => the row with the fields of the table
 */
function password_decrypt_row($table, $row)
{
    if (!is_array($row)) {
        return $row;
    }
    require_once 'php/lib/dbschema.php';
    foreach (get_passwords_from_dbschema($table) as $field) {
        if (isset($row[$field])) {
            $row[$field] = password_decrypt($row[$field]);
        }
    }
    return $row;
}

/**
 * Password cryptkey
 *
 * This function changes the key of all the password fields of the dbschema, each value is
 * decrypted with the old key and encrypted with the new key, an empty old key encrypts the
 * values that are not encrypted and an empty new key removes the encryption
 *
 * @old => the current key, it must be the server/cryptkey of the config
 * @new => the new key, to be set in the server/cryptkey of the config after this change
 *
 * Returns an array with the number of rows changed in each table
 *
 * Notes:
 *
 * The old key must be the key of the config, so a wrong old key can not encrypt twice the
 * values, and the values that already use the new key are not changed, so it can be
 * repeated, the versions are not changed because they keep the hash of the passwords
 */
function password_cryptkey($old, $new)
{
    if (!is_string($old) || !is_string($new)) {
        show_php_error(['phperror' => 'The old and new keys are required']);
    }
    if ($old !== strval(get_config('server/cryptkey'))) {
        show_php_error(['phperror' => 'The old key is not the key of the config']);
    }
    require_once 'php/lib/dbschema.php';
    $output = [];
    foreach (get_tables_from_dbschema() as $table) {
        $fields = get_passwords_from_dbschema($table);
        if (!count($fields)) {
            continue;
        }
        $output[$table] = 0;
        $names = implode(',', array_map('escape_reserved_word', $fields));
        $rows = execute_query_array("SELECT id, $names FROM $table");
        foreach ($rows as $row) {
            $sets = [];
            $values = [];
            foreach ($fields as $field) {
                $value = strval($row[$field] ?? '');
                $value2 = password_encrypt(password_decrypt($value, $old), $new);
                if ($value2 !== $value) {
                    $sets[] = escape_reserved_word($field) . ' = ?';
                    $values[] = $value2;
                }
            }
            if (count($sets)) {
                $values[] = $row['id'];
                db_query("UPDATE $table SET " . implode(',', $sets) . ' WHERE id = ?', $values);
                $output[$table]++;
            }
        }
    }
    return $output;
}
