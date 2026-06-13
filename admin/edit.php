<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

$vehicles   = load_vehicles();
$cats       = vehicle_categories();
$brandsList = load_brands(); // marques disponibles (onglet Marques)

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
        $image    = trim($_POST['current_image'] ?? '');

        if ($brand === '')    $errors[] = "La marque est obligatoire.";
        if ($fullName === '') $errors[] = "Le nom complet du véhicule est obligatoire.";
        if ($price === '')    $errors[] = "Le prix est obligatoire.";
        if (!array_key_exists($category, $cats)) $errors[] = "La catégorie est invalide.";

        // Le logo provient de la marque choisie (géré dans l'onglet Marques).
        $logo = ($brand !== '') ? brand_logo_for($brand) : '';
        if ($brand !== '' && find_brand_index($brandsList, $brand) < 0) {
            $errors[] = "La marque sélectionnée n'existe pas. Créez-la dans l'onglet « Marques ».";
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
            // id stable : conservé en modification, attribué à la création.
            $id = $isEdit ? ($vehicles[$index]['id'] ?? next_vehicle_id($vehicles)) : next_vehicle_id($vehicles);
            $entry = [
                'id'        => (int) $id,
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

<?php if (empty($brandsList)): ?>
  <div class="errors">
    Aucune marque n'existe encore. Commencez par créer une marque dans l'onglet
    <a href="brands.php">« Marques »</a> avant d'ajouter un véhicule.
  </div>
<?php endif; ?>

<div class="card">
  <form method="post" enctype="multipart/form-data" action="edit.php<?= $isEdit ? '?index=' . $index : '' ?>">
    <?= admin_csrf_field() ?>
    <input type="hidden" name="current_image" value="<?= admin_e($v['image'] ?? '') ?>">

    <div class="row">
      <div class="field">
        <label>Marque *</label>
        <select name="brand" required>
          <option value="" disabled <?= ($v['brand'] ?? '') === '' ? 'selected' : '' ?>>— Choisir une marque —</option>
          <?php foreach ($brandsList as $b): ?>
            <option value="<?= admin_e($b['name']) ?>" <?= (mb_strtolower($v['brand'] ?? '') === mb_strtolower($b['name'])) ? 'selected' : '' ?>>
              <?= admin_e($b['label'] ?? $b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="muted" style="margin:6px 0 0;">Le logo est géré dans l'onglet <a href="brands.php">Marques</a>.</p>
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
      <div class="field"></div>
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
<?php
admin_footer();
