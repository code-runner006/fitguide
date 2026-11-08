<?php
// Friendly error page. Apache shows it for 403/404/500 and the exception handler includes it.
$code = isset($code) ? (int) $code : (isset($_GET["code"]) ? (int) $_GET["code"] : 404);

$pages = [
    403 => ["Access denied", "You do not have permission to open this page."],
    404 => ["Page not found", "The page you are looking for does not exist or has moved."],
    500 => ["Something went wrong", "An unexpected error happened. Please try again in a moment."],
];
if (!isset($pages[$code])) {
    $code = 404;
}
$errTitle = $pages[$code][0];
$errText  = $pages[$code][1];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $code ?> | FitGuide</title>
    <link rel="stylesheet" href="/fitguide/assets/css/style.css">
</head>
<body class="err-page">
    <div class="err-box">
        <div class="err-code"><?= $code ?></div>
        <h1><?= $errTitle ?></h1>
        <p class="muted"><?= $errText ?></p>
        <a class="btn btn-primary" href="/fitguide/">Back to FitGuide</a>
    </div>
</body>
</html>