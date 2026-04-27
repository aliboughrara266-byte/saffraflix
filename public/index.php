<?php
session_start();
require_once '../config/db.php';
if (file_exists('../vendor/autoload.php')) {
    require_once '../vendor/autoload.php';
} else {
    // Fallback if composer haven't run yet
    require_once '../src/RecommendationEngine.php';
}

use App\RecommendationEngine;

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$initials = strtoupper(substr($user_name, 0, 1) . (strpos($user_name, " ") !== false ? substr(strrchr($user_name, " "), 1, 1) : substr($user_name, 1, 1)));

// Gamification stats
$stmt = $pdo->prepare("SELECT points FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_points = $stmt->fetchColumn() ?: 0;

$badge = "Nouveau";
if ($user_points >= 100) $badge = "Cinéphile";
elseif ($user_points >= 50) $badge = "Explorateur";
elseif ($user_points >= 10) $badge = "Actif";

// Leaderboard (admin only) + user's own rank
$stmt = $pdo->query("SELECT name, points FROM users ORDER BY points DESC LIMIT 5");
$leaderboard = $stmt->fetchAll();

// Get user's rank
$stmt = $pdo->prepare("SELECT COUNT(*) + 1 FROM users WHERE points > (SELECT points FROM users WHERE id = ?)");
$stmt->execute([$user_id]);
$user_rank = $stmt->fetchColumn();

// Pagination settings
$items_per_page = 24;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Search, Genre, Type and Trending filter
$q = $_GET['q'] ?? '';
$genre_filter = $_GET['genre'] ?? '';
$type_filter = $_GET['type'] ?? '';
$filter = $_GET['filter'] ?? '';

if ($filter === 'watchlist') {
    $query_base = "SELECT m.* FROM watchlist w JOIN media m ON w.media_id = m.id WHERE w.user_id = ?";
    $params = [$user_id];
} else {
    $query_base = "SELECT * FROM media WHERE 1=1";
    $params = [];
}

if ($q) {
    if ($filter === 'watchlist') {
        $query_base .= " AND (m.title LIKE ? OR m.description LIKE ?)";
    } else {
        $query_base .= " AND (title LIKE ? OR description LIKE ?)";
    }
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($genre_filter && $genre_filter !== 'Tous') {
    if ($filter === 'watchlist') {
        $query_base .= " AND m.genre LIKE ?";
    } else {
        $query_base .= " AND genre LIKE ?";
    }
    $params[] = "%{$genre_filter}%";
}

if ($type_filter) {
    if ($filter === 'watchlist') {
        $query_base .= " AND m.type = ?";
    } else {
        $query_base .= " AND type = ?";
    }
    $params[] = ($type_filter === 'Films') ? 'movie' : 'series';
}

// 1. Get TOTAL COUNT for pagination
$count_sql = ($filter === 'watchlist') 
    ? str_replace("SELECT m.*", "SELECT COUNT(m.id)", $query_base)
    : str_replace("SELECT *", "SELECT COUNT(*)", $query_base);

$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$total_items = (int)$stmt_count->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// 2. Build final query with ORDER and LIMIT/OFFSET
$query = $query_base;
if ($filter === 'trending') {
    $query .= " ORDER BY release_year DESC, created_at DESC";
} elseif ($filter === 'watchlist') {
    $query .= " ORDER BY w.added_at DESC";
} else {
    $query .= " ORDER BY created_at DESC";
}
$query .= " LIMIT $items_per_page OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_media = $stmt->fetchAll();

$engine = new RecommendationEngine($pdo);

// SaffraAI Recommendations
$ai_data = $engine->getSaffraAIRecommendations($user_id);
$ai_recommendations = $ai_data['items'];
$ai_reason = $ai_data['reason'];

// Logic for sections
$recommended = array_slice($all_media, 0, 4);
$trending = array_slice($all_media, 4, 4);

// Random Hero Movie
$stmt = $pdo->query("SELECT * FROM media ORDER BY RAND() LIMIT 1");
$hero_movie = $stmt->fetch();
$hero_in_watchlist = false;
if ($hero_movie) {
    $stmt = $pdo->prepare("SELECT 1 FROM watchlist WHERE user_id = ? AND media_id = ?");
    $stmt->execute([$user_id, $hero_movie['id']]);
    $hero_in_watchlist = $stmt->fetchColumn() ? true : false;
}

// User Watchlist Movies
$stmt = $pdo->prepare("
    SELECT m.* 
    FROM watchlist w
    JOIN media m ON w.media_id = m.id
    WHERE w.user_id = ?
    ORDER BY w.added_at DESC
");
$stmt->execute([$user_id]);
$watchlist_movies = $stmt->fetchAll();
$user_watchlist_ids = array_column($watchlist_movies, 'id');

// Sample stats
$stats = [
    'watched' => 127,
    'watchlist' => 24,
    'hours' => 312,
    'rating' => 8.2
];

// URL Helper
function buildUrl($params) {
    $current = $_GET;
    foreach($params as $key => $val) {
        if($val === null) unset($current[$key]);
        else $current[$key] = $val;
    }
    return 'index.php?' . http_build_query($current);
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23e8193c'><path d='M0 1a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1zm4 0v6h8V1zm8 8H4v6h8zM1 1h2v2H1zm2 3H1v2h2zm12-3h-2v2h2zm-2 3h2v2h-2zM1 15h2v-2H1zm2-3H1v-2h2zm12 3h-2v-2h2zm-2-3h2v-2h-2z'/></svg>">
<link rel="stylesheet" href="css/styles.css?v=<?= time() ?>">
</head>
<body>
<?php if (isset($_SESSION['reward_toast'])): ?>
<div id="reward-toast" class="toast"><?= htmlspecialchars($_SESSION['reward_toast']) ?></div>
<?php unset($_SESSION['reward_toast']); ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        let toast = document.getElementById("reward-toast");
        if (toast) {
            toast.classList.add("show");
            setTimeout(function(){ toast.classList.remove("show"); }, 3000);
        }
    });
</script>
<?php endif; ?>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
    <div class="logo logo-container">
      <img src="img/SaffraFlix.jpeg" alt="SaffraFlix Logo" class="logo-img logo-dark">
      <img src="img/SaffraFlix_white.png" alt="SaffraFlix Logo" class="logo-img logo-light">
    </div>

  <div class="nav-section">Découvrir</div>
  <a href="index.php" class="nav-item <?= !isset($_GET['genre']) && !isset($_GET['q']) && !isset($_GET['type']) && !isset($_GET['filter']) ? 'active' : '' ?>"><span class="nav-icon">🎬</span> Accueil</a>
  <a href="<?= buildUrl(['filter' => ($filter === 'trending' ? null : 'trending')]) ?>" class="nav-item <?= $filter === 'trending' ? 'active' : '' ?>"><span class="nav-icon">🔥</span> Tendances</a>
  <a href="<?= buildUrl(['filter' => ($filter === 'watchlist' ? null : 'watchlist')]) ?>" class="nav-item <?= $filter === 'watchlist' ? 'active' : '' ?>"><span class="nav-icon">📋</span> Ma Liste</a>
  <div class="nav-item" onclick="location.href='logout.php'"><span class="nav-icon">🚪</span> Déconnexion</div>
  <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
  <div class="nav-item" onclick="location.href='admin/dashboard.php'"><span class="nav-icon">🛠️</span> Admin Panel</div>
  <div class="nav-item" onclick="location.href='admin.php'"><span class="nav-icon">👥</span> Gest. Utilisateurs</div>
  <?php endif; ?>

  <div class="nav-section">Genres</div>
  <?php 
  $genres = ['Drama', 'Comedy', 'Action', 'Horror', 'Sci-Fi', 'Fantasy', 'Thriller', 'Crime', 'Romance', 'Psychological', 'Mystery', 'War', 'Western', 'Musical', 'Animation', 'Family', 'Biography', 'Sport', 'Superhero', 'Zombie', 'Historical', 'Survival', 'Post-apocalyptic', 'Space Opera', 'Cyberpunk', 'Gaming / Esports'];
  foreach($genres as $g): ?>
  <a href="<?= buildUrl(['genre' => ($genre_filter === $g ? null : $g)]) ?>" 
     class="nav-item <?= ($genre_filter === $g) ? 'active' : '' ?>">
    <?= $g ?>
  </a>
  <?php endforeach; ?>

  <div class="sidebar-footer">
    <div class="user-card" onclick="toggleProfileSidebar()">
      <div class="user-avatar"><?= $initials ?></div>
      <div class="user-info">
        <div class="name"><?= htmlspecialchars($user_name) ?></div>
        <div class="plan">✦ <?= $badge ?> | <?= $user_points ?> pts</div>
      </div>
    </div>
  </div>
</aside>

<!-- ── MAIN ── -->
<div class="main">
  <header class="topbar">
    <form class="search-bar" action="index.php" method="GET">
      <span class="search-icon">🔍</span>
      <input type="text" name="q" placeholder="Rechercher un film..." value="<?= htmlspecialchars($q) ?>">
      <button type="submit" class="hidden-btn"></button>
    </form>
    <div class="topbar-actions">
      <div class="topbar-btn" onclick="toggleTheme()" title="Basculer le thème">🌙</div>
      <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
      <div class="topbar-btn" onclick="location.href='admin/dashboard.php'" title="Panneau d'administration">⚙️</div>
      <?php else: ?>
      <div class="topbar-btn" onclick="alert('Paramètres du profil en cours de développement.')" title="Paramètres">⚙️</div>
      <?php endif; ?>
      <div class="topbar-btn" onclick="alert('Aucune nouvelle notification.')" title="Notifications">🔔</div>
      <div class="user-avatar topbar-avatar" onclick="toggleProfileSidebar()" title="Mon Profil"><?= $initials ?></div>
    </div>
  </header>

  <div class="content">
    <div class="center-col">

      <!-- HERO -->
      <?php if ($hero_movie && !$q && !$genre_filter && !$type_filter && !$filter): ?>
      <div class="hero">
        <div class="hero-bg"></div>
        <?php if(!empty($hero_movie['poster_url'])): ?>
          <div class="hero-poster-img-bg" style="background-image: url('<?= htmlspecialchars($hero_movie['poster_url']) ?>')"></div>
        <?php else: ?>
          <?php 
            $emojis = ['🌑', '🚀', '👁️', '🔥', '⚡', '🌿', '🌊', '🌙'];
            $emoji = $emojis[$hero_movie['id'] % count($emojis)];
            $pClass = 'p' . (($hero_movie['id'] % 8) + 1);
          ?>
          <div class="poster-art <?= $pClass ?> hero-poster-art-bg">
             <div class="poster-emoji hero-poster-emoji"><?= $emoji ?></div>
             <div class="poster-lines"></div>
          </div>
        <?php endif; ?>
        
        <div class="hero-content hero-content-layer">
          <div class="hero-label">Recommandé pour vous</div>
          <h1 class="hero-title-upper"><?= htmlspecialchars($hero_movie['title']) ?></h1>
          <p><?= htmlspecialchars($hero_movie['description']) ?></p>
          <div class="hero-actions">
            <button class="btn-primary" onclick="alert('Lecture de <?= htmlspecialchars(addslashes($hero_movie['title'])) ?>')">▶ Regarder</button>
            <button class="btn <?= $hero_in_watchlist ? 'in-watchlist' : 'btn-white' ?>" onclick="toggleWatchlist(<?= $hero_movie['id'] ?>, event)">
                <?= $hero_in_watchlist ? '✓ Dans Ma Liste' : '+ Ma Liste' ?>
            </button>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <!-- TYPE & GENRE PILLS -->
      <div class="genre-row">
        <a href="index.php" class="genre-pill <?= (!$genre_filter && !$type_filter && !$filter) ? 'active' : '' ?>">✨ Tous</a>
        <a href="<?= buildUrl(['type' => ($type_filter === 'Films' ? null : 'Films')]) ?>" class="genre-pill <?= $type_filter === 'Films' ? 'active' : '' ?>">🎬 Films</a>
        <a href="<?= buildUrl(['type' => ($type_filter === 'Séries' ? null : 'Séries')]) ?>" class="genre-pill <?= $type_filter === 'Séries' ? 'active' : '' ?>">📺 Séries</a>
      </div>

      <!-- WATCHLIST SECTION -->
      <?php if(!empty($watchlist_movies) && !$q && !$genre_filter && !$type_filter && !$filter): ?>
      <div>
        <div class="section-header">
          <div class="section-title">Ma Liste</div>
        </div>
        <div class="movies-grid">
          <?php foreach($watchlist_movies as $idx => $m): 
            $pClass = 'p' . (($idx % 8) + 1);
            $emojis = ['🌑', '🚀', '👁️', '🔥', '⚡', '🌿', '🌊', '🌙'];
            $emoji = $emojis[$idx % count($emojis)];
          ?>
          <?php 
            $modalData = [
                 'id' => $m['id'],
                 'inWatchlist' => in_array($m['id'], $user_watchlist_ids),
                 'title' => $m['title'],
                 'genre' => $m['genre'],
                 'year' => $m['release_year'],
                 'rating' => number_format((float)($m['rating'] ?? 8.5), 1, '.', ''),
                 'type' => ucfirst($m['type']),
                 'desc' => $m['description'],
                 'poster' => $m['poster_url'],
                 'emoji' => $emoji,
                 'pClass' => $pClass,
                 'director' => $m['director'] ?? '',
                 'actors' => $m['actors'] ?? '',
                 'age_rating' => $m['age_rating'] ?? 'PG-13'
            ];
          ?>
          <div class="movie-card" 
               onclick="openModal(<?= htmlspecialchars(json_encode($modalData), ENT_QUOTES, 'UTF-8') ?>)">
            <div class="movie-poster">
              <?php if($m['poster_url']): ?>
                <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>">
              <?php else: ?>
                <div class="poster-art <?= $pClass ?>">
                  <div class="poster-emoji"><?= $emoji ?></div>
                  <div class="poster-lines"></div>
                </div>
              <?php endif; ?>
              <div class="card-overlay">
                <div class="card-year-type"><?= $m['release_year'] ?> · <?= $m['type'] ?></div>
                <div class="overlay-btn">▶ Voir les détails</div>
              </div>
            </div>
            <div class="movie-info">
              <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- AI RECOMMENDATION SECTION -->
      <?php if(!$q && !$genre_filter && !$type_filter && !$filter): ?>
      <div class="ai-section" id="ai-section" style="display: <?= $ai_recommendations ? 'block' : 'none' ?>">
        <div class="section-header">
          <div class="section-title">
             <span id="ai-section-label">Recommandé par SaffraAI</span>
             <span class="badge ai-badge" id="ai-section-badge">NOUVEAU</span>
             <div class="ai-reason" id="ai-section-reason"><?= $ai_reason ?></div>
          </div>
        </div>
        <div class="movies-grid" id="ai-recommendations-grid">
          <?php foreach($ai_recommendations as $idx => $m): 
            $pClass = 'p' . (($idx % 8) + 1);
            $emojis = ['🌑', '🚀', '👁️', '🔥', '⚡', '🌿', '🌊', '🌙'];
            $emoji = $emojis[$idx % count($emojis)];
          ?>
          <?php 
            $modalDataAi = [
                 'id' => $m['id'],
                 'inWatchlist' => in_array($m['id'], $user_watchlist_ids),
                 'title' => $m['title'],
                 'genre' => $m['genre'],
                 'year' => $m['release_year'],
                 'rating' => number_format((float)($m['rating'] ?? 8.5), 1, '.', ''),
                 'type' => ucfirst($m['type']),
                 'desc' => $m['description'],
                 'poster' => $m['poster_url'],
                 'emoji' => $emoji,
                 'pClass' => $pClass,
                 'director' => $m['director'] ?? '',
                 'actors' => $m['actors'] ?? '',
                 'age_rating' => $m['age_rating'] ?? 'PG-13'
            ];
          ?>
          <div class="movie-card" 
               onclick="openModal(<?= htmlspecialchars(json_encode($modalDataAi), ENT_QUOTES, 'UTF-8') ?>)">
            <div class="movie-poster">
              <?php if($m['poster_url']): ?>
                <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>">
              <?php else: ?>
                <div class="poster-art <?= $pClass ?>">
                  <div class="poster-emoji"><?= $emoji ?></div>
                  <div class="poster-lines"></div>
                </div>
              <?php endif; ?>
              <div class="match-badge match-badge-gold">AI Match</div>
            </div>
            <div class="movie-info">
              <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- MAIN SECTION -->
      <div>
        <div class="section-header">
          <div class="section-title">
            <?php 
                if ($q) echo "Résultats pour '$q'";
                elseif ($type_filter) echo ($type_filter === 'Films' ? "🎬 Tous les Films" : "📺 Toutes les Séries");
                elseif ($filter === 'trending') echo "🔥 Tendances du moment";
                elseif ($filter === 'watchlist') echo "📋 Ma Liste";
                elseif ($genre_filter) echo "Genre: $genre_filter";
                else echo "Recommandés pour vous";
            ?>
          </div>
        </div>
        <div class="movies-grid">
          <?php 
          if(empty($all_media)) echo "<p class='empty-msg'>Aucun média trouvé.</p>";
          foreach($all_media as $idx => $m): 
            $pClass = 'p' . (($idx % 8) + 1);
            $emojis = ['🌑', '🚀', '👁️', '🔥', '⚡', '🌿', '🌊', '🌙'];
            $emoji = $emojis[$idx % count($emojis)];
          ?>
          <?php 
            $modalDataMain = [
                 'id' => $m['id'],
                 'inWatchlist' => in_array($m['id'], $user_watchlist_ids),
                 'title' => $m['title'],
                 'genre' => $m['genre'],
                 'year' => $m['release_year'],
                 'rating' => number_format((float)($m['rating'] ?? 8.5), 1, '.', ''),
                 'type' => ucfirst($m['type']),
                 'desc' => $m['description'],
                 'poster' => $m['poster_url'],
                 'emoji' => $emoji,
                 'pClass' => $pClass,
                 'director' => $m['director'] ?? '',
                 'actors' => $m['actors'] ?? '',
                 'age_rating' => $m['age_rating'] ?? 'PG-13'
            ];
          ?>
          <div class="movie-card" 
               onclick="openModal(<?= htmlspecialchars(json_encode($modalDataMain), ENT_QUOTES, 'UTF-8') ?>)">
            <div class="movie-poster">
              <?php if($m['poster_url']): ?>
                <img src="<?= htmlspecialchars($m['poster_url']) ?>" alt="<?= htmlspecialchars($m['title']) ?>">
              <?php else: ?>
                <div class="poster-art <?= $pClass ?>">
                  <div class="poster-emoji"><?= $emoji ?></div>
                  <div class="poster-lines"></div>
                </div>
              <?php endif; ?>
              <div class="rating-badge">⭐ <?= number_format((float)($m['rating'] ?? 8.5), 1, '.', '') ?></div>
              <div class="match-badge">90% match</div>
              <div class="card-overlay">
                <div class="card-year-type"><?= $m['release_year'] ?> · <?= $m['type'] ?></div>
                <div class="overlay-btn">▶ Voir les détails</div>
              </div>
            </div>
            <div class="movie-info">
              <div class="movie-title"><?= htmlspecialchars($m['title']) ?></div>
              <div class="movie-meta"><span class="movie-genre-tag"><?= htmlspecialchars($m['genre']) ?></span><span>· <?= $m['release_year'] ?></span></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- PAGINATION UI -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-container">
          <div class="pagination-info">Affichage de <?= count($all_media) ?> sur <?= $total_items ?> résultats</div>
          <div class="pagination-links">
            <?php if ($page > 1): ?>
              <a href="<?= buildUrl(['page' => $page - 1]) ?>" class="page-btn"><i class="bi bi-chevron-left"></i> Précédent</a>
            <?php endif; ?>

            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            for ($i = $start_page; $i <= $end_page; $i++): ?>
              <a href="<?= buildUrl(['page' => $i]) ?>" class="page-link <?= ($i === $page) ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
              <a href="<?= buildUrl(['page' => $page + 1]) ?>" class="page-btn">Suivant <i class="bi bi-chevron-right"></i></a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

    </div>

    <!-- ── RIGHT PANEL ── -->
    <aside class="right-panel">
      <div class="panel-tabs">
        <div class="panel-tab active" onclick="switchTab(this, 'trending')">Info</div>
        <div class="panel-tab" onclick="switchTab(this, 'stats')">Mes Stats</div>
      </div>

      <div id="panel-trending" class="panel-content">
        <div class="mood-section mood-section-container">
            <div class="mood-title mood-title-text">Bienvenue, <?= htmlspecialchars($user_name) ?></div>
            <p class="mood-desc">
                Profitez d'une expérience personnalisée sur <b>SaffraFlix</b>. Notre algorithme analyse vos préférences pour vous proposer le meilleur contenu.
            </p>
        </div>
        <div class="mood-section mood-section-container">
            <div class="mood-title mood-title-text">🏅 Mon Classement</div>
            <div class="ranking-display">
                <div class="ranking-item">
                    <div class="ranking-value-position">#<?= $user_rank ?></div>
                    <div class="ranking-label">Position</div>
                </div>
                <div class="ranking-item">
                    <div class="ranking-value-points"><?= $user_points ?></div>
                    <div class="ranking-label">Points</div>
                </div>
                <div class="ranking-item">
                    <div class="badge-glow ranking-badge-wrap">
                        <span class="dot"></span>
                        <?= strtoupper($badge) ?>
                    </div>
                    <div class="ranking-label">Badge</div>
                </div>
            </div>
        </div>
        <!-- MOOD SELECTOR WIDGET -->
        <div class="mood-section mood-section-container" id="mood-widget">
            <div class="mood-title mood-title-text">🎭 Comment vous sentez-vous ?</div>
            <p class="mood-desc">Choisissez votre humeur pour des recommandations personnalisées.</p>
            <div class="mood-grid" id="mood-buttons-row">
                <button class="mood-btn sad" id="mood-btn-sad"     onclick="selectMood('sad')"     title="Triste"><span class="emoji">😢</span> Triste</button>
                <button class="mood-btn happy" id="mood-btn-happy"   onclick="selectMood('happy')"   title="Heureux"><span class="emoji">😄</span> Heureux</button>
                <button class="mood-btn stressed" id="mood-btn-stressed" onclick="selectMood('stressed')" title="Stressé"><span class="emoji">😰</span> Stressé</button>
                <button class="mood-btn excited" id="mood-btn-excited" onclick="selectMood('excited')" title="Excité"><span class="emoji">🔥</span> Excité</button>
                <button class="mood-btn curious" id="mood-btn-curious" onclick="selectMood('curious')" title="Curieux"><span class="emoji">🤔</span> Curieux</button>
            </div>
            <div class="mood-status" id="mood-status"></div>
        </div>

        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <div class="mood-section mood-section-container">
            <div class="mood-title mood-title-text">🏆 Classement Global</div>
            <ul class="leaderboard-list">
                <?php foreach($leaderboard as $idx => $player): ?>
                <li class="leaderboard-item">
                    <span><?= ($idx+1) ?>. <?= htmlspecialchars($player['name']) ?></span>
                    <span class="leaderboard-item-pts"><?= $player['points'] ?> pts</span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
      </div>

      <div id="panel-stats" class="panel-content hidden">
        <div class="stats-grid">
          <div class="stat-box">
            <div class="stat-value"><?= $stats['watched'] ?></div>
            <div class="stat-label">Vus</div>
          </div>
          <div class="stat-box">
            <div class="stat-value"><?= $stats['watchlist'] ?></div>
            <div class="stat-label">À voir</div>
          </div>
          <div class="stat-box stat-box-wide">
            <div class="stat-value stat-val-red"><?= $stats['hours'] ?> <span class="stat-val-h">h</span></div>
            <div class="stat-label">Temps de visionnage</div>
          </div>
        </div>
      </div>
    </aside>

  </div>
</div>

<!-- PROFILE SIDEBAR -->
<div class="profile-backdrop" id="profile-backdrop" onclick="toggleProfileSidebar()"></div>
<div class="profile-sidebar" id="profile-sidebar">
  <div class="ps-header">
    <div class="ps-avatar"><?= $initials ?></div>
    <div class="ps-user-info">
      <div class="ps-name"><?= htmlspecialchars($user_name) ?></div>
      <div class="ps-email"><?= htmlspecialchars($_SESSION['user_email'] ?? 'utilisateur@saffraflix.com') ?></div>
    </div>
    <span class="ps-close" onclick="toggleProfileSidebar()">&times;</span>
  </div>

  <div class="ps-section-title">Personnel</div>
  <div class="ps-menu">
    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
    <a href="admin/dashboard.php" class="ps-menu-item">
      <i class="bi bi-speedometer2"></i> Changer tableau de bord
    </a>
    <?php endif; ?>
    <a href="profile.php?section=profil" class="ps-menu-item">
      <i class="bi bi-person"></i> Profil
    </a>
    <a href="profile.php?section=compte" class="ps-menu-item">
      <i class="bi bi-gear"></i> Compte
    </a>
    <a href="profile.php?section=history" class="ps-menu-item">
      <i class="bi bi-clock-history"></i> Historique des commandes
    </a>
  </div>

  <div class="ps-footer">
    <a href="logout.php" class="ps-menu-item text-red">
      <i class="bi bi-box-arrow-right"></i> Se déconnecter
    </a>
  </div>
</div>

<!-- MODAL DETAILS -->
<div class="modal" id="modal">
  <div class="mm-wrap">
    <div class="mm-inner-relative">
      <!-- Backdrop -->
      <div class="mm-backdrop" id="mm-backdrop"></div>
      <div class="mm-backdrop-overlay"></div>

      <!-- Top bar -->
      <div class="mm-topbar">
        <span class="mm-topbar-label">FILM DETAILS</span>
        <span class="mm-topbar-close" onclick="closeModal()">&#x2715;</span>
      </div>

      <!-- Poster + title row -->
      <div class="mm-poster-row">
        <div class="mm-poster" id="mm-poster">
          <img id="mm-poster-img" src="" alt="" class="mm-poster-img hidden">
          <div id="mm-poster-fallback" class="poster-art">
            <div id="mm-poster-emoji" class="poster-emoji mm-poster-emoji-sm"></div>
            <div class="poster-lines"></div>
          </div>
        </div>
        <div class="mm-poster-title-block">
          <div class="mm-badges-row">
            <span class="mm-badge mm-badge-gold"><i class="bi bi-star-fill"></i> <span id="mm-rating">8.5</span></span>
            <span class="mm-badge mm-badge-neutral" id="mm-year">2024</span>
            <span class="mm-badge mm-badge-type" id="mm-type">Movie</span>
            <span class="mm-badge mm-badge-age" id="mm-age-badge">PG-13</span>
          </div>
          <h2 class="mm-title" id="modal-title">...</h2>
        </div>
      </div>
    </div>

    <!-- Body -->
    <div class="mm-body">

      <!-- Genre tags -->
      <div class="mm-genre-row" id="mm-genre-row"></div>

      <!-- Synopsis -->
      <p class="mm-synopsis" id="modal-desc">...</p>

      <!-- Stats bar -->
      <div class="mm-stats-bar">
        <div class="mm-stat">
          <div class="mm-stat-val"><i class="bi bi-star-fill mm-star-icon"></i> <span id="mm-stat-rating">8.5</span></div>
          <div class="mm-stat-lbl">Score</div>
        </div>
        <div class="mm-divider"></div>
        <div class="mm-stat">
          <div class="mm-stat-val" id="mm-stat-year">2024</div>
          <div class="mm-stat-lbl">Année</div>
        </div>
        <div class="mm-divider"></div>
        <div class="mm-stat">
          <div class="mm-stat-val" id="mm-stat-type">Film</div>
          <div class="mm-stat-lbl">Type</div>
        </div>
      </div>

      <!-- Director -->
      <div id="mm-director-section" class="mm-director-section hidden">
        <p class="mm-section-label">RÉALISATEUR</p>
        <div class="mm-director-inner">
          <div class="mm-avatar mm-avatar-red" id="mm-director-avatar">?</div>
          <span class="mm-director-name-span" id="mm-director-name">—</span>
        </div>
      </div>

      <!-- Cast -->
      <div id="mm-cast-section" class="mm-cast-section hidden">
        <p class="mm-section-label">ACTEURS</p>
        <div id="mm-actor-list"></div>
      </div>

      <!-- Watch button -->
      <button class="mm-btn-primary mm-btn-primary-mb" onclick="alert('Lecture lancée !')">
        <i class="bi bi-play-fill"></i> Regarder
      </button>

      <!-- Action buttons -->
      <div class="mm-action-row">
        <button class="mm-btn-secondary" id="modal-watchlist-btn" onclick="toggleWatchlistModal(event)">+ Ma Liste</button>
        <button class="mm-btn-secondary" id="modal-like-btn" onclick="voteMedia('like')">&#128077; <span id="modal-like-count">0</span></button>
        <button class="mm-btn-secondary" id="modal-dislike-btn" onclick="voteMedia('dislike')">&#128078; <span id="modal-dislike-count">0</span></button>
      </div>

      <!-- ── BFS Recommendations ── -->
      <div id="mm-bfs-section" class="mm-bfs-section hidden">
        <div class="mm-bfs-header">
          <p class="mm-section-label mm-section-label-flush">VOUS AIMEREZ AUSSI</p>
          <span class="mm-bfs-badge">BFS</span>
          <span id="mm-bfs-edge-count" class="mm-bfs-edge-count"></span>
        </div>
        <div id="mm-bfs-loading" class="mm-bfs-loading">Analyse du graphe…</div>
        <div id="mm-bfs-grid" class="mm-bfs-grid"></div>
      </div>

      <!-- Comments -->
      <div class="mm-comments-section">
        <p class="mm-section-label">COMMENTAIRES</p>
        <div class="mm-comments-input-row">
          <textarea class="mm-comment-input" rows="2" id="comment-input" placeholder="Ajouter un commentaire..."></textarea>
          <button onclick="submitGamificationComment()" class="mm-publish-btn">Publier</button>
        </div>
        <div id="comments-list" class="mm-comments-list">
          <p class="mm-comments-empty">Aucun commentaire. Soyez le premier !</p>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="js/main.js?v=<?= time() ?>"></script>
</body>
</html>
