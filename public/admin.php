<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY points DESC, created_at DESC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>User Management</h2>
            <div>
                <a href="admin/dashboard.php" class="btn">Manage Content</a>
                <a href="index.php" class="admin-link-margin">View Site</a>
                <a href="logout.php" class="admin-link-margin">Logout</a>
            </div>
        </div>
        
        <h3>All Users</h3>
        <input type="text" id="searchInput" class="search-bar" placeholder="Search by name or email...">
        
        <table id="usersTable">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Points</th>
                    <th>Registration Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr>
                    <td><?= htmlspecialchars($user['name']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= htmlspecialchars(ucfirst($user['role'])) ?></td>
                    <td><?= htmlspecialchars(ucfirst($user['status'] ?? 'Active')) ?></td>
                    <td style="color:#f5c842; font-weight:bold;"><?= $user['points'] ?? 0 ?></td>
                    <td><?= htmlspecialchars($user['created_at']) ?></td>
                    <td>
                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                            <?php if (($user['status'] ?? 'active') === 'active'): ?>
                                <a href="#" onclick="confirmAction(<?= $user['id'] ?>, 'deactivate')" class="btn" style="background: #f39c12; padding: 5px 10px; font-size: 0.9em; margin-right: 5px;">Deactivate</a>
                            <?php else: ?>
                                <a href="#" onclick="confirmAction(<?= $user['id'] ?>, 'activate')" class="btn" style="background: #2ecc71; padding: 5px 10px; font-size: 0.9em; margin-right: 5px;">Activate</a>
                            <?php endif; ?>
                            <a href="#" onclick="promptReward(<?= $user['id'] ?>)" class="btn" style="background: #3498db; padding: 5px 10px; font-size: 0.9em; margin-right: 5px;">Reward</a>
                            <a href="#" onclick="confirmAction(<?= $user['id'] ?>, 'delete')" class="btn" style="background: #e74c3c; padding: 5px 10px; font-size: 0.9em;">Delete</a>
                        <?php else: ?>
                            <span style="color: gray; font-size: 0.9em;">Current User</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <script>
    function confirmAction(userId, action) {
        let msg = "Are you sure you want to deactivate this user?";
        if (action === 'activate') {
            msg = "Are you sure you want to activate this user?";
        } else if (action === 'delete') {
            msg = "WARNING: Are you sure you want to completely delete this user? This action cannot be undone.";
        }

        if (confirm(msg)) {
            if (action === 'delete') {
                window.location.href = "delete_user.php?id=" + userId + "&action=delete";
            } else {
                window.location.href = "delete_user.php?id=" + userId + "&action=toggle";
            }
        }
    }

    function promptReward(userId) {
        let amount = prompt("Enter the number of points to reward this user (e.g., 50):");
        if (amount !== null && !isNaN(amount) && amount !== "") {
            window.location.href = "delete_user.php?id=" + userId + "&action=reward&amount=" + amount;
        }
    }

    document.getElementById('searchInput').addEventListener('keyup', function() {
        let filter = this.value.toLowerCase();
        let rows = document.querySelectorAll('#usersTable tbody tr');
        
        rows.forEach(row => {
            let name = row.cells[0].textContent.toLowerCase();
            let email = row.cells[1].textContent.toLowerCase();
            if (name.includes(filter) || email.includes(filter)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
    </script>
</body>
</html>
