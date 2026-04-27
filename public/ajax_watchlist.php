<?php
session_start();
require_once '../config/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non autorisé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$media_id = $input['media_id'] ?? null;
$action = $input['action'] ?? null;

if (!$media_id || !in_array($action, ['add', 'remove'])) {
    echo json_encode(['success' => false, 'error' => 'Paramètres invalides']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Check if it exists
    $stmt = $pdo->prepare("SELECT 1 FROM watchlist WHERE user_id = ? AND media_id = ?");
    $stmt->execute([$user_id, $media_id]);
    $exists = $stmt->fetchColumn();

    if ($action === 'add') {
        if (!$exists) {
            $stmt = $pdo->prepare("INSERT INTO watchlist (user_id, media_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $media_id]);
        }
        echo json_encode(['success' => true, 'status' => 'added']);
    } else if ($action === 'remove') {
        if ($exists) {
            $stmt = $pdo->prepare("DELETE FROM watchlist WHERE user_id = ? AND media_id = ?");
            $stmt->execute([$user_id, $media_id]);
        }
        echo json_encode(['success' => true, 'status' => 'removed']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Erreur de base de données']);
}
