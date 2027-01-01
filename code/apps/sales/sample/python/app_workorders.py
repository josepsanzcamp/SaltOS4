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
import random
from faker import Faker
from pathlib import Path

def generate_app_workorders_sql_gz():
    path = Path("app_workorders.sql.gz")
    fake = Faker()
    sql = "INSERT INTO `app_workorders` (`id`, `date`, `worker_id`, `client_id`, `description`, `hours`, `price`, `total`, `invoice_id`) VALUES\n"
    rows = []
    for i in range(1, 101):
        date = fake.date_between(start_date='-6M', end_date='today').isoformat()
        worker_id = random.randint(1, 50)
        client_id = random.randint(1, 100)

        def fake_paragraphs(min_paragraphs=1, max_paragraphs=4):
            return "\n\n".join(
                fake.paragraph().replace("'", "''")
                for _ in range(random.randint(min_paragraphs, max_paragraphs))
            )

        description = fake_paragraphs()
        hours = round(random.uniform(1, 8), 2)
        price = round(random.uniform(20, 100), 2)
        total = round(hours * price, 2)
        invoice_id = random.randint(1, 100)
        row = f"({i}, '{date}', {worker_id}, {client_id}, '{description}', {hours}, {price}, {total}, {invoice_id})"
        rows.append(row)
    sql += ",\n".join(rows) + ";"
    with gzip.open(path, "wt", encoding="utf-8") as f:
        f.write(sql)
    return path

generate_app_workorders_sql_gz()
