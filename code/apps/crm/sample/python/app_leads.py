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

def generar_cif():
    letras = "ABCDEFGHJNPQRSUVW"
    letra = random.choice(letras)
    numero = random.randint(1000000, 9999999)
    digito = random.randint(0, 9)
    return f"{letra}{numero}{digito}"

def generate_app_leads_sql_gz():
    path = Path("app_leads.sql.gz")
    fake = Faker()
    sql = "INSERT INTO `app_leads` (`id`, `active`, `name`, `address`, `city`, `province`, `zip`, `country`, `code`, `email`, `phone`, `website`, `notes`, `contact`, `source`, `status_id`, `assigned_to`) VALUES\n"
    rows = []
    for i in range(1, 101):
        active = random.randint(0, 1)
        name = fake.company().replace("'", "''")
        address = fake.street_address().replace("'", "''")
        city = fake.city()
        province = fake.state()
        zip_code = fake.postcode()
        country = fake.country().replace("'", "''")
        code = generar_cif()
        email = fake.company_email()
        phone = fake.phone_number()
        website = f"https://{fake.domain_name()}"
        notes = fake.sentence(nb_words=10).replace("'", "''")
        contact = fake.name().replace("'", "''")
        source = fake.random_element(elements=("Web", "Referral", "Event", "Email", "Phone")).replace("'", "''")
        status = random.randint(1, 4)
        assigned_to = random.randint(1, 5)
        row = f"({i}, {active}, '{name}', '{address}', '{city}', '{province}', '{zip_code}', '{country}', '{code}', '{email}', '{phone}', '{website}', '{notes}', '{contact}', '{source}', {status}, {assigned_to})"
        rows.append(row)
    sql += ",\n".join(rows) + ";"
    with gzip.open(path, "wt", encoding="utf-8") as f:
        f.write(sql)
    return path

generate_app_leads_sql_gz()
