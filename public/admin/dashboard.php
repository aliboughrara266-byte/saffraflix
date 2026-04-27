<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// ── Filters & Sorting ──
$filter_type  = $_GET['type']  ?? '';
$filter_genre = $_GET['genre'] ?? '';
$sort_by      = $_GET['sort']  ?? 'created_at';
$sort_dir     = $_GET['dir']   ?? 'DESC';
$search       = trim($_GET['q'] ?? '');

$allowed_sorts = ['title', 'release_year', 'rating', 'genre', 'type', 'created_at'];
$allowed_dirs  = ['ASC', 'DESC'];
if (!in_array($sort_by, $allowed_sorts)) $sort_by = 'created_at';
if (!in_array($sort_dir, $allowed_dirs)) $sort_dir = 'DESC';

// Build WHERE clause
$where  = [];
$params = [];
if ($filter_type)  { $where[] = "type = ?";  $params[] = $filter_type; }
if ($filter_genre) { $where[] = "genre LIKE ?"; $params[] = "%{$filter_genre}%"; }
if ($search)       { $where[] = "title LIKE ?"; $params[] = "%{$search}%"; }

$sql = "SELECT * FROM media";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY $sort_by $sort_dir";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$medias = $stmt->fetchAll();

// Get totals
$total     = $pdo->query("SELECT COUNT(*) FROM media")->fetchColumn();
$movies    = $pdo->query("SELECT COUNT(*) FROM media WHERE type='movie'")->fetchColumn();
$series    = $pdo->query("SELECT COUNT(*) FROM media WHERE type='series'")->fetchColumn();

// Get all original genres in DB, split them, and sort for dropdown
$genres_raw = $pdo->query("SELECT DISTINCT genre FROM media")->fetchAll(PDO::FETCH_COLUMN);
$all_genres = [];
foreach ($genres_raw as $g_str) {
    if (!$g_str) continue;
    $parts = explode(',', $g_str);
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p !== '' && !in_array($p, $all_genres)) {
            $all_genres[] = $p;
        }
    }
}
sort($all_genres);
$genres_db = $all_genres;

// Helper to build URL preserving current filters
function dashUrl($overrides) {
    $params = array_merge($_GET, $overrides);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return 'dashboard.php?' . http_build_query($params);
}
function sortIcon($col, $current, $dir) {
    if ($col !== $current) return '<i class="bi bi-arrow-down-up sort-icon"></i>';
    return $dir === 'ASC'
        ? '<i class="bi bi-sort-up sort-icon active"></i>'
        : '<i class="bi bi-sort-down sort-icon active"></i>';
}
function sortLink($col, $current, $dir, $label) {
    $newDir = ($col === $current && $dir === 'ASC') ? 'DESC' : 'ASC';
    $url = dashUrl(['sort' => $col, 'dir' => $newDir, 'page' => null]);
    return "<a href=\"$url\" class=\"sort-link\">{$label}" . sortIcon($col, $current, $dir) . "</a>";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - SaffraFlix</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/admin.css">
    <link rel="stylesheet" href="../css/dashboard.css">
</head>
<body>
    <div class="container">
        <!-- ── Header ── -->
        <div class="header">
            <div style="display:flex; align-items:center; gap:15px;">
                <img src="../img/SaffraFlix.jpeg" alt="SaffraFlix Logo" class="logo-dark" style="max-height: 40px;">
                <img src="../img/SaffraFlix_white.png" alt="SaffraFlix Logo" class="logo-light" style="max-height: 40px;">
                <h2 style="margin:0;">Panel Admin</h2>
            </div>
            <div>
                <a href="analytics.php" class="btn" style="background:linear-gradient(135deg,#a855f7,#7c3aed); margin-right:8px;"><i class="bi bi-bar-chart-line-fill"></i> Analytics</a>
                <a href="../admin.php" class="btn" style="background:#3498db; margin-right:8px;"><i class="bi bi-people"></i> Utilisateurs</a>
                <a href="add_media.php" class="btn"><i class="bi bi-plus-lg"></i> Ajouter</a>
                <a href="../index.php" class="admin-link-margin"><i class="bi bi-eye"></i> Voir le site</a>
                <a href="../logout.php" class="admin-link-margin"><i class="bi bi-box-arrow-right"></i> Déconnexion</a>
            </div>
        </div>
        <script>
            // Apply theme on admin dashboard
            document.addEventListener('DOMContentLoaded', () => {
                const savedTheme = localStorage.getItem('saffraflix_theme');
                if (savedTheme === 'light') {
                    document.body.classList.add('light-theme');
                }
            });
        </script>

        <!-- ── Stats pills ── -->
        <div class="stats-row">
            <div class="stat-pill <?= !$filter_type ? 'active' : '' ?>">
                Total : <strong><?= $total ?></strong>
            </div>
            <div class="stat-pill <?= $filter_type === 'movie' ? 'active' : '' ?>">
                🎬 Films : <strong><?= $movies ?></strong>
            </div>
            <div class="stat-pill <?= $filter_type === 'series' ? 'active' : '' ?>">
                📺 Séries : <strong><?= $series ?></strong>
            </div>
            <?php if($filter_genre): ?>
            <div class="stat-pill active">
                Genre : <strong><?= htmlspecialchars($filter_genre) ?></strong>
            </div>
            <?php endif; ?>
        </div>

        <!-- ── Filter bar ── -->
        <form method="GET" action="dashboard.php">
            <div class="filter-bar">
                <!-- Search -->
                <div class="filter-group">
                    <label for="q"><i class="bi bi-search"></i></label>
                    <input type="text" name="q" id="q" placeholder="Rechercher un titre..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <!-- Type filter -->
                <div class="filter-group">
                    <label for="type">Type :</label>
                    <select name="type" id="type">
                        <option value="">Tous</option>
                        <option value="movie"  <?= $filter_type === 'movie'  ? 'selected' : '' ?>>🎬 Films</option>
                        <option value="series" <?= $filter_type === 'series' ? 'selected' : '' ?>>📺 Séries</option>
                    </select>
                </div>
                <!-- Genre filter -->
                <div class="filter-group">
                    <label for="genre">Genre :</label>
                    <select name="genre" id="genre">
                        <option value="">Tous les genres</option>
                        <?php foreach($genres_db as $g): ?>
                        <option <?= $filter_genre === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- Sort -->
                <div class="filter-group">
                    <label for="sort">Trier par :</label>
                    <select name="sort" id="sort">
                        <option value="created_at"   <?= $sort_by === 'created_at'   ? 'selected' : '' ?>>Date d'ajout</option>
                        <option value="title"        <?= $sort_by === 'title'        ? 'selected' : '' ?>>Titre</option>
                        <option value="release_year" <?= $sort_by === 'release_year' ? 'selected' : '' ?>>Année</option>
                        <option value="rating"       <?= $sort_by === 'rating'       ? 'selected' : '' ?>>Évaluation</option>
                        <option value="genre"        <?= $sort_by === 'genre'        ? 'selected' : '' ?>>Genre</option>
                        <option value="type"         <?= $sort_by === 'type'         ? 'selected' : '' ?>>Type</option>
                    </select>
                    <select name="dir" id="dir">
                        <option value="DESC" <?= $sort_dir === 'DESC' ? 'selected' : '' ?>>↓ Desc</option>
                        <option value="ASC"  <?= $sort_dir === 'ASC'  ? 'selected' : '' ?>>↑ Asc</option>
                    </select>
                </div>
                <button type="submit" class="btn-filter"><i class="bi bi-funnel"></i> Filtrer</button>
                <a href="dashboard.php" class="btn-reset"><i class="bi bi-x-circle"></i> Réinitialiser</a>
            </div>
        </form>

        <!-- ── Active filter tags ── -->
        <?php if($filter_type || $filter_genre || $search): ?>
        <div class="active-filters">
            <?php if($filter_type): ?>
            <span class="active-filter-tag">
                Type: <?= $filter_type === 'movie' ? '🎬 Film' : '📺 Série' ?>
                <a href="<?= dashUrl(['type' => '']) ?>">×</a>
            </span>
            <?php endif; ?>
            <?php if($filter_genre): ?>
            <span class="active-filter-tag">
                Genre: <?= htmlspecialchars($filter_genre) ?>
                <a href="<?= dashUrl(['genre' => '']) ?>">×</a>
            </span>
            <?php endif; ?>
            <?php if($search): ?>
            <span class="active-filter-tag">
                Recherche: "<?= htmlspecialchars($search) ?>"
                <a href="<?= dashUrl(['q' => '']) ?>">×</a>
            </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- ── Result count ── -->
        <p class="result-count">
            <span><?= count($medias) ?></span> résultat<?= count($medias) > 1 ? 's' : '' ?> trouvé<?= count($medias) > 1 ? 's' : '' ?>
            <?php if($filter_type || $filter_genre || $search): ?>
            <span style="color:#888;"> (sur <?= $total ?> au total)</span>
            <?php endif; ?>
        </p>

        <!-- ── Media Table ── -->
        <table>
            <tr>
                <th style="width:44px;">Affiche</th>
                <th><?= sortLink('title', $sort_by, $sort_dir, 'Titre') ?></th>
                <th><?= sortLink('type', $sort_by, $sort_dir, 'Type') ?></th>
                <th><?= sortLink('genre', $sort_by, $sort_dir, 'Genre') ?></th>
                <th><?= sortLink('release_year', $sort_by, $sort_dir, 'Année') ?></th>
                <th><?= sortLink('rating', $sort_by, $sort_dir, 'Note') ?></th>
                <th>Actions</th>
            </tr>
            <?php if(empty($medias)): ?>
            <tr><td colspan="7" style="text-align:center; padding:30px; color:#888;">Aucun résultat trouvé.</td></tr>
            <?php endif; ?>
            <?php foreach($medias as $m): ?>
            <tr>
                <td>
                    <?php if(!empty($m['poster_url'])): ?>
                    <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="" class="poster-thumb">
                    <?php else: ?>
                    <span class="poster-thumb-placeholder">🎬</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($m['title']) ?></td>
                <td><span class="type-badge <?= $m['type'] ?>"><?= $m['type'] === 'movie' ? '🎬 Film' : '📺 Série' ?></span></td>
                <td>
                    <?php 
                    $m_genres = array_map('trim', explode(',', $m['genre']));
                    foreach($m_genres as $mg): if(!$mg) continue; 
                    ?>
                    <a href="<?= dashUrl(['genre' => $mg, 'type' => '']) ?>" class="genre-tag" style="text-decoration:none; margin-right: 4px; display: inline-block; margin-bottom: 4px;">
                        <?= htmlspecialchars($mg) ?>
                    </a>
                    <?php endforeach; ?>
                </td>
                <td><?= htmlspecialchars($m['release_year']) ?></td>
                <td>⭐ <?= number_format((float)($m['rating'] ?? 0), 1) ?></td>
                <td>
                    <a href="edit_media.php?id=<?= $m['id'] ?>" class="admin-edit-link" style="margin-right: 8px;"><i class="bi bi-pencil"></i> Éditer</a>
                    <a href="delete_media.php?id=<?= $m['id'] ?>" class="admin-edit-link" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce média ?');" style="color: #e8193c; background: rgba(232,25,60,0.1); border-color: rgba(232,25,60,0.3);"><i class="bi bi-trash"></i> Supprimer</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>

        <p style="text-align:right; color:#555; font-size:0.8em; margin-top:12px;">
            <?= count($medias) ?> / <?= $total ?> médias affichés
        </p>
    </div>
</body>
</html>
