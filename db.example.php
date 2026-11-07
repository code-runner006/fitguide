<?php
$conn = new mysqli("localhost", "devuser", "YOUR_PASSWORD_HERE", "devdb");

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");