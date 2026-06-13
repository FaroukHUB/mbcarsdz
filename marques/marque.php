<?php
// =============================================================
//  PAGE MARQUE GÉNÉRIQUE
//  Affiche les véhicules d'une marque passée en paramètre :
//      marques/marque.php?b=Audi
//  Fonctionne pour TOUTE marque (y compris les nouvelles
//  ajoutées depuis l'admin) — aucun fichier à créer.
// =============================================================

$base = '../'; // remonte à la racine (assets, styles, index, etc.)

require __DIR__ . '/../data/vehicles.php';
require_once __DIR__ . '/../data/brands.php';

// Marque demandée
$brand = trim($_GET['b'] ?? $_GET['brand'] ?? '');

// Libellé affiché (joli nom si connu)
$brandLabel = $brand;
foreach (mb_nav_brands() as $b) {
    if (mb_strtolower($b['name']) === mb_strtolower($brand)) {
        $brandLabel = $b['label'];
        break;
    }
}

$pageTitle = ($brand !== '' ? 'Location ' . $brandLabel : 'Marque') . ' — MB CARS DZ';

// Filtre les véhicules de cette marque (insensible à la casse)
$brandVehicles = array_filter($vehicles, function ($v) use ($brand) {
    return isset($v['brand']) && mb_strtolower($v['brand']) === mb_strtolower($brand);
});

include __DIR__ . '/../partials/header.php';
?>

<main class="wrap brand-page">

  <section class="brand-header">
    <p class="brand-kicker">Marque</p>
    <h1 class="brand-title"><?php echo htmlspecialchars($brandLabel); ?></h1>
    <div class="brand-bar"><span></span></div>
  </section>

  <section class="vehicles marque-vehicles">
    <div class="veh-row no-slider">
      <div class="brand-cards">

        <?php if (!empty($brandVehicles)): ?>
          <?php foreach ($brandVehicles as $veh): ?>
            <?php
              $fullName = $veh['full_name'] ?? (($veh['brand'] ?? '') . ' ' . ($veh['model'] ?? ''));
              $price    = $veh['price'] ?? '';
              $image    = $veh['image'] ?? '';
              $logo     = $veh['logo']  ?? '';

              // Note "photo non contractuelle" si le modèle contient un intervalle d'années
              $isNonContractuelle = (
                  isset($veh['model'])
                  && preg_match('/\d{4}\s*à\s*\d{4}/u', $veh['model'])
              );
            ?>

            <article class="card-veh" data-title="<?php echo htmlspecialchars($fullName); ?>">

              <div class="head">
                <?php if (!empty($logo)): ?>
                  <img class="brand-logo"
                       src="<?php echo $base . htmlspecialchars($logo); ?>"
                       alt="<?php echo htmlspecialchars($veh['brand'] ?? ''); ?>"
                       loading="lazy">
                <?php endif; ?>
                <h4 class="model">
                  <span><?php echo htmlspecialchars($veh['brand'] ?? ''); ?></span>
                  <?php echo htmlspecialchars($veh['model'] ?? ''); ?>
                </h4>
              </div>

              <?php if (!empty($image)): ?>
                <img class="photo" loading="lazy"
                     src="<?php echo $base . htmlspecialchars($image); ?>"
                     alt="<?php echo htmlspecialchars($fullName); ?>">
              <?php endif; ?>

              <?php if ($isNonContractuelle): ?>
                <p class="card-note" style="text-align:center; font-size:0.82rem; margin:6px 0 0; color:#999;">
                  Photo non contractuelle : plusieurs modèles selon les années.
                </p>
              <?php endif; ?>

              <a href="<?php echo $base; ?>conditions.php" class="btn-conditions">
                Voir nos conditions
              </a>

              <div class="body">
                <div class="price">
                  <?php echo htmlspecialchars($price); ?>
                  <small>Prix / jour</small>
                </div>
                <div class="badges">
                  <span class="pill">✅ Assurance incluse</span>
                  <span class="pill">✈️ Livraison offerte à l’aéroport d’Alger</span>
                  <span class="pill">⤵️ Prix dégressif selon la durée</span>
                </div>
              </div>

              <div class="actions">
                <a class="btn btn-call" href="<?php echo site_primary_tel(); ?>">Nous appeler</a>
                <button class="btn btn-gold btn-ask" type="button"
                        data-ask-car="<?php echo htmlspecialchars($fullName); ?>">
                  Faire une demande
                </button>
              </div>

            </article>
          <?php endforeach; ?>

        <?php else: ?>
          <p style="color:#fff; text-align:center; margin:20px 0;">
            Aucun véhicule <?php echo htmlspecialchars($brandLabel); ?> n’est disponible pour l’instant.
          </p>
        <?php endif; ?>

      </div>
    </div>

    <div class="back-bar">
      <a href="<?php echo $base; ?>index.php" class="btn-gold-rect btn-back-home">
        ← Retour à l’accueil
      </a>
    </div>

    <script src="<?php echo $base; ?>app.js" defer></script>
  </section>
</main>

<?php
include __DIR__ . '/../partials/footer.php';
