<?php
// includes/recommendation_engine.php

/**
 * Returns AI recommendations based on user's watch history.
 */
function getSaffraAIRecommendations($pdo, $user_id) {
    // 1. Get user's most watched genres
    $stmt = $pdo->prepare("
        SELECT m.genre
        FROM watch_history wh
        JOIN media m ON wh.media_id = m.id
        WHERE wh.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $history_genres_raw = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $genre_counts = [];
    foreach ($history_genres_raw as $g_str) {
        if (!$g_str) continue;
        $parts = array_map('trim', explode(',', $g_str));
        foreach ($parts as $p) {
            if ($p === '') continue;
            if (!isset($genre_counts[$p])) $genre_counts[$p] = 0;
            $genre_counts[$p]++;
        }
    }
    arsort($genre_counts);
    $favorite_genres = array_keys($genre_counts);

    if (empty($favorite_genres)) {
        // Fallback: Just return 3 newest movies if no history
        $stmt = $pdo->query("SELECT * FROM media ORDER BY created_at DESC LIMIT 3");
        return ['reason' => "Découvrez les dernières nouveautés !", 'items' => $stmt->fetchAll()];
    }

    $top_genre = $favorite_genres[0];
    $reason = "Basé sur votre intérêt pour le genre <b>" . htmlspecialchars($top_genre) . "</b>.";

    // 2. Find movies in these genres NOT in watch_history
    $stmt = $pdo->prepare("
        SELECT * FROM media 
        WHERE genre LIKE ? 
        AND id NOT IN (SELECT media_id FROM watch_history WHERE user_id = ?)
        ORDER BY RAND()
        LIMIT 3
    ");
    $stmt->execute(["%{$top_genre}%", $user_id]);
    $items = $stmt->fetchAll();

    // If not enough in top genre, get general latest
    if (count($items) < 1) {
        $stmt = $pdo->query("SELECT * FROM media ORDER BY RAND() LIMIT 3");
        return ['reason' => "Voici quelques suggestions pour vous.", 'items' => $stmt->fetchAll()];
    }

    return ['reason' => $reason, 'items' => $items];
}

function getMoodRecommendations($pdo, $user_id, $mood) {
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
         // Fallback
         $mood = 'happy';
    }

    $config = $mood_map[$mood];

    // Helper to fetch media matching mood
    $fetchMedia = function($type, $limit) use ($pdo, $user_id, $config) {
        $genres = $config['genres'];
        $like_conditions = implode(' OR ', array_fill(0, count($genres), 'genre LIKE ?'));
        $params = [];
        foreach($genres as $g) {
            $params[] = "%{$g}%";
        }
        
        try {
            $params_user = $params;
            $params_user[] = $user_id;
            // Mix popular/high-rated with slight randomness to ensure variety
            $sql = "
                SELECT * FROM media
                WHERE type = '$type'
                AND ($like_conditions)
                AND id NOT IN (SELECT media_id FROM watch_history WHERE user_id = ?)
                ORDER BY (COALESCE(rating, 5) * (0.8 + RAND() * 0.4)) DESC
                LIMIT $limit
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params_user);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            // Fallback without watch_history
            $sql = "
                SELECT * FROM media
                WHERE type = '$type'
                AND ($like_conditions)
                ORDER BY (COALESCE(rating, 5) * (0.8 + RAND() * 0.4)) DESC
                LIMIT $limit
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }
    };

    // Rule: Exactly 3 films and 3 series
    $movies = $fetchMedia('movie', 3);
    $series = $fetchMedia('series', 3);

    // Fallback if not enough media found in those specific genres
    if (count($movies) < 3) {
        $needed = 3 - count($movies);
        $exclude_ids = array_column($movies, 'id');
        $exclude_str = empty($exclude_ids) ? '0' : implode(',', array_map('intval', $exclude_ids));
        $stmt = $pdo->query("SELECT * FROM media WHERE type='movie' AND id NOT IN ($exclude_str) ORDER BY (COALESCE(rating, 5) * RAND()) DESC LIMIT $needed");
        $movies = array_merge($movies, $stmt->fetchAll());
    }
    
    if (count($series) < 3) {
        $needed = 3 - count($series);
        $exclude_ids = array_column($series, 'id');
        $exclude_str = empty($exclude_ids) ? '0' : implode(',', array_map('intval', $exclude_ids));
        $stmt = $pdo->query("SELECT * FROM media WHERE type='series' AND id NOT IN ($exclude_str) ORDER BY (COALESCE(rating, 5) * RAND()) DESC LIMIT $needed");
        $series = array_merge($series, $stmt->fetchAll());
    }

    $found = [];

    // Combine and add AI Match Score representation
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
?>
