<?php

namespace Tests\Performance;

use PHPUnit\Framework\TestCase;
use App\RecommendationEngine;
use PDO;
use PDOStatement;

class SystemPerformanceTest extends TestCase
{
    private $pdo;
    private $engine;

    protected function setUp(): void
    {
        $this->pdo = $this->createMock(PDO::class);
        $this->engine = new RecommendationEngine($this->pdo);
    }

    public function testRecommendationEnginePerformance()
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->method('fetchAll')->willReturn(array_fill(0, 5, ['id' => 1, 'title' => 'Movie']));
        $this->pdo->method('prepare')->willReturn($stmt);
        $this->pdo->method('query')->willReturn($stmt);

        $start = microtime(true);
        
        // Simulating multiple calls
        for ($i = 0; $i < 100; $i++) {
            $this->engine->getMoodRecommendations(1, 'happy');
        }
        
        $end = microtime(true);
        $duration = $end - $start;

        $this->assertLessThan(0.5, $duration, "Recommendation engine should process 100 requests in less than 500ms");
    }
}
