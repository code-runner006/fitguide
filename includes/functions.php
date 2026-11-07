<?php
// Shared helper functions used by every page.

// Safely print text inside HTML (prevents XSS)
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}

// Keeps the chosen option selected in a dropdown
function sel($current, $value) {
    return $current === $value ? "selected" : "";
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

// "very_active" -> "Very active"
function labelize($text) {
    return ucfirst(str_replace("_", " ", (string) $text));
}

// Form error helpers: print the message / add a CSS class for a field
function field_error(array $errors, $key) {
    return isset($errors[$key]) ? '<p class="field-error">' . e($errors[$key]) . '</p>' : "";
}
function has_error(array $errors, $key) {
    return isset($errors[$key]) ? " has-error" : "";
}

// Mifflin-St Jeor: daily calories and macros from a profile row
function calculateMacros(array $p) {
    // 1. BMR = calories the body burns at rest
    $bmr = 10 * $p["weight_kg"] + 6.25 * $p["height_cm"] - 5 * $p["age"];
    $bmr += ($p["sex"] === "male") ? 5 : -161;

    // 2. TDEE = BMR x activity multiplier
    $multipliers = [
        "sedentary" => 1.2, "light" => 1.375, "moderate" => 1.55,
        "active" => 1.725, "very_active" => 1.9
    ];
    $tdee = $bmr * $multipliers[$p["activity_level"]];

    // 3. Adjust for the goal
    if ($p["goal"] === "lose") {
        $calories = $tdee - 500;
    } elseif ($p["goal"] === "gain") {
        $calories = $tdee + 400;
    } else {
        $calories = $tdee;
    }
    $calories = max($calories, 1200);   // safety floor: never advise less than 1200 kcal

    // 4. Split into macros
    $protein_per_kg = ($p["goal"] === "lose") ? 2.0 : 1.8;
    $protein = $protein_per_kg * $p["weight_kg"];                   // grams
    $fat = ($calories * 0.25) / 9;                                   // 25% of calories, 9 kcal per gram
    $carbs = max(0, ($calories - $protein * 4 - $fat * 9) / 4);      // the rest, 4 kcal per gram

    return [
        "bmr" => round($bmr), "tdee" => round($tdee), "calories" => round($calories),
        "protein" => round($protein), "carbs" => round($carbs), "fat" => round($fat)
    ];
}

// One-time messages that survive a redirect (for example "Meal added")
function flash_set($type, $message) {
    $_SESSION["flash"] = ["type" => $type, "message" => $message];
}

function flash_get() {
    $f = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $f;
}