<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

$vehicles = load_vehicles();
$cats     = vehicle_categories();
$logos    = brand_logos();
$brands   = known_brands();

$index  = isset($_GET['index']) ? (int) $_GET['index'] : null;
$isEdit = ($index !== null && isset($vehicles[$index]));

$v = $isEdit ? $vehicles[$index] : [
    'brand' => '', 'model' => '', 'full_name' => '', 'price' => '',
    'image' => '', 'logo' => '', 'category' => 'suv',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_check()) {
        $errors[] = "Session expirée, merci de réessayer.";
    } else {
        $brand    = trim($_POST['brand'] ?? '');
        $model    = trim($_POST['model'] ?? '');
        $fullName = trim($_POST['full_name'] ?? '');
        $price    = trim($_POST['price'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $logo     = trim($_POST['logo'] ?? '');
        $image    = trim($_POST['current_image'] ?? '');

        if ($brand === '')    $errors[] = "La marque est obligatoire.";
        if ($fullName === '') $errors[] = "Le nom complet du véhicule est obligatoire.";
        if ($price === '')    $errors[] = "Le prix est obligatoire.";
        if (!array_key_exists($category, $cats)) $errors[] = "La catégorie est invalide.";

        // Logo de la marque téléversé (utile pour une NOUVELLE marque).
        try {
            $uploadedLogo = handle_image_upload('logo_file');
            if ($uploadedLogo !== null) {
                $logo = $uploadedLogo;
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }

        // Si toujours pas de logo mais la marque est déjà connue, on reprend le sien.
        if ($logo === '' && isset($logos[$brand])) {
            $logo = $logos[$brand];
        }

        // Image téléversée (facultatif en modification, obligatoire à la création).
        try {
            $uploaded = handle_image_upload('image_file');
            if ($uploaded !== null) {
                $image = $uploaded;
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
        if ($image === '') {
            $errors[] = "Une photo du véhicule est obligatoire.";
        }

        if (empty($errors)) {
            $entry = [
                'brand'     => $brand,
                'model'     => $model,
                'full_name' => $fullName,
                'price'     => $price,
                'image'     => $image,
                'logo'      => $logo,
                'category'  => $category,
            ];
            if ($isEdit) {
                $vehicles[$index] = $entry;
            } else {
                $vehicles[] = $entry;
            }
            if (save_vehicles($vehicles)) {
                $_SESSION['flash'] = $isEdit ? "Véhicule modifié avec succès." : "Véhicule ajouté avec succès.";
                header('Location: index.php');
                exit;
            }
            $errors[] = "Impossible d'enregistrer. Vérifiez les droits du fichier data/vehicles.json.";
        }

        // En cas d'erreur, on conserve les valeurs saisies.
        $v = [
            'brand' => $brand, 'model' => $model, 'full_name' => $fullName,
            'price' => $price, 'image' => $image, 'logo' => $logo, 'category' => $category,
        ];
    }
}

admin_header($isEdit ? 'Modifier un véhicule' : 'Ajouter un véhicule');
?>
<h1><?= $isEdit ? 'Modifier un véhicule' : 'Ajouter un véhicule' ?></h1>

<?php if (!empty($errors)): ?>
  <div class="errors">
    <strong>Merci de corriger :</strong>
    <ul><?php foreach ($errors as $e): ?><li><?= admin_e($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="card">
  <form method="post" enctype="multipart/form-data" action="edit.php<?= $isEdit ? '?index=' . $index : '' ?>">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="current_image" value="<?= admin_e($v['image'] ?? '') ?>">

    <div class="row">
      <div class="field">
        <label>Marque *</label>
        <input type="text" name="brand" id="brand" list="brandList" value="<?= admin_e($v['brand'] ?? '') ?>" required>
        <datalist id="brandList">
          <?php foreach ($brands as $b): ?><option value="<?= admin_e($b) ?>"></option><?php endforeach; ?>
        </datalist>
      </div>
      <div class="field">
        <label>Modèle / variante</label>
        <input type="text" name="model" value="<?= admin_e($v['model'] ?? '') ?>" placeholder="Ex : Tiguan 2025 DIESEL BVA">
      </div>
    </div>

    <div class="row">
      <div class="field">
        <label>Nom complet (titre affiché) *</label>
        <input type="text" name="full_name" value="<?= admin_e($v['full_name'] ?? '') ?>" placeholder="Ex : VW Tiguan 2025" required>
      </div>
      <div class="field">
        <label>Prix *</label>
        <input type="text" name="price" value="<?= admin_e($v['price'] ?? '') ?>" placeholder="Ex : 45 000 DA / 179 €" required>
      </div>
    </div>

    <div class="row">
      <div class="field">
        <label>Catégorie *</label>
        <select name="category" required>
          <?php foreach ($cats as $key => $label): ?>
            <option value="<?= admin_e($key) ?>" <?= (($v['category'] ?? '') === $key) ? 'selected' : '' ?>><?= admin_e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label>Logo de la marque <span class="muted">(auto si marque connue)</span></label>
        <input type="text" name="logo" id="logo" value="<?= admin_e($v['logo'] ?? '') ?>" placeholder="Ex : assets/vw.png">
        <div style="margin-top:10px;">
          <label class="muted">Nouveau logo — uniquement pour une nouvelle marque :</label>
          <input type="file" name="logo_file" accept=".png,.svg,.jpg,.jpeg,.webp">
        </div>
        <?php if (!empty($v['logo'])): ?>
          <div class="preview" style="margin-top:8px;">
            <img src="../<?= admin_e($v['logo']) ?>" alt="" style="max-width:90px; background:#fff; padding:4px; border-radius:6px;">
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="field full">
      <label>Photo du véhicule <?= $isEdit ? '<span class="muted">(laisser vide pour garder la photo actuelle)</span>' : '*' ?></label>
      <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp,.gif,.svg">
      <?php if (!empty($v['image'])): ?>
        <div class="preview">
          <span class="muted">Photo actuelle :</span><br>
          <img src="../<?= admin_e($v['image']) ?>" alt="">
        </div>
      <?php endif; ?>
    </div>

    <div style="display:flex; gap:10px; margin-top:8px;">
      <button type="submit" class="btn btn-gold"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter le véhicule' ?></button>
      <a href="index.php" class="btn btn-ghost">Annuler</a>
    </div>
  </form>
</div>

<script>
  // Pré-remplissage automatique du logo selon la marque choisie.
  var BRAND_LOGOS = <?= json_encode($logos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  var brandInput = document.getElementById('brand');
  var logoInput  = document.getElementById('logo');
  if (brandInput && logoInput) {
    brandInput.addEventListener('change', function () {
      var key = brandInput.value.trim();
      if (BRAND_LOGOS[key] && logoInput.value.trim() === '') {
        logoInput.value = BRAND_LOGOS[key];
      }
    });
  }
</script>
<?php
admin_footer();
