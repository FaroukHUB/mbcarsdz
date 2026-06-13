<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

$errors = [];

// ---------------------------------------------------------------------------
//  Traitement des actions (ajout / modification / suppression)
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_check()) {
        $errors[] = "Session expirée, merci de réessayer.";
    } else {
        $action = $_POST['action'] ?? '';
        $brands = load_brands();

        // ----- Suppression -----
        if ($action === 'delete') {
            $name = trim($_POST['name'] ?? '');
            $count = count_vehicles_for_brand($name);
            if ($count > 0) {
                $errors[] = "Impossible de supprimer « $name » : $count véhicule(s) y sont rattaché(s). Supprimez ou réaffectez d'abord ces véhicules.";
            } else {
                $idx = find_brand_index($brands, $name);
                if ($idx >= 0) {
                    array_splice($brands, $idx, 1);
                    save_brands($brands);
                    $_SESSION['flash'] = "Marque supprimée.";
                    header('Location: brands.php');
                    exit;
                }
            }
        }

        // ----- Ajout ou modification -----
        if ($action === 'save') {
            $originalName = trim($_POST['original_name'] ?? '');
            $name  = trim($_POST['name'] ?? '');
            $label = trim($_POST['label'] ?? '');
            $isEdit = ($originalName !== '');

            if ($name === '') {
                $errors[] = "Le nom de la marque est obligatoire.";
            }

            // Doublon ? (un autre que celui qu'on édite porte déjà ce nom)
            $existingIdx = find_brand_index($brands, $name);
            if ($existingIdx >= 0 && (!$isEdit || mb_strtolower($originalName) !== mb_strtolower($name))) {
                $errors[] = "La marque « $name » existe déjà.";
            }

            // Logo : courant + éventuel nouvel upload
            $logo = '';
            if ($isEdit) {
                $editIdx = find_brand_index($brands, $originalName);
                if ($editIdx >= 0) {
                    $logo = $brands[$editIdx]['logo'] ?? '';
                }
            }
            try {
                $uploaded = handle_image_upload('logo_file');
                if ($uploaded !== null) {
                    $logo = $uploaded;
                }
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
            if ($logo === '') {
                $errors[] = "Le logo de la marque est obligatoire.";
            }

            if (empty($errors)) {
                $entry = [
                    'name'  => $name,
                    'label' => ($label !== '' ? $label : $name),
                    'logo'  => $logo,
                ];
                if ($isEdit) {
                    $editIdx = find_brand_index($brands, $originalName);
                    if ($editIdx >= 0) {
                        $brands[$editIdx] = $entry;
                    } else {
                        $brands[] = $entry;
                    }
                    // Répercute renommage / nouveau logo sur les véhicules.
                    propagate_brand_change($originalName, $name, $logo);
                } else {
                    $brands[] = $entry;
                }
                save_brands($brands);
                $_SESSION['flash'] = $isEdit ? "Marque modifiée." : "Marque ajoutée.";
                header('Location: brands.php');
                exit;
            }
        }
    }
}

$brands = load_brands();
$counts = brand_vehicle_counts();
$flash  = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Marque en cours d'édition (formulaire pré-rempli) ?
$editName = trim($_GET['edit'] ?? '');
$editing  = null;
if ($editName !== '') {
    $idx = find_brand_index($brands, $editName);
    if ($idx >= 0) {
        $editing = $brands[$idx];
    }
}

admin_header('Marques');
?>
<h1>Marques <span class="muted">(<?= count($brands) ?>)</span></h1>

<?php if ($flash !== ''): ?><div class="flash"><?= admin_e($flash) ?></div><?php endif; ?>
<?php if (!empty($errors)): ?>
  <div class="errors">
    <strong>Merci de corriger :</strong>
    <ul><?php foreach ($errors as $e): ?><li><?= admin_e($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="row" style="align-items:flex-start;">

  <!-- Formulaire ajout / modification -->
  <div class="card" style="flex:1; min-width:300px;">
    <h2 style="margin-top:0; font-size:17px;"><?= $editing ? 'Modifier la marque' : 'Ajouter une marque' ?></h2>
    <form method="post" action="brands.php" enctype="multipart/form-data">
      <?= admin_csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="original_name" value="<?= admin_e($editing['name'] ?? '') ?>">

      <div class="field full">
        <label>Nom de la marque * <span class="muted">(ex : Toyota)</span></label>
        <input type="text" name="name" value="<?= admin_e($editing['name'] ?? '') ?>" required>
      </div>
      <div class="field full">
        <label>Libellé affiché <span class="muted">(optionnel — ex : Volkswagen pour VW)</span></label>
        <input type="text" name="label" value="<?= admin_e($editing['label'] ?? '') ?>" placeholder="Identique au nom si vide">
      </div>
      <div class="field full">
        <label>Logo <?= $editing ? '<span class="muted">(laisser vide pour garder)</span>' : '*' ?></label>
        <input type="file" name="logo_file" accept=".png,.svg,.jpg,.jpeg,.webp">
        <?php if (!empty($editing['logo'])): ?>
          <div class="preview" style="margin-top:8px;">
            <img src="../<?= admin_e($editing['logo']) ?>" alt="" style="max-width:90px; background:#fff; padding:5px; border-radius:6px;">
          </div>
        <?php endif; ?>
      </div>

      <div style="display:flex; gap:10px;">
        <button type="submit" class="btn btn-gold"><?= $editing ? 'Enregistrer' : 'Ajouter la marque' ?></button>
        <?php if ($editing): ?><a href="brands.php" class="btn btn-ghost">Annuler</a><?php endif; ?>
      </div>
    </form>
  </div>

  <!-- Liste des marques -->
  <div class="card" style="flex:2; min-width:320px;">
    <?php if (empty($brands)): ?>
      <p class="muted">Aucune marque. Ajoutez-en une avec le formulaire.</p>
    <?php else: ?>
    <table>
      <thead>
        <tr><th>Logo</th><th>Marque</th><th>Véhicules</th><th style="text-align:right;">Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($brands as $b): ?>
          <?php $c = $counts[mb_strtolower($b['name'])] ?? 0; ?>
          <tr>
            <td><img class="thumb" style="object-fit:contain; background:#fff; padding:3px;" src="../<?= admin_e($b['logo'] ?? '') ?>" alt=""></td>
            <td>
              <strong><?= admin_e($b['label'] ?? $b['name']) ?></strong>
              <?php if (($b['label'] ?? '') !== ($b['name'] ?? '')): ?><br><span class="muted"><?= admin_e($b['name']) ?></span><?php endif; ?>
            </td>
            <td><span class="tag"><?= (int) $c ?></span></td>
            <td>
              <div class="actions-cell" style="justify-content:flex-end;">
                <a class="btn btn-ghost btn-sm" href="brands.php?edit=<?= urlencode($b['name']) ?>">Modifier</a>
                <?php if ($c === 0): ?>
                  <form method="post" action="brands.php" onsubmit="return confirm('Supprimer cette marque ?');" style="margin:0;">
                    <?= admin_csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="name" value="<?= admin_e($b['name']) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                  </form>
                <?php else: ?>
                  <span class="muted" title="Marque utilisée par des véhicules" style="font-size:12px;">verrouillée</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

</div>
<?php
admin_footer();
