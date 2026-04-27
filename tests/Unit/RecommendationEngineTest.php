<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\RecommendationEngine;
use PDO;
use PDOStatement;

class RecommendationEngineTest extends TestCase
{
    private $pdo;
    private $engine;

    protected function setUp(): void
    {
        $this->pdo = $this->createMock(PDO::class);
        $this->engine = new RecommendationEngine($this->pdo);
    }

    public function testGetSaffraAIRecommendationsWithNoHistory()
    {
        $stmt1 = $this->createMock(PDOStatement::class);
        $stmt1->method('fetchAll')->willReturn([]); // Empty history
        
        $stmt2 = $this->createMock(PDOStatement::class);
        $stmt2->method('fetchAll')->willReturn([
            ['id' => 1, 'title' => 'New Movie']
        ]);

        $this->pdo->method('prepare')->willReturn($stmt1);
        $this->pdo->method('query')->willReturn($stmt2);
        
        $result = $this->engine->getSaffraAIRecommendations(1);

        $this->assertEquals("Découvrez les dernières nouveautés !", $result['reason']);
        $this->assertCount(1, $result['items']);
    }

    public function testGetMoodRecommendations()
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->method('fetchAll')->willReturn([
            ['id' => 2, 'title' => 'Happy Movie', 'genre' => 'Comedy']
        ]);
        $this->pdo->method('prepare')->willReturn($stmt);
        $this->pdo->method('query')->willReturn($stmt);

        $result = $this->engine->getMoodRecommendations(1, 'happy');

        $this->assertStringContainsString("Bonne humeur garantie", $result['reason']);
        $this->assertGreaterThanOrEqual(1, count($result['items']));
        $this->assertEquals('#2ecc71', $result['color']);
    }
}
