<?php
require "includes/bootstrap.php";

if (isset($_SESSION["user_id"])) {
    header("Location: home.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user["password_hash"])) {
        session_regenerate_id(true);          // protects against session fixation
        $_SESSION["user_id"]  = $user["id"];
        $_SESSION["username"] = $user["username"];
        header("Location: home.php");
        exit;
    } else {
        $error = "Invalid username or password.";   // same message for both cases on purpose
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - FitGuide</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="card small-card">
    <h1>FitGuide Login</h1>

    <?php if (isset($_GET["registered"])): ?>
        <p class="success">Account created! Please log in.</p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Log In</button>
    </form>

    <p class="small">No account yet? <a href="signup.php">Sign up</a></p>
</div>
</body>
</html>