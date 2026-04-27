<?php
/**
 * ajax_bfs.php
 * 
 * AJAX endpoint for BFS-based media recommendations.
 * Accepts POST JSON: { "media_id": <int>, "limit": <int> }
 * Returns JSON with BFS-traversal results.
 */

declare(strict_types=1);
error_reporting(0);
session_start();

require_once '../config/db.php';
require_once '../vendor/autoload.php';

use App\BfsRecommendationEngine;

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit;
}

$input    = json_decode(file_get_contents('php://input'), true);
$mediaId  = isset($input['media_id']) ? (int)$input['media_id'] : 0;
$limit    = isset($input['limit'])    ? (int)$input['limit']    : 6;

if ($mediaId <= 0) {
    echo json_encode(['success' => false, 'error' => 'media_id manquant ou invalide']);
    exit;
}

try {
    $engine = new BfsRecommendationEngine($pdo);
    $result = $engine->recommend($mediaId, $limit);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
