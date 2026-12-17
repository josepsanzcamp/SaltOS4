# Application System

Applications in SaltOS4 are modular, defined in folders under `apps/`. Each folder groups related apps, for example `crm/` contains the customers, the leads, the quotes and the meetings, and each app declares its folder in the `folder` field of its manifest.

Each folder may contain:

- `xml/`: the definitions of the apps:
  - `manifest.yaml`: declares the apps of the folder (see Manifest Files)
  - `dbschema.xml` and `dbstatic.xml`: database structure and static content (see Database)
  - `<app>.yaml`: a declarative app (see YAML-based Apps)
  - `<app>.xml`: a complex app (see XML-based Complex Apps)
  - `<app>_pdf.xml`: the PDF template of an app, as `invoices_pdf.xml`
- `php/`: PHP functions used by the apps of the folder, loaded with the `require` attribute
- `js/`: JavaScript of the apps, with its named actions, published by `make web`
- `locale/<lang>/`: the `messages.yaml` translations and the help page of each app (`<app>.t2t` and the generated `<app>.html`)
- `sample/`: demo data, loaded by `setup/<folder>`, as `.sql.gz` files in `sample/sql/` or with a `sample/setup.php`
- `lib/`: third-party libraries used only by the folder, with its `licenses.yaml`

A simple app needs only its entry in `manifest.yaml`, its table in `dbschema.xml` and its `<app>.yaml`. The `php/`, `js/` and `lib/` folders are only needed by the complex apps.
