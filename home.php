<?php
require "includes/bootstrap.php";
require_login();

$user  = current_user($conn);
$m     = calculateMacros($user);
$today = today();

$eaten = day_totals($conn, $user["id"], $today);
$meals = day_meals($conn, $user["id"], $today);
$week  = week_calories($conn, $user["id"]);
$bmi   = bmi_info($user["weight_kg"], $user["height_cm"]);

$eatenCal = (int) round($eaten["calories"]);
$calLeft  = $m["calories"] - $eatenCal;
$calPct   = percent($eatenCal, $m["calories"]);
$over     = $calLeft < 0;

// Group today's food by meal
$mealNames = ["breakfast" => "Breakfast", "lunch" => "Lunch", "dinner" => "Dinner", "snack" => "Snacks"];
$groups = array_fill_keys(array_keys($mealNames), []);
foreach ($meals as $row) {
    $groups[$row["meal_type"]][] = $row;
}

// Macro progress rows: label, eaten, target, colour
$macroRows = [
    ["Protein", $eaten["protein"], $m["protein"], "var(--c-pro)"],
    ["Carbs",   $eaten["carbs"],   $m["carbs"],   "var(--c-carb)"],
    ["Fat",     $eaten["fat"],     $m["fat"],     "var(--c-fat)"],
];

// Scale for the 7-day chart (never zero, with a little headroom)
$maxWeek = max(array_column($week, "calories"));
$scale = max($m["calories"], $maxWeek, 1) * 1.1;

$tips = [
    "Protein keeps you full and protects muscle while you lose weight. Daal, eggs, chicken and dahi are good desi sources.",
    "Two rotis are about 240 kcal. Measuring your portions for one week teaches you more than any rule.",
    "Drink a glass of water before meals. Thirst is often mistaken for hunger.",
    "Karahi and nihari are delicious but oily. Skimming the oil off the top saves real calories.",
    "Aim for 7 to 9 hours of sleep. Poor sleep makes cravings stronger the next day.",
    "A 10-minute walk after meals helps digestion and adds to your daily movement.",
    "Sugary chai adds up: three cups a day is about 260 kcal. Try cutting the sugar slowly.",
    "Weigh yourself once a week at the same time. Daily changes are mostly water.",
];
$tip = $tips[(int) date("z") % count($tips)];

$hasDiary = file_exists(__DIR__ . "/diary.php");
$hasFoods = file_exists(__DIR__ . "/foods.php");

$pageTitle = "Dashboard";
$active = "home";
$layout = "app";
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Welcome back, <?= e(explode(" ", $user["full_name"])[0]) ?></h1>
        <p class="muted"><?= date("l, j F Y") ?></p>
    </div>
    <div class="head-actions">
        <?php if ($hasDiary): ?><a class="btn btn-primary" href="diary.php">Log a meal</a><?php endif; ?>
        <?php if ($hasFoods): ?><a class="btn btn-outline" href="foods.php">Browse foods</a><?php endif; ?>
    </div>
</div>

<div class="grid grid-4">
    <div class="card stat accent-cal">
        <span class="label">Daily target</span>
        <span class="value"><?= $m["calories"] ?> <span class="unit">kcal</span></span>
    </div>
    <div class="card stat accent-pro">
        <span class="label">BMI</span>
        <span class="value"><?= $bmi["value"] ?></span>
        <span><span class="badge"><?= e($bmi["label"]) ?></span></span>
    </div>
    <div class="card stat accent-carb">
        <span class="label">Weight</span>
        <span class="value"><?= e(fmt_num($user["weight_kg"])) ?> <span class="unit">kg</span></span>
    </div>
    <div class="card stat accent-fat">
        <span class="label">Goal</span>
        <span class="value" style="font-size:1.4rem"><?= e(labelize($user["goal"])) ?></span>
        <span class="muted small"><?= e(labelize($user["activity_level"])) ?> activity</span>
    </div>
</div>

<div class="dash-top">
    <div class="card center">
        <h3>Today's calories</h3>
        <div class="ring ring-lg" style="--p:<?= $calPct ?>;<?= $over ? " --color:var(--danger);" : "" ?>">
            <div>
                <span class="big"><?= $eatenCal ?></span>
                <span class="sub">of <?= $m["calories"] ?> kcal</span>
            </div>
        </div>
        <p>
            <strong><?= abs($calLeft) ?> kcal</strong>
            <?= $over ? "over your target" : "left for today" ?>
        </p>
    </div>

    <div class="card">
        <h3>Today's macros</h3>
        <?php foreach ($macroRows as $row): ?>
            <div class="macro-line">
                <div class="top">
                    <span><?= e($row[0]) ?></span>
                    <span><?= round($row[1]) ?> / <?= $row[2] ?> g</span>
                </div>
                <div class="bar thick">
                    <span style="width:<?= percent($row[1], $row[2]) ?>%; background:<?= $row[3] ?>"></span>
                </div>
            </div>
        <?php endforeach; ?>
        <p class="muted small" style="margin:0">Targets are based on your profile and goal.</p>
    </div>
</div>

<div class="grid grid-2 mt">
    <div class="card">
        <h3>Today's meals</h3>
        <?php if (!$meals): ?>
            <div class="empty">
                <strong>No meals logged today</strong>
                Add what you eat to see how you compare with your targets.
                <?php if ($hasDiary): ?>
                    <div class="mt"><a class="btn btn-primary btn-sm" href="diary.php">Log a meal</a></div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($groups as $type => $items): ?>
                <?php if (!$items) { continue; } ?>
                <?php $groupCal = array_sum(array_column($items, "calories")); ?>
                <div class="meal-group">
                    <h4><span><?= e($mealNames[$type]) ?></span><span><?= round($groupCal) ?> kcal</span></h4>
                    <?php foreach ($items as $it): ?>
                        <div class="meal-item">
                            <div>
                                <?= e($it["name"]) ?>
                                <small><?= e(fmt_num($it["servings"], 2)) ?> x <?= e($it["serving_size"]) ?></small>
                            </div>
                            <span class="kcal"><?= round($it["calories"]) ?> kcal</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Last 7 days</h3>
        <div class="weekplot">
            <div class="weektarget" style="bottom:<?= round($m["calories"] / $scale * 100, 1) ?>%">
                <span>Target <?= $m["calories"] ?></span>
            </div>
            <?php foreach ($week as $d): ?>
                <?php $h = round($d["calories"] / $scale * 100, 1); ?>
                <div class="wcol" title="<?= e($d["label"]) ?>: <?= round($d["calories"]) ?> kcal">
                    <div class="barv<?= $d["date"] === $today ? " today" : "" ?><?= $d["calories"] <= 0 ? " zero" : "" ?>"
                         style="height:<?= max($h, 1.5) ?>%"></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="weeklabels">
            <?php foreach ($week as $d): ?><span><?= e($d["label"]) ?></span><?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid grid-2 mt">
    <div class="card">
        <h3>Your profile</h3>
        <table class="table">
            <tr><th>Sex</th><td><?= e(labelize($user["sex"])) ?></td></tr>
            <tr><th>Age</th><td><?= e($user["age"]) ?></td></tr>
            <tr><th>Height</th><td><?= e(fmt_num($user["height_cm"])) ?> cm</td></tr>
            <tr><th>Weight</th><td><?= e(fmt_num($user["weight_kg"])) ?> kg</td></tr>
            <tr><th>Activity</th><td><?= e(labelize($user["activity_level"])) ?></td></tr>
            <tr><th>Goal</th><td><span class="badge"><?= e(labelize($user["goal"])) ?></span></td></tr>
        </table>
    </div>

    <div class="card">
        <h3>How your targets work</h3>
        <p class="muted">
            Your body burns about <strong><?= $m["bmr"] ?> kcal</strong> at rest (BMR).
            With your activity level that becomes <strong><?= $m["tdee"] ?> kcal</strong> a day to stay at the same weight.
            Your goal then adjusts it to <strong><?= $m["calories"] ?> kcal</strong>.
        </p>
        <p class="muted small">These are estimates, not medical advice.</p>
        <div class="tip">
            <strong>Tip of the day</strong>
            <p><?= e($tip) ?></p>
        </div>
    </div>
</div>
<?php require "includes/footer.php"; ?>