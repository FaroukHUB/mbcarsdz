<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

// Garantit que chaque véhicule a un id stable (auto-réparation au besoin).
$vehicles = ensure_vehicle_ids();
$cats     = vehicle_categories();

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (admin_csrf_check()) {
        $selected = $_POST['selected'] ?? [];
        $orders   = $_POST['order'] ?? [];
        if (!is_array($selected)) {
            $selected = [];
        }
        // Tri selon la position saisie (les vides passent en dernier).
        usort($selected, static function ($a, $b) use ($orders) {
            $oa = isset($orders[$a]) && $orders[$a] !== '' ? (int) $orders[$a] : 9999;
            $ob = isset($orders[$b]) && $orders[$b] !== '' ? (int) $orders[$b] : 9999;
            return $oa <=> $ob;
        });
        save_selection_ids($selected);
        $_SESSION['flash'] = count($selected) > 0
            ? count($selected) . " véhicule(s) dans la sélection."
            : "Sélection vidée (la page d'accueil affichera des véhicules par défaut).";
        header('Location: selection.php');
        exit;
    }
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Sélection courante : id => position (1, 2, 3...)
$currentIds = load_selection_ids();
$position   = [];
foreach ($currentIds as $i => $id) {
    $position[(int) $id] = $i + 1;
}

admin_header('Notre sélection');
?>
<h1>Notre sélection</h1>
<p class="muted" style="margin-top:-8px;">
  Cochez les véhicules à mettre en avant dans la section <strong>« Notre sélection »</strong> de la page d'accueil.
  Le champ <em>Ordre</em> définit l'ordre d'affichage (1 = en premier). Si rien n'est coché, la page d'accueil
  affiche automatiquement quelques véhicules.
</p>

<?php if ($flash !== ''): ?><div class="flash"><?= admin_e($flash) ?></div><?php endif; ?>

<form method="post" action="selection.php">
  <?= admin_csrf_field() ?>

  <div class="card">
    <?php if (empty($vehicles)): ?>
      <p class="muted">Aucun véhicule. Ajoutez-en d'abord dans l'onglet « Ajouter ».</p>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th style="width:70px;">Afficher</th>
          <th style="width:80px;">Ordre</th>
          <th>Photo</th>
          <th>Véhicule</th>
          <th>Catégorie</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vehicles as $v): ?>
          <?php
            $id      = (int) ($v['id'] ?? 0);
            $checked = isset($position[$id]);
            $pos     = $checked ? $position[$id] : '';
          ?>
          <tr<?= $checked ? ' style="background:#12211a;"' : '' ?>>
            <td style="text-align:center;">
              <input type="checkbox" name="selected[]" value="<?= $id ?>" <?= $checked ? 'checked' : '' ?> style="width:20px;height:20px;">
            </td>
            <td>
              <input type="number" name="order[<?= $id ?>]" value="<?= admin_e((string) $pos) ?>" min="1" style="width:64px; padding:6px;">
            </td>
            <td><img class="thumb" src="../<?= admin_e($v['image'] ?? '') ?>" alt="" loading="lazy"></td>
            <td>
              <strong><?= admin_e($v['full_name'] ?? '') ?></strong><br>
              <span class="muted"><?= admin_e($v['brand'] ?? '') ?></span>
            </td>
            <td><span class="tag"><?= admin_e($cats[$v['category'] ?? ''] ?? ($v['category'] ?? '')) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <div style="display:flex; gap:10px; margin-top:16px;">
    <button type="submit" class="btn btn-gold">Enregistrer la sélection</button>
    <a href="index.php" class="btn btn-ghost">Retour</a>
  </div>
</form>
<?php
admin_footer();
