<?php
require "includes/bootstrap.php";
require_login();

$user = current_user($conn);

// Filters come from the URL, so the page works with and without JavaScript
$q        = (isset($_GET["q"]) && is_string($_GET["q"])) ? mb_substr(trim($_GET["q"]), 0, 50) : "";
$category = (isset($_GET["category"]) && is_string($_GET["category"])) ? mb_substr(trim($_GET["category"]), 0, 30) : "";
$sort     = (isset($_GET["sort"]) && is_string($_GET["sort"])) ? $_GET["sort"] : "name";

$sortOptions = [
    "name"     => "Name (A-Z)",
    "cal_low"  => "Calories: low to high",
    "cal_high" => "Calories: high to low",
    "protein"  => "Most protein",
];
if (!isset($sortOptions[$sort])) {
    $sort = "name";
}

$categories = food_categories($conn);
if ($category !== "" && !in_array($category, $categories, true)) {
    $category = "";
}

$foods = search_foods($conn, $q, $category, $sort);
$total = count($foods);
$hasDiary = file_exists(__DIR__ . "/diary.php");

$pageTitle = "Foods";
$active = "foods";
$layout = "app";
$pageScripts = ["foods.js"];
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Pakistani Foods</h1>
        <p class="muted">Search desi dishes and see their approximate macros per serving.</p>
    </div>
</div>

<form method="get" id="foodForm" class="card toolbar" autocomplete="off">
    <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>"
           placeholder="Search e.g. karahi, daal, lassi" aria-label="Search foods">
    <select class="input" id="sort" name="sort" aria-label="Sort foods">
        <?php foreach ($sortOptions as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= sel($sort, $value) ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Search</button>

    <input type="hidden" id="category" name="category" value="<?= e($category) ?>">
    <div class="chips-filter">
        <button type="submit" name="category" value="" class="chip-btn<?= $category === "" ? " active" : "" ?>">All</button>
        <?php foreach ($categories as $c): ?>
            <button type="submit" name="category" value="<?= e($c) ?>"
                    class="chip-btn<?= $category === $c ? " active" : "" ?>"><?= e($c) ?></button>
        <?php endforeach; ?>
    </div>
</form>

<div class="result-line">
    <span class="muted" id="foodCount">Showing <?= $total ?> <?= $total === 1 ? "food" : "foods" ?></span>
    <span class="muted small">
        <i class="dot dot-pro"></i>P protein &nbsp;
        <i class="dot dot-carb"></i>C carbs &nbsp;
        <i class="dot dot-fat"></i>F fat
    </span>
</div>

<div class="food-grid" id="foodGrid" data-diary="<?= $hasDiary ? "1" : "0" ?>" <?= $total ? "" : "hidden" ?>>
    <?php foreach ($foods as $f): ?>
        <article class="food-card">
            <div class="food-head">
                <h3><?= e($f["name"]) ?></h3>
                <span class="badge"><?= e($f["category"]) ?></span>
            </div>
            <p class="muted small"><?= e($f["serving_size"]) ?></p>
            <div class="food-cal"><strong><?= (int) $f["calories"] ?></strong> kcal</div>
            <div class="food-macros">
                <span><i class="dot dot-pro"></i>P <?= e(fmt_num($f["protein"])) ?> g</span>
                <span><i class="dot dot-carb"></i>C <?= e(fmt_num($f["carbs"])) ?> g</span>
                <span><i class="dot dot-fat"></i>F <?= e(fmt_num($f["fat"])) ?> g</span>
            </div>
            <?php if ($hasDiary): ?>
                <a class="btn btn-outline btn-sm btn-block" href="diary.php?add=<?= (int) $f["id"] ?>">Add to diary</a>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>

<div class="card empty" id="foodEmpty" <?= $total ? "hidden" : "" ?>>
    <strong>No foods match your search</strong>
    Try a different word or <a href="foods.php">clear the filters</a>.
</div>

<p class="muted small mt">Values are typical averages per serving. They change with the recipe and portion size, so treat them as estimates.</p>
<?php require "includes/footer.php"; ?>