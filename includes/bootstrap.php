<?php
// Every page starts with: require "includes/bootstrap.php";
// It starts the session, connects to the database and loads the helpers.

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