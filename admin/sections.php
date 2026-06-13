<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

$vehicles = ensure_vehicle_ids();
$cats     = vehicle_categories();

// Catégorie en cours d'édition (onglet)
$cat = $_GET['cat'] ?? 'suv';
if (!array_key_exists($cat, $cats)) {
    $cat = 'suv';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_check()) {
    $postCat = $_POST['cat'] ?? 'suv';
    if (!array_key_exists($postCat, $cats)) {
        $postCat = 'suv';
    }
    $selected = $_POST['selected'] ?? [];
    $orders   = $_POST['order'] ?? [];
    if (!is_array($selected)) {
        $selected = [];
    }
    usort($selected, static function ($a, $b) use ($orders) {
        $oa = isset($orders[$a]) && $orders[$a] !== '' ? (int) $orders[$a] : 9999;
        $ob = isset($orders[$b]) && $orders[$b] !== '' ? (int) $orders[$b] : 9999;
        return $oa <=> $ob;
    });
    save_section_ids($postCat, $selected);
    $_SESSION['flash'] = "Section « " . $cats[$postCat] . " » mise à jour.";
    header('Location: sections.php?cat=' . urlencode($postCat));
    exit;
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Véhicules de la catégorie courante
$catVehicles = array_values(array_filter($vehicles, fn($v) => ($v['category'] ?? '') === $cat));

// Sélection courante : id => position
$currentIds = load_section_ids($cat);
$position   = [];
foreach ($currentIds as $i => $id) {
    $position[(int) $id] = $i + 1;
}

admin_header('Sections accueil');
?>
<h1>Sections de la page d'accueil</h1>
<p class="muted" style="margin-top:-8px;">
  Choisissez et ordonnez les véhicules affichés dans chaque section de l'accueil.
  Si une section reste vide, l'accueil affiche automatiquement quelques véhicules de la catégorie.
</p>

<!-- Sous-onglets par catégorie -->
<div class="nav" style="margin-bottom:16px;">
  <?php foreach ($cats as $key => $label): ?>
    <a class="<?= $key === $cat ? 'active' : '' ?>" href="sections.php?cat=<?= urlencode($key) ?>"
       style="text-decoration:none; padding:8px 16px; border-radius:999px; font-weight:600; <?= $key === $cat ? 'background:linear-gradient(135deg,#ffc43a,#d4af37); color:#000;' : 'background:#1d2230; color:#e8ecf2;' ?>">
      <?= admin_e($label) ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($flash !== ''): ?><div class="flash"><?= admin_e($flash) ?></div><?php endif; ?>

<form method="post" action="sections.php?cat=<?= urlencode($cat) ?>">
  <?= admin_csrf_field() ?>
  <input type="hidden" name="cat" value="<?= admin_e($cat) ?>">

  <div class="card">
    <h2 style="margin-top:0; font-size:17px;">Section « <?= admin_e($cats[$cat]) ?> »</h2>
    <?php if (empty($catVehicles)): ?>
      <p class="muted">Aucun véhicule dans cette catégorie.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr>
          <th style="width:70px;">Afficher</th>
          <th style="width:80px;">Ordre</th>
          <th>Photo</th>
          <th>Véhicule</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($catVehicles as $v): ?>
          <?php
            $id      = (int) ($v['id'] ?? 0);
            $checked = isset($position[$id]);
            $pos     = $checked ? $position[$id] : '';
          ?>
          <tr<?= $checked ? ' style="background:#12211a;"' : '' ?>>
            <td style="text-align:center;">
              <input type="checkbox" name="selected[]" value="<?= $id ?>" <?= $checked ? 'checked' : '' ?> style="width:20px;height:20px;">
            </td>
            <td><input type="number" name="order[<?= $id ?>]" value="<?= admin_e((string) $pos) ?>" min="1" style="width:64px; padding:6px;"></td>
            <td><img class="thumb" src="../<?= admin_e($v['image'] ?? '') ?>" alt="" loading="lazy"></td>
            <td><strong><?= admin_e($v['full_name'] ?? '') ?></strong><br><span class="muted"><?= admin_e($v['brand'] ?? '') ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <div style="margin-top:16px;">
    <button type="submit" class="btn btn-gold">Enregistrer la section « <?= admin_e($cats[$cat]) ?> »</button>
  </div>
</form>
<?php
admin_footer();
