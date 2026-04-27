<?php

namespace App;

use PDO;
use Exception;

class RecommendationEngine
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Returns AI recommendations based on user's watch history.
     */
    public function getSaffraAIRecommendations($user_id)
    {
        // 1. Get user's most watched genres
        $stmt = $this->pdo->prepare("
            SELECT m.genre, COUNT(*) as count 
            FROM watch_history wh
            JOIN media m ON wh.media_id = m.id
            WHERE wh.user_id = ?
            GROUP BY m.genre
            ORDER BY count DESC
            LIMIT 2
        ");
        $stmt->execute([$user_id]);
        $favorite_genres = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($favorite_genres)) {
            // Fallback: Just return 3 newest movies if no history
            $stmt = $this->pdo->query("SELECT * FROM media ORDER BY created_at DESC LIMIT 3");
            return ['reason' => "Découvrez les dernières nouveautés !", 'items' => $stmt->fetchAll()];
        }

        $top_genre = $favorite_genres[0]['genre'];
        $reason = "Basé sur votre intérêt pour le genre <b>" . htmlspecialchars($top_genre) . "</b>.";

        // 2. Find movies in these genres NOT in watch_history
        $stmt = $this->pdo->prepare("
            SELECT * FROM media 
            WHERE genre = ? 
            AND id NOT IN (SELECT media_id FROM watch_history WHERE user_id = ?)
            ORDER BY RAND()
            LIMIT 3
        ");
        $stmt->execute([$top_genre, $user_id]);
        $items = $stmt->fetchAll();

        // If not enough in top genre, get general latest
        if (count($items) < 1) {
            $stmt = $this->pdo->query("SELECT * FROM media ORDER BY RAND() LIMIT 3");
            return ['reason' => "Voici quelques suggestions pour vous.", 'items' => $stmt->fetchAll()];
        }

        return ['reason' => $reason, 'items' => $items];
    }

    /**
     * Returns media recommendations based on user's current mood.
     * Mood → genre mapping + match scores + theme color.
     */
    public function getMoodRecommendations($user_id, $mood)
    {
        $mood_map = [
            'sad' => [
                'genres' => ['Drama', 'Romance', 'Biography', 'Family', 'Historical'],
                'reason' => "Pour vous réconforter 💙 — des films et séries inspirants et émouvants.",
                'color'  => '#3498db',
            ],
            'happy' => [
                'genres' => ['Comedy', 'Fantasy', 'Musical', 'Animation', 'Romance'],
                'reason' => "Bonne humeur garantie 😄 — du fun, de la magie et de belles histoires.",
                'color'  => '#2ecc71',
            ],
            'stressed' => [
                'genres' => ['Comedy', 'Family', 'Animation', 'Fantasy', 'Romance'],
                'reason' => "Détendez-vous 🌿 — un moment léger et apaisant (sans horreur ni suspense).",
                'color'  => '#9b59b6',
            ],
            'excited' => [
                'genres' => ['Action', 'Thriller', 'Superhero', 'Sci-Fi', 'War', 'Survival', 'Cyberpunk'],
                'reason' => "Plein d'adrénaline 🔥 — des œuvres intenses et épiques.",
                'color'  => '#e8193c',
            ],
            'curious' => [
                'genres' => ['Mystery', 'Sci-Fi', 'Psychological', 'Crime', 'Historical', 'Space Opera'],
                'reason' => "Éveillez votre curiosité 🤔 — des enquêtes et des univers complexes.",
                'color'  => '#f5c842',
            ],
        ];

        if (!isset($mood_map[$mood])) {
             $mood = 'happy';
        }

        $config = $mood_map[$mood];

        $fetchMedia = function($type, $limit) use ($user_id, $config) {
            $genres = $config['genres'];
            $in_genres = implode(',', array_fill(0, count($genres), '?'));
            $params = $genres;
            
            try {
                $params[] = $user_id;
                $sql = "
                    SELECT * FROM media
                    WHERE type = '$type'
                    AND genre IN ($in_genres)
                    AND id NOT IN (SELECT media_id FROM watch_history WHERE user_id = ?)
                    ORDER BY (COALESCE(rating, 5) * (0.8 + RAND() * 0.4)) DESC
                    LIMIT $limit
                ";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                return $stmt->fetchAll();
            } catch (\Exception $e) {
                $params_no_user = $genres;
                $sql = "
                    SELECT * FROM media
                    WHERE type = '$type'
                    AND genre IN ($in_genres)
                    ORDER BY (COALESCE(rating, 5) * (0.8 + RAND() * 0.4)) DESC
                    LIMIT $limit
                ";
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params_no_user);
                return $stmt->fetchAll();
            }
        };

        $movies = $fetchMedia('movie', 3);
        $series = $fetchMedia('series', 3);

        if (count($movies) < 3) {
            $needed = 3 - count($movies);
            $exclude_ids = array_column($movies, 'id');
            $exclude_str = empty($exclude_ids) ? '0' : implode(',', array_map('intval', $exclude_ids));
            $stmt = $this->pdo->query("SELECT * FROM media WHERE type='movie' AND id NOT IN ($exclude_str) ORDER BY (COALESCE(rating, 5) * RAND()) DESC LIMIT $needed");
            $movies = array_merge($movies, $stmt->fetchAll());
        }
        
        if (count($series) < 3) {
            $needed = 3 - count($series);
            $exclude_ids = array_column($series, 'id');
            $exclude_str = empty($exclude_ids) ? '0' : implode(',', array_map('intval', $exclude_ids));
            $stmt = $this->pdo->query("SELECT * FROM media WHERE type='series' AND id NOT IN ($exclude_str) ORDER BY (COALESCE(rating, 5) * RAND()) DESC LIMIT $needed");
            $series = array_merge($series, $stmt->fetchAll());
        }

        $found = [];

        foreach ($movies as $m) {
            $m['ai_match_score'] = rand(88, 98);
            $found[] = $m;
        }
        foreach ($series as $s) {
            $s['ai_match_score'] = rand(88, 98);
            $found[] = $s;
        }

        return [
            'items'  => $found,
            'reason' => $config['reason'],
            'color'  => $config['color'],
        ];
    }
}
