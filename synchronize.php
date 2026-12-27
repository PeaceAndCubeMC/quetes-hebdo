<?php

require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

authenticate();

$synchronizationScript = $_ENV["SYNCHRONIZATION_SCRIPT"];

if (empty($synchronizationScript)) {
    sendResponse(503, "Synchronization script is not configured properly.");
}

executeScript($synchronizationScript);

function executeScript(string $script) {
    $output = exec("sh " . escapeshellarg($script));
    sendResponse(200, $output);
}

function sendResponse(int $code, $reason = null) {
    $code = intval($code);
    header(trim("HTTP/1.1 $code $reason"));
    exit();
}

?>
