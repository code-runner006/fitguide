<?php
require "includes/bootstrap.php";
require_login();

$user  = current_user($conn);
$uid   = (int) $user["id"];
$today = today();

/* ---------- Form actions: add or delete, then redirect ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = (isset($_POST["action"]) && is_string($_POST["action"])) ? $_POST["action"] : "";

    if (!csrf_check()) {
        flash_set("error", "Your session expired. Please try again.");
        redirect("progress.php");
    }

    if ($action === "add") {
        $weight = (isset($_POST["weight"]) && is_string($_POST["weight"]) && is_numeric($_POST["weight"]))
                  ? round((float) $_POST["weight"], 1) : 0;
        $date   = (isset($_POST["date"]) && is_string($_POST["date"])) ? $_POST["date"] : "";

        if ($weight < 30 || $weight > 300) {
            flash_set("error", "Weight must be between 30 and 300 kg.");
        } elseif (!valid_date($date) || $date > $today) {
            flash_set("error", "Please choose a valid date that is not in the future.");
        } else {
            $conn->begin_transaction();
            try {
                save_weight($conn, $uid, $weight, $date);
                sync_profile_weight($conn, $uid);
                $conn->commit();
                flash_set("success", "Weight saved: " . fmt_num($weight) . " kg on " . date("j M Y", strtotime($date)) . ".");
            } catch (Throwable $ex) {
                $conn->rollback();
                flash_set("error", "Something went wrong. Please try again.");
            }
        }

    } elseif ($action === "delete") {
        $id = (isset($_POST["id"]) && is_string($_POST["id"]) && ctype_digit($_POST["id"])) ? (int) $_POST["id"] : 0;

        // "AND user_id = ?" means you can only delete your own entries
        $stmt = $conn->prepare("DELETE FROM weight_logs WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $uid);
        $stmt->execute();
        $removed = $stmt->affected_rows;
        $stmt->close();

        if ($removed > 0) {
            sync_profile_weight($conn, $uid);
            flash_set("success", "Entry removed.");
        } else {
            flash_set("error", "That entry was not found.");
        }
    }
    redirect("progress.php");
}

/* ---------- Page data ---------- */
$flash   = flash_get();
$history = weight_history($conn, $uid, 120);        // oldest first

$start   = $history ? (float) $history[0]["weight_kg"] : (float) $user["weight_kg"];
$current = $history ? (float) $history[count($history) - 1]["weight_kg"] : (float) $user["weight_kg"];
$change  = round($current - $start, 1);
$changeText = $change > 0 ? "+" . fmt_num($change) : fmt_num($change);

[$lo, $hi] = healthy_weight_range((float) $user["height_cm"]);

// One sentence about the trend
$summary = "Log your weight regularly to see your trend here.";
if (count($history) >= 2) {
    $abs = fmt_num(abs($change));
    if (abs($change) < 0.05) {
        $summary = "Your weight is the same as when you started.";
    } elseif ($change < 0) {
        $summary = "You are down $abs kg since your first entry.";
    } else {
        $summary = "You are up $abs kg since your first entry.";
    }
    $goal = $user["goal"];
    if (($goal === "lose" && $change < -0.05) || ($goal === "gain" && $change > 0.05)) {
        $summary .= " That is in line with your goal.";
    } elseif (($goal === "lose" && $change > 0.05) || ($goal === "gain" && $change < -0.05)) {
        $summary .= " Keep logging your meals to see what to adjust.";
    }
}

// Chart data
$points = [];
foreach ($history as $h) {
    $points[] = ["d" => $h["log_date"], "w" => (float) $h["weight_kg"]];
}

// Table rows: newest first, with the change from the previous entry
$rows = [];
foreach ($history as $i => $h) {
    $prev = $i > 0 ? (float) $history[$i - 1]["weight_kg"] : null;
    $rows[] = [
        "id"     => (int) $h["id"],
        "date"   => $h["log_date"],
        "weight" => (float) $h["weight_kg"],
        "diff"   => $prev === null ? null : round((float) $h["weight_kg"] - $prev, 1),
    ];
}
$rows = array_slice(array_reverse($rows), 0, 10);

$pageScripts = ["progress.js"];
$pageTitle = "Progress";
$active = "progress";
$layout = "app";
require "includes/header.php";
?>
<div class="page-head">
    <div>
        <h1>Progress</h1>
        <p class="muted">Log your weight and watch the trend. Your daily targets follow your latest weight.</p>
    </div>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash["type"] === "success" ? "success" : "error" ?>"><?= e($flash["message"]) ?></div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="card stat accent-cal">
        <span class="label">Current weight</span>
        <span class="value"><?= e(fmt_num($current)) ?> <span class="unit">kg</span></span>
    </div>
    <div class="card stat accent-pro">
        <span class="label">Starting weight</span>
        <span class="value"><?= e(fmt_num($start)) ?> <span class="unit">kg</span></span>
    </div>
    <div class="card stat accent-carb">
        <span class="label">Change</span>
        <span class="value"><?= e($changeText) ?> <span class="unit">kg</span></span>
    </div>
    <div class="card stat accent-fat">
        <span class="label">Healthy range</span>
        <span class="value sm"><?= e(fmt_num($lo)) ?> - <?= e(fmt_num($hi)) ?> kg</span>
        <span class="muted small">for your height (BMI 18.5 to 24.9)</span>
    </div>
</div>

<div class="progress-grid">
    <div class="card">
        <h3>Weight over time</h3>
        <?php if ($points): ?>
            <div class="chart-wrap">
                <div class="chart" id="weightChart" data-points="<?= e(json_encode($points)) ?>"></div>
                <div class="chart-tip" id="chartTip" hidden></div>
            </div>
            <noscript><p class="muted small">Turn on JavaScript to see the chart. Your entries are listed below.</p></noscript>
        <?php else: ?>
            <div class="empty"><strong>No entries yet</strong>Log your first weight to start the chart.</div>
        <?php endif; ?>
        <div class="tip">
            <strong>Your trend</strong>
            <p><?= e($summary) ?></p>
        </div>
    </div>

    <div class="card">
        <h3>Log your weight</h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <div class="field">
                <label class="lbl" for="weight">Weight (kg)</label>
                <input class="input" type="number" id="weight" name="weight" min="30" max="300" step="0.1"
                       value="<?= e(fmt_num($current)) ?>" required>
            </div>
            <div class="field">
                <label class="lbl" for="date">Date</label>
                <input class="input" type="date" id="date" name="date" value="<?= e($today) ?>" max="<?= e($today) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save weight</button>
        </form>
        <p class="muted small mt">Saving a date that already has an entry replaces it.</p>
    </div>
</div>

<div class="card mt">
    <h3>Recent entries</h3>
    <?php if (!$rows): ?>
        <div class="empty"><strong>Nothing logged yet</strong>Your entries will appear here.</div>
    <?php else: ?>
        <table class="table table-log">
            <thead>
                <tr><th>Date</th><th>Weight</th><th>Change</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e(date("D, j M Y", strtotime($r["date"]))) ?></td>
                    <td><strong><?= e(fmt_num($r["weight"])) ?> kg</strong></td>
                    <td class="<?= e(delta_class($r["diff"], $user["goal"])) ?>">
                        <?php if ($r["diff"] === null): ?>
                            <span class="muted">start</span>
                        <?php else: ?>
                            <?= $r["diff"] > 0 ? "+" : "" ?><?= e(fmt_num($r["diff"])) ?> kg
                        <?php endif; ?>
                    </td>
                    <td class="right">
                        <form method="post" data-delete>
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r["id"] ?>">
                            <button type="submit" class="icon-btn" title="Remove" aria-label="Remove entry">&times;</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require "includes/footer.php"; ?>