<?php

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    http_response_code(405);
    exit;
}

authenticate();

$token = $_POST["token"] ?? null;
if (!isset($_SESSION["delete_quest_token"]) || !is_string($token)
    || !hash_equals($_SESSION["delete_quest_token"], $token)) {
    http_response_code(403);
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
if (!$id) {
    http_response_code(400);
    exit;
}

deleteQuest(openDb(), $id);
header("Location: index.php#previousQuests", true, 303);
exit;
