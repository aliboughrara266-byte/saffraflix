<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $type = $_POST['type'] ?? 'movie';
    $genre = $_POST['genre'] ?? '';
    $release_year = $_POST['release_year'] ?? 2024;
    $rating = $_POST['rating'] ?? 8.5;
    $poster_url = $_POST['poster_url'] ?? '';
    $description = $_POST['description'] ?? '';
    
    // Format genre as requested (capitalized properly, allow multiple)
    $genres = $_POST['genres'] ?? [];
    if (!is_array($genres)) $genres = [$genres];
    $genreParts = array_map(function($g) { return ucfirst(strtolower(trim($g))); }, $genres);
    $genre = implode(', ', array_filter($genreParts));
    
    $director     = trim($_POST['director'] ?? '');
    $actors       = trim($_POST['actors'] ?? '');
    $age_rating   = $_POST['age_rating'] ?? 'PG-13';
    
    $stmt = $pdo->prepare("INSERT INTO media (title, type, genre, release_year, rating, poster_url, description, director, actors, age_rating) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$title, $type, $genre, $release_year, $rating, $poster_url, $description, $director, $actors, $age_rating])) {
        $success = "Média ajouté avec succès.";
    } else {
        $error = "Erreur lors de l'ajout.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter Média - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23e8193c'><path d='M0 1a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1zm4 0v6h8V1zm8 8H4v6h8zM1 1h2v2H1zm2 3H1v2h2zm12-3h-2v2h2zm-2 3h2v2h-2zM1 15h2v-2H1zm2-3H1v-2h2zm12 3h-2v-2h2zm-2-3h2v-2h-2z'/></svg>">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <div class="form-container">
        <h2>Ajouter un Film ou Série</h2>
        <?php if(isset($success)) echo "<p class='success-msg'>$success</p>"; ?>
        <?php if(isset($error)) echo "<p class='error-msg'>$error</p>"; ?>
        
        <form method="POST">
            <input type="text" name="title" placeholder="Titre" required>
            <select name="type">
                <option value="movie">Film</option>
                <option value="series">Série</option>
            </select>
            <?php $allGenres = ['Drama','Comedy','Action','Horror','Sci-Fi','Fantasy','Thriller','Crime','Romance','Psychological','Mystery','War','Western','Musical','Animation','Family','Biography','Sport','Superhero','Zombie','Historical','Survival','Post-apocalyptic','Space Opera','Cyberpunk','Gaming / Esports','Adventure','Dark Comedy','Spy','Music','Reality','Dark Fantasy','Documentary','Supernatural','Political','Dark']; ?>
            <p style="color:#ccc; font-size: 0.9em; margin-bottom: 5px;">Sélectionnez les genres :</p>
            <div style="margin-bottom: 15px; max-height: 180px; overflow-y: auto; background: rgba(0,0,0,0.2); border: 1px solid rgba(255,255,255,0.1); border-radius: 6px; padding: 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                <?php foreach($allGenres as $g): ?>
                <label style="color:#ddd; font-size: 0.9em; display: flex; align-items: center; gap: 8px; cursor: pointer; margin:0;">
                    <input type="checkbox" name="genres[]" value="<?= $g ?>" style="width: auto; margin: 0; min-width: 16px;">
                    <?= $g ?>
                </label>
                <?php endforeach; ?>
            </div>
            <input type="number" name="release_year" placeholder="Année de sortie" value="2024" required>
            <input type="number" name="rating" placeholder="Évaluation (ex: 8.5)" value="8.5" step="0.1" min="0" max="10" required>
            <input type="url" name="poster_url" id="poster_url_input" placeholder="URL de l'affiche (ex: https://image.tmdb.org/t/p/w500/...)" oninput="previewPoster(this.value)">
            <div id="poster-preview" style="margin-top:10px; display:none;">
                <p style="color:#aaa; font-size:0.85em; margin-bottom:5px;">Aperçu de l'affiche :</p>
                <img id="poster-preview-img" src="" alt="Aperçu" style="max-height:250px; border-radius:8px; border:2px solid rgba(255,255,255,0.2); display:block;">
            </div>
            <textarea name="description" placeholder="Description" rows="4"></textarea>

            <hr style="border-color:rgba(255,255,255,0.1); margin:10px 0;">
            <p style="color:#ccc; font-size:0.85em; margin-bottom:8px;">ℹ️ Informations supplémentaires (optionnel)</p>

            <input type="text" name="director" placeholder="🎬 Réalisateur (ex: Christopher Nolan)">
            <input type="text" name="actors" placeholder="🎭 Acteurs principaux (séparés par des virgules)">

            <label style="color:#ccc; font-size:0.9em;">Classification d'âge :</label>
            <select name="age_rating">
                <option value="G">G — Tout public</option>
                <option value="PG">PG — Accord parental suggéré</option>
                <option value="PG-13" selected>PG-13 — Moins de 13 ans sous accord parental</option>
                <option value="R">R — Moins de 17 ans avec adulte</option>
                <option value="NC-17">NC-17 — Adultes seulement</option>
                <option value="TV-Y">TV-Y — Tous les enfants</option>
                <option value="TV-G">TV-G — Grand public</option>
                <option value="TV-PG">TV-PG — Accord parental suggéré</option>
                <option value="TV-14">TV-14 — Déconseillé aux moins de 14 ans</option>
                <option value="TV-MA">TV-MA — Adultes seulement</option>
            </select>

            <button type="submit">Ajouter</button>
        </form>
        <script>
        function previewPoster(url) {
            const preview = document.getElementById('poster-preview');
            const img = document.getElementById('poster-preview-img');
            if (url.trim()) {
                img.src = url.trim();
                preview.style.display = 'block';
                img.onerror = () => { preview.style.display = 'none'; };
                img.onload = () => { preview.style.display = 'block'; };
            } else {
                preview.style.display = 'none';
            }
        }

        // AI genres function removed
        </script>
        <br>
        <a href="dashboard.php">← Retour au Dashboard</a>
    </div>
</body>
</html>
