BAYNAX PHARMACY - Pharmacy Management System
=============================================

A stand-alone pharmacy shop system: counter sales with printed receipts,
receiving stock from suppliers, stock adjustments, batch and expiry
tracking, and stock / sales / profit reports. There are no patients,
doctors or laboratory in this edition.

SETUP (XAMPP)
1. Put this folder in htdocs as  C:\xampp\htdocs\pharmacy
   (keep index.php, hms\ and assets\ side by side).
2. Open phpMyAdmin -> Import -> choose  _db\baynax_pharmacy_database.sql -> Go.
   It creates the database "baynax_pharmacy" with:
     - 136 medicines on the price list (stock 0 - receive your stock first)
     - medicine categories, roles and permissions
     - NO sales, staff or suppliers - it is a clean start.
3. Copy hms\include\config.local.sample.php to hms\include\config.local.php
   and set the database settings (DB_NAME 'baynax_pharmacy').
4. Open  http://localhost/pharmacy/            (public website)
         http://localhost/pharmacy/hms/login.php   (staff login)

FIRST LOGIN
   Username: admin
   Password: Baynax@2026      <- change it at once (Change Password)

GETTING STARTED
   1. Suppliers   - add the wholesalers you buy from.
   2. Price List  - set the selling price of each medicine (a medicine
                    with no price cannot be sold).
   3. Receive Stock - enter each delivery: quantity, cost, batch number and
                    expiry date. For stock already on your shelves use
                    Receive Stock with "No supplier / opening stock", or
                    Stock Adjustments -> Opening stock.
   4. Staff       - create a Pharmacist account for each counter person.
   5. New Sale    - search, add, take payment, print the receipt.

ROLES
   Administrator  - everything, including money reports and staff.
   Manager        - runs the shop; no money reports.
   Pharmacist     - sells, receives stock, adjusts stock, stock reports.

HOW STOCK WORKS
   - Every box is recorded with its batch and expiry date.
   - Sales take the earliest-expiring batch first.
   - Expired stock can never be sold; remove it with Stock Adjustments ->
     Remove from stock -> pick the expired batch.
   - Every movement (sale, delivery, adjustment) is on the Stock Movements
     report with who did it.

EDITION SWITCH
   hms\include\brand.php has  define('HMS_EDITION', 'pharmacy');
   The same code runs the hospital and clinic editions; each edition uses
   its own database.

BRANDING
   Name, slogan, phone, email, address, opening hours and theme colours:
       hms\include\brand.php
   Website "About" and "Contact" text: stored in the database (tblpage).
   Logos: assets\images\baynax-logo.png, baynax-logo-full.png,
          baynax-logo-full-light.png  (same files in hms\assets\images).
   Website photo gallery: put your own .jpg/.png photos in
          assets\images\baynax-gallery\  - the gallery appears automatically.
