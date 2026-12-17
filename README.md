# Orbis Credit Cases

Manage credit cases for overdue invoices in [Orbis](https://github.com/pronamic/wp-orbis), with statutory interest, collection costs and payment reminders.

## Features

- `orbis_credit_case` post type, available in WP admin and in the REST API at `/wp/v2/orbis/credit-cases`.
- Credit cases overview at `/orbis-credit-cases/`, with per credit case the date, customer, contact and total amount.
- Credit case details at `/orbis-credit-cases/<id>/`, with:
  - the customer, contact and email addresses;
  - the overdue invoices;
  - the statutory collection costs (Dutch “Besluit vergoeding voor buitengerechtelijke incassokosten”, for invoices dated after 1 July 2012);
  - the statutory commercial interest per period, compounded yearly;
  - a payment reminder and a final reminder (free-of-charge demand for payment) ready to copy into an email.
- A link to the credit case details below the content of a linked `orbis_credit_case` post.
- Translatable, with Dutch (`nl_NL`) translations included.

## Requirements

- WordPress
- [Orbis Contacts](https://github.com/pronamic/wp-orbis-contacts), for the customers (`{$wpdb->prefix}orbis_contacts`).
- The `orbis_credit_cases` and `orbis_credit_case_invoices` database tables. The plugin does not create these tables.

The templates use the active theme header and footer and [Bootstrap](https://getbootstrap.com/) classes, like the other Orbis plugins.

## Installation

```sh
composer install
```

## Development

### Build

```sh
composer run build
```

Builds the distribution version in `build/orbis-credit-cases/`, including the compiled translations, and a ZIP archive.

### Deploy

```sh
composer run deploy
```

Deploys with [Deployer](https://deployer.org/) using `deploy.php`: the plugin is built locally (`composer run build`), uploaded as a new release and symlinked into the plugins directory. The hosts and paths are imported from `$HOME/deployer.php`, override this with the `DEPLOYER_IMPORT` environment variable.

### Translations

```sh
composer run make-pot
```

Updates `languages/orbis-credit-cases.pot` and merges it into the `.po` files. Translate the strings in `languages/orbis-credit-cases-nl_NL.po` and compile the `.mo` file with:

```sh
vendor/bin/wp i18n make-mo languages/
```

### Linting

```sh
composer run phpcs
```

## Directory Structure

```
orbis-credit-cases/
├── orbis-credit-cases.php   # Main plugin file: post type, rewrite rules and templates
├── templates/
│   ├── credit-cases.php     # Credit cases overview
│   └── credit-case.php      # Credit case details, interest, collection costs and reminders
└── languages/
```

## License

GPL-2.0-or-later
