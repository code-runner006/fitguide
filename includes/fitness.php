<?php
// Fitness helpers: exercises, weight tracking and profile validation.

// ---------- Exercises ----------

// All muscle groups, A-Z
function exercise_groups(mysqli $conn) {
    $result = $conn->query("SELECT DISTINCT muscle_group FROM exercises ORDER BY muscle_group");
    return array_column($result->fetch_all(MYSQLI_ASSOC), "muscle_group");
}

// Search exercises by name, muscle group and difficulty
function search_exercises(mysqli $conn, $q = "", $group = "", $level = "") {
    $sql = "SELECT id, name, muscle_group, difficulty, equipment, description, instructions
            FROM exercises WHERE 1 = 1";
    $types = "";
    $params = [];

    if ($q !== "") {
        $sql .= " AND name LIKE ?";
        $types .= "s";
        $params[] = "%" . addcslashes($q, "%_\\") . "%";
    }
    if ($group !== "") {
        $sql .= " AND muscle_group = ?";
        $types .= "s";
        $params[] = $group;
    }
    if ($level !== "") {
        $sql .= " AND difficulty = ?";
        $types .= "s";
        $params[] = $level;
    }
    $sql .= " ORDER BY muscle_group, FIELD(difficulty, 'beginner', 'intermediate', 'advanced'), name LIMIT 200";

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}


// ---------- Weight tracking ----------

// The user's weight entries, oldest first (the latest $limit entries)
function weight_history(mysqli $conn, $userId, $limit = 120) {
    $userId = (int) $userId;
    $limit  = (int) $limit;
    $stmt = $conn->prepare(
        "SELECT id, weight_kg, log_date FROM weight_logs
         WHERE user_id = ? ORDER BY log_date DESC LIMIT ?"
    );
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return array_reverse($rows);
}

// One entry per day: update it if it exists, otherwise insert it
function save_weight(mysqli $conn, $userId, $weight, $date) {
    $userId = (int) $userId;
    $weight = (float) $weight;

    $stmt = $conn->prepare("SELECT id FROM weight_logs WHERE user_id = ? AND log_date = ?");
    $stmt->bind_param("is", $userId, $date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $id = (int) $row["id"];
        $stmt = $conn->prepare("UPDATE weight_logs SET weight_kg = ? WHERE id = ?");
        $stmt->bind_param("di", $weight, $id);
    } else {
        $stmt = $conn->prepare("INSERT INTO weight_logs (user_id, weight_kg, log_date) VALUES (?, ?, ?)");
        $stmt->bind_param("ids", $userId, $weight, $date);
    }
    $stmt->execute();
    $stmt->close();
}

// The profile weight always follows the most recent weight entry,
// so the daily calorie and macro targets stay up to date.
function sync_profile_weight(mysqli $conn, $userId) {
    $userId = (int) $userId;
    $stmt = $conn->prepare("SELECT weight_kg FROM weight_logs WHERE user_id = ? ORDER BY log_date DESC LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($row) {
        $w = (float) $row["weight_kg"];
        $stmt = $conn->prepare("UPDATE profiles SET weight_kg = ? WHERE user_id = ?");
        $stmt->bind_param("di", $w, $userId);
        $stmt->execute();
        $stmt->close();
    }
}

// Weights that give a BMI between 18.5 and 24.9 for a height
function healthy_weight_range($height_cm) {
    $m = $height_cm / 100;
    return [round(18.5 * $m * $m, 1), round(24.9 * $m * $m, 1)];
}

// Colour class for a weight change, depending on the user's goal
function delta_class($diff, $goal) {
    if ($diff === null || abs($diff) < 0.05 || $goal === "maintain") {
        return "";
    }
    $good = ($goal === "lose" && $diff < 0) || ($goal === "gain" && $diff > 0);
    return $good ? "delta-good" : "delta-bad";
}

// ---------- Profile validation ----------

// Checks the profile fields. Returns [cleaned values, errors].
// Every key is always present in the cleaned array, so a form can show what was typed.
function validate_profile(array $in) {
    $keys = ["full_name", "email", "sex", "age", "height_cm", "weight_kg", "activity_level", "goal"];
    $c = [];
    foreach ($keys as $k) {
        $c[$k] = (isset($in[$k]) && is_string($in[$k])) ? trim($in[$k]) : "";
    }

    $err = [];
    if ($c["full_name"] === "" || mb_strlen($c["full_name"]) > 100) {
        $err["full_name"] = "Enter your full name.";
    }
    if (!filter_var($c["email"], FILTER_VALIDATE_EMAIL) || strlen($c["email"]) > 100) {
        $err["email"] = "Enter a valid email address.";
    }
    if (!in_array($c["sex"], ["male", "female"], true)) {
        $err["sex"] = "Please choose one.";
    }
    if (!ctype_digit($c["age"]) || (int) $c["age"] < 10 || (int) $c["age"] > 100) {
        $err["age"] = "Age must be between 10 and 100.";
    }
    if (!is_numeric($c["height_cm"]) || $c["height_cm"] < 100 || $c["height_cm"] > 250) {
        $err["height_cm"] = "Height must be between 100 and 250 cm.";
    }
    if (!is_numeric($c["weight_kg"]) || $c["weight_kg"] < 30 || $c["weight_kg"] > 300) {
        $err["weight_kg"] = "Weight must be between 30 and 300 kg.";
    }
    if (!in_array($c["activity_level"], ["sedentary", "light", "moderate", "active", "very_active"], true)) {
        $err["activity_level"] = "Please choose your activity level.";
    }
    if (!in_array($c["goal"], ["lose", "maintain", "gain"], true)) {
        $err["goal"] = "Please choose one.";
    }
    return [$c, $err];
}