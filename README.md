# MediQuick Pharmacy

An online pharmacy built with HTML, CSS, JavaScript, PHP 8 and MySQL/MariaDB, with no
framework and no Composer packages. It covers the whole journey: browse, upload a
prescription, staff approval, payment, and order tracking.

## Run it

The database is already created and seeded on this machine. To start the site:

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\TC-Project\public D:\TC-Project\public\router.php
```

Then open <http://127.0.0.1:8000>. To run it under Apache instead, see
[docs/setup.md](docs/setup.md).

**The database server must be running.** This project uses the MariaDB that ships with
XAMPP, started on port **3307** because another MySQL service already holds 3306:

```
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:/xampp/mysql/bin/my.ini --port=3307
```

## Demo accounts

Password for all of them: `Password123!`

| Role     | Email                 | Can do                                               |
| -------- | --------------------- | ---------------------------------------------------- |
| Admin    | admin@mediquick.lk    | Everything, plus users, roles and categories          |
| Staff    | staff@mediquick.lk    | Products, stock, prescriptions, orders, inquiries     |
| Customer | nimal@example.com     | Shop, upload prescriptions, pay, track                |
| Customer | kamala@example.com    | A second customer, useful for access-control testing  |

## Tests

```
C:\xampp\php\php.exe D:\TC-Project\tests\run.php
```

43 checks covering validation, totals, status rules, payment signatures, upload rules,
the atomic stock update, price tampering, duplicate registration, escaping and filters.
The manual test cases and their results are in [docs/test-plan.md](docs/test-plan.md).

## Folders

```
D:\TC-Project\
  public\           the only folder a browser can reach
    index.php products.php product.php cart.php checkout.php
    login.php register.php logout.php pay.php prescription-file.php
    about.php contact.php health-tips.php 403.php 404.php 500.php
    account\        orders, order, prescriptions, inquiries, inquiry, profile, notifications
    staff\          index, products, product-edit, prescriptions, orders, order, inquiries, inquiry
    admin\          users, roles, categories
    api\            search.php, payment-notify.php
    assets\         style.css, app.js
  app\              no URL reaches these files
    settings.php    database password and payment keys (not in Git)
    db.php          one PDO connection and the query helpers
    helpers.php     escaping, CSRF, validation, flash messages, error handling
    auth.php        registration, login, sessions, roles and permissions
    products.php orders.php prescriptions.php payments.php inquiries.php notifications.php
    views.php       reusable HTML pieces (product row, pagination, timeline)
    header.php footer.php bootstrap.php
  storage\          prescription files and the error log, outside public\
  database\         schema.sql, seed.sql
  tests\            run.php
  docs\             setup, test plan, user manual, design notes
```

## How it is put together

- **One connection, prepared statements everywhere.** `app/db.php` opens a single PDO
  connection with emulation off, so every query is a real prepared statement.
- **Every page states what it needs.** A protected page starts with `require_login()` or
  `require_permission('...')`, and permissions live in `role_permissions`, so the admin
  can change what a role may do without touching code.
- **Every form that changes data** calls `csrf_check()`, validates, saves, then redirects,
  so refreshing the page cannot send it twice.
- **Prices are never read from the browser.** The cart holds product ids and quantities;
  the server reads every price from the database at checkout.
- **Stock is reserved atomically** inside the order transaction with
  `UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?`. If no row changes,
  the whole order rolls back.
- **Prescriptions live outside `public\`.** They are renamed to random names and served by
  `prescription-file.php`, which checks the account first.
- **A payment is only ever confirmed by a signed gateway notice.** Staff cannot mark an
  order paid by hand.

## Payments

`app/settings.php` has `payments.mode`:

- `simulated` (default) — a local test gateway. It signs its result with the merchant
  secret exactly as PayHere would, so the same signature check runs. It needs no internet.
- `payhere` — the real PayHere sandbox. PayHere cannot reach `localhost`, so expose the
  site first and put the public address in `payments.public_base`:

  ```
  ngrok http 8000
  ```

## Known limits

- Expired unpaid orders are cancelled when a member of staff opens the orders page or the
  overview, not by a scheduled task.
- Product images are not uploaded; the catalogue is text and typography only.
- Noto Sans is named first in the font stack but is not bundled, so a machine without it
  falls back to Segoe UI. Drop the font files into `public/assets/fonts` and add an
  `@font-face` rule to make it offline-proof.
- Email notification is not built; notifications are in-app only.
