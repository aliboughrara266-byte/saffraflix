<?php
/**
 * BfsRecommendationEngine.php
 * 
 * Builds a genre-based media graph and uses BFS traversal to find
 * the most closely-related films and series to a given starting media item.
 * 
 * Ported & adapted from TP_ai1/bfs.php into the SaffraFlix architecture.
 */

namespace App;

use PDO;

class BfsRecommendationEngine
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    // ──────────────────────────────────────────────
    // 1. Load all media from the DB
    // ──────────────────────────────────────────────
    private function fetchAllMedia(): array
    {
        $stmt = $this->pdo->query(
            "SELECT id, title, type, genre, release_year, rating, poster_url, description, director, actors, age_rating
             FROM media
             ORDER BY id ASC"
        );
        $byId = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $byId[(string)$row['id']] = $row;
        }
        return $byId;
    }

    // ──────────────────────────────────────────────
    // 2. Build an adjacency graph: shared genre = edge
    //    graph[A][B] = ['Same genre: Action', 'Same genre: Sci-Fi', ...]
    // ──────────────────────────────────────────────
    private function buildGenreGraph(array $mediaById): array
    {
        $graph = [];
        $byGenre = []; // genre → [id, id, ...]

        foreach ($mediaById as $id => $m) {
            $genres = array_filter(array_map('trim', explode(',', (string)$m['genre'])));
            foreach ($genres as $genre) {
                $byGenre[$genre][] = $id;
            }
        }

        foreach ($byGenre as $genre => $ids) {
            $unique = array_values(array_unique($ids));
            $count  = count($unique);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $unique[$i];
                    $b = $unique[$j];
                    $reason = 'Genre: ' . $genre;
                    $graph[$a][$b][] = $reason;
                    $graph[$b][$a][] = $reason;
                }
            }
        }

        // Deduplicate reasons per edge
        foreach ($graph as $from => $neighbors) {
            foreach ($neighbors as $to => $reasons) {
                $graph[$from][$to] = array_values(array_unique($reasons));
            }
        }

        return $graph;
    }

    // ──────────────────────────────────────────────
    // 3. BFS traversal from $startId
    //    Returns up to $limit closest neighbours
    // ──────────────────────────────────────────────
    private function bfsTraverse(string $startId, array $mediaById, array $graph, int $limit): array
    {
        if (!isset($mediaById[$startId])) return [];

        // Queue items: [$nodeId, $distance, $pathFromStart]
        $queue   = [[$startId, 0, []]];
        $visited = [$startId => true];
        $results = [];

        while ($queue !== [] && count($results) < $limit) {
            [$currentId, $distance, $path] = array_shift($queue);
            $neighbors = array_keys($graph[$currentId] ?? []);
            sort($neighbors); // deterministic order

            foreach ($neighbors as $neighborId) {
                if (isset($visited[$neighborId]) || !isset($mediaById[$neighborId])) continue;

                $visited[$neighborId] = true;
                $newPath = array_merge($path, [$currentId]);
                $queue[] = [$neighborId, $distance + 1, $newPath];

                $m = $mediaById[$neighborId];
                $m['bfs_distance']    = $distance + 1;
                $m['bfs_linked_from'] = $mediaById[$currentId]['title'];
                $m['bfs_path']        = array_map(fn($pid) => $mediaById[$pid]['title'] ?? $pid, $newPath);
                $m['bfs_reasons']     = array_slice($graph[$currentId][$neighborId] ?? [], 0, 3);

                $results[] = $m;
                if (count($results) >= $limit) break;
            }
        }

        return $results;
    }

    // ──────────────────────────────────────────────
    // 4. Public API — called from ajax_bfs.php
    // ──────────────────────────────────────────────
    public function recommend(int $mediaId, int $limit = 6): array
    {
        $mediaById   = $this->fetchAllMedia();
        $startId     = (string)$mediaId;

        if (!isset($mediaById[$startId])) {
            return ['success' => false, 'error' => 'Média introuvable.'];
        }

        $graph        = $this->buildGenreGraph($mediaById);
        $results      = $this->bfsTraverse($startId, $mediaById, $graph, $limit);
        $startMedia   = $mediaById[$startId];

        // Count how many unique genres the start item has edges to
        $neighborCount = count($graph[$startId] ?? []);

        return [
            'success'      => true,
            'start'        => $startMedia,
            'results'      => $results,
            'graph_edges'  => $neighborCount,
            'algorithm'    => 'BFS',
        ];
    }
}
