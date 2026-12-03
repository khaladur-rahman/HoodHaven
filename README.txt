HOODHAVEN - XAMPP SETUP
========================

This is a beginner-friendly procedural PHP/MySQL store. It uses PHP 8+,
MySQLi, HTML, Tailwind CSS from its CDN, vanilla JavaScript and CSS.

1. Put the project in XAMPP
---------------------------
The current project folder is:

    C:\xampp.php\htdocs\HoodHaven

Start Apache and MySQL in the XAMPP Control Panel. If this installation uses
a different document root, put the HoodHaven folder under that htdocs folder.

2. Create and import the base database
--------------------------------------
Open http://localhost/phpmyadmin, create a database named hoodhaven_new, then
select it and import database/hoodhaven_new.sql.

The base SQL file is the original schema. It contains the original sample
categories and products; the separate migration below updates them without
deleting customer accounts, orders or order items.

3. Configure the database
-------------------------
Check DB_HOST, DB_USER, DB_PASS and DB_NAME in config/config.php. Standard
XAMPP defaults are localhost, root, a blank password and hoodhaven_new.

4. Back up before the mobile/catalog migration
-----------------------------------------------
Before running a migration, create a private backup folder, then create a full
backup from a PowerShell or Command Prompt window:

    mkdir C:\HoodHavenBackups
    C:\xampp.php\mysql\bin\mysqldump.exe --user=root --single-transaction --routines --triggers --events --hex-blob --default-character-set=utf8mb4 --databases hoodhaven_new --result-file=C:\HoodHavenBackups\hoodhaven_new_before_migration.sql

Use your configured MySQL username/password if they differ. Keep backups in a
private location and do not publish them.

5. Check mobile numbers before migration
----------------------------------------
The migration checks that every existing customer has a valid Bangladesh
mobile number and that no two numbers are equivalent. If its preflight reports
an invalid or duplicate number, stop and resolve it with the customer before
proceeding. Do not edit users.phone as part of this catalog migration: existing
stored mobile values are preserved exactly as-is.

6. Run the one-time migration
-----------------------------
Only after correcting all duplicate/invalid numbers and making a fresh backup,
select hoodhaven_new in phpMyAdmin and import:

    database/migrations/20261201_mobile_categories_catalog.sql

The migration keeps every existing users.phone value unchanged. It adds a
generated phone_canonical column and a unique index on that column; local and
international forms of the same valid mobile map to the same key. Customer
forms accept either format and new registrations are stored in local
01XXXXXXXXX format. The migration also makes customer/order email optional
while preserving existing email values, adds unique SKU support, changes the
categories to the four fixed HoodHaven categories, hides old product rows
instead of deleting them, and adds 80 active products. It does not delete or
rewrite customers, orders, order_items, or stored phone numbers. It is a
one-time migration; do not import it twice. Review its final category counts
and total count (20 per category, 80 total) in phpMyAdmin.

7. Create the first admin
-------------------------
Visit http://localhost/HoodHaven/create_admin.php. Create an admin using your
own credentials and a password of at least 12 characters. Delete
create_admin.php after setup. Admin sign-in is at
http://localhost/HoodHaven/admin/login.php.

8. Open the store and test shopping
-----------------------------------
Visit http://localhost/HoodHaven/. Register with a Bangladesh mobile number
and password, sign in with those details, choose a product and size, add it to
your bag, and complete Cash on Delivery checkout. Order history is available
from My account; admins can manage products and orders in the admin panel.

CATALOG AND IMAGES
------------------
Children's hoodie sizes use age ranges; adult hoodies use standard clothing
sizes. New catalog products have no invented image paths. When an image field
is blank, a local hoodie illustration uses that product's first assigned color;
the product detail image follows the selected color. Uploaded JPG, PNG and
WebP product images are supported by the admin panel.

To add the expanded, balanced color palette to the existing 80 products, first
back up the database, then manually run
database/migrations/20261201_product_color_variety.sql against hoodhaven_new.
This optional data-only migration prepends a distinct palette color to each
product while retaining its current color options. It does not change schema,
stock, categories, customers, orders or order items. It is not run
automatically by the website.

Product photos and Tailwind CSS are loaded from external services and require
an internet connection. This project is for training and needs production
hosting/security, backups and policy review before public commercial use.
