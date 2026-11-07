<?php
require __DIR__ . "/../includes/bootstrap.php";

header("Content-Type: application/json; charset=utf-8");

// Only logged-in users may use the API
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(["error" => "Please log in again."]);
    exit;
}
session_write_close();   // we only read the session, so do not block other requests

$q        = (isset($_GET["q"]) && is_string($_GET["q"])) ? mb_substr(trim($_GET["q"]), 0, 50) : "";
$category = (isset($_GET["category"]) && is_string($_GET["category"])) ? mb_substr(trim($_GET["category"]), 0, 30) : "";
$sort     = (isset($_GET["sort"]) && is_string($_GET["sort"])) ? $_GET["sort"] : "name";

$foods = search_foods($conn, $q, $category, $sort);
echo json_encode(["count" => count($foods), "foods" => $foods]);