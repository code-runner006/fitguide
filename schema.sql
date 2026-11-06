-- FitGuide database schema
-- Usage: mysql -u devuser -p devdb < schema.sql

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
  serving_size VARCHAR(50) NOT NULL,
  calories SMALLINT UNSIGNED NOT NULL,
  protein DECIMAL(5,1) NOT NULL,
  carbs DECIMAL(5,1) NOT NULL,
  fat DECIMAL(5,1) NOT NULL
);

CREATE TABLE exercises (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  muscle_group VARCHAR(50) NOT NULL,
  difficulty ENUM('beginner','intermediate','advanced') NOT NULL,
  description TEXT
);

CREATE TABLE food_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  food_id INT NOT NULL,
  servings DECIMAL(4,2) NOT NULL DEFAULT 1,
  log_date DATE NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
);