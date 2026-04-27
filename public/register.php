<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hashed_password]);
        header("Location: login.php");
        exit;
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            $error = "Cet email est déjà utilisé.";
        } else {
            $error = "Erreur lors de l'inscription: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - SaffraFlix</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23e8193c'><path d='M0 1a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H1a1 1 0 0 1-1-1zm4 0v6h8V1zm8 8H4v6h8zM1 1h2v2H1zm2 3H1v2h2zm12-3h-2v2h2zm-2 3h2v2h-2zM1 15h2v-2H1zm2-3H1v-2h2zm12 3h-2v-2h2zm-2-3h2v-2h-2z'/></svg>">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
  <div class="page">
    
    <!-- ── LEFT PANEL ── -->
    <div class="left">
      <div class="brand">
        <div class="brand-name">Saffra<span>Flix</span></div>
        <div class="brand-tagline">Cinematic Experience</div>
      </div>

      <div class="film-strip">
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
      </div>

      <h1 class="hero-text">Rejoignez<br>l'Aventure <span>Cinématographique</span>.</h1>
      <p class="hero-sub">Créez votre compte pour accéder à des milliers de films et séries en très haute qualité, sans la moindre publicité.</p>

      <div class="features">
        <div class="feat"><div class="feat-dot"></div> Qualité 4K HDR disponible</div>
        <div class="feat"><div class="feat-dot"></div> Recommandations intelligentes</div>
        <div class="feat"><div class="feat-dot"></div> Accès multi-appareils</div>
      </div>
    </div>

    <!-- ── RIGHT PANEL ── -->
    <div class="right">
      <div class="login-label">ACCÈS MEMBRE</div>
      <h2 class="login-title">Inscription</h2>
      <p class="login-sub">Créez votre profil SaffraFlix.</p>

      <?php if(isset($error)) echo "<div class='error-box'>$error</div>"; ?>

      <form method="POST">
        <div class="field">
          <label>Nom complet</label>
          <input type="text" name="name" placeholder="John Doe" required>
        </div>
        
        <div class="field">
          <label>Email</label>
          <input type="email" name="email" placeholder="john@example.com" required>
        </div>

        <div class="field">
          <label>Mot de passe</label>
          <input type="password" name="password" placeholder="••••••••••" required>
        </div>

        <button type="submit" class="btn-login">Créer un compte</button>
      </form>

      <div class="divider">
        <div class="divider-line"></div>
        <div class="divider-text">OU</div>
        <div class="divider-line"></div>
      </div>

      <div class="signup-link">
        Déjà un compte ? <a href="login.php">Connectez-vous</a>
      </div>
    </div>
    
  </div>
</body>
</html>
