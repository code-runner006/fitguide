<?php
require "includes/bootstrap.php";
require_guest();

$error = "";
$identity = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $identity = (isset($_POST["username"]) && is_string($_POST["username"])) ? trim($_POST["username"]) : "";
    $password = (isset($_POST["password"]) && is_string($_POST["password"])) ? $_POST["password"] : "";

    if (!csrf_check()) {
        $error = "Your session expired. Please try again.";

    } elseif (isset($_SESSION["lock_until"]) && $_SESSION["lock_until"] > time()) {
        // Basic brute-force protection: wait after 5 wrong attempts
        $error = "Too many attempts. Please wait " . ($_SESSION["lock_until"] - time()) . " seconds.";

    } else {
        // The user may type either their username or their email
        $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $identity, $identity);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);                  // new session id (stops session fixation)
            unset($_SESSION["fails"], $_SESSION["lock_until"], $_SESSION["csrf"]);
            $_SESSION["user_id"] = (int) $user["id"];
            $_SESSION["username"] = $user["username"];
            redirect("home.php");
        }

        // Wrong details: count the failure (same message for wrong user or wrong password)
        $_SESSION["fails"] = ($_SESSION["fails"] ?? 0) + 1;
        if ($_SESSION["fails"] >= 5) {
            $_SESSION["lock_until"] = time() + 60;
            $_SESSION["fails"] = 0;
            $error = "Too many failed attempts. Please try again in 1 minute.";
        } else {
            $error = "Invalid username or password.";
        }
    }
}

$pageTitle = "Log in";
$layout = "auth";
require "includes/header.php";
?>
<div class="auth">
    <aside class="auth-side">
        <a class="brand" href="index.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
        <div>
            <h2>Welcome back</h2>
            <p>Pick up where you left off and keep working towards your goal.</p>
            <ul class="auth-points">
                <li><svg class="icon"><use href="#i-check"/></svg>See today's calories and macros</li>
                <li><svg class="icon"><use href="#i-check"/></svg>Log your meals in seconds</li>
                <li><svg class="icon"><use href="#i-check"/></svg>Watch your progress over time</li>
            </ul>
        </div>
        <p class="small">Free to use. Your password is stored securely and never shared.</p>
    </aside>

    <main class="auth-main">
        <div class="auth-box">
            <a class="brand auth-mobile-brand" href="index.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
            <h1>Log in</h1>
            <p class="muted">Enter your details to continue.</p>

            <?php if (isset($_GET["registered"])): ?>
                <div class="alert alert-success">Account created! Please log in.</div>
            <?php endif; ?>
            <?php if (isset($_GET["loggedout"])): ?>
                <div class="alert alert-info">You have been logged out.</div>
            <?php endif; ?>
            <?php if (isset($_GET["deleted"])): ?>
                <div class="alert alert-info">Your account has been deleted.</div>
            <?php endif; ?>
            <?php if ($error !== ""): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?= csrf_field() ?>

                <div class="field">
                    <label class="lbl" for="username">Username or email</label>
                    <input class="input" type="text" id="username" name="username" autocomplete="username"
                           value="<?= e($identity) ?>" required autofocus>
                </div>

                <div class="field">
                    <label class="lbl" for="password">Password</label>
                    <div class="input-wrap">
                        <input class="input" type="password" id="password" name="password"
                               autocomplete="current-password" required>
                        <button type="button" class="toggle-pass" data-target="password" aria-label="Show or hide password">
                            <svg class="icon"><use href="#i-eye"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Log in</button>
            </form>

            <p class="auth-foot">New to FitGuide? <a href="signup.php">Create an account</a></p>
        </div>
    </main>
</div>
<?php require "includes/footer.php"; ?>