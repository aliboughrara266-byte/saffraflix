<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$section = $_GET['section'] ?? 'profil';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profil'])) {
        $stmt = $pdo->prepare("UPDATE users SET name=?, email=? WHERE id=?");
        $stmt->execute([$_POST['name'], $_POST['email'], $user_id]);
        $_SESSION['user_name'] = $_POST['name'];
        $_SESSION['user_email'] = $_POST['email'];
        $msg = "Profil mis à jour avec succès.";
        $user['name'] = $_POST['name'];
        $user['email'] = $_POST['email'];
    } elseif (isset($_POST['update_compte'])) {
        $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
        $hash = password_hash($_POST['password'], PASSWORD_BCRYPT);
        $stmt->execute([$hash, $user_id]);
        $msg = "Mot de passe mis à jour avec succès.";
    }
}

// Fetch history
$history_stmt = $pdo->prepare("
    SELECT m.title, m.type, m.poster_url, wh.watched_at 
    FROM watch_history wh 
    JOIN media m ON wh.media_id = m.id 
    WHERE wh.user_id = ? 
    ORDER BY wh.watched_at DESC
");
$history_stmt->execute([$user_id]);
$history = $history_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Espace Personnel - SaffraFlix</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>

<div class="navbar">
    <a href="index.php" class="brand">Saffra<span>Flix</span></a>
</div>

<div class="container">
    <div class="sidebar">
        <div class="sidebar-title">Personnel</div>
        <a href="?section=profil" class="sidebar-item <?= $section === 'profil' ? 'active' : '' ?>">
            <i class="bi bi-person"></i> Profil
        </a>
        <a href="?section=compte" class="sidebar-item <?= $section === 'compte' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i> Compte
        </a>
        <a href="?section=history" class="sidebar-item <?= $section === 'history' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> Historique des commandes
        </a>
        
        <div class="sidebar-divider"></div>
        
        <a href="index.php" class="sidebar-item">
            <i class="bi bi-arrow-left"></i> Retour au tableau de bord
        </a>
        <a href="logout.php" class="sidebar-item logout-link">
            <i class="bi bi-box-arrow-right"></i> Déconnexion
        </a>
    </div>
    
    <div class="content">
        <?php if ($msg): ?>
            <div class="alert"><i class="bi bi-check-circle"></i> <?= $msg ?></div>
        <?php endif; ?>

        <?php if ($section === 'profil'): ?>
            <h2>Modifier le Profil</h2>
            <form method="POST">
                <input type="hidden" name="update_profil" value="1">
                <div class="form-group">
                    <label>Nom complet</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Adresse e-mail</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                <button type="submit" class="btn-update">Sauvegarder les modifications</button>
            </form>
            
        <?php elseif ($section === 'compte'): ?>
            <h2>Paramètres du Compte</h2>
            <form method="POST">
                <input type="hidden" name="update_compte" value="1">
                <div class="form-group">
                    <label>Nouveau mot de passe</label>
                    <input type="password" name="password" placeholder="••••••••" required minlength="6">
                </div>
                <button type="submit" class="btn-update">Mettre à jour le mot de passe</button>
            </form>
            
        <?php elseif ($section === 'history'): ?>
            <h2>Historique des Commandes (Visionnages)</h2>
            <p class="history-subtitle">Retrouvez l'historique complet de votre activité sur SaffraFlix.</p>
            
            <?php if (count($history) === 0): ?>
                <div class="history-empty">
                    <i class="bi bi-film history-empty-icon"></i>
                    Aucun historique de visionnage trouvé.
                </div>
            <?php else: ?>
                <?php foreach($history as $item): ?>
                    <div class="history-item">
                        <img src="<?= htmlspecialchars(!empty($item['poster_url']) ? $item['poster_url'] : 'https://via.placeholder.com/70x105/333333/666666?text=No+Poster') ?>" alt="Affiche">
                        <div class="history-content">
                            <h4><?= htmlspecialchars($item['title']) ?> <span class="badge-type"><?= $item['type'] === 'movie' ? 'Film' : 'Série' ?></span></h4>
                            <p><i class="bi bi-eye"></i> Visionné le <?= date('d/m/Y à H:i', strtotime($item['watched_at'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
