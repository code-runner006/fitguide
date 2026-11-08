<?php
// Every page starts with: require "includes/bootstrap.php";
// It sets security headers and the time zone, starts the session,
// connects to the database and loads the helper files.

date_default_timezone_set("Asia/Karachi");

// ---------- Friendly page for any unexpected error ----------
// The real message goes to the Apache error log, never to the visitor.
set_exception_handler(function (Throwable $e) {
    error_log("FitGuide error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $code = 500;
    require __DIR__ . "/../errors/error.php";
    exit;
});

// ---------- Security headers ----------
$cspNonce = base64_encode(random_bytes(16));    // lets our one inline script run, nothing else

header_remove("X-Powered-By");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
header(
    "Content-Security-Policy: default-src 'self'; " .
    "script-src 'self' 'nonce-" . $cspNonce . "'; " .
    "style-src 'self' 'unsafe-inline'; " .
    "img-src 'self' data:; " .
    "connect-src 'self'; " .
    "form-action 'self'; " .
    "frame-ancestors 'none'; " .
    "base-uri 'self'"
);

// ---------- Session ----------
ini_set("session.use_strict_mode", "1");        // refuse session ids the server did not create
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "httponly" => true,                     // JavaScript cannot read the session cookie
        "secure"   => !empty($_SERVER["HTTPS"]),// sent only over HTTPS when the site uses it
        "samesite" => "Lax"
    ]);
    session_start();
}

require __DIR__ . "/../db.php";
require __DIR__ . "/functions.php";
require __DIR__ . "/auth.php";
require __DIR__ . "/nutrition.php";
require __DIR__ . "/fitness.php";