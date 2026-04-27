<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = $_POST['title'] ?? '';
    $type         = $_POST['type'] ?? 'movie';
    $genres = $_POST['genres'] ?? [];
    if (!is_array($genres)) $genres = [$genres];
    $genreParts = array_map(function($g) { return ucfirst(strtolower(trim($g))); }, $genres);
    $genre = implode(', ', array_filter($genreParts));
    $release_year = $_POST['release_year'] ?? 2024;
    $rating       = $_POST['rating'] ?? 8.5;
    $poster_url   = trim($_POST['poster_url'] ?? '');
    $description  = $_POST['description'] ?? '';
    $director     = trim($_POST['director'] ?? '');
    $actors       = trim($_POST['actors'] ?? '');
    $age_rating   = $_POST['age_rating'] ?? 'PG-13';

    // If a file was uploaded, convert it to a base64 data URL
    if (!empty($_FILES['poster_file']['tmp_name'])) {
        $file     = $_FILES['poster_file'];
        $allowed  = ['image/jpeg','image/png','image/webp','image/gif'];
        if (in_array($file['type'], $allowed) && $file['size'] <= 5 * 1024 * 1024) {
            $data       = file_get_contents($file['tmp_name']);
            $poster_url = 'data:' . $file['type'] . ';base64,' . base64_encode($data);
        } else {
            $error = "Fichier invalide. Utilisez JPEG/PNG/WebP, max 5 Mo.";
        }
    }

    if (!isset($error)) {
        $stmt = $pdo->prepare("UPDATE media SET title=?, type=?, genre=?, release_year=?, rating=?, poster_url=?, description=?, director=?, actors=?, age_rating=? WHERE id=?");
        if ($stmt->execute([$title, $type, $genre, $release_year, $rating, $poster_url, $description, $director, $actors, $age_rating, $id])) {
            $success = "Média mis à jour avec succès.";
            // Reload updated media from DB
            $stmt2 = $pdo->prepare("SELECT * FROM media WHERE id = ?");
            $stmt2->execute([$id]);
            $media = $stmt2->fetch();
        } else {
            $error = "Erreur lors de la mise à jour.";
        }
    }
}

$stmt = $pdo->prepare("SELECT * FROM media WHERE id = ?");
$stmt->execute([$id]);
$media = $stmt->fetch();

if (!$media) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Éditer Média - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23e8193c'><path d='M0 1a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1zm4 0v6h8V1zm8 8H4v6h8zM1 1h2v2H1zm2 3H1v2h2zm12-3h-2v2h2zm-2 3h2v2h-2zM1 15h2v-2H1zm2-3H1v-2h2zm12 3h-2v-2h2zm-2-3h2v-2h-2z'/></svg>">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <div class="form-container">
        <h2>Éditer : <?= htmlspecialchars($media['title']) ?></h2>
        <?php if(isset($success)) echo "<p class='success-msg'>$success</p>"; ?>
        <?php if(isset($error)) echo "<p class='error-msg'>$error</p>"; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <input type="text" name="title" placeholder="Titre" value="<?= htmlspecialchars($media['title']) ?>" required>
            <select name="type">
                <option value="movie" <?= $media['type'] === 'movie' ? 'selected' : '' ?>>Film</option>
                <option value="series" <?= $media['type'] === 'series' ? 'selected' : '' ?>>Série</option>
            </select>
            <?php 
            $allGenres = ['Drama','Comedy','Action','Horror','Sci-Fi','Fantasy','Thriller','Crime','Romance','Psychological','Mystery','War','Western','Musical','Animation','Family','Biography','Sport','Superhero','Zombie','Historical','Survival','Post-apocalyptic','Space Opera','Cyberpunk','Gaming / Esports','Adventure','Dark Comedy','Spy','Music','Reality','Dark Fantasy','Documentary','Supernatural','Political','Dark']; 
            $selectedGenres = array_map('trim', explode(',', $media['genre']));
            ?>
            <p style="color:#ccc; font-size: 0.9em; margin-bottom: 5px;">Sélectionnez les genres :</p>
            <div style="margin-bottom: 15px; max-height: 180px; overflow-y: auto; background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; padding: 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                <?php foreach($allGenres as $g): 
                    $checked = in_array($g, $selectedGenres) ? 'checked' : '';
                ?>
                <label style="color:#ddd; font-size: 0.9em; display: flex; align-items: center; gap: 8px; cursor: pointer; margin:0;">
                    <input type="checkbox" name="genres[]" value="<?= $g ?>" <?= $checked ?> style="width: auto; margin: 0; min-width: 16px;">
                    <?= $g ?>
                </label>
                <?php endforeach; ?>
            </div>
            <input type="number" name="release_year" placeholder="Année de sortie" value="<?= htmlspecialchars($media['release_year']) ?>" required>
            <input type="number" name="rating" placeholder="Évaluation (ex: 8.5)" value="<?= htmlspecialchars((string)($media['rating'] ?? 8.5)) ?>" step="0.1" min="0" max="10" required>
            <!-- Poster: URL OR File Upload -->
            <div style="border:1px solid rgba(255,255,255,0.12); border-radius:8px; padding:14px; margin:8px 0;">
                <p style="color:#aaa; font-size:0.85em; margin:0 0 10px 0;">🖼️ Image de l'affiche (choisir une option) :</p>

                <!-- Option 1: URL -->
                <label style="color:#ccc; font-size:0.85em;">Option 1 — URL de l'image :</label>
                <input type="url" name="poster_url" id="poster_url_input"
                       placeholder="https://image.tmdb.org/t/p/w500/..."
                       value="<?= !empty($media['poster_url']) && !str_starts_with($media['poster_url'], 'data:') ? htmlspecialchars($media['poster_url']) : '' ?>"
                       oninput="previewPoster(this.value)" style="margin-bottom:10px;">

                <!-- Option 2: File Upload -->
                <label style="color:#ccc; font-size:0.85em;">Option 2 — Télécharger depuis votre ordinateur (JPEG/PNG/WebP, max 5 Mo) :</label>
                <input type="file" name="poster_file" accept="image/jpeg,image/png,image/webp,image/gif"
                       onchange="previewFile(this)"
                       style="background:rgba(255,255,255,0.06); border:1px dashed rgba(255,255,255,0.2); padding:10px; border-radius:6px; cursor:pointer; width:100%; box-sizing:border-box;">

                <!-- Preview -->
                <div id="poster-preview" style="margin-top:12px; <?= empty($media['poster_url']) ? 'display:none' : '' ?>">
                    <p style="color:#aaa; font-size:0.82em; margin-bottom:6px;">Aperçu actuel :</p>
                    <img id="poster-preview-img"
                         src="<?= !empty($media['poster_url']) ? htmlspecialchars($media['poster_url']) : '' ?>"
                         alt="Aperçu" style="max-height:220px; border-radius:8px; border:2px solid rgba(255,255,255,0.15); display:block;">
                </div>
            </div>
            <textarea name="description" placeholder="Description" rows="4"><?= htmlspecialchars($media['description']) ?></textarea>

            <hr style="border-color:rgba(255,255,255,0.1); margin:10px 0;">
            <p style="color:#ccc; font-size:0.85em; margin-bottom:8px;">ℹ️ Informations supplémentaires (optionnel)</p>

            <input type="text" name="director" placeholder="🎬 Réalisateur (ex: Christopher Nolan)" value="<?= htmlspecialchars($media['director'] ?? '') ?>">
            <input type="text" name="actors" placeholder="🎭 Acteurs principaux (séparés par des virgules)" value="<?= htmlspecialchars($media['actors'] ?? '') ?>">

            <label style="color:#ccc; font-size:0.9em;">Classification d'âge :</label>
            <?php $ageRatings = ['G','PG','PG-13','R','NC-17','TV-Y','TV-G','TV-PG','TV-14','TV-MA']; ?>
            <?php $ageLabels = ['G'=>'G — Tout public','PG'=>'PG — Accord parental suggéré','PG-13'=>'PG-13 — Moins de 13 ans','R'=>'R — Moins de 17 ans avec adulte','NC-17'=>'NC-17 — Adultes seulement','TV-Y'=>'TV-Y — Tous les enfants','TV-G'=>'TV-G — Grand public','TV-PG'=>'TV-PG — Accord parental suggéré','TV-14'=>'TV-14 — Déconseillé aux moins de 14 ans','TV-MA'=>'TV-MA — Adultes seulement']; ?>
            <select name="age_rating">
                <?php foreach($ageRatings as $ar): ?>
                <option value="<?= $ar ?>" <?= ($media['age_rating'] ?? 'PG-13') === $ar ? 'selected' : '' ?>><?= $ageLabels[$ar] ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit">Mettre à jour</button>
        </form>
        <script>
        function previewPoster(url) {
            const preview = document.getElementById('poster-preview');
            const img = document.getElementById('poster-preview-img');
            if (url.trim()) {
                img.src = url.trim();
                preview.style.display = 'block';
                img.onerror = () => { preview.style.display = 'none'; };
                img.onload  = () => { preview.style.display = 'block'; };
            } else {
                preview.style.display = 'none';
            }
        }
        // Preview a locally selected file before upload
        function previewFile(input) {
            const preview = document.getElementById('poster-preview');
            const img     = document.getElementById('poster-preview-img');
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    img.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
                // Clear the URL field so only the file is used
                document.getElementById('poster_url_input').value = '';
            }
        }

        // AI removed
        </script>
        <br>
        <a href="dashboard.php">← Retour au Dashboard</a>
    </div>
</body>
</html>
