# How to run MediQuick Pharmacy

Step-by-step instructions to start the app. Everything the app needs is already installed
where this project is set up, so this is a start-up guide, not an installation guide. To
rebuild the database from nothing, or to run the site under Apache instead, see
[docs/setup.md](docs/setup.md).

You need two things running: **the database**, then **the web server**. In that order.

---

## Paths used below

Two paths change from machine to machine. Work out yours once and use them throughout:

| Placeholder | What it is | Typical value |
| --- | --- | --- |
| `<XAMPP>` | Your XAMPP installation folder | `C:\xampp` |
| `<PROJECT>` | The folder holding this file, `app\` and `public\` | wherever you cloned or copied the project |

The commands below assume **your terminal is open in `<PROJECT>`**, so the project's own
files are given as relative paths and only XAMPP's own tools need `<XAMPP>`. To get there:

```
cd <PROJECT>
```

If you add `<XAMPP>\php` to your `PATH`, you can type `php` instead of
`<XAMPP>\php\php.exe` in every command below.

---

## Before you start

| Requirement | Check |
| --- | --- |
| PHP 8.2, with `pdo_mysql` and `fileinfo` enabled | `<XAMPP>\php\php.exe -v` prints PHP 8.2 or newer |
| MariaDB | `<XAMPP>\mysql\bin\mysqld.exe` exists |
| Settings file | `app\settings.php` exists — it is not in Git, so if it is missing, copy `app\settings.example.php` to `app\settings.php` and fill in the database password |

Open two terminals, both in `<PROJECT>`. Each server holds its window for as long as it
runs.

---

## Step 1 — Start the database

In the first terminal:

```
<XAMPP>\mysql\bin\mysqld.exe --defaults-file=<XAMPP>/mysql/bin/my.ini --port=3307
```

Note the forward slashes in `--defaults-file`: MariaDB wants them that way.

**Why 3307?** On the machine this project was built on, port 3306 was held by a separate
MySQL installation, so XAMPP's MariaDB was moved to 3307 and `app\settings.php` points
there. Keep the two in step:

- If you run the database on **3307**, leave `app\settings.php` alone.
- If **3306** is free on your machine and you would rather use it, drop `--port=3307` from
  the command above and set `'port' => 3306` in the `db` block of `app\settings.php`.

Leave this window open. The server is ready when it stops printing and sits idle. To
confirm it is listening, in your other terminal:

```
netstat -ano | findstr ":3307"
```

You should see two `LISTENING` lines.

## Step 2 — Start the web server

In the second terminal:

```
<XAMPP>\php\php.exe -S 127.0.0.1:8000 -t public public/router.php
```

Leave this window open too. It prints a line for every request, which is useful while
testing.

## Step 3 — Open the site

<http://127.0.0.1:8000>

The home page lists products from the database. If products appear, the whole chain — PHP,
the PDO connection, and the seeded data — is working.

---

## Logging in

Password for every demo account: `Password123!`

| Role | Email | What to try |
| --- | --- | --- |
| Customer | `nimal@example.com` | Shop, upload a prescription, pay, track an order |
| Customer | `kamala@example.com` | A second customer, for checking one account cannot see another's data |
| Staff | `staff@mediquick.lk` | Approve prescriptions, manage products and stock, handle orders |
| Admin | `admin@mediquick.lk` | Everything, plus users, roles and categories |

A good single check that everything works: log in as `staff@mediquick.lk` and open the
staff overview. Its figures come from live queries, so if the page renders, the database
connection, the session and the permission check are all fine.

Payments run in `simulated` mode by default — a local test gateway that signs its result
the same way PayHere does, so no internet is needed. You can complete a full order without
any real payment account.

---

## Stopping

Press `Ctrl+C` in each terminal, the web server first, then the database. Closing the
windows also works.

---

## Running the tests

```
<XAMPP>\php\php.exe tests\run.php
```

All 43 checks should pass. The tests need the database running (Step 1), but not the web
server.

---

## If something goes wrong

**The page says it cannot connect to the database.**
The database is not running, or it is not on the port the app expects. Redo Step 1, check
the `netstat` output, and confirm the `db` block in `app\settings.php` names the same port
you started MariaDB on.

**MariaDB exits with `Bind on TCP/IP port ... error: 10048`.**
Something else already holds that port. The message names it. Either start MariaDB on a
free port and update `app\settings.php` to match, or stop whatever is using it — but check
first that it is not a database service someone else depends on.

**MariaDB exits with `InnoDB: The innodb_system data file 'ibdata1' must be writable`.**
Another `mysqld` process has the data folder open. List them:

```
powershell -Command "Get-Process mysqld | Select-Object Id"
```

If one of them is a MySQL service you do not own, leave it alone. If a stray XAMPP
`mysqld` is listening on nothing, stop that one and retry Step 1 — a clean retry usually
fixes it.

**Port 8000 is already in use.**
Either the server is already running — just open the site — or pick another port, for
example `-S 127.0.0.1:8080`, and open <http://127.0.0.1:8080>.

**A page is blank or shows a 500.**
Check the error log in `storage\logs\`. The log is deliberately outside `public\`, so no
visitor can read it.

**Uploading a prescription fails.**
`storage\prescriptions\` must exist and be writable.
