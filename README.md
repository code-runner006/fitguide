# FitGuide

A fitness guide web app built with the LAMP stack (Linux, Apache, MySQL, PHP).
Users sign up with their body details, log in, and see their daily calorie and macro targets.

## Setup

1. Create the tables:

        mysql -u devuser -p devdb < schema.sql

2. Copy `db.example.php` to `db.php` and put in your own database password.
3. Serve the folder with Apache, then open http://dev.local/fitguide/

## Author

Umer Farooq Afridi (BCSF24M017) - Web Technologies project
