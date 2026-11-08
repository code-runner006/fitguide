<?php
require "includes/bootstrap.php";
require_login();

$user = current_user($conn);
$uid  = (int) $user["id"];

$errors    = [];   // details form
$pwErrors  = [];   // password form
$delErrors = [];   // delete-account form

// Values shown in the details form (replaced by what the user typed after an error)
$old = [
    "full_name"      => $user["full_name"],
    "email"          => $user["email"],
    "sex"            => $user["sex"],
    "age"            => (string) $user["age"],
    "height_cm"      => fmt_num($user["height_cm"]),
    "weight_kg"      => fmt_num($user["weight_kg"]),
    "activity_level" => $user["activity_level"],
    "goal"           => $user["goal"],
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (isset($_POST["action"]) && is_string($_POST["action"])) ? $_POST["action"] : "";

    if (!csrf_check()) {
        flash_set("error", "Your session expired. Please try again.");
        redirect("profile.php");
    }

    /* ---------- 1. Personal details ---------- */
    if ($action === "details") {
        [$clean, $errors] = validate_profile($_POST);
        $old = array_merge($old, $clean);

        // The email must not belong to another account
        if (!$errors) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
            $stmt->bind_param("si", $clean["email"], $uid);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors["email"] = "That email is already registered.";
            }
            $stmt->close();
        }

        if (!$errors) {
            $age    = (int) $clean["age"];
            $height = round((float) $clean["height_cm"], 1);
            $weight = round((float) $clean["weight_kg"], 1);

            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
                $stmt->bind_param("si", $clean["email"], $uid);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare(
                    "UPDATE profiles
                     SET full_name = ?, sex = ?, age = ?, height_cm = ?, weight_kg = ?, activity_level = ?, goal = ?
                     WHERE user_id = ?"
                );
                $stmt->bind_param("ssiddssi", $clean["full_name"], $clean["sex"], $age, $height, $weight,
                                  $clean["activity_level"], $clean["goal"], $uid);
                $stmt->execute();
                $stmt->close();

                // A changed weight is also recorded in today's progress entry
                if (abs($weight - (float) $user["weight_kg"]) > 0.049) {
                    save_weight($conn, $uid, $weight, today());
                }

                $conn->commit();
                flash_set("success", "Your profile was updated and your targets were recalculated.");
                redirect("profile.php");
            } catch (Throwable $ex) {
                $conn->rollback();
                $errors["form"] = "Something went wrong. Please try again.";
            }
        }

    /* ---------- 2. Change password ---------- */
    } elseif ($action === "password") {
        $current = (isset($_POST["current_password"]) && is_string($_POST["current_password"])) ? $_POST["current_password"] : "";
        $new     = (isset($_POST["new_password"]) && is_string($_POST["new_password"])) ? $_POST["new_password"] : "";
        $confirm = (isset($_POST["confirm_password"]) && is_string($_POST["confirm_password"])) ? $_POST["confirm_password"] : "";

        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($current, $row["password_hash"])) {
            $pwErrors["current_password"] = "Your current password is not correct.";
        }
        if (strlen($new) < 8 || strlen($new) > 72) {
            $pwErrors["new_password"] = "Password must be 8-72 characters.";
        } elseif ($new === $current) {
            $pwErrors["new_password"] = "Choose a password different from your current one.";
        }
        if ($new !== $confirm) {
            $pwErrors["confirm_password"] = "Passwords do not match.";
        }

        if (!$pwErrors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->bind_param("si", $hash, $uid);
            $stmt->execute();
            $stmt->close();

            session_regenerate_id(true);
            flash_set("success", "Your password was changed.");
            redirect("profile.php");
        }

    /* ---------- 3. Delete account ---------- */
    } elseif ($action === "delete") {
        $pw   = (isset($_POST["delete_password"]) && is_string($_POST["delete_password"])) ? $_POST["delete_password"] : "";
        $sure = isset($_POST["sure"]);

        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($pw, $row["password_hash"])) {
            $delErrors["delete_password"] = "Your password is not correct.";
        }
        if (!$sure) {
            $delErrors["sure"] = "Please tick the box to confirm.";
        }

        if (!$delErrors) {
            // Profile, diary entries and weight entries are removed too (ON DELETE CASCADE)
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
            $stmt->close();

            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $p = session_get_cookie_params();
                setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
            }
            session_destroy();
            redirect("login.php?deleted=1");
        }
    }
}

/* ---------- Page data ---------- */
$flash = flash_get();
$m     = calculateMacros($user);
$bmi   = bmi_info($user["weight_kg"], $user["height_cm"]);

$pageScripts = ["profile.js"];
$pageTitle = "Profile";
$active = "profile";
$layout = "app";
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Your profile</h1>
        <p class="muted">Signed in as <strong>@<?= e($user["username"]) ?></strong>. Changing your details updates your daily targets.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>"><?= e($flash["message"]) ?></div>
<?php endif; ?>

<div class="profile-grid">
    <!-- Personal details -->
    <div class="card">
        <h3>Personal details</h3>
        <?php if (isset($errors["form"])): ?>
            <div class="alert alert-error"><?= e($errors["form"]) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">

            <div class="field<?= has_error($errors, "full_name") ?>">
                <label class="lbl" for="full_name">Full name</label>
                <input class="input" type="text" id="full_name" name="full_name" maxlength="100"
                       value="<?= e($old["full_name"]) ?>" required>
                <?= field_error($errors, "full_name") ?>
            </div>

            <div class="field<?= has_error($errors, "email") ?>">
                <label class="lbl" for="email">Email</label>
                <input class="input" type="email" id="email" name="email" maxlength="100"
                       value="<?= e($old["email"]) ?>" required>
                <?= field_error($errors, "email") ?>
            </div>

            <div class="field<?= has_error($errors, "sex") ?>">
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
                <div class="field<?= has_error($errors, "age") ?>">
                    <label class="lbl" for="age">Age</label>
                    <input class="input" type="number" id="age" name="age" min="10" max="100"
                           value="<?= e($old["age"]) ?>" required>
                    <?= field_error($errors, "age") ?>
                </div>
                <div class="field<?= has_error($errors, "height_cm") ?>">
                    <label class="lbl" for="height_cm">Height (cm)</label>
                    <input class="input" type="number" step="0.1" id="height_cm" name="height_cm"
                           value="<?= e($old["height_cm"]) ?>" required>
                    <?= field_error($errors, "height_cm") ?>
                </div>
                <div class="field<?= has_error($errors, "weight_kg") ?>">
                    <label class="lbl" for="weight_kg">Weight (kg)</label>
                    <input class="input" type="number" step="0.1" id="weight_kg" name="weight_kg"
                           value="<?= e($old["weight_kg"]) ?>" required>
                    <?= field_error($errors, "weight_kg") ?>
                </div>
            </div>

            <div class="field<?= has_error($errors, "activity_level") ?>">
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

            <div class="field<?= has_error($errors, "goal") ?>">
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

            <button type="submit" class="btn btn-primary">Save changes</button>
        </form>
    </div>

    <div class="stack">
        <!-- Current targets -->
        <div class="card">
            <h3>Your daily targets</h3>
            <div class="target-grid">
                <div><strong><?= $m["calories"] ?></strong>kcal</div>
                <div><strong><?= $m["protein"] ?> g</strong>protein</div>
                <div><strong><?= $m["carbs"] ?> g</strong>carbs</div>
                <div><strong><?= $m["fat"] ?> g</strong>fat</div>
            </div>
            <p class="muted small" style="margin:0">
                BMI <?= $bmi["value"] ?> (<?= e($bmi["label"]) ?>). Estimates only, not medical advice.
            </p>
        </div>

        <!-- Change password -->
        <div class="card">
            <h3>Change password</h3>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">

                <div class="field<?= has_error($pwErrors, "current_password") ?>">
                    <label class="lbl" for="current_password">Current password</label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="current_password" name="current_password"
                               maxlength="72" autocomplete="current-password" required>
                        <button type="button" class="toggle-pass" data-target="current_password" aria-label="Show or hide password">
                            <svg class="icon"><use href="#i-eye"/></svg>
                        </button>
                    </div>
                    <?= field_error($pwErrors, "current_password") ?>
                </div>

                <div class="field<?= has_error($pwErrors, "new_password") ?>">
                    <label class="lbl" for="new_password">New password</label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="new_password" name="new_password"
                               maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="toggle-pass" data-target="new_password" aria-label="Show or hide password">
                            <svg class="icon"><use href="#i-eye"/></svg>
                        </button>
                    </div>
                    <?= field_error($pwErrors, "new_password") ?>
                </div>

                <div class="field<?= has_error($pwErrors, "confirm_password") ?>">
                    <label class="lbl" for="confirm_password">Confirm new password</label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="confirm_password" name="confirm_password"
                               maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="toggle-pass" data-target="confirm_password" aria-label="Show or hide password">
                            <svg class="icon"><use href="#i-eye"/></svg>
                        </button>
                    </div>
                    <?= field_error($pwErrors, "confirm_password") ?>
                </div>

                <button type="submit" class="btn btn-outline">Change password</button>
            </form>
        </div>
    </div>
</div>

<!-- Delete account -->
<div class="card danger-zone mt">
    <h3>Delete account</h3>
    <p class="muted">This permanently removes your profile, food diary and weight history. It cannot be undone.</p>
    <form method="post" data-confirm="Delete your account and all your data forever?" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">

        <div class="field<?= has_error($delErrors, "delete_password") ?>" style="max-width:360px">
            <label class="lbl" for="delete_password">Your password</label>
            <div class="input-wrap">
                <input class="input" type="password" id="delete_password" name="delete_password"
                       maxlength="72" autocomplete="current-password" required>
                <button type="button" class="toggle-pass" data-target="delete_password" aria-label="Show or hide password">
                    <svg class="icon"><use href="#i-eye"/></svg>
                </button>
            </div>
            <?= field_error($delErrors, "delete_password") ?>
        </div>

        <div class="field<?= has_error($delErrors, "sure") ?>">
            <label class="check-line">
                <input type="checkbox" name="sure" value="1">
                <span>I understand that my data will be deleted permanently.</span>
            </label>
            <?= field_error($delErrors, "sure") ?>
        </div>

        <button type="submit" class="btn btn-danger">Delete my account</button>
    </form>
</div>
<?php require "includes/footer.php"; ?>