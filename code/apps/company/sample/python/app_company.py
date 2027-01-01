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

records = [
    (
        1,
        1,
        'SaltOS Solutions SL',
        'B12345678',
        'Calle Ficticia 123, 3ºA',
        'Barcelona',
        'Barcelona',
        '08001',
        'Spain',
        '+34 933 123 456',
        'info@saltos.org',
        'https://www.saltos.org',
        'ES76 1234 5678 9101 2345 6789',
        'BESMESMMXXX',
        'RE - Régimen General',
        '8299',
        2,
        0,
        1,
        '',
        'Entidad acogida al régimen general del IVA'
    ),
    (
        2,
        1,
        'SaltOS Consulting',
        '12345678Z',
        'Avenida Ejemplo 45, 2º',
        'Girona',
        'Girona',
        '17001',
        'Spain',
        '+34 972 123 456',
        'consulting@saltos.org',
        'https://www.saltos.org',
        'ES91 2100 0418 4502 0005 1332',
        'CAIXESBBXXX',
        'ED - Estimación Directa Simplificada',
        '6202',
        1,
        1,
        0,
        'B',
        'Profesional sujeto a retención de IRPF'
    ),
]

with gzip.open('app_company.sql.gz', 'wt', encoding='utf-8') as f:
    f.write("INSERT INTO app_company (\n")
    f.write("    id, active, name, code, address, city, province, zip, country,\n")
    f.write("    phone, email, website, iban, swift,\n")
    f.write("    fiscal_regime, activity_code, tax_mode, withholding_mode, `default`, prefix, notes\n")
    f.write(") VALUES\n")

    values = []
    for record in records:
        values.append("({}, {}, '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', '{}', {}, {}, {}, '{}', '{}')".format(
            record[0],
            record[1],
            record[2].replace("'", "''"),
            record[3].replace("'", "''"),
            record[4].replace("'", "''"),
            record[5].replace("'", "''"),
            record[6].replace("'", "''"),
            record[7].replace("'", "''"),
            record[8].replace("'", "''"),
            record[9].replace("'", "''"),
            record[10].replace("'", "''"),
            record[11].replace("'", "''"),
            record[12].replace("'", "''"),
            record[13].replace("'", "''"),
            record[14].replace("'", "''"),
            record[15].replace("'", "''"),
            record[16],
            record[17],
            record[18],
            record[19].replace("'", "''"),
            record[20].replace("'", "''")
        ))

    f.write(",\n".join(values) + ";\n")
