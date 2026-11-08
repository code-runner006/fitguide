<?php
require "includes/bootstrap.php";
require_guest();

$errors = [];
$old = [
    "username" => "", "email" => "", "full_name" => "", "sex" => "",
    "age" => "", "height_cm" => "", "weight_kg" => "",
    "activity_level" => "", "goal" => ""
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Read the text fields (ignore anything that is not plain text)
    foreach (array_keys($old) as $k) {
        $old[$k] = (isset($_POST[$k]) && is_string($_POST[$k])) ? trim($_POST[$k]) : "";
    }
    $password = (isset($_POST["password"]) && is_string($_POST["password"])) ? $_POST["password"] : "";
    $confirm  = (isset($_POST["confirm"]) && is_string($_POST["confirm"])) ? $_POST["confirm"] : "";

    if (!csrf_check()) {
        $errors["form"] = "Your session expired. Please try again.";
    }

    // ---------- Validation (always done on the server) ----------
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $old["username"])) {
        $errors["username"] = "Use 3-30 letters, numbers or underscores.";
    }
    if (!filter_var($old["email"], FILTER_VALIDATE_EMAIL) || strlen($old["email"]) > 100) {
        $errors["email"] = "Enter a valid email address.";
    }
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors["password"] = "Password must be 8-72 characters.";
    }
    if ($password !== $confirm) {
        $errors["confirm"] = "Passwords do not match.";
    }
    if ($old["full_name"] === "" || mb_strlen($old["full_name"]) > 100) {
        $errors["full_name"] = "Enter your full name.";
    }
    if (!in_array($old["sex"], ["male", "female"], true)) {
        $errors["sex"] = "Please choose one.";
    }
    if (!ctype_digit($old["age"]) || (int) $old["age"] < 10 || (int) $old["age"] > 100) {
        $errors["age"] = "Age must be between 10 and 100.";
    }
    if (!is_numeric($old["height_cm"]) || $old["height_cm"] < 100 || $old["height_cm"] > 250) {
        $errors["height_cm"] = "Height must be between 100 and 250 cm.";
    }
    if (!is_numeric($old["weight_kg"]) || $old["weight_kg"] < 30 || $old["weight_kg"] > 300) {
        $errors["weight_kg"] = "Weight must be between 30 and 300 kg.";
    }
    if (!in_array($old["activity_level"], ["sedentary", "light", "moderate", "active", "very_active"], true)) {
        $errors["activity_level"] = "Please choose your activity level.";
    }
    if (!in_array($old["goal"], ["lose", "maintain", "gain"], true)) {
        $errors["goal"] = "Please choose one.";
    }

    // ---------- Is the username or email already used? ----------
    if (!$errors) {
        $stmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $old["username"], $old["email"]);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            if (strcasecmp($row["username"], $old["username"]) === 0) {
                $errors["username"] = "That username is already taken.";
            }
            if (strcasecmp($row["email"], $old["email"]) === 0) {
                $errors["email"] = "That email is already registered.";
            }
        }
        $stmt->close();
    }

    // ---------- Save: users row + profiles row, together or not at all ----------
    if (!$errors) {
        $conn->begin_transaction();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $old["username"], $old["email"], $hash);
            $stmt->execute();
            $user_id = $conn->insert_id;
            $stmt->close();

            $age = (int) $old["age"];
            $height = (float) $old["height_cm"];
            $weight = (float) $old["weight_kg"];

            $stmt = $conn->prepare(
                "INSERT INTO profiles
                 (user_id, full_name, sex, age, height_cm, weight_kg, activity_level, goal)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param(
                "issiddss",
                $user_id, $old["full_name"], $old["sex"], $age,
                $height, $weight, $old["activity_level"], $old["goal"]
            );
            $stmt->execute();
            $stmt->close();

                        // First weight entry, so the progress chart has a starting point
            $logDate = date("Y-m-d");
            $stmt = $conn->prepare("INSERT INTO weight_logs (user_id, weight_kg, log_date) VALUES (?, ?, ?)");
            $stmt->bind_param("ids", $user_id, $weight, $logDate);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            redirect("login.php?registered=1");

        } catch (Throwable $ex) {
            $conn->rollback();
            $errors["form"] = "Something went wrong. Please try again.";
        }
    }
}

// If only the body-detail fields have errors, open step 2 straight away
$accountKeys = ["username", "email", "password", "confirm"];
$startStep = ($errors && !array_intersect_key($errors, array_flip($accountKeys))) ? 2 : 1;

$pageTitle = "Create account";
$layout = "auth";
require "includes/header.php";
?>
<div class="auth">
    <aside class="auth-side">
        <a class="brand" href="index.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
        <div>
            <h2>Your plan starts with a few details</h2>
            <p>We use them to work out how much you should eat every day.</p>
            <ul class="auth-points">
                <li><svg class="icon"><use href="#i-check"/></svg>Daily calorie and macro targets made for you</li>
                <li><svg class="icon"><use href="#i-check"/></svg>Pakistani foods with their macros</li>
                <li><svg class="icon"><use href="#i-check"/></svg>Track meals, weight and workouts</li>
            </ul>
        </div>
        <p class="small">Free to use. Your password is stored securely and never shared.</p>
    </aside>

    <main class="auth-main">
        <div class="auth-box">
            <a class="brand auth-mobile-brand" href="index.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
            <h1>Create your account</h1>
            <p class="muted">It takes about a minute.</p>

            <?php if (isset($errors["form"])): ?>
                <div class="alert alert-error"><?= e($errors["form"]) ?></div>
            <?php endif; ?>

            <form method="POST" id="signupForm" data-start="<?= $startStep ?>" novalidate>
                <?= csrf_field() ?>

                <div class="stepper">
                    <div class="s active"><div class="barline"></div>1. Account</div>
                    <div class="s"><div class="barline"></div>2. Body details</div>
                </div>

                <!-- STEP 1 -->
                <fieldset class="step active">
                    <div class="field<?= has_error($errors, "username") ?>" data-field="username">
                        <label class="lbl" for="username">Username</label>
                        <input class="input" type="text" id="username" name="username" maxlength="30"
                               autocomplete="username" value="<?= e($old["username"]) ?>" required>
                        <?= field_error($errors, "username") ?>
                    </div>

                    <div class="field<?= has_error($errors, "email") ?>" data-field="email">
                        <label class="lbl" for="email">Email</label>
                        <input class="input" type="email" id="email" name="email" maxlength="100"
                               autocomplete="email" value="<?= e($old["email"]) ?>" required>
                        <?= field_error($errors, "email") ?>
                    </div>

                    <div class="field<?= has_error($errors, "password") ?>" data-field="password">
                        <label class="lbl" for="password">Password</label>
                        <div class="input-wrap">
                            <input class="input" type="password" id="password" name="password" maxlength="72"
                                   autocomplete="new-password" required>
                            <button type="button" class="toggle-pass" data-target="password" aria-label="Show or hide password">
                                <svg class="icon"><use href="#i-eye"/></svg>
                            </button>
                        </div>
                        <div class="strength"><span id="strengthBar"></span></div>
                        <div class="strength-text" id="strengthText"></div>
                        <?= field_error($errors, "password") ?>
                    </div>

                    <div class="field<?= has_error($errors, "confirm") ?>" data-field="confirm">
                        <label class="lbl" for="confirm">Confirm password</label>
                        <div class="input-wrap">
                            <input class="input" type="password" id="confirm" name="confirm" maxlength="72"
                                   autocomplete="new-password" required>
                            <button type="button" class="toggle-pass" data-target="confirm" aria-label="Show or hide password">
                                <svg class="icon"><use href="#i-eye"/></svg>
                            </button>
                        </div>
                        <?= field_error($errors, "confirm") ?>
                    </div>

                    <div class="step-actions">
                        <button type="button" class="btn btn-primary js-only" data-next>Continue</button>
                    </div>
                </fieldset>

                <!-- STEP 2 -->
                <fieldset class="step">
                    <div class="field<?= has_error($errors, "full_name") ?>" data-field="full_name">
                        <label class="lbl" for="full_name">Full name</label>
                        <input class="input" type="text" id="full_name" name="full_name" maxlength="100"
                               autocomplete="name" value="<?= e($old["full_name"]) ?>" required>
                        <?= field_error($errors, "full_name") ?>
                    </div>

                    <div class="field<?= has_error($errors, "sex") ?>" data-field="sex">
                        <span class="lbl">Sex</span>
                        <div class="choice-group">
                            <label class="choice">
                                <input type="radio" name="sex" value="male" <?= $old["sex"] === "male" ? "checked" : "" ?>>
                                <span>Male</span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="sex" value="female" <?= $old["sex"] === "female" ? "checked" : "" ?>>
                                <span>Female</span>
                            </label>
                        </div>
                        <?= field_error($errors, "sex") ?>
                    </div>

                    <div class="form-row">
                        <div class="field<?= has_error($errors, "age") ?>" data-field="age">
                            <label class="lbl" for="age">Age</label>
                            <input class="input" type="number" id="age" name="age" min="10" max="100"
                                   value="<?= e($old["age"]) ?>" required>
                            <?= field_error($errors, "age") ?>
                        </div>
                        <div class="field<?= has_error($errors, "height_cm") ?>" data-field="height_cm">
                            <label class="lbl" for="height_cm">Height (cm)</label>
                            <input class="input" type="number" step="0.1" id="height_cm" name="height_cm"
                                   value="<?= e($old["height_cm"]) ?>" required>
                            <?= field_error($errors, "height_cm") ?>
                        </div>
                        <div class="field<?= has_error($errors, "weight_kg") ?>" data-field="weight_kg">
                            <label class="lbl" for="weight_kg">Weight (kg)</label>
                            <input class="input" type="number" step="0.1" id="weight_kg" name="weight_kg"
                                   value="<?= e($old["weight_kg"]) ?>" required>
                            <?= field_error($errors, "weight_kg") ?>
                        </div>
                    </div>

                    <div class="field<?= has_error($errors, "activity_level") ?>" data-field="activity_level">
                        <label class="lbl" for="activity_level">Activity level</label>
                        <select class="input" id="activity_level" name="activity_level" required>
                            <option value="">Select...</option>
                            <option value="sedentary" <?= sel($old["activity_level"], "sedentary") ?>>Sedentary (desk job, no exercise)</option>
                            <option value="light" <?= sel($old["activity_level"], "light") ?>>Light (1-3 workouts a week)</option>
                            <option value="moderate" <?= sel($old["activity_level"], "moderate") ?>>Moderate (3-5 workouts a week)</option>
                            <option value="active" <?= sel($old["activity_level"], "active") ?>>Active (6-7 workouts a week)</option>
                            <option value="very_active" <?= sel($old["activity_level"], "very_active") ?>>Very active (hard training or physical job)</option>
                        </select>
                        <?= field_error($errors, "activity_level") ?>
                    </div>

                    <div class="field<?= has_error($errors, "goal") ?>" data-field="goal">
                        <span class="lbl">Your goal</span>
                        <div class="choice-group">
                            <label class="choice">
                                <input type="radio" name="goal" value="lose" <?= $old["goal"] === "lose" ? "checked" : "" ?>>
                                <span>Lose weight<small>Eat a little less</small></span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="goal" value="maintain" <?= $old["goal"] === "maintain" ? "checked" : "" ?>>
                                <span>Maintain<small>Stay the same</small></span>
                            </label>
                            <label class="choice">
                                <input type="radio" name="goal" value="gain" <?= $old["goal"] === "gain" ? "checked" : "" ?>>
                                <span>Gain muscle<small>Eat a little more</small></span>
                            </label>
                        </div>
                        <?= field_error($errors, "goal") ?>
                    </div>

                    <div class="step-actions">
                        <button type="button" class="btn btn-outline js-only" data-prev>Back</button>
                        <button type="submit" class="btn btn-primary">Create account</button>
                    </div>
                </fieldset>
            </form>

            <p class="auth-foot">Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </main>
</div>
<?php require "includes/footer.php"; ?>