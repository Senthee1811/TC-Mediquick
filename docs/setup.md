# Setting up MediQuick

Written for whoever has to get this project running again on a Windows machine with XAMPP.

## What is already done on this machine

- XAMPP is at `C:\xampp` with PHP 8.2.12 (`pdo_mysql` and `fileinfo` both on).
- The database `mediquick` exists, with the schema and the sample data loaded.
- A database user `mediquick_app` exists with `SELECT, INSERT, UPDATE, DELETE` on that
  database only. The site never connects as `root`.

## The port 3307 decision

Port 3306 on this machine is already held by a separately installed MySQL service
(`MySQL2610`), whose root password we do not have. Rather than stop somebody else's
service, XAMPP's own MariaDB runs on **3307** and the project points at it.

Start the database:

```
C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:/xampp/mysql/bin/my.ini --port=3307
```

To use the MySQL on 3306 instead, create the database and user there and change the
`db` block in `app\settings.php` (`'port' => 3306`).

> One-off repair already applied: `REPAIR TABLE mysql.db USE_FRM;` — XAMPP's privilege
> table had a corrupt Aria page, which stopped `GRANT` from running.

## Create the database from scratch

```
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 -P 3307 -e "CREATE DATABASE mediquick CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 -P 3307 mediquick < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root -h 127.0.0.1 -P 3307 mediquick < database\seed.sql
```

Then create the application user:

```sql
CREATE USER 'mediquick_app'@'127.0.0.1' IDENTIFIED BY 'choose-a-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON mediquick.* TO 'mediquick_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Copy `app\settings.example.php` to `app\settings.php` and put the password in it.
`settings.php` is listed in `.gitignore`, so it never reaches the repository.

## Running the site

**The quick way, for development and for the screenshots:**

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t D:\TC-Project\public D:\TC-Project\public\router.php
```

**Under Apache,** which is what the report should describe: add the block in
`docs\vhost-mediquick.conf` to `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, add

```
127.0.0.1    mediquick.localhost
```

to `C:\Windows\System32\drivers\etc\hosts` (as administrator), restart Apache, and open
<http://mediquick.localhost>.

Only `public\` is inside the document root. `app\`, `storage\`, `database\` and `tests\`
sit above it, so no URL can reach a settings file or a prescription.

**If Apache will not start,** something else is using port 80. The XAMPP Control Panel's
Netstat button names it. Restart Apache after every change to a config file.

## Checking that it works

```
C:\xampp\php\php.exe D:\TC-Project\tests\run.php
```

All 43 checks should pass. Then log in as `staff@mediquick.lk` (`Password123!`) and open
the staff overview: the numbers on it come from live queries, so if it renders, the
database connection, the session and the permission check are all working.
