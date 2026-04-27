<?php
// Suppress PHP notices/warnings from leaking into JSON output
error_reporting(0);

session_start();
require_once '../config/db.php';
require_once '../includes/recommendation_engine.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$mood  = $input['mood'] ?? null;
$user_id = $_SESSION['user_id'];

if (!$mood) {
    echo json_encode(['success' => false, 'error' => 'Mood manquant']);
    exit;
}

try {
    $result = getMoodRecommendations($pdo, $user_id, $mood);
    echo json_encode([
        'success' => true,
        'items'   => $result['items'],
        'reason'  => $result['reason'],
        'mood'    => $mood,
        'color'   => $result['color'],
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
