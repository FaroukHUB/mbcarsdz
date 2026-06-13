<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

$msg    = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_check()) {
        $errors[] = "Session expirée, merci de réessayer.";
    } else {
        $current = $_POST['current'] ?? '';
        $new     = $_POST['new'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $creds   = admin_credentials();

        if (!password_verify($current, $creds['pass_hash'])) {
            $errors[] = "Le mot de passe actuel est incorrect.";
        }
        if (strlen($new) < 8) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
        }
        if ($new !== $confirm) {
            $errors[] = "La confirmation ne correspond pas au nouveau mot de passe.";
        }

        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            if (admin_save_credentials($creds['user'], $hash)) {
                $msg = "Mot de passe mis à jour avec succès.";
            } else {
                $errors[] = "Impossible d'enregistrer (droits du fichier admin/admin-credentials.php ?).";
            }
        }
    }
}

admin_header('Mot de passe');
?>
<h1>Changer le mot de passe</h1>

<?php if ($msg !== ''): ?>
  <div class="flash"><?= admin_e($msg) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
  <div class="errors">
    <ul><?php foreach ($errors as $e): ?><li><?= admin_e($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="card" style="max-width:480px;">
  <form method="post" action="password.php">
    <?= admin_csrf_field() ?>
    <div class="field full">
      <label>Mot de passe actuel</label>
      <input type="password" name="current" required>
    </div>
    <div class="field full">
      <label>Nouveau mot de passe</label>
      <input type="password" name="new" required>
    </div>
    <div class="field full">
      <label>Confirmer le nouveau mot de passe</label>
      <input type="password" name="confirm" required>
    </div>
    <button type="submit" class="btn btn-gold">Mettre à jour</button>
  </form>
</div>
<?php
admin_footer();
