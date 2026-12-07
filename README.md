# Sarawak Crafts

## Run locally with XAMPP

1. Put the project in `htdocs/sarawak-crafts`. Start Apache and MySQL in the XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin/` and import `database/schema.sql`. This creates the `sarawak_crafts` database. To populate the catalog, select that database and import `database/seed.sql` once.
3. Open `http://localhost/sarawak-crafts/` and use **Account → Register**. New accounts are saved in the local `sarawak_crafts.users` table, which you can browse in phpMyAdmin.

The defaults use MySQL on `127.0.0.1`, port `3306` or `3307`, with XAMPP's default `root` account. If your local MySQL credentials or port differ, copy `config/db.example.php` to `config/db.local.php` and fill in your local settings. Accounts registered on the hosted site are stored in its separate database.

## Deploy to InfinityFree

- The workflow publishes the upstream `kwsiewung/sarawak-crafts` repository. It runs on pushes to upstream `main` and can also be started manually there.
- In the upstream repository's GitHub Actions secrets, set `FTP_SERVER`, `FTP_USERNAME`, and `FTP_PASSWORD` to the values for the InfinityFree FTP account. If the upload reports `530 Login authentication failed`, verify those credentials in the InfinityFree control panel before rerunning the workflow.
- Keep `/htdocs/config/db.local.php` on InfinityFree with the hosting account's MySQL hostname, port, database name, username, and password. Use `config/db.example.php` for the array structure. The upload excludes the private config.
- For a new hosted database, create and select it in the hosting control panel and import the table definitions from `database/schema.sql`. Omit the initial `CREATE DATABASE` and `USE` statements when importing into the database assigned by InfinityFree.
