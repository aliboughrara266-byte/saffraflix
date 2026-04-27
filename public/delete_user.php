<?php
session_start();
require_once '../config/db.php';

// Check if current user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $target_user_id = intval($_GET['id']);

    // Prevent admin from deleting himself
    if ($target_user_id === $_SESSION['user_id']) {
        die("You cannot modify your own status.");
    }

    $action = $_GET['action'] ?? 'toggle';

    if ($action === 'delete') {
        $deleteStmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $deleteStmt->execute([$target_user_id]);
    } elseif ($action === 'reward') {
        $amount = intval($_GET['amount'] ?? 0);
        if ($amount > 0) {
            $rewardStmt = $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?");
            $rewardStmt->execute([$amount, $target_user_id]);
        }
    } else {
        // Update status using prepared statements
        $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $user = $stmt->fetch();

        if ($user) {
            $new_status = (($user['status'] ?? 'active') === 'inactive') ? 'active' : 'inactive';
            $updateStmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $updateStmt->execute([$new_status, $target_user_id]);
        }
    }
}

// Redirect back to admin page
header("Location: admin.php");
exit;
