<?php
require "includes/bootstrap.php";

if (isset($_SESSION["user_id"])) {
    header("Location: home.php");
    exit;
}

$errors = [];
$v = [
    "username" => "", "email" => "", "full_name" => "", "sex" => "",
    "age" => "", "height_cm" => "", "weight_kg" => "",
    "activity_level" => "", "goal" => ""
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    foreach (array_keys($v) as $k) {
        $v[$k] = trim($_POST[$k] ?? "");
    }
    $password = $_POST["password"] ?? "";
    $confirm  = $_POST["confirm"] ?? "";

    // ---------- Validation ----------
    if (!preg_match("/^[A-Za-z0-9_]{3,30}$/", $v["username"])) {
        $errors[] = "Username must be 3-30 characters (letters, numbers, underscore).";
    }
    if (!filter_var($v["email"], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }
    if ($v["full_name"] === "") {
        $errors[] = "Full name is required.";
    }
    if (!in_array($v["sex"], ["male", "female"])) {
        $errors[] = "Please select your sex.";
    }
    if ($v["age"] < 10 || $v["age"] > 100) {
        $errors[] = "Age must be between 10 and 100.";
    }
    if ($v["height_cm"] < 100 || $v["height_cm"] > 250) {
        $errors[] = "Height must be between 100 and 250 cm.";
    }
    if ($v["weight_kg"] < 30 || $v["weight_kg"] > 300) {
        $errors[] = "Weight must be between 30 and 300 kg.";
    }
    if (!in_array($v["activity_level"], ["sedentary", "light", "moderate", "active", "very_active"])) {
        $errors[] = "Please select your activity level.";
    }
    if (!in_array($v["goal"], ["lose", "maintain", "gain"])) {
        $errors[] = "Please select your goal.";
    }

    // ---------- Check username/email already taken ----------
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $v["username"], $v["email"]);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = "Username or email is already registered.";
        }
        $stmt->close();
    }

    // ---------- Save to database ----------
    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("sss", $v["username"], $v["email"], $hash);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();

            $age = (int) $v["age"];
            $height = (float) $v["height_cm"];
            $weight = (float) $v["weight_kg"];

            $stmt = $conn->prepare(
                "INSERT INTO profiles
                 (user_id, full_name, sex, age, height_cm, weight_kg, activity_level, goal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "issiddss",
                $user_id, $v["full_name"], $v["sex"], $age,
                $height, $weight, $v["activity_level"], $v["goal"]
            );
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            header("Location: login.php?registered=1");
            exit;

        } catch (Throwable $ex) {
            $conn->rollback();
            $errors[] = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign Up - FitGuide</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="card">
    <h1>Create your FitGuide account</h1>

    <?php foreach ($errors as $err): ?>
        <p class="error"><?= e($err) ?></p>
    <?php endforeach; ?>

    <form method="POST">
        <h3>Account</h3>
        <label>Username</label>
        <input type="text" name="username" value="<?= e($v["username"]) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= e($v["email"]) ?>" required>

        <label>Password (min 8 characters)</label>
        <input type="password" name="password" required>

        <label>Confirm password</label>
        <input type="password" name="confirm" required>

        <h3>Your body details</h3>
        <label>Full name</label>
        <input type="text" name="full_name" value="<?= e($v["full_name"]) ?>" required>

        <label>Sex</label>
        <select name="sex" required>
            <option value="">-- select --</option>
            <option value="male" <?= sel($v["sex"], "male") ?>>Male</option>
            <option value="female" <?= sel($v["sex"], "female") ?>>Female</option>
        </select>

        <label>Age</label>
        <input type="number" name="age" value="<?= e($v["age"]) ?>" required>

        <label>Height (cm)</label>
        <input type="number" step="0.1" name="height_cm" value="<?= e($v["height_cm"]) ?>" required>

        <label>Weight (kg)</label>
        <input type="number" step="0.1" name="weight_kg" value="<?= e($v["weight_kg"]) ?>" required>

        <label>Activity level</label>
        <select name="activity_level" required>
            <option value="">-- select --</option>
            <option value="sedentary" <?= sel($v["activity_level"], "sedentary") ?>>Sedentary (desk job, no exercise)</option>
            <option value="light" <?= sel($v["activity_level"], "light") ?>>Light (1-3 workouts/week)</option>
            <option value="moderate" <?= sel($v["activity_level"], "moderate") ?>>Moderate (3-5 workouts/week)</option>
            <option value="active" <?= sel($v["activity_level"], "active") ?>>Active (6-7 workouts/week)</option>
            <option value="very_active" <?= sel($v["activity_level"], "very_active") ?>>Very active (hard training/physical job)</option>
        </select>

        <label>Goal</label>
        <select name="goal" required>
            <option value="">-- select --</option>
            <option value="lose" <?= sel($v["goal"], "lose") ?>>Lose weight</option>
            <option value="maintain" <?= sel($v["goal"], "maintain") ?>>Maintain weight</option>
            <option value="gain" <?= sel($v["goal"], "gain") ?>>Gain muscle / weight</option>
        </select>

        <button type="submit">Sign Up</button>
    </form>

    <p class="small">Already have an account? <a href="login.php">Log in</a></p>
</div>
</body>
</html>