<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user_id = intval($_SESSION['user_id']);
$data = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';
$media_id = isset($data['media_id']) ? intval($data['media_id']) : 0;

if (!$media_id && $action !== 'fetch_stats') {
    echo json_encode(['success' => false, 'error' => 'Invalid media']);
    exit;
}

try {
    // ── LIKE action ──
    if ($action === 'like') {
        $stmt = $pdo->prepare("SELECT type FROM likes WHERE user_id = ? AND media_id = ?");
        $stmt->execute([$user_id, $media_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['type'] === 'like') {
                // Already liked → remove it
                $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND media_id = ?")->execute([$user_id, $media_id]);
                $pdo->prepare("UPDATE users SET points = GREATEST(points - 1, 0) WHERE id = ?")->execute([$user_id]);
                echo json_encode(array_merge(['success' => true, 'status' => 'removed', 'points_earned' => -1], getVoteCounts($pdo, $media_id, $user_id)));
            } else {
                // Was dislike → switch to like
                $pdo->prepare("UPDATE likes SET type = 'like' WHERE user_id = ? AND media_id = ?")->execute([$user_id, $media_id]);
                $pdo->prepare("UPDATE users SET points = points + 2 WHERE id = ?")->execute([$user_id]); // +1 for like, +1 for removing dislike
                echo json_encode(array_merge(['success' => true, 'status' => 'liked', 'points_earned' => 1], getVoteCounts($pdo, $media_id, $user_id)));
            }
        } else {
            // New like
            $pdo->prepare("INSERT INTO likes (user_id, media_id, type) VALUES (?, ?, 'like')")->execute([$user_id, $media_id]);
            $pdo->prepare("UPDATE users SET points = points + 1 WHERE id = ?")->execute([$user_id]);
            echo json_encode(array_merge(['success' => true, 'status' => 'liked', 'points_earned' => 1], getVoteCounts($pdo, $media_id, $user_id)));
        }
    }
    // ── DISLIKE action ──
    elseif ($action === 'dislike') {
        $stmt = $pdo->prepare("SELECT type FROM likes WHERE user_id = ? AND media_id = ?");
        $stmt->execute([$user_id, $media_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            if ($existing['type'] === 'dislike') {
                // Already disliked → remove it
                $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND media_id = ?")->execute([$user_id, $media_id]);
                echo json_encode(array_merge(['success' => true, 'status' => 'removed', 'points_earned' => 0], getVoteCounts($pdo, $media_id, $user_id)));
            } else {
                // Was like → switch to dislike
                $pdo->prepare("UPDATE likes SET type = 'dislike' WHERE user_id = ? AND media_id = ?")->execute([$user_id, $media_id]);
                $pdo->prepare("UPDATE users SET points = GREATEST(points - 1, 0) WHERE id = ?")->execute([$user_id]); // remove the like point
                echo json_encode(array_merge(['success' => true, 'status' => 'disliked', 'points_earned' => -1], getVoteCounts($pdo, $media_id, $user_id)));
            }
        } else {
            // New dislike
            $pdo->prepare("INSERT INTO likes (user_id, media_id, type) VALUES (?, ?, 'dislike')")->execute([$user_id, $media_id]);
            echo json_encode(array_merge(['success' => true, 'status' => 'disliked', 'points_earned' => 0], getVoteCounts($pdo, $media_id, $user_id)));
        }
    }
    // ── COMMENT action ──
    elseif ($action === 'comment') {
        $content = trim($data['content'] ?? '');
        if (empty($content)) {
            echo json_encode(['success' => false, 'error' => 'Comment empty']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO comments (user_id, media_id, content) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $media_id, htmlspecialchars($content)]);
        $pdo->prepare("UPDATE users SET points = points + 2 WHERE id = ?")->execute([$user_id]);

        $comment_id = $pdo->lastInsertId();

        echo json_encode([
            'success' => true,
            'points_earned' => 2,
            'comment' => [
                'id' => $comment_id,
                'author' => $_SESSION['user_name'],
                'content' => htmlspecialchars($content),
                'date' => date('Y-m-d H:i:s')
            ]
        ]);
    }
    // ── FETCH STATS action ──
    elseif ($action === 'fetch_stats') {
        echo json_encode(array_merge(
            ['success' => true],
            getVoteCounts($pdo, $media_id, $user_id),
            ['comments' => getComments($pdo, $media_id)]
        ));
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

// ── Helper functions ──
function getVoteCounts($pdo, $media_id, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE media_id = ? AND type = 'like'");
    $stmt->execute([$media_id]);
    $likes = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM likes WHERE media_id = ? AND type = 'dislike'");
    $stmt->execute([$media_id]);
    $dislikes = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT type FROM likes WHERE user_id = ? AND media_id = ?");
    $stmt->execute([$user_id, $media_id]);
    $row = $stmt->fetch();
    $user_vote = $row ? $row['type'] : null;

    return [
        'likes' => (int)$likes,
        'dislikes' => (int)$dislikes,
        'user_vote' => $user_vote
    ];
}

function getComments($pdo, $media_id) {
    $stmt = $pdo->prepare("SELECT c.content, c.created_at as date, u.name as author FROM comments c JOIN users u ON c.user_id = u.id WHERE c.media_id = ? ORDER BY c.created_at DESC");
    $stmt->execute([$media_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
