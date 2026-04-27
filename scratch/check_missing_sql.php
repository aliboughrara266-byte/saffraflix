<?php
require_once 'config/db.php';

$sqlFile = 'backups/saffraflix_media_table_2026-04-16_02-49.sql';
$content = file_get_contents($sqlFile);
if (strpos($content, "\xFF\xFE") === 0) {
    $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16LE');
}

preg_match_all("/\(\d+,'([^']+)'/", $content, $matches);
$titlesInSql = array_unique($matches[1]);

echo "Found " . count($titlesInSql) . " unique titles in April 11 SQL.\n";

$missing = [];
foreach ($titlesInSql as $title) {
    $stmt = $pdo->prepare("SELECT id FROM media WHERE title = ?");
    $stmt->execute([$title]);
    if (!$stmt->fetch()) {
        $missing[] = $title;
    }
}

echo "Titles in SQL missing from DB: " . count($missing) . "\n";
if (count($missing) > 0) {
    echo "First 10 missing: " . implode(", ", array_slice($missing, 0, 10)) . "\n";
}
