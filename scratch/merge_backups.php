<?php
require_once 'config/db.php';

echo "Starting merge process...\n";

function getMediaByTitle($pdo, $title) {
    $stmt = $pdo->prepare("SELECT id FROM media WHERE title = ?");
    $stmt->execute([$title]);
    return $stmt->fetch();
}

function insertMedia($pdo, $data) {
    // Columns: title, type, genre, release_year, rating, director, actors, age_rating, poster_url, description, created_at
    $sql = "INSERT INTO media (title, type, genre, release_year, rating, director, actors, age_rating, poster_url, description, created_at) 
            VALUES (:title, :type, :genre, :release_year, :rating, :director, :actors, :age_rating, :poster_url, :description, :created_at)";
    
    $stmt = $pdo->prepare($sql);
    try {
        $stmt->execute($data);
        return true;
    } catch (Exception $e) {
        echo "Error inserting '{$data['title']}': " . $e->getMessage() . "\n";
        return false;
    }
}

// 1. Process TSV files in exports/
$exportDir = __DIR__ . '/../backups/exports';
$tsvFiles = glob("$exportDir/*.tsv");

foreach ($tsvFiles as $file) {
    echo "Processing TSV: " . basename($file) . "\n";
    $content = file_get_contents($file);
    // Detect encoding and convert to UTF-8 if needed
    if (strpos($content, "\xFF\xFE") === 0) {
        $content = mb_convert_encoding($content, 'UTF-8', 'UTF-16LE');
    }
    
    $lines = explode("\n", $content);
    $header = array_shift($lines);
    $columns = explode("\t", trim($header));
    
    // Check if it's a media table
    if (in_array('title', $columns)) {
        $count = 0;
        foreach ($lines as $line) {
            $row = explode("\t", trim($line));
            if (count($row) < count($columns)) continue;
            
            $item = array_combine($columns, $row);
            if (isset($item['title']) && !getMediaByTitle($pdo, $item['title'])) {
                // Prepare data for insertion (map columns)
                $data = [
                    'title' => $item['title'],
                    'type' => $item['type'] ?? 'movie',
                    'genre' => $item['genre'] ?? '',
                    'release_year' => $item['release_year'] ?? 0,
                    'rating' => $item['rating'] ?? 0,
                    'director' => $item['director'] ?? null,
                    'actors' => $item['actors'] ?? null,
                    'age_rating' => $item['age_rating'] ?? 'PG-13',
                    'poster_url' => $item['poster_url'] ?? null,
                    'description' => $item['description'] ?? null,
                    'created_at' => $item['created_at'] ?? date('Y-m-d H:i:s')
                ];
                if (insertMedia($pdo, $data)) $count++;
            }
        }
        echo "Inserted $count new media items from " . basename($file) . "\n";
    }
    
    // Check if it's a users table
    if (in_array('email', $columns)) {
        $count = 0;
        foreach ($lines as $line) {
            $row = explode("\t", trim($line));
            if (count($row) < count($columns)) continue;
            $item = array_combine($columns, $row);
            
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$item['email']]);
            if (!$stmt->fetch()) {
                $sql = "INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, ?)";
                $stmtIns = $pdo->prepare($sql);
                $stmtIns->execute([
                    $item['name'],
                    $item['email'],
                    $item['password'],
                    $item['role'] ?? 'user',
                    $item['created_at'] ?? date('Y-m-d H:i:s')
                ]);
                $count++;
            }
        }
        echo "Inserted $count new users from " . basename($file) . "\n";
    }
}

// 2. Process all SQL Backups in backups/
$backupDir = __DIR__ . '/../backups';
$sqlFiles = glob("$backupDir/*.sql");

foreach ($sqlFiles as $sqlFile) {
    echo "Processing SQL: " . basename($sqlFile) . "\n";
    $sqlContent = file_get_contents($sqlFile);
    
    // Detect UTF-16 (FF FE)
    if (strpos($sqlContent, "\xFF\xFE") === 0) {
        $sqlContent = mb_convert_encoding($sqlContent, 'UTF-8', 'UTF-16LE');
    }
    
    // Look for all INSERT INTO `media` VALUES (...);
    // Note: backticks might be optional or different
    if (preg_match_all('/INSERT INTO `?media`? VALUES\s*(.*?);/is', $sqlContent, $matches)) {
        echo "Found " . count($matches[1]) . " INSERT statements for media in " . basename($sqlFile) . "\n";
        $totalSqlInserted = 0;
        foreach ($matches[1] as $valuesBlock) {
            $records = preg_split('/\)\s*,\s*\(/', trim($valuesBlock, "() \n\r\t"));
            echo " - Statement has " . count($records) . " records.\n";
            
            foreach ($records as $record) {
                $fields = str_getcsv($record, ",", "'");
                if (count($fields) >= 11) {
                    $title = trim($fields[1], "' ");
                    if (!empty($title) && !getMediaByTitle($pdo, $title)) {
                        $data = [
                            'title' => $title,
                            'type' => trim($fields[2], "' "),
                            'genre' => trim($fields[3], "' "),
                            'release_year' => (int)trim($fields[4], "' "),
                            'rating' => (float)trim($fields[5], "' "),
                            'director' => trim($fields[6], "' "),
                            'actors' => trim($fields[7], "' "),
                            'age_rating' => trim($fields[8], "' "),
                            'poster_url' => trim($fields[9], "' "),
                            'description' => trim($fields[10], "' "),
                            'created_at' => isset($fields[11]) ? trim($fields[11], "' ") : date('Y-m-d H:i:s')
                        ];
                        if (insertMedia($pdo, $data)) $totalSqlInserted++;
                    }
                }
            }
        }
        echo "Inserted $totalSqlInserted new media items from " . basename($sqlFile) . "\n";
    }
}

echo "Merge complete.\n";
