<?php
require_once 'config/db.php';
try {
    echo "--- Table structure for 'users' ---\n";
    $stmt = $pdo->query("DESCRIBE users");
    while($row = $stmt->fetch()) {
        print_r($row);
    }
    
    echo "\n--- Admin user check ---\n";
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute(['admin@saffraflix.com']);
    $user = $stmt->fetch();
    if ($user) {
        echo "User found!\n";
        echo "Keys in user array: " . implode(", ", array_keys($user)) . "\n";
        echo "Role: " . $user['role'] . "\n";
    } else {
        echo "User NOT found.\n";
    }
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
