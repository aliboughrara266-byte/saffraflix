<?php
session_start();
require_once '../config/db.php';

// Generate a random math problem for security
if (!isset($_SESSION['captcha_num1'])) {
    $_SESSION['captcha_num1'] = rand(1, 9);
    $_SESSION['captcha_num2'] = rand(1, 9);
}

$email_preset = $_COOKIE['remember_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $captcha  = $_POST['captcha'] ?? '';
    $remember = isset($_POST['remember']);

    // Verify captcha
    $correct_answer = $_SESSION['captcha_num1'] + $_SESSION['captcha_num2'];
    
    if (intval($captcha) !== $correct_answer) {
        $error = "La réponse au calcul est incorrecte.";
        // Regen captcha on error
        $_SESSION['captcha_num1'] = rand(1, 9);
        $_SESSION['captcha_num2'] = rand(1, 9);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['status']) && $user['status'] === 'inactive') {
                $error = "Ce compte a été désactivé. Veuillez contacter l'administrateur.";
            } else {
                // Remember Me logic
                if ($remember) {
                    setcookie('remember_email', $email, time() + (86400 * 30), "/"); // 30 days
                } else {
                    setcookie('remember_email', '', time() - 3600, "/");
                }

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                $lastLogin = !empty($user['last_login']) ? strtotime($user['last_login']) : 0;
                if ((time() - $lastLogin) >= 86400) {
                    $pdo->prepare("UPDATE users SET points = points + 5, last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                    $_SESSION['reward_toast'] = "Daily login reward: +5 points!";
                } else {
                    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                }
                
                // Clear captcha for next session
                unset($_SESSION['captcha_num1']);
                unset($_SESSION['captcha_num2']);

                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        } else {
            $error = "Identifiants incorrects.";
            // Regen captcha on error
            $_SESSION['captcha_num1'] = rand(1, 9);
            $_SESSION['captcha_num2'] = rand(1, 9);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SaffraFlix — Connexion</title>
  <link rel="stylesheet" href="css/login.css">
</head>
<body>
  <div class="page">

    <!-- LEFT -->
    <div class="left">
      <div class="brand">
        <div class="brand-name">Saffra<span>Flix</span></div>
        <div class="brand-tagline">Votre cinéma personnel</div>
      </div>

      <div class="film-strip">
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
        <div class="frame"></div>
      </div>

      <div class="hero-text">Plongez dans<br/>un univers <span>cinématographique</span></div>
      <div class="hero-sub">Streaming illimité, qualité irréprochable. Des milliers de films & séries vous attendent.</div>

      <div class="features">
        <div class="feat"><div class="feat-dot"></div>Des milliers de films &amp; séries en HD</div>
        <div class="feat"><div class="feat-dot"></div>Recommandations selon votre humeur</div>
        <div class="feat"><div class="feat-dot"></div>Système de points et récompenses</div>
        <div class="feat"><div class="feat-dot"></div>Créez et gérez votre liste personnelle</div>
      </div>
    </div>

    <!-- RIGHT -->
    <div class="right">
      <div class="login-label">Bienvenue</div>
      <div class="login-title">Connexion</div>
      <div class="login-sub">Connectez-vous pour continuer</div>

      <?php if(isset($error)): ?>
        <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="field">
          <label>Email</label>
          <input type="email" name="email" id="email" placeholder="admin@saffraflix.com" value="<?php echo htmlspecialchars($email_preset); ?>" required />
        </div>
        <div class="field">
          <label>Mot de passe</label>
          <input type="password" name="password" id="password" placeholder="••••••••" required />
        </div>

        <div class="captcha-row">
          <div class="captcha-badge"><?php echo $_SESSION['captcha_num1'] . " + " . $_SESSION['captcha_num2']; ?> = ?</div>
          <input class="captcha-input" type="number" name="captcha" id="captcha" placeholder="Votre réponse" required />
        </div>

        <div class="remember">
          <input type="checkbox" name="remember" <?php if($email_preset) echo 'checked'; ?> />
          Remember me
        </div>

        <button type="submit" class="btn-login">▶ Se connecter</button>
      </form>

      <div class="divider">
        <div class="divider-line"></div>
        <div class="divider-text">ou</div>
        <div class="divider-line"></div>
      </div>

      <div class="signup-link">
        Nouveau sur SaffraFlix ? <a href="register.php">Créer un compte gratuitement →</a>
      </div>
    </div>

  </div>
</body>
</html>
