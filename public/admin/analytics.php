<?php
session_start();
require_once '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// ═══════════════════════════════════════════════════
// KPI TOTALS
// ═══════════════════════════════════════════════════
$total_media    = $pdo->query("SELECT COUNT(*) FROM media")->fetchColumn();
$total_movies   = $pdo->query("SELECT COUNT(*) FROM media WHERE type='movie'")->fetchColumn();
$total_series   = $pdo->query("SELECT COUNT(*) FROM media WHERE type='series'")->fetchColumn();
$total_users    = $pdo->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$total_likes    = $pdo->query("SELECT COUNT(*) FROM likes WHERE type='like'")->fetchColumn();
$total_dislikes = $pdo->query("SELECT COUNT(*) FROM likes WHERE type='dislike'")->fetchColumn();
$total_comments = $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn();
$total_watchlist= $pdo->query("SELECT COUNT(*) FROM watchlist")->fetchColumn();

// ═══════════════════════════════════════════════════
// TOP 10 MOST LIKED MEDIA
// ═══════════════════════════════════════════════════
$top_liked = $pdo->query("
    SELECT m.title, m.type, m.genre,
           COUNT(l.id) AS likes_count
    FROM media m
    LEFT JOIN likes l ON l.media_id = m.id AND l.type = 'like'
    GROUP BY m.id
    ORDER BY likes_count DESC
    LIMIT 10
")->fetchAll();

// ═══════════════════════════════════════════════════
// TOP 10 MOST COMMENTED MEDIA
// ═══════════════════════════════════════════════════
$top_commented = $pdo->query("
    SELECT m.title, m.type, m.genre,
           COUNT(c.id) AS comments_count
    FROM media m
    LEFT JOIN comments c ON c.media_id = m.id
    GROUP BY m.id
    ORDER BY comments_count DESC
    LIMIT 10
")->fetchAll();

// ═══════════════════════════════════════════════════
// TOP 10 MOST DISLIKED MEDIA
// ═══════════════════════════════════════════════════
$top_disliked = $pdo->query("
    SELECT m.title, COUNT(l.id) AS dislikes_count
    FROM media m
    LEFT JOIN likes l ON l.media_id = m.id AND l.type = 'dislike'
    GROUP BY m.id
    ORDER BY dislikes_count DESC
    LIMIT 10
")->fetchAll();

// ═══════════════════════════════════════════════════
// GENRE DISTRIBUTION (media count per genre)
// ═══════════════════════════════════════════════════
$genre_dist = $pdo->query("
    SELECT genre, COUNT(*) AS cnt
    FROM media
    GROUP BY genre
    ORDER BY cnt DESC
")->fetchAll();

// ═══════════════════════════════════════════════════
// GENRE ENGAGEMENT (likes per genre)
// ═══════════════════════════════════════════════════
$genre_engagement = $pdo->query("
    SELECT m.genre,
           COUNT(CASE WHEN l.type='like' THEN 1 END) AS likes,
           COUNT(CASE WHEN l.type='dislike' THEN 1 END) AS dislikes
    FROM media m
    LEFT JOIN likes l ON l.media_id = m.id
    GROUP BY m.genre
    ORDER BY likes DESC
    LIMIT 12
")->fetchAll();

// ═══════════════════════════════════════════════════
// DAILY ENGAGEMENT (last 14 days)
// ═══════════════════════════════════════════════════
$daily_likes = $pdo->query("
    SELECT DATE(created_at) AS day, COUNT(*) AS cnt
    FROM likes
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
    GROUP BY day ORDER BY day ASC
")->fetchAll(PDO::FETCH_KEY_PAIR);

$daily_comments = $pdo->query("
    SELECT DATE(created_at) AS day, COUNT(*) AS cnt
    FROM comments
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
    GROUP BY day ORDER BY day ASC
")->fetchAll(PDO::FETCH_KEY_PAIR);

// Build full 14-day range
$timeline_labels = [];
$timeline_likes  = [];
$timeline_cmnts  = [];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $timeline_labels[] = date('d/m', strtotime($day));
    $timeline_likes[]  = $daily_likes[$day]  ?? 0;
    $timeline_cmnts[]  = $daily_comments[$day] ?? 0;
}

// ═══════════════════════════════════════════════════
// TYPE BREAKDOWN (movie vs series engagement)
// ═══════════════════════════════════════════════════
$type_engagement = $pdo->query("
    SELECT m.type,
           COUNT(DISTINCT l.id) AS likes,
           COUNT(DISTINCT c.id) AS comments
    FROM media m
    LEFT JOIN likes l    ON l.media_id = m.id AND l.type='like'
    LEFT JOIN comments c ON c.media_id = m.id
    GROUP BY m.type
")->fetchAll();

// ═══════════════════════════════════════════════════
// USER LEADERBOARD (top 8 by points)
// ═══════════════════════════════════════════════════
$leaderboard = $pdo->query("
    SELECT u.name, u.points, u.email,
           COUNT(DISTINCT l.id) AS likes_given,
           COUNT(DISTINCT c.id) AS comments_written
    FROM users u
    LEFT JOIN likes l    ON l.user_id = u.id
    LEFT JOIN comments c ON c.user_id = u.id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.points DESC
    LIMIT 8
")->fetchAll();

// ═══════════════════════════════════════════════════
// NEW USERS (last 7 days)
// ═══════════════════════════════════════════════════
$new_users_week = $pdo->query("
    SELECT COUNT(*) FROM users
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND role='user'
")->fetchColumn();

// ═══════════════════════════════════════════════════
// MOST WATCHLISTED
// ═══════════════════════════════════════════════════
$top_watchlisted = $pdo->query("
    SELECT m.title, COUNT(w.id) AS cnt
    FROM media m
    JOIN watchlist w ON w.media_id = m.id
    GROUP BY m.id
    ORDER BY cnt DESC
    LIMIT 8
")->fetchAll();

// ── JSON encode for charts ──
function j($arr, $key) {
    return json_encode(array_column($arr, $key));
}
function jl($arr) {
    return json_encode(array_column($arr, 'title'));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analytics — SaffraFlix Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="../css/analytics.css">
</head>
<body>
<div class="analytics-wrap">

    <!-- ── Header ── -->
    <div class="page-header">
        <h1><i class="bi bi-bar-chart-line-fill" style="color:#e8193c;"></i> Analytics — <span>SaffraFlix</span></h1>
        <a href="dashboard.php" class="back-btn"><i class="bi bi-arrow-left"></i> Dashboard</a>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="kpi-grid">
        <div class="kpi-card red">
            <div class="kpi-icon">🎬</div>
            <div class="kpi-value"><?= number_format($total_media) ?></div>
            <div class="kpi-label">Total Médias</div>
            <div class="kpi-sub"><?= $total_movies ?> films · <?= $total_series ?> séries</div>
        </div>
        <div class="kpi-card blue">
            <div class="kpi-icon">👥</div>
            <div class="kpi-value"><?= number_format($total_users) ?></div>
            <div class="kpi-label">Utilisateurs</div>
            <div class="kpi-sub">+<?= $new_users_week ?> cette semaine</div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-icon">👍</div>
            <div class="kpi-value"><?= number_format($total_likes) ?></div>
            <div class="kpi-label">Likes</div>
            <div class="kpi-sub"><?= $total_dislikes ?> dislikes</div>
        </div>
        <div class="kpi-card purple">
            <div class="kpi-icon">💬</div>
            <div class="kpi-value"><?= number_format($total_comments) ?></div>
            <div class="kpi-label">Commentaires</div>
        </div>
        <div class="kpi-card orange">
            <div class="kpi-icon">📋</div>
            <div class="kpi-value"><?= number_format($total_watchlist) ?></div>
            <div class="kpi-label">Ajouts Watchlist</div>
        </div>
        <div class="kpi-card teal">
            <div class="kpi-icon">⭐</div>
            <div class="kpi-value">
                <?php
                $rate = ($total_likes + $total_dislikes) > 0
                    ? round($total_likes / ($total_likes + $total_dislikes) * 100)
                    : 0;
                echo $rate . '%';
                ?>
            </div>
            <div class="kpi-label">Taux d'approbation</div>
        </div>
    </div>

    <!-- ── Row 1: Timeline + Likes vs Dislikes ── -->
    <div class="charts-grid">
        <div class="chart-card full">
            <div class="chart-title"><i class="bi bi-activity"></i> Engagement — 14 derniers jours</div>
            <div class="chart-wrap">
                <canvas id="timelineChart"></canvas>
            </div>
        </div>
    </div>

    <!-- ── Row 2: Top Liked / Top Commented ── -->
    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-hand-thumbs-up-fill"></i> Top 10 — Plus aimés</div>
            <div class="chart-wrap tall"><canvas id="likedChart"></canvas></div>
        </div>
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-chat-dots-fill"></i> Top 10 — Plus commentés</div>
            <div class="chart-wrap tall"><canvas id="commentedChart"></canvas></div>
        </div>
    </div>

    <!-- ── Row 3: Genre dist + Genre engagement ── -->
    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-pie-chart-fill"></i> Distribution par Genre</div>
            <div class="chart-wrap"><canvas id="genreChart"></canvas></div>
        </div>
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-bar-chart-fill"></i> Likes par Genre</div>
            <div class="chart-wrap"><canvas id="genreEngChart"></canvas></div>
        </div>
    </div>

    <!-- ── Row 4: Likes vs Dislikes doughnut + Type engagement ── -->
    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-emoji-smile-fill"></i> Likes vs Dislikes</div>
            <div class="chart-wrap"><canvas id="voteChart"></canvas></div>
        </div>
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-collection-fill"></i> Films vs Séries — Engagement</div>
            <div class="chart-wrap"><canvas id="typeChart"></canvas></div>
        </div>
    </div>

    <!-- ── Leaderboard + Most watchlisted ── -->
    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-trophy-fill"></i> Classement Utilisateurs</div>
            <table class="lb-table">
                <tr>
                    <th>#</th><th>Nom</th><th>Points</th><th>Likes</th><th>Commentaires</th>
                </tr>
                <?php foreach($leaderboard as $i => $u):
                    $rank = $i + 1;
                    $rankClass = $rank === 1 ? 'gold' : ($rank === 2 ? 'silver' : ($rank === 3 ? 'bronze' : ''));
                    $pts = $u['points'];
                    if ($pts >= 500)     { $badge = 'Légende';  $bClass = 'badge-legende'; }
                    elseif ($pts >= 200) { $badge = 'Master';   $bClass = 'badge-master'; }
                    elseif ($pts >= 100) { $badge = 'Expert';   $bClass = 'badge-expert'; }
                    elseif ($pts >= 50)  { $badge = 'Actif';    $bClass = 'badge-actif'; }
                    else                 { $badge = 'Nouveau';  $bClass = 'badge-nouveau'; }
                ?>
                <tr>
                    <td class="lb-rank <?= $rankClass ?>"><?= $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : $rank)) ?></td>
                    <td class="lb-name">
                        <?= htmlspecialchars($u['name']) ?>
                        <span class="lb-badge <?= $bClass ?>"><?= $badge ?></span>
                    </td>
                    <td class="lb-pts"><?= number_format($pts) ?> pts</td>
                    <td><?= $u['likes_given'] ?></td>
                    <td><?= $u['comments_written'] ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($leaderboard)): ?>
                <tr><td colspan="5" style="text-align:center; color:#555; padding:20px;">Aucun utilisateur actif.</td></tr>
                <?php endif; ?>
            </table>
        </div>

        <div class="chart-card">
            <div class="chart-title"><i class="bi bi-bookmark-heart-fill"></i> Top 8 — Plus ajoutés à la Watchlist</div>
            <div class="chart-wrap"><canvas id="watchlistChart"></canvas></div>
        </div>
    </div>

</div><!-- /analytics-wrap -->

<script>
// ── Chart.js global defaults ──
Chart.defaults.color = '#888';
Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';
Chart.defaults.font.family = "'Segoe UI', sans-serif";

const COLORS = [
    '#e8193c','#3498db','#2ecc71','#f97316','#a855f7',
    '#14b8a6','#fbbf24','#ec4899','#06b6d4','#84cc16',
    '#8b5cf6','#fb923c'
];

// ── 1. Timeline ──
new Chart(document.getElementById('timelineChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($timeline_labels) ?>,
        datasets: [
            {
                label: 'Likes',
                data: <?= json_encode($timeline_likes) ?>,
                borderColor: '#e8193c',
                backgroundColor: 'rgba(232,25,60,0.12)',
                fill: true, tension: 0.4, pointRadius: 4,
                pointBackgroundColor: '#e8193c',
            },
            {
                label: 'Commentaires',
                data: <?= json_encode($timeline_cmnts) ?>,
                borderColor: '#3498db',
                backgroundColor: 'rgba(52,152,219,0.1)',
                fill: true, tension: 0.4, pointRadius: 4,
                pointBackgroundColor: '#3498db',
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            x: { grid: { color: 'rgba(255,255,255,0.05)' } },
            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { stepSize: 1 } }
        }
    }
});

// ── 2. Top Liked ──
new Chart(document.getElementById('likedChart'), {
    type: 'bar',
    data: {
        labels: <?= jl($top_liked) ?>,
        datasets: [{
            label: 'Likes',
            data: <?= j($top_liked, 'likes_count') ?>,
            backgroundColor: COLORS.map(c => c + 'cc'),
            borderColor: COLORS, borderWidth: 1, borderRadius: 6,
        }]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' } },
            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});

// ── 3. Top Commented ──
new Chart(document.getElementById('commentedChart'), {
    type: 'bar',
    data: {
        labels: <?= jl($top_commented) ?>,
        datasets: [{
            label: 'Commentaires',
            data: <?= j($top_commented, 'comments_count') ?>,
            backgroundColor: COLORS.map(c => c + 'bb'),
            borderColor: COLORS, borderWidth: 1, borderRadius: 6,
        }]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' } },
            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});

// ── 4. Genre Distribution (doughnut) ──
new Chart(document.getElementById('genreChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($genre_dist, 'genre')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($genre_dist, 'cnt')) ?>,
            backgroundColor: COLORS, borderColor: '#0d0d1a', borderWidth: 2,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { position: 'right', labels: { font: { size: 11 }, padding: 12, boxWidth: 14 } }
        }
    }
});

// ── 5. Genre Engagement ──
new Chart(document.getElementById('genreEngChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($genre_engagement, 'genre')) ?>,
        datasets: [
            {
                label: 'Likes',
                data: <?= json_encode(array_column($genre_engagement, 'likes')) ?>,
                backgroundColor: 'rgba(232,25,60,0.75)', borderRadius: 4,
            },
            {
                label: 'Dislikes',
                data: <?= json_encode(array_column($genre_engagement, 'dislikes')) ?>,
                backgroundColor: 'rgba(52,152,219,0.65)', borderRadius: 4,
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            x: { stacked: false, grid: { display: false }, ticks: { font: { size: 10 } } },
            y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' } }
        }
    }
});

// ── 6. Likes vs Dislikes ──
new Chart(document.getElementById('voteChart'), {
    type: 'doughnut',
    data: {
        labels: ['👍 Likes', '👎 Dislikes'],
        datasets: [{
            data: [<?= $total_likes ?>, <?= $total_dislikes ?>],
            backgroundColor: ['rgba(46,204,113,0.8)', 'rgba(232,25,60,0.75)'],
            borderColor: ['#2ecc71','#e8193c'], borderWidth: 2,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: {
                callbacks: {
                    label: ctx => {
                        const total = ctx.dataset.data.reduce((a,b) => a+b, 0);
                        const pct = total > 0 ? Math.round(ctx.raw / total * 100) : 0;
                        return ` ${ctx.raw} (${pct}%)`;
                    }
                }
            }
        }
    }
});

// ── 7. Film vs Série engagement ──
<?php
$typeMap = [];
foreach ($type_engagement as $t) $typeMap[$t['type']] = $t;
$movieLikes    = $typeMap['movie']['likes']    ?? 0;
$movieCmnts    = $typeMap['movie']['comments'] ?? 0;
$seriesLikes   = $typeMap['series']['likes']   ?? 0;
$seriesCmnts   = $typeMap['series']['comments'] ?? 0;
?>
new Chart(document.getElementById('typeChart'), {
    type: 'radar',
    data: {
        labels: ['👍 Likes', '💬 Commentaires'],
        datasets: [
            {
                label: '🎬 Films',
                data: [<?= $movieLikes ?>, <?= $movieCmnts ?>],
                borderColor: '#e8193c', backgroundColor: 'rgba(232,25,60,0.15)',
                pointBackgroundColor: '#e8193c', borderWidth: 2,
            },
            {
                label: '📺 Séries',
                data: [<?= $seriesLikes ?>, <?= $seriesCmnts ?>],
                borderColor: '#3498db', backgroundColor: 'rgba(52,152,219,0.15)',
                pointBackgroundColor: '#3498db', borderWidth: 2,
            }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'top' } },
        scales: {
            r: {
                beginAtZero: true,
                grid: { color: 'rgba(255,255,255,0.08)' },
                pointLabels: { font: { size: 13 } },
                ticks: { display: false }
            }
        }
    }
});

// ── 8. Most Watchlisted ──
<?php if (!empty($top_watchlisted)): ?>
new Chart(document.getElementById('watchlistChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($top_watchlisted, 'title')) ?>,
        datasets: [{
            label: 'Ajouts Watchlist',
            data: <?= json_encode(array_column($top_watchlisted, 'cnt')) ?>,
            backgroundColor: 'rgba(168,85,247,0.75)',
            borderColor: '#a855f7', borderWidth: 1, borderRadius: 6,
        }]
    },
    options: {
        indexAxis: 'y', responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { stepSize: 1 } },
            y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
    }
});
<?php else: ?>
document.getElementById('watchlistChart').parentElement.innerHTML = '<p style="color:#555; text-align:center; padding:40px;">Aucune watchlist pour le moment.</p>';
<?php endif; ?>
</script>
</body>
</html>
