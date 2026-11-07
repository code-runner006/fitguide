-- FitGuide database schema (final version)
-- Fresh install:  mysql -u devuser -p devdb < sql/schema.sql
-- Database from Phase 1:  run sql/upgrade_v2.sql instead.

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE profiles (
  user_id INT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  sex ENUM('male','female') NOT NULL,
  age TINYINT UNSIGNED NOT NULL,
  height_cm DECIMAL(5,1) NOT NULL,
  weight_kg DECIMAL(5,1) NOT NULL,
  activity_level ENUM('sedentary','light','moderate','active','very_active') NOT NULL,
  goal ENUM('lose','maintain','gain') NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE foods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(30) NOT NULL DEFAULT 'Other',
  serving_size VARCHAR(50) NOT NULL,
  calories SMALLINT UNSIGNED NOT NULL,
  protein DECIMAL(5,1) NOT NULL,
  carbs DECIMAL(5,1) NOT NULL,
  fat DECIMAL(5,1) NOT NULL,
  UNIQUE KEY uq_food_name (name),
  KEY idx_food_category (category)
);

CREATE TABLE exercises (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  muscle_group VARCHAR(50) NOT NULL,
  difficulty ENUM('beginner','intermediate','advanced') NOT NULL,
  equipment VARCHAR(50) NOT NULL DEFAULT 'Bodyweight',
  description TEXT,
  instructions TEXT,
  UNIQUE KEY uq_exercise_name (name),
  KEY idx_exercise_group (muscle_group)
);

CREATE TABLE food_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  food_id INT NOT NULL,
  servings DECIMAL(4,2) NOT NULL DEFAULT 1,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'snack',
  log_date DATE NOT NULL,
  KEY idx_log_user_date (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
);

CREATE TABLE weight_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  weight_kg DECIMAL(5,1) NOT NULL,
  log_date DATE NOT NULL,
  UNIQUE KEY uq_weight_user_date (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);