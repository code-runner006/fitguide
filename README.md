# FitGuide

A fitness guide web app built with the LAMP stack (Linux, Apache, MySQL, PHP).
Users sign up with their body details, log in, and see daily calorie and macro targets,
Pakistani foods with macros, a food diary, exercises and progress tracking.

## Setup

1. Create the tables and load the data:

        mysql -u devuser -p devdb < sql/schema.sql
        mysql -u devuser -p devdb < sql/seed_foods.sql
        mysql -u devuser -p devdb < sql/seed_exercises.sql

2. Copy `db.example.php` to `db.php` and put in your own database password.
3. Serve the folder with Apache, then open http://dev.local/fitguide/

## Author

Umer Farooq Afridi (BCSF24M017) - Web Technologies project
