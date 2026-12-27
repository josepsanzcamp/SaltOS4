#  ____        _ _    ___  ____  _  _
# / ___|  __ _| | |_ / _ \/ ___|| || |
# \___ \ / _` | | __| | | \___ \| || |_
#  ___) | (_| | | |_| |_| |___) |__   _|
# |____/ \__,_|_|\__|\___/|____/   |_|
#
# SaltOS: Framework to develop Rich Internet Applications
# Copyright (c) 2007-2026 Josep Sanz Campderrós
# SPDX-License-Identifier: MIT
# Licensed under the MIT License.
# See the LICENSE file in the project root for full license information.

import gzip

data = [
    (1, 1, 'Draft', 'Quote in preparation'),
    (2, 1, 'Sent', 'Quote sent to customer'),
    (3, 1, 'Accepted', 'Customer accepted the quote'),
    (4, 1, 'Rejected', 'Customer rejected the quote'),
    (5, 1, 'Expired', 'Quote validity expired'),
    (6, 1, 'Cancelled', 'Manually cancelled'),
    (7, 1, 'Pending', 'Awaiting response'),
    (8, 1, 'Reviewed', 'Reviewed by manager'),
    (9, 1, 'Converted', 'Converted to invoice'),
    (10, 1, 'Closed', 'Closed without result')
]

with gzip.open('app_quotes_status.sql.gz', 'wt', encoding='utf-8') as f:
    f.write("INSERT INTO app_quotes_status (id, active, name, description) VALUES\n")
    for i, row in enumerate(data):
        line = "({}, {}, '{}', '{}')".format(
            row[0], row[1],
            row[2].replace("'", "''"),
            row[3].replace("'", "''")
        )
        if i < len(data) - 1:
            line += ","
        f.write(line + "\n")
    f.write(";\n")
