<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

// --- Suppression d'un véhicule ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (admin_csrf_check()) {
        $idx = (int) ($_POST['index'] ?? -1);
        $vehicles = load_vehicles();
        if (isset($vehicles[$idx])) {
            $deletedId = isset($vehicles[$idx]['id']) ? (int) $vehicles[$idx]['id'] : 0;
            array_splice($vehicles, $idx, 1);
            save_vehicles($vehicles);
            if ($deletedId > 0) {
                remove_from_selection($deletedId);
            }
            $_SESSION['flash'] = "Véhicule supprimé.";
        }
    }
    header('Location: index.php');
    exit;
}

$vehicles = load_vehicles();
$cats = vehicle_categories();
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

admin_header('Véhicules');
?>
<div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
  <h1>Véhicules <span class="muted">(<?= count($vehicles) ?>)</span></h1>
  <a class="btn btn-gold" href="edit.php">+ Ajouter un véhicule</a>
</div>

<?php if ($flash !== ''): ?>
  <div class="flash"><?= admin_e($flash) ?></div>
<?php endif; ?>

<div class="card">
  <?php if (empty($vehicles)): ?>
    <p class="muted">Aucun véhicule pour le moment. Cliquez sur « Ajouter un véhicule ».</p>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Photo</th>
        <th>Véhicule</th>
        <th>Prix</th>
        <th>Catégorie</th>
        <th style="text-align:right;">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($vehicles as $i => $v): ?>
      <tr>
        <td><img class="thumb" src="../<?= admin_e($v['image'] ?? '') ?>" alt="" loading="lazy"></td>
        <td>
          <strong><?= admin_e($v['full_name'] ?? '') ?></strong><br>
          <span class="muted"><?= admin_e($v['brand'] ?? '') ?> — <?= admin_e($v['model'] ?? '') ?></span>
        </td>
        <td><?= admin_e($v['price'] ?? '') ?></td>
        <td><span class="tag"><?= admin_e($cats[$v['category'] ?? ''] ?? ($v['category'] ?? '')) ?></span></td>
        <td>
          <div class="actions-cell" style="justify-content:flex-end;">
            <a class="btn btn-ghost btn-sm" href="edit.php?index=<?= $i ?>">Modifier</a>
            <form method="post" action="index.php" onsubmit="return confirm('Supprimer ce véhicule ?');" style="margin:0;">
              <?= admin_csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="index" value="<?= $i ?>">
              <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
<?php
admin_footer();
