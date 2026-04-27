<?php

namespace Tests\Advanced;

use PHPUnit\Framework\TestCase;
use App\AuthService;
use PDO;
use PDOStatement;

class AdvancedAuthTest extends TestCase
{
    private $pdo;
    private $authService;

    protected function setUp(): void
    {
        $this->pdo = $this->createMock(PDO::class);
        $this->authService = new AuthService($this->pdo);
    }

    public function testDailyLoginReward()
    {
        $stmt = $this->createMock(PDOStatement::class);
        
        // Mock last_login as 2 days ago
        $twoDaysAgo = date('Y-m-d H:i:s', time() - (2 * 86400));
        $stmt->method('fetchColumn')->willReturn($twoDaysAgo);
        
        $this->pdo->method('prepare')->willReturn($stmt);

        // Expect two prepares: one for SELECT last_login, one for UPDATE points
        // Actually, my AuthService uses prepare twice.
        
        $rewardGiven = $this->authService->updateLastLogin(1);

        $this->assertTrue($rewardGiven, "Daily reward should be given after 2 days");
    }

    public function testNoDoubleRewardSameDay()
    {
        $stmt = $this->createMock(PDOStatement::class);
        
        // Mock last_login as 1 hour ago
        $oneHourAgo = date('Y-m-d H:i:s', time() - 3600);
        $stmt->method('fetchColumn')->willReturn($oneHourAgo);
        
        $this->pdo->method('prepare')->willReturn($stmt);

        $rewardGiven = $this->authService->updateLastLogin(1);

        $this->assertFalse($rewardGiven, "Daily reward should NOT be given twice on the same day");
    }
}
