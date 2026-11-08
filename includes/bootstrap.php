<?php
// Every page starts with: require "includes/bootstrap.php";
// It sets the time zone, starts the session, connects to the database and loads the helpers.

date_default_timezone_set("Asia/Karachi");

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,      // JavaScript cannot read the session cookie
        "samesite" => "Lax"
    ]);
    session_start();
}

require __DIR__ . "/../db.php";
require __DIR__ . "/functions.php";
require __DIR__ . "/auth.php";
require __DIR__ . "/nutrition.php";
require __DIR__ . "/fitness.php";