<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/layout.php';
admin_require_login();

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && admin_csrf_check()) {
    $phones = preg_split('/\r\n|\r|\n/', $_POST['phones'] ?? '');
    $phones = array_values(array_filter(array_map('trim', $phones), fn($p) => $p !== ''));

    $settings = [
        'whatsapp'  => trim($_POST['whatsapp'] ?? ''),
        'phones'    => $phones,
        'email'     => trim($_POST['email'] ?? ''),
        'address'   => trim($_POST['address'] ?? ''),
        'hours'     => trim($_POST['hours'] ?? ''),
        'facebook'  => trim($_POST['facebook'] ?? ''),
        'instagram' => trim($_POST['instagram'] ?? ''),
        'snapchat'  => trim($_POST['snapchat'] ?? ''),
        'tiktok'    => trim($_POST['tiktok'] ?? ''),
        'twitter'   => trim($_POST['twitter'] ?? ''),
    ];
    save_settings($settings);
    $_SESSION['flash'] = "Paramètres enregistrés.";
    header('Location: settings.php');
    exit;
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$s = site_settings();
$phonesText = implode("\n", site_phones());

admin_header('Paramètres');
?>
<h1>Paramètres du site</h1>
<p class="muted" style="margin-top:-8px;">
  Ces informations sont utilisées <strong>partout sur le site</strong> (pied de page, boutons d'appel,
  WhatsApp, réseaux sociaux). Modifiez-les ici, c'est répercuté automatiquement.
</p>

<?php if ($flash !== ''): ?><div class="flash"><?= admin_e($flash) ?></div><?php endif; ?>

<form method="post" action="settings.php">
  <?= admin_csrf_field() ?>

  <div class="card" style="margin-bottom:18px;">
    <h2 style="margin-top:0; font-size:17px;">Coordonnées</h2>
    <div class="row">
      <div class="field">
        <label>Numéro WhatsApp <span class="muted">(format international, sans +)</span></label>
        <input type="text" name="whatsapp" value="<?= admin_e($s['whatsapp'] ?? '') ?>" placeholder="213656697788">
      </div>
      <div class="field">
        <label>Email</label>
        <input type="text" name="email" value="<?= admin_e($s['email'] ?? '') ?>" placeholder="contact@exemple.com">
      </div>
    </div>
    <div class="field full">
      <label>Numéros de téléphone <span class="muted">(un par ligne)</span></label>
      <textarea name="phones" rows="4" placeholder="+213 656 69 77 88"><?= admin_e($phonesText) ?></textarea>
    </div>
    <div class="row">
      <div class="field">
        <label>Adresse</label>
        <input type="text" name="address" value="<?= admin_e($s['address'] ?? '') ?>" placeholder="Rouiba, Alger">
      </div>
      <div class="field">
        <label>Horaires</label>
        <input type="text" name="hours" value="<?= admin_e($s['hours'] ?? '') ?>" placeholder="Ouvert 7j/7 — 24h/24">
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:18px;">
    <h2 style="margin-top:0; font-size:17px;">Réseaux sociaux <span class="muted">(laisser vide pour masquer)</span></h2>
    <div class="row">
      <div class="field"><label>Facebook</label><input type="text" name="facebook" value="<?= admin_e($s['facebook'] ?? '') ?>"></div>
      <div class="field"><label>Instagram</label><input type="text" name="instagram" value="<?= admin_e($s['instagram'] ?? '') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label>Snapchat</label><input type="text" name="snapchat" value="<?= admin_e($s['snapchat'] ?? '') ?>"></div>
      <div class="field"><label>TikTok</label><input type="text" name="tiktok" value="<?= admin_e($s['tiktok'] ?? '') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label>Twitter / X</label><input type="text" name="twitter" value="<?= admin_e($s['twitter'] ?? '') ?>"></div>
      <div class="field"></div>
    </div>
  </div>

  <button type="submit" class="btn btn-gold">Enregistrer les paramètres</button>
</form>
<?php
admin_footer();
