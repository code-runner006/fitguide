<?php
// Login checks and form security tokens (CSRF).

function is_logged_in() {
    return isset($_SESSION["user_id"]);
}

// Private pages: send visitors to the login page
function require_login() {
    if (!is_logged_in()) {
        redirect("login.php");
    }
}

// Login/signup pages: send logged-in users to the dashboard
function require_guest() {
    if (is_logged_in()) {
        redirect("home.php");
    }
}

// Load the logged-in user together with their profile
function current_user(mysqli $conn) {
    $stmt = $conn->prepare(
        "SELECT u.id, u.username, u.email, p.full_name, p.sex, p.age,
                p.height_cm, p.weight_kg, p.activity_level, p.goal
         FROM users u
         JOIN profiles p ON p.user_id = u.id
         WHERE u.id = ?"
    );
    $stmt->bind_param("i", $_SESSION["user_id"]);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {                 // account was deleted: end the session
        session_unset();
        session_destroy();
        redirect("login.php");
    }
    return $row;
}

// ---------- CSRF protection ----------
// A random token is stored in the session and placed in every form.
// A forged form from another site cannot know it.
function csrf_token() {
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check() {
    return isset($_POST["csrf"], $_SESSION["csrf"])
        && is_string($_POST["csrf"])
        && hash_equals($_SESSION["csrf"], $_POST["csrf"]);
}