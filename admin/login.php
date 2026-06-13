<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';

if (admin_is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_check()) {
        $error = "Session expirée, merci de réessayer.";
    } elseif (admin_attempt_login(trim($_POST['user'] ?? ''), $_POST['pass'] ?? '')) {
        header('Location: index.php');
        exit;
    } else {
        $error = "Identifiant ou mot de passe incorrect.";
    }
}

admin_header('Connexion', false);
?>
<div class="login-box">
  <div class="brand-big">MB <span>CARS</span> DZ</div>
  <p class="sub">Espace d'administration</p>
  <div class="card">
    <?php if ($error !== ''): ?>
      <div class="errors"><?= admin_e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="login.php">
      <?= admin_csrf_field() ?>
      <div class="field full">
        <label>Identifiant</label>
        <input type="text" name="user" autofocus required>
      </div>
      <div class="field full">
        <label>Mot de passe</label>
        <input type="password" name="pass" required>
      </div>
      <button type="submit" class="btn btn-gold" style="width:100%;">Se connecter</button>
    </form>
  </div>
</div>
<?php
admin_footer();
