<?php
$conn = new mysqli("localhost", "devuser", "YOUR_PASSWORD_HERE", "devdb");

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// Short helper: safely print user data in HTML (prevents XSS)
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, "UTF-8");
}

// Helper: keeps the chosen option selected in dropdowns
function sel($current, $value) {
    return $current === $value ? "selected" : "";
}