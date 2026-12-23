# Penni Pinched

A shared budgeting web app for students, roommates and families. Every entry is signed and every edit is logged.

## Features

- Shared sheets with join codes, approved by the sheet's admin
- Income and expenses with custom categories
- Full edit history for every transaction
- Totals, savings and charts by day, month, year or custom dates

## Built with

XHTML 1.0, CSS, JavaScript (AJAX), PHP and MySQL. No frameworks.

## Setup

1. Install [XAMPP](https://www.apachefriends.org) and start Apache and MySQL.
2. Put this project in `htdocs/penni-pinched`.
3. In phpMyAdmin, import `database/schema.sql`. It creates the database.
4. Open `http://localhost/penni-pinched/` and register.

If your MySQL login isn't the XAMPP default, change it in `includes/config.php`.

## Authors

Ahmed Mohamed Elsayed and Mazen Rafeek

## License

[Unlicense](LICENSE) (public domain)
