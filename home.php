<?php
require "includes/bootstrap.php";
require_login();

$user = current_user($conn);
$m = calculateMacros($user);

$pageTitle = "Dashboard";
$active = "home";
$layout = "app";
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Welcome back, <?= e(explode(" ", $user["full_name"])[0]) ?></h1>
        <p class="muted">Here are your personalised daily targets.</p>
    </div>
</div>

<div class="grid grid-4">
    <div class="card stat accent-cal">
        <span class="label">Calories</span>
        <span class="value"><?= $m["calories"] ?> <span class="unit">kcal</span></span>
    </div>
    <div class="card stat accent-pro">
        <span class="label">Protein</span>
        <span class="value"><?= $m["protein"] ?> <span class="unit">g</span></span>
    </div>
    <div class="card stat accent-carb">
        <span class="label">Carbs</span>
        <span class="value"><?= $m["carbs"] ?> <span class="unit">g</span></span>
    </div>
    <div class="card stat accent-fat">
        <span class="label">Fat</span>
        <span class="value"><?= $m["fat"] ?> <span class="unit">g</span></span>
    </div>
</div>

<div class="grid grid-2 mt">
    <div class="card">
        <h3>Your profile</h3>
        <table class="table">
            <tr><th>Sex</th><td><?= e(labelize($user["sex"])) ?></td></tr>
            <tr><th>Age</th><td><?= e($user["age"]) ?></td></tr>
            <tr><th>Height</th><td><?= e($user["height_cm"]) ?> cm</td></tr>
            <tr><th>Weight</th><td><?= e($user["weight_kg"]) ?> kg</td></tr>
            <tr><th>Activity</th><td><?= e(labelize($user["activity_level"])) ?></td></tr>
            <tr><th>Goal</th><td><span class="badge"><?= e(labelize($user["goal"])) ?></span></td></tr>
        </table>
    </div>
    <div class="card">
        <h3>How this is calculated</h3>
        <p class="muted">
            Your body burns about <strong><?= $m["bmr"] ?> kcal</strong> at rest (BMR).
            With your activity level that becomes <strong><?= $m["tdee"] ?> kcal</strong> a day to stay at the same weight.
            Your goal then raises or lowers it to <strong><?= $m["calories"] ?> kcal</strong>.
        </p>
        <p class="muted small">These are estimates, not medical advice.</p>
    </div>
</div>
<?php require "includes/footer.php"; ?>