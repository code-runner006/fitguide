# FitGuide

A fitness and nutrition web app for Pakistani users, built with the LAMP stack
(Linux, Apache, MySQL, PHP) plus plain HTML, CSS and JavaScript. No frameworks or libraries.

Users create an account with their body details, get personal daily calorie and macro
targets, browse Pakistani foods with their macros, log meals, follow an exercise guide and
track their weight over time.

## Features

- **Accounts:** two-step signup, login by username or email, sessions, logout, profile editing,
  password change and account deletion
- **Dashboard:** calorie ring, macro bars, today's meals, last-7-days chart and BMI
- **Foods:** 84 Pakistani foods with live search, category filters and sorting
- **Food diary:** log meals by date, delete entries, totals against your targets
- **Exercises:** 41 exercises filtered by muscle group, level and name
- **Progress:** weight log with an SVG line chart; targets follow your latest weight
- **Responsive design:** works on phones, tablets and desktops

## Tech stack

| Part | Technology |
|---|---|
| Frontend | HTML5, CSS3, vanilla JavaScript (fetch API, SVG charts) |
| Backend | PHP 8 with mysqli and prepared statements |
| Database | MySQL 8 |
| Server | Apache 2.4 |

## Setup

1. Create the tables and load the data:

        mysql -u devuser -p devdb < sql/schema.sql
        mysql -u devuser -p devdb < sql/seed_foods.sql
        mysql -u devuser -p devdb < sql/seed_exercises.sql

2. Copy `db.example.php` to `db.php` and fill in your own database details.
3. Point an Apache virtual host at the folder (with `AllowOverride All`) and open the site,
   for example `http://dev.local/fitguide/`.
4. Check the install: `bash tests/smoke.sh`

## Project structure

| Path | Purpose |
|---|---|
| `index.php` | Public landing page |
| `signup.php`, `login.php`, `logout.php` | Authentication |
| `home.php` | Dashboard |
| `foods.php`, `diary.php`, `exercises.php`, `progress.php`, `profile.php` | App pages |
| `includes/` | Shared PHP: bootstrap, auth and CSRF, helpers, nutrition and fitness logic, layout |
| `api/foods.php` | JSON endpoint for live food search |
| `assets/` | CSS, JavaScript and images |
| `sql/` | Schema and seed data |
| `errors/` | Friendly 403, 404 and 500 pages |
| `tests/smoke.sh` | Automated checks |

## Database

```mermaid
erDiagram
    users ||--|| profiles : has
    users ||--o{ food_logs : makes
    foods ||--o{ food_logs : "appears in"
    users ||--o{ weight_logs : records

    users {
        int id PK
        string username
        string email
        string password_hash
        timestamp created_at
    }
    profiles {
        int user_id PK, FK
        string full_name
        enum sex
        int age
        decimal height_cm
        decimal weight_kg
        enum activity_level
        enum goal
    }
    foods {
        int id PK
        string name
        string category
        string serving_size
        int calories
        decimal protein
        decimal carbs
        decimal fat
    }
    food_logs {
        int id PK
        int user_id FK
        int food_id FK
        decimal servings
        enum meal_type
        date log_date
    }
    weight_logs {
        int id PK
        int user_id FK
        decimal weight_kg
        date log_date
    }
    exercises {
        int id PK
        string name
        string muscle_group
        enum difficulty
        string equipment
        text description
        text instructions
    }
```

## How the daily targets are calculated

Mifflin-St Jeor estimates the calories your body burns at rest (BMR). That is multiplied by an
activity factor to get maintenance calories, then adjusted for the goal (-500 to lose, +400 to
gain, with a 1200 kcal minimum). Protein is 1.8 g per kg (2.0 when losing), fat is 25% of
calories and carbohydrates fill the rest. These are estimates, not medical advice.

## Security

- Passwords hashed with `password_hash()` and checked with `password_verify()`
- Prepared statements for every query (SQL injection)
- Output escaped with `htmlspecialchars()` (XSS) and a Content-Security-Policy
- CSRF tokens on every form
- Session id regenerated at login and password change, strict mode, HttpOnly and SameSite cookies
- Users can only read or delete their own rows
- Basic login throttling, server-side validation, private folders blocked by Apache
- Security headers and friendly error pages; real errors go to the server log only

## Limitations

- Login throttling is per browser session. A public site should also limit attempts per IP address.
- Food macros are typical averages and vary with the recipe and portion size.

## Author

Umer Farooq Afridi (BCSF24M017) - Web Technologies semester project
