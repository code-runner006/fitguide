<?php
require "includes/bootstrap.php";
require_login();

$user  = current_user($conn);
$m     = calculateMacros($user);
$today = today();

$mealNames = ["breakfast" => "Breakfast", "lunch" => "Lunch", "dinner" => "Dinner", "snack" => "Snacks"];

// The day being viewed (an invalid or future date falls back to today)
$date = (isset($_GET["date"]) && is_string($_GET["date"])) ? $_GET["date"] : $today;
if (!valid_date($date) || $date > $today) {
    $date = $today;
}

/* ---------- Form actions: add or delete, then redirect ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action   = (isset($_POST["action"]) && is_string($_POST["action"])) ? $_POST["action"] : "";
    $postDate = (isset($_POST["date"]) && is_string($_POST["date"]) && valid_date($_POST["date"]) && $_POST["date"] <= $today)
                ? $_POST["date"] : $today;
    $back = "diary.php?date=" . $postDate;
    $uid  = (int) $user["id"];

    if (!csrf_check()) {
        flash_set("error", "Your session expired. Please try again.");
        redirect($back);
    }

    if ($action === "add") {
        $foodId   = (isset($_POST["food_id"]) && is_string($_POST["food_id"]) && ctype_digit($_POST["food_id"])) ? (int) $_POST["food_id"] : 0;
        $servings = (isset($_POST["servings"]) && is_string($_POST["servings"]) && is_numeric($_POST["servings"])) ? round((float) $_POST["servings"], 2) : 0;
        $meal     = (isset($_POST["meal_type"]) && is_string($_POST["meal_type"])) ? $_POST["meal_type"] : "";

        if ($foodId < 1) {
            flash_set("error", "Please choose a food.");
        } elseif ($servings < 0.25 || $servings > 20) {
            flash_set("error", "Servings must be between 0.25 and 20.");
        } elseif (!isset($mealNames[$meal])) {
            flash_set("error", "Please choose a meal.");
        } else {
            $stmt = $conn->prepare("SELECT name FROM foods WHERE id = ?");
            $stmt->bind_param("i", $foodId);
            $stmt->execute();
            $food = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$food) {
                flash_set("error", "That food was not found.");
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO food_logs (user_id, food_id, servings, meal_type, log_date) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("iidss", $uid, $foodId, $servings, $meal, $postDate);
                $stmt->execute();
                $stmt->close();
                flash_set("success", "Added " . $food["name"] . " to " . $mealNames[$meal] . ".");
            }
        }

    } elseif ($action === "delete") {
        $id = (isset($_POST["id"]) && is_string($_POST["id"]) && ctype_digit($_POST["id"])) ? (int) $_POST["id"] : 0;

        // "AND user_id = ?" means you can only delete your own entries
        $stmt = $conn->prepare("DELETE FROM food_logs WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
        $removed = $stmt->affected_rows;
        $stmt->close();

        if ($removed > 0) {
            flash_set("success", "Entry removed.");
        } else {
            flash_set("error", "That entry was not found.");
        }
    }

    redirect($back);
}

/* ---------- Page data ---------- */
$flash      = flash_get();
$eaten      = day_totals($conn, $user["id"], $date);
$meals      = day_meals($conn, $user["id"], $date);
$foodGroups = foods_by_category($conn);

$eatenCal = (int) round($eaten["calories"]);
$calLeft  = $m["calories"] - $eatenCal;
$calPct   = percent($eatenCal, $m["calories"]);
$over     = $calLeft < 0;

$macroRows = [
    ["Protein", $eaten["protein"], $m["protein"], "var(--c-pro)"],
    ["Carbs",   $eaten["carbs"],   $m["carbs"],   "var(--c-carb)"],
    ["Fat",     $eaten["fat"],     $m["fat"],     "var(--c-fat)"],
];

$groups = array_fill_keys(array_keys($mealNames), []);
foreach ($meals as $row) {
    $groups[$row["meal_type"]][] = $row;
}

// Coming from the foods page ("Add to diary") preselects that food
$preselect = (isset($_GET["add"]) && is_string($_GET["add"]) && ctype_digit($_GET["add"])) ? (int) $_GET["add"] : 0;

// Suggest the meal that matches the time of day
$hour = (int) date("G");
$defaultMeal = $hour < 11 ? "breakfast" : ($hour < 16 ? "lunch" : ($hour < 19 ? "snack" : "dinner"));

// Previous / next day links
$dt = new DateTime($date);
$prevDate = (clone $dt)->modify("-1 day")->format("Y-m-d");
$nextDate = (clone $dt)->modify("+1 day")->format("Y-m-d");
$isToday  = $date === $today;

$pageTitle = "Food Diary";
$active = "diary";
$layout = "app";
$pageScripts = ["diary.js"];
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Food Diary</h1>
        <p class="muted"><?= e(friendly_date($date)) ?> &middot; <?= date("l, j F Y", strtotime($date)) ?></p>
    </div>
    <div class="datenav">
        <a class="btn btn-outline btn-sm" href="diary.php?date=<?= e($prevDate) ?>">&larr; Prev</a>
        <form method="get">
            <input class="input" type="date" name="date" value="<?= e($date) ?>" max="<?= e($today) ?>" aria-label="Pick a date">
            <button type="submit" class="btn btn-outline btn-sm">Go</button>
        </form>
        <?php if ($isToday): ?>
            <span class="btn btn-outline btn-sm disabled">Next &rarr;</span>
        <?php else: ?>
            <a class="btn btn-outline btn-sm" href="diary.php?date=<?= e($nextDate) ?>">Next &rarr;</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>"><?= e($flash["message"]) ?></div>
<?php endif; ?>

<div class="diary-grid">
    <div class="card">
        <h3>Summary</h3>
        <div class="sum-wrap">
            <div class="ring ring-sm" style="--p:<?= $calPct ?>;<?= $over ? " --color:var(--danger);" : "" ?>">
                <div>
                    <span class="big"><?= $eatenCal ?></span>
                    <span class="sub">of <?= $m["calories"] ?> kcal</span>
                </div>
            </div>
            <div class="macros-col">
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
                <p class="muted small" style="margin:0">
                    <strong><?= abs($calLeft) ?> kcal</strong> <?= $over ? "over your target" : "left" ?>
                </p>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Add food</h3>
        <form method="post" id="addForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="date" value="<?= e($date) ?>">

            <div class="field js-block">
                <label class="lbl" for="foodSearch">Search foods</label>
                <input class="input" type="search" id="foodSearch" placeholder="Type to filter the list below" autocomplete="off">
            </div>

            <div class="field">
                <label class="lbl" for="food_id">Food</label>
                <select class="input" id="food_id" name="food_id" required>
                    <option value="">Choose a food...</option>
                    <?php foreach ($foodGroups as $cat => $list): ?>
                        <optgroup label="<?= e($cat) ?>">
                            <?php foreach ($list as $f): ?>
                                <option value="<?= (int) $f["id"] ?>"
                                        data-cat="<?= e($cat) ?>"
                                        data-serving="<?= e($f["serving_size"]) ?>"
                                        data-kcal="<?= (int) $f["calories"] ?>"
                                        data-p="<?= e($f["protein"]) ?>"
                                        data-c="<?= e($f["carbs"]) ?>"
                                        data-f="<?= e($f["fat"]) ?>"
                                        <?= (int) $f["id"] === $preselect ? "selected" : "" ?>><?= e($f["name"]) ?> (<?= e($f["serving_size"]) ?>) - <?= (int) $f["calories"] ?> kcal</option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row-2">
                <div class="field">
                    <label class="lbl" for="servings">Servings</label>
                    <input class="input" type="number" id="servings" name="servings" min="0.25" max="20" step="0.25" value="1" required>
                </div>
                <div class="field">
                    <label class="lbl" for="meal_type">Meal</label>
                    <select class="input" id="meal_type" name="meal_type">
                        <?php foreach ($mealNames as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= sel($defaultMeal, $key) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="preview-box js-block" id="preview">Choose a food to see its calories.</div>

            <button type="submit" class="btn btn-primary btn-block">Add to diary</button>
        </form>
    </div>
</div>

<div class="card mt">
    <h3>Meals for <?= e(strtolower(friendly_date($date))) ?></h3>
    <?php if (!$meals): ?>
        <div class="empty">
            <strong>Nothing logged for this day</strong>
            Use the form above to add what you ate.
        </div>
    <?php else: ?>
        <?php foreach ($groups as $type => $items): ?>
            <?php if (!$items) { continue; } ?>
            <div class="meal-group">
                <h4><span><?= e($mealNames[$type]) ?></span><span><?= round(array_sum(array_column($items, "calories"))) ?> kcal</span></h4>
                <?php foreach ($items as $it): ?>
                    <div class="meal-item">
                        <div>
                            <?= e($it["name"]) ?>
                            <small><?= e(fmt_num($it["servings"], 2)) ?> x <?= e($it["serving_size"]) ?></small>
                        </div>
                        <div class="meal-right">
                            <span class="kcal"><?= round($it["calories"]) ?> kcal</span>
                            <form method="post" data-delete>
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $it["id"] ?>">
                                <input type="hidden" name="date" value="<?= e($date) ?>">
                                <button type="submit" class="icon-btn" title="Remove" aria-label="Remove <?= e($it["name"]) ?>">&times;</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require "includes/footer.php"; ?>