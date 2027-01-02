#  ____        _ _    ___  ____  _  _
# / ___|  __ _| | |_ / _ \/ ___|| || |
# \___ \ / _` | | __| | | \___ \| || |_
#  ___) | (_| | | |_| |_| |___) |__   _|
# |____/ \__,_|_|\__|\___/|____/   |_|
#
# SaltOS: Framework to develop Rich Internet Applications
# Copyright (c) 2007-2027 Josep Sanz Campderrós
# SPDX-License-Identifier: MIT
# Licensed under the MIT License.
# See the LICENSE file in the project root for full license information.

# The image of ZAP of the audit: the official image with the beta rules of the passive and the
# active scans and the alpha rules of the active scan, where the audit only enables the time
# based SQL injection of SQLite, installed once when the image is built, the audit starts ZAP
# without network access to its marketplace, so every run uses the same rules
FROM ghcr.io/zaproxy/zaproxy:stable
RUN zap.sh -cmd -silent -addoninstall ascanrulesBeta -addoninstall pscanrulesBeta \
        -addoninstall ascanrulesAlpha \
    && ls /home/zap/.ZAP/plugin | grep -q '^ascanrulesBeta-' \
    && ls /home/zap/.ZAP/plugin | grep -q '^pscanrulesBeta-' \
    && ls /home/zap/.ZAP/plugin | grep -q '^ascanrulesAlpha-'
