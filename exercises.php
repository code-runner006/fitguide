<?php
require "includes/bootstrap.php";
require_login();

$user = current_user($conn);

$q     = (isset($_GET["q"]) && is_string($_GET["q"])) ? mb_substr(trim($_GET["q"]), 0, 50) : "";
$group = (isset($_GET["group"]) && is_string($_GET["group"])) ? mb_substr(trim($_GET["group"]), 0, 50) : "";
$level = (isset($_GET["level"]) && is_string($_GET["level"])) ? trim($_GET["level"]) : "";

$levels = ["beginner" => "Beginner", "intermediate" => "Intermediate", "advanced" => "Advanced"];
$groups = exercise_groups($conn);
if ($group !== "" && !in_array($group, $groups, true)) {
    $group = "";
}
if ($level !== "" && !isset($levels[$level])) {
    $level = "";
}

$list  = search_exercises($conn, $q, $group, $level);
$total = count($list);

$pageTitle = "Exercises";
$active = "exercises";
$layout = "app";
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Exercise Guide</h1>
        <p class="muted">Pick a muscle group and a level, then tap "How to do it" on any card.</p>
    </div>
</div>

<form method="get" class="card toolbar" autocomplete="off">
    <input class="input" type="search" name="q" value="<?= e($q) ?>"
           placeholder="Search e.g. squat, plank, curl" aria-label="Search exercises">
    <select class="input" name="level" aria-label="Difficulty">
        <option value="">All levels</option>
        <?php foreach ($levels as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= sel($level, $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Search</button>

    <input type="hidden" name="group" value="<?= e($group) ?>">
    <div class="chips-filter">
        <button type="submit" name="group" value="" class="chip-btn<?= $group === "" ? " active" : "" ?>">All</button>
        <?php foreach ($groups as $g): ?>
            <button type="submit" name="group" value="<?= e($g) ?>"
                    class="chip-btn<?= $group === $g ? " active" : "" ?>"><?= e($g) ?></button>
        <?php endforeach; ?>
    </div>
</form>

<div class="result-line">
    <span class="muted">Showing <?= $total ?> <?= $total === 1 ? "exercise" : "exercises" ?></span>
</div>

<?php if ($list): ?>
    <div class="food-grid">
        <?php foreach ($list as $x): ?>
            <article class="food-card">
                <div class="food-head">
                    <h3><?= e($x["name"]) ?></h3>
                    <span class="badge lvl-<?= e($x["difficulty"]) ?>"><?= e(labelize($x["difficulty"])) ?></span>
                </div>
                <div class="ex-tags">
                    <span class="badge"><?= e($x["muscle_group"]) ?></span>
                    <span class="tag"><?= e($x["equipment"]) ?></span>
                </div>
                <p class="muted small"><?= e($x["description"]) ?></p>
                <details>
                    <summary>How to do it</summary>
                    <p><?= e($x["instructions"]) ?></p>
                </details>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="card empty">
        <strong>No exercises match your search</strong>
        Try a different word or <a href="exercises.php">clear the filters</a>.
    </div>
<?php endif; ?>

<h2 class="mt">A simple starter week</h2>
<p class="muted">Three short sessions with a rest day between each. Start light and add reps slowly.</p>
<div class="grid grid-3">
    <div class="card plan-day">
        <h3>Day 1: Full body</h3>
        <ul>
            <li><strong>Bodyweight squat</strong> 3 x 12</li>
            <li><strong>Push-up</strong> 3 x 8</li>
            <li><strong>Bent-over dumbbell row</strong> 3 x 10</li>
            <li><strong>Plank</strong> 3 x 30 sec</li>
        </ul>
    </div>
    <div class="card plan-day">
        <h3>Day 2: Cardio and core</h3>
        <ul>
            <li><strong>Brisk walking</strong> 30 min</li>
            <li><strong>Bicycle crunch</strong> 3 x 15</li>
            <li><strong>Glute bridge</strong> 3 x 12</li>
            <li><strong>Crunch</strong> 3 x 15</li>
        </ul>
    </div>
    <div class="card plan-day">
        <h3>Day 3: Strength</h3>
        <ul>
            <li><strong>Lunges</strong> 3 x 10 each leg</li>
            <li><strong>Incline push-up</strong> 3 x 10</li>
            <li><strong>Dumbbell bicep curl</strong> 3 x 12</li>
            <li><strong>Wall sit</strong> 3 x 30 sec</li>
        </ul>
    </div>
</div>
<p class="muted small mt">General guidance only. If you have an injury or a medical condition, ask a doctor before starting.</p>
<?php require "includes/footer.php"; ?>