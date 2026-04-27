<?php

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\AuthService;
use PDO;
use PDOStatement;

class LoginFlowTest extends TestCase
{
    private $pdo;
    private $authService;

    protected function setUp(): void
    {
        $this->pdo = $this->createMock(PDO::class);
        $this->authService = new AuthService($this->pdo);
    }

    public function testSuccessfulLogin()
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->method('fetch')->willReturn([
            'id' => 1,
            'name' => 'Admin User',
            'email' => 'admin@saffraflix.test',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'role' => 'admin',
            'status' => 'active'
        ]);

        $this->pdo->method('prepare')->willReturn($stmt);

        $user = $this->authService->login('admin@saffraflix.test', 'password123');

        $this->assertNotFalse($user);
        $this->assertEquals('Admin User', $user['name']);
        $this->assertEquals('admin', $user['role']);
    }

    public function testFailedLoginWrongPassword()
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->method('fetch')->willReturn([
            'id' => 1,
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'status' => 'active'
        ]);

        $this->pdo->method('prepare')->willReturn($stmt);

        $user = $this->authService->login('admin@saffraflix.test', 'wrongpassword');

        $this->assertFalse($user);
    }
}
