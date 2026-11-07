-- FitGuide upgrade: Phase 1 database -> final version
-- Run ONCE on an existing database:  sudo mysql devdb < sql/upgrade_v2.sql

ALTER TABLE foods
  ADD COLUMN category VARCHAR(30) NOT NULL DEFAULT 'Other' AFTER name,
  ADD UNIQUE KEY uq_food_name (name),
  ADD KEY idx_food_category (category);

ALTER TABLE exercises
  ADD COLUMN equipment VARCHAR(50) NOT NULL DEFAULT 'Bodyweight' AFTER difficulty,
  ADD COLUMN instructions TEXT AFTER description,
  ADD UNIQUE KEY uq_exercise_name (name),
  ADD KEY idx_exercise_group (muscle_group);

ALTER TABLE food_logs
  ADD COLUMN meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL DEFAULT 'snack' AFTER servings,
  ADD KEY idx_log_user_date (user_id, log_date);

CREATE TABLE weight_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  weight_kg DECIMAL(5,1) NOT NULL,
  log_date DATE NOT NULL,
  UNIQUE KEY uq_weight_user_date (user_id, log_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);