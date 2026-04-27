<?php
require_once __DIR__ . '/config/db.php';

$csvFiles = [
    __DIR__ . '/media_data_update_13.csv',
    __DIR__ . '/media_data_update_14.csv',
    __DIR__ . '/media_data_update_15.csv',
    __DIR__ . '/media_data_update_16.csv'
];

$totalCount = 0;

foreach ($csvFiles as $csvFile) {
    if (!file_exists($csvFile)) {
        echo "File not found: $csvFile\n";
        continue;
    }
    
    echo "Processing $csvFile...\n";
    $lines = file($csvFile);
    array_shift($lines); // remove header
    $fileCount = 0;
    
    foreach ($lines as $line) {
        $parts = str_getcsv($line);
        if (count($parts) >= 4) {
            $title = trim($parts[0]);
            $director = trim($parts[1]);
            $actors = trim($parts[2]);
            $classification = trim($parts[3]);
            
            // Clean up classifications with multiple options
            if (strpos($classification, ' / ') !== false) {
                $c_parts = explode(' / ', $classification);
                $classification = trim($c_parts[0]);
            }
            if ($classification === 'TV-Y7-FV') {
                $classification = 'TV-Y7'; // Close enough
            }

            // Allowed enums: 'G','PG','PG-13','R','NC-17','TV-Y','TV-G','TV-PG','TV-14','TV-MA'
            $enum_vals = ['G','PG','PG-13','R','NC-17','TV-Y','TV-G','TV-PG','TV-14','TV-MA'];
            if (!in_array($classification, $enum_vals)) {
                $classification = 'PG-13'; // fallback
            }

            $stmt = $pdo->prepare("UPDATE media SET director = ?, actors = ?, age_rating = ? WHERE title = ?");
            $stmt->execute([$director, $actors, $classification, $title]);
            if ($stmt->rowCount() > 0) {
                $fileCount++;
                echo "Updated: $title\n";
            }
        }
    }
    echo "Done with $csvFile. Updated $fileCount records.\n\n";
    $totalCount += $fileCount;
}

echo "All batches done. Total updated: $totalCount records.\n";
