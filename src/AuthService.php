<?php

namespace App;

use PDO;

class AuthService
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function login($email, $password)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['status']) && $user['status'] === 'inactive') {
                return false;
            }
            return $user;
        }

        return false;
    }

    public function updateLastLogin($userId)
    {
        $stmt = $this->pdo->prepare("SELECT last_login FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $lastLogin = $stmt->fetchColumn() ? strtotime($stmt->fetchColumn()) : 0;

        if ((time() - $lastLogin) >= 86400) {
            $this->pdo->prepare("UPDATE users SET points = points + 5, last_login = NOW() WHERE id = ?")->execute([$userId]);
            return true; // Reward given
        } else {
            $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$userId]);
            return false;
        }
    }
}
