# How to run MediQuick Pharmacy

Step-by-step instructions to start the app on this Windows machine. Everything is already
installed and the database is already seeded, so this is a start-up guide, not an
installation guide. To rebuild the database from nothing, or to run the site under Apache
instead, see [docs/setup.md](docs/setup.md).

You need two things running: **the database**, then **the web server**. In that order.

---

## Before you start

| Requirement | Where it is | Check |
| --- | --- | --- |
| PHP 8.2 | `C:\xampp\php\php.exe` | `C:\xampp\php\php.exe -v` prints `PHP 8.2.12` |
| MariaDB | `C:\xampp\mysql\bin\mysqld.exe` | file exists |
| Settings file | `D:\TC-Project\app\settings.php` | file exists (it is not in Git — copy `app\settings.example.php` and fill in the database password if it is missing) |

Open two terminals. Each server holds its window for as long as it runs.

---

## Step 1 — Start the database

In the first terminal:

```
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:/xampp/mysql/bin/my.ini --port=3307
```

**Port 3307 is deliberate.** Port 3306 on this machine is held by a separate MySQL
installation we do not own, so XAMPP's MariaDB runs on 3307 and `app\settings.php` points
there. Do not drop the `--port=3307`.

Leave this window open. The server is ready when it stops printing and sits idle. To
confirm it is listening:

```
netstat -ano | findstr ":3307"
```

You should see two `LISTENING` lines.

## Step 2 — Start the web server

In the second terminal:

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\TC-Project\public D:\TC-Project\public\router.php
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
C:\xampp\php\php.exe D:\TC-Project\tests\run.php
```

All 43 checks should pass. The tests need the database running (Step 1), but not the web
server.

---

## If something goes wrong

**The page says it cannot connect to the database.**
The database is not running, or it is not on 3307. Redo Step 1 and check the `netstat`
output. Also confirm `app\settings.php` exists and its `db` block says `'port' => 3307`.

**MariaDB exits with `Bind on TCP/IP port ... error: 10048`, mentioning 3306.**
Something else holds the port. Make sure you passed `--port=3307`, and check nothing is
already on 3307:

```
netstat -ano | findstr ":3307"
```

**MariaDB exits with `InnoDB: The innodb_system data file 'ibdata1' must be writable`.**
Another `mysqld` process has the data folder open. List them:

```
powershell -Command "Get-Process mysqld | Select-Object Id"
```

One of them is the separate MySQL service on port 3306 and must be left alone. If a stray
XAMPP `mysqld` is listening on nothing, stop that one and retry Step 1. This happened on
27 December 2026 and a clean retry fixed it.

**Port 8000 is already in use.**
Either the server is already running — just open the site — or pick another port, for
example `-S 127.0.0.1:8080`, and open <http://127.0.0.1:8080>.

**A page is blank or shows a 500.**
Check the error log under `D:\TC-Project\storage\logs\`. The log is deliberately outside
`public\`, so no visitor can read it.

**Uploading a prescription fails.**
`D:\TC-Project\storage\prescriptions\` must exist and be writable.
