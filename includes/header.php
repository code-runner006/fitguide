<?php
// Set these variables BEFORE including this file:
//   $pageTitle - text for the browser tab
//   $layout    - "app" (sidebar), "public" (top bar) or "auth" (bare page)
//   $active    - which sidebar link to highlight (app layout)
//   $user      - the logged-in user's row (app layout)

$pageTitle = $pageTitle ?? "FitGuide";
$layout    = $layout ?? "app";
$active    = $active ?? "";
$user      = $user ?? null;

// Sidebar menu: file => [active key, icon, label].
// Pages that do not exist yet are skipped automatically.
$nav = [
    "home.php"      => ["home",      "home",      "Dashboard"],
    "foods.php"     => ["foods",     "foods",     "Foods"],
    "diary.php"     => ["diary",     "diary",     "Food Diary"],
    "exercises.php" => ["exercises", "exercises", "Exercises"],
    "progress.php"  => ["progress",  "progress",  "Progress"],
    "profile.php"   => ["profile",   "profile",   "Profile"],
];

$fullName = $user["full_name"] ?? "Member";
$initial  = strtoupper(mb_substr($fullName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | FitGuide</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
    <meta name="theme-color" content="#1f9d63">
    <script nonce="<?= e($cspNonce ?? "") ?>">document.documentElement.classList.add("js");</script>
</head>
<body class="layout-<?= e($layout) ?>">

<!-- Icon set (drawn once, reused with <use>) -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-logo" viewBox="0 0 24 24"><path d="M12 3s5 4 5 9a5 5 0 0 1-10 0c0-2 1-3.5 2-4.5.3 1.8 1.2 2.5 2 2.5 0-2.5-.5-4.5 1-7z"/></symbol>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></symbol>
    <symbol id="i-foods" viewBox="0 0 24 24"><path d="M4 11h16a8 8 0 0 1-16 0z"/><path d="M8 7c0-2 2-2 2-4"/><path d="M13 7c0-2 2-2 2-4"/></symbol>
    <symbol id="i-diary" viewBox="0 0 24 24"><path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3z"/><path d="M8 20a3 3 0 0 1-3-3"/><path d="M9 9h6"/><path d="M9 13h6"/></symbol>
    <symbol id="i-exercises" viewBox="0 0 24 24"><path d="M6 8v8"/><path d="M18 8v8"/><path d="M3 10v4"/><path d="M21 10v4"/><path d="M6 12h12"/></symbol>
    <symbol id="i-progress" viewBox="0 0 24 24"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></symbol>
    <symbol id="i-profile" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></symbol>
    <symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 4H5v16h4"/><path d="M16 8l4 4-4 4"/><path d="M20 12H9"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></symbol>
    <symbol id="i-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.2"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/></symbol>
</svg>

<?php if ($layout === "public"): ?>
<header class="pub-nav">
    <div class="inner">
        <a class="brand" href="index.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
        <nav class="links">
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <a href="#foods">Foods</a>
        </nav>
        <div class="actions">
            <a class="btn btn-outline btn-sm" href="login.php">Log in</a>
            <a class="btn btn-primary btn-sm" href="signup.php">Sign up</a>
        </div>
    </div>
</header>

<?php elseif ($layout === "app"): ?>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="home.php"><svg class="icon"><use href="#i-logo"/></svg><span>FitGuide</span></a>
        <nav class="nav">
            <?php foreach ($nav as $file => $item): ?>
                <?php if (!file_exists(__DIR__ . "/../" . $file)) { continue; } ?>
                <a href="<?= $file ?>" class="<?= $active === $item[0] ? "active" : "" ?>">
                    <svg class="icon"><use href="#i-<?= $item[1] ?>"/></svg><?= $item[2] ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <div class="avatar"><?= e($initial) ?></div>
            <div class="who">
                <strong><?= e($fullName) ?></strong>
                <span>@<?= e($user["username"] ?? "") ?></span>
            </div>
            <a href="logout.php" title="Log out"><svg class="icon"><use href="#i-logout"/></svg></a>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="backdrop"></div>

    <div class="main">
        <header class="topbar-mobile">
            <button type="button" id="menuBtn" aria-label="Open menu"><svg class="icon"><use href="#i-menu"/></svg></button>
            <span>FitGuide</span>
        </header>
        <main class="content">
<?php endif; ?>