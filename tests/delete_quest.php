<?php

// Run with php tests/delete_quest.php. Never open the live quest history.
if (PHP_SAPI !== "cli") {
    http_response_code(404);
    exit;
}

require_once __DIR__ . "/../db.php";

$pdo = new PDO("sqlite::memory:");
$pdo->exec("CREATE TABLE quests (id INTEGER PRIMARY KEY, name TEXT)");
$pdo->exec("INSERT INTO quests VALUES (1, 'same'), (2, 'same'), (3, 'other')");

for ($attempt = 0; $attempt < 2; $attempt++) {
    deleteQuest($pdo, 2);
    $remaining = $pdo->query("SELECT id FROM quests ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    if ($remaining !== [1, 3]) {
        throw new RuntimeException("Only the selected history entry should be deleted, even on retry.");
    }
}
