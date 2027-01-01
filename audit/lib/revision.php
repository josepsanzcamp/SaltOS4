<?php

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

declare(strict_types=1);

/**
 * Audit revision
 *
 * This file contains the helper that names the code of a run of the audit, used by the
 * summaries of audit/reports and the results of the documentation.
 */

/**
 * Audit revision
 *
 * Returns the revision and the short hash of the commit of the code, as r3003 (f72f006ac),
 * the revision is the number of commits, as in the versions of SaltOS, and says when the
 * code has local changes that are not committed.
 */
function audit_revision(): string
{
    $git = 'git -C ' . escapeshellarg(__DIR__);
    $count = trim((string)shell_exec("$git rev-list --count HEAD"));
    $hash = trim((string)shell_exec("$git rev-parse --short HEAD"));
    $changes = trim((string)shell_exec("$git status --porcelain --untracked-files=no"));
    return "r$count ($hash)" . ($changes === '' ? '' : ' with local changes');
}
