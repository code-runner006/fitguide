<?php
session_start();
require "db.php";

// Not logged in? Send to login page.
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Load the user's profile
$stmt = $conn->prepare(
    "SELECT u.username, p.full_name, p.sex, p.age, p.height_cm, p.weight_kg,
            p.activity_level, p.goal
     FROM users u
     JOIN profiles p ON p.user_id = u.id
     WHERE u.id = ?"
);
$stmt->bind_param("i", $_SESSION["user_id"]);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$me) {            // account exists in session but not in DB
    session_destroy();
    header("Location: login.php");
    exit;
}

// ---------- Macro calculation (Mifflin-St Jeor) ----------
function calculateMacros($p) {
    // 1. BMR = calories the body burns at rest
    $bmr = 10 * $p["weight_kg"] + 6.25 * $p["height_cm"] - 5 * $p["age"];
    $bmr += ($p["sex"] == "male") ? 5 : -161;

    // 2. TDEE = BMR x activity multiplier
    $multipliers = [
        "sedentary" => 1.2, "light" => 1.375, "moderate" => 1.55,
        "active" => 1.725, "very_active" => 1.9
    ];
    $tdee = $bmr * $multipliers[$p["activity_level"]];

    // 3. Adjust calories for the goal
    if ($p["goal"] == "lose") {
        $calories = $tdee - 500;
    } elseif ($p["goal"] == "gain") {
        $calories = $tdee + 400;
    } else {
        $calories = $tdee;
    }

    // 4. Split into macros
    $protein_per_kg = ($p["goal"] == "lose") ? 2.0 : 1.8;
    $protein = $protein_per_kg * $p["weight_kg"];     // grams
    $fat = ($calories * 0.25) / 9;                     // 25% of calories, 9 kcal per gram
    $carbs = ($calories - $protein * 4 - $fat * 9) / 4; // rest of calories, 4 kcal per gram

    return [
        "bmr" => round($bmr), "tdee" => round($tdee), "calories" => round($calories),
        "protein" => round($protein), "carbs" => round($carbs), "fat" => round($fat)
    ];
}

$m = calculateMacros($me);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home - FitGuide</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <div class="topbar">
        <h1>Welcome, <?= e($me["full_name"]) ?>!</h1>
        <a class="btn-out" href="logout.php">Log out</a>
    </div>

    <h3>Your profile</h3>
    <table>
        <tr><th>Sex</th><td><?= e(ucfirst($me["sex"])) ?></td></tr>
        <tr><th>Age</th><td><?= e($me["age"]) ?></td></tr>
        <tr><th>Height</th><td><?= e($me["height_cm"]) ?> cm</td></tr>
        <tr><th>Weight</th><td><?= e($me["weight_kg"]) ?> kg</td></tr>
        <tr><th>Activity</th><td><?= e(ucfirst(str_replace("_", " ", $me["activity_level"]))) ?></td></tr>
        <tr><th>Goal</th><td><?= e(ucfirst($me["goal"])) ?></td></tr>
    </table>

    <h3>Your daily targets</h3>
    <div class="macros">
        <div><span><?= $m["calories"] ?></span>Calories</div>
        <div><span><?= $m["protein"] ?> g</span>Protein</div>
        <div><span><?= $m["carbs"] ?> g</span>Carbs</div>
        <div><span><?= $m["fat"] ?> g</span>Fat</div>
    </div>
    <p class="small">
        BMR: <?= $m["bmr"] ?> kcal &middot; Maintenance (TDEE): <?= $m["tdee"] ?> kcal.
        These are estimates, not medical advice.
    </p>
</div>
</body>
</html>