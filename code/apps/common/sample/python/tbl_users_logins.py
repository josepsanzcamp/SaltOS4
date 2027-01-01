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


import gzip

firefox = 'Mozilla/5.0 (X11; Linux x86_64; rv:140.0) Gecko/20100101 Firefox/140.0'
chrome = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36'
safari = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Safari/605.1.15'
curl = 'curl/8.14.1'

data = [
    (1, '2026-11-02 08:58:12', 'admin', '192.168.1.10', firefox, 'ok'),
    (2, '2026-11-02 09:03:40', 'mlopez', '192.168.1.20', firefox, 'twofactor'),
    (3, '2026-11-02 09:03:55', 'mlopez', '192.168.1.20', firefox, 'ok'),
    (4, '2026-11-02 09:30:05', 'jvidal', '192.168.1.31', chrome, 'ko'),
    (5, '2026-11-02 09:30:21', 'jvidal', '192.168.1.31', chrome, 'expired'),
    (6, '2026-11-03 07:45:10', 'root', '203.0.113.45', curl, 'ko'),
    (7, '2026-11-03 07:45:12', 'root', '203.0.113.45', curl, 'ko'),
    (8, '2026-11-03 07:45:14', 'admin', '203.0.113.45', curl, 'ko'),
    (9, '2026-11-03 07:45:16', 'admin', '203.0.113.45', curl, 'ko'),
    (10, '2026-11-03 07:45:18', 'admin', '203.0.113.45', curl, 'ko'),
    (11, '2026-11-03 07:45:20', 'admin', '203.0.113.45', curl, 'ko'),
    (12, '2026-11-03 07:45:22', 'admin', '203.0.113.45', curl, 'ko'),
    (13, '2026-11-03 07:45:24', 'admin', '203.0.113.45', curl, 'blocked'),
    (14, '2026-11-03 08:40:02', 'mlopez', '192.168.1.20', firefox, 'twofactor'),
    (15, '2026-11-03 08:40:30', 'mlopez', '192.168.1.20', firefox, 'ok'),
    (16, '2026-11-04 10:12:00', 'lgarcia', '192.168.1.42', safari, 'ko'),
    (17, '2026-11-05 09:00:33', 'admin', '192.168.1.10', firefox, 'ok')
]

with gzip.open('tbl_users_logins.sql.gz', 'wt', encoding='utf-8') as f:
    f.write("INSERT INTO tbl_users_logins (id, created_at, login, remote_addr, user_agent, status) VALUES\n")
    for i, row in enumerate(data):
        line = "({}, '{}', '{}', '{}', '{}', '{}')".format(
            row[0], row[1], row[2], row[3],
            row[4].replace("'", "''"),
            row[5]
        )
        if i < len(data) - 1:
            line += ","
        f.write(line + "\n")
    f.write(";\n")
