<?php
// Nutrition helpers: BMI, percentages and food totals from the diary.

function today() {
    return date("Y-m-d");
}

// Remove useless zeros: 2.00 -> "2", 1.50 -> "1.5"  ($decimals must be 1 or more)
function fmt_num($n, $decimals = 1) {
    return rtrim(rtrim(number_format((float) $n, $decimals, ".", ""), "0"), ".");
}

// Body Mass Index and its category
function bmi_info($weight_kg, $height_cm) {
    $m = $height_cm / 100;
    $bmi = $weight_kg / ($m * $m);
    if ($bmi < 18.5) {
        $label = "Underweight";
    } elseif ($bmi < 25) {
        $label = "Healthy";
    } elseif ($bmi < 30) {
        $label = "Overweight";
    } else {
        $label = "Obese";
    }
    return ["value" => round($bmi, 1), "label" => $label];
}

// How much of the target is done, as a whole number from 0 to 100
function percent($value, $target) {
    if ($target <= 0) {
        return 0;
    }
    return (int) min(100, round($value / $target * 100));
}

// Calories and macros eaten by a user on one day
function day_totals(mysqli $conn, $userId, $date) {
    $userId = (int) $userId;
    $stmt = $conn->prepare(
        "SELECT COALESCE(SUM(f.calories * l.servings), 0) AS calories,
                COALESCE(SUM(f.protein  * l.servings), 0) AS protein,
                COALESCE(SUM(f.carbs    * l.servings), 0) AS carbs,
                COALESCE(SUM(f.fat      * l.servings), 0) AS fat
         FROM food_logs l
         JOIN foods f ON f.id = l.food_id
         WHERE l.user_id = ? AND l.log_date = ?"
    );
    $stmt->bind_param("is", $userId, $date);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return [
        "calories" => (float) $row["calories"],
        "protein"  => (float) $row["protein"],
        "carbs"    => (float) $row["carbs"],
        "fat"      => (float) $row["fat"],
    ];
}

// Every food a user logged on one day, in meal order
function day_meals(mysqli $conn, $userId, $date) {
    $userId = (int) $userId;
    $stmt = $conn->prepare(
        "SELECT l.id, l.meal_type, l.servings, f.name, f.serving_size,
                f.calories * l.servings AS calories
         FROM food_logs l
         JOIN foods f ON f.id = l.food_id
         WHERE l.user_id = ? AND l.log_date = ?
         ORDER BY FIELD(l.meal_type, 'breakfast', 'lunch', 'dinner', 'snack'), l.id"
    );
    $stmt->bind_param("is", $userId, $date);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

// Calories for each of the last 7 days (oldest first), zero for days with no logs
function week_calories(mysqli $conn, $userId) {
    $userId = (int) $userId;
    $start = date("Y-m-d", strtotime("-6 days"));
    $stmt = $conn->prepare(
        "SELECT l.log_date, SUM(f.calories * l.servings) AS calories
         FROM food_logs l
         JOIN foods f ON f.id = l.food_id
         WHERE l.user_id = ? AND l.log_date >= ?
         GROUP BY l.log_date"
    );
    $stmt->bind_param("is", $userId, $start);
    $stmt->execute();
    $result = $stmt->get_result();
    $map = [];
    while ($r = $result->fetch_assoc()) {
        $map[$r["log_date"]] = (float) $r["calories"];
    }
    $stmt->close();

    $days = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date("Y-m-d", strtotime("-$i days"));
        $days[] = ["date" => $d, "label" => date("D", strtotime($d)), "calories" => $map[$d] ?? 0];
    }
    return $days;
}

// ---------- Foods ----------

// All food categories, A-Z
function food_categories(mysqli $conn) {
    $result = $conn->query("SELECT DISTINCT category FROM foods ORDER BY category");
    return array_column($result->fetch_all(MYSQLI_ASSOC), "category");
}

// Search foods by name and/or category. $sort: name, cal_low, cal_high, protein
function search_foods(mysqli $conn, $q = "", $category = "", $sort = "name") {
    $sql = "SELECT id, name, category, serving_size, calories, protein, carbs, fat
            FROM foods WHERE 1 = 1";
    $types = "";
    $params = [];

    if ($q !== "") {
        $sql .= " AND name LIKE ?";
        $types .= "s";
        $params[] = "%" . addcslashes($q, "%_\\") . "%";   // escape LIKE wildcards typed by the user
    }
    if ($category !== "") {
        $sql .= " AND category = ?";
        $types .= "s";
        $params[] = $category;
    }

    // Only these fixed ORDER BY texts are ever used, never user input
    $orders = [
        "name"     => "name ASC",
        "cal_low"  => "calories ASC, name ASC",
        "cal_high" => "calories DESC, name ASC",
        "protein"  => "protein DESC, name ASC",
    ];
    $sql .= " ORDER BY " . ($orders[$sort] ?? $orders["name"]) . " LIMIT 200";

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($rows as &$r) {            // real numbers instead of strings
        $r["id"] = (int) $r["id"];
        $r["calories"] = (int) $r["calories"];
        $r["protein"] = (float) $r["protein"];
        $r["carbs"] = (float) $r["carbs"];
        $r["fat"] = (float) $r["fat"];
    }
    unset($r);
    return $rows;
}

// ---------- Diary ----------

// Is this a real date written as YYYY-MM-DD?
function valid_date($s) {
    $d = DateTime::createFromFormat("Y-m-d", (string) $s);
    return $d !== false && $d->format("Y-m-d") === $s;
}

// Today / Yesterday / Fri, 6 Nov 2026
function friendly_date($date) {
    if ($date === today()) {
        return "Today";
    }
    if ($date === date("Y-m-d", strtotime("-1 day"))) {
        return "Yesterday";
    }
    return date("D, j M Y", strtotime($date));
}

// Every food grouped by category, for the diary's food picker
function foods_by_category(mysqli $conn) {
    $result = $conn->query(
        "SELECT id, name, category, serving_size, calories, protein, carbs, fat
         FROM foods ORDER BY category, name"
    );
    $groups = [];
    while ($r = $result->fetch_assoc()) {
        $groups[$r["category"]][] = $r;
    }
    return $groups;
}