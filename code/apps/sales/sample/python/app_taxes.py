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
from pathlib import Path

def generate_app_taxes_sql_gz():
    path = Path("app_taxes.sql.gz")
    tax_rows = [
        (1, 0, "IVA 21%", "Standard VAT rate of 21%", 21.00, 1, 1),
        (2, 0, "IVA 10%", "Reduced VAT rate of 10%", 10.00, 1, 0),
        (3, 0, "IVA 4%", "Super-reduced VAT rate of 4%", 4.00, 1, 0),
        (4, 0, "Exempt / Not subject", "Operations exempt or not subject to VAT", 0.00, 1, 0),
        (5, 1, "IRPF 15%", "Standard income tax withholding of 15%", 15.00, 1, 0),
        (6, 1, "IRPF 7%", "Reduced income tax withholding of 7%", 7.00, 1, 0)
    ]
    sql = "INSERT INTO `app_taxes` (`id`, `type`, `name`, `description`, `value`, `active`, `default`) VALUES\n"
    values = []
    for r in tax_rows:
        id_, type_, name, desc, value, active, default = r
        name_escaped = name.replace("'", "''")
        desc_escaped = desc.replace("'", "''")
        values.append(f"({id_}, {type_}, '{name_escaped}', '{desc_escaped}', {value}, {active}, {default})")
    sql += ",\n".join(values) + ";\n"
    with gzip.open(path, "wt", encoding="utf-8") as f:
        f.write(sql)
    return path

generate_app_taxes_sql_gz()
