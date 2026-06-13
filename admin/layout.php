<?php
// =============================================================
//  Mise en page commune de l'espace d'administration
// =============================================================

function admin_e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function admin_header(string $title = 'Administration', bool $withNav = true): void
{
    $user = $_SESSION['admin_user'] ?? '';
    ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= admin_e($title) ?> — MB CARS DZ</title>
<style>
  :root { --gold:#d4af37; --gold2:#ffc43a; --bg:#0f1115; --card:#171a21; --line:#262b36; --txt:#e8ecf2; --muted:#9fb1c7; }
  * { box-sizing:border-box; }
  body { margin:0; background:var(--bg); color:var(--txt); font-family:Inter,Segoe UI,Arial,sans-serif; }
  a { color:var(--gold2); }
  .topbar { display:flex; align-items:center; justify-content:space-between; gap:16px;
            padding:14px 22px; background:#0b0e14; border-bottom:3px solid var(--gold); flex-wrap:wrap; }
  .topbar .brand { font-weight:800; letter-spacing:.5px; color:#fff; }
  .topbar .brand span { color:var(--gold2); }
  .nav { display:flex; gap:8px; flex-wrap:wrap; align-items:center; }
  .nav a { text-decoration:none; color:var(--txt); padding:8px 14px; border-radius:999px; font-weight:600; font-size:14px; }
  .nav a:hover { background:#1d2230; }
  .nav a.active { background:linear-gradient(135deg,var(--gold2),var(--gold)); color:#000; }
  .nav .user { color:var(--muted); font-size:13px; margin-right:6px; }
  .wrap { max-width:1000px; margin:28px auto; padding:0 18px; }
  h1 { font-size:22px; margin:0 0 18px; }
  .card { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:20px; }
  .btn { display:inline-block; border:none; cursor:pointer; text-decoration:none; font-weight:700;
         padding:10px 20px; border-radius:999px; font-size:14px; }
  .btn-gold { background:linear-gradient(135deg,var(--gold2),var(--gold)); color:#000; }
  .btn-ghost { background:#1d2230; color:var(--txt); }
  .btn-danger { background:#3a1414; color:#ffb4b4; border:1px solid #5a1f1f; }
  .btn-sm { padding:6px 14px; font-size:13px; }
  table { width:100%; border-collapse:collapse; }
  th, td { text-align:left; padding:10px 12px; border-bottom:1px solid var(--line); vertical-align:middle; font-size:14px; }
  th { color:var(--muted); font-weight:600; font-size:12px; text-transform:uppercase; letter-spacing:.05em; }
  td img.thumb { width:64px; height:44px; object-fit:cover; border-radius:6px; background:#0b0e14; }
  .tag { display:inline-block; padding:3px 10px; border-radius:999px; background:#1d2230; color:var(--muted); font-size:12px; }
  .row { display:flex; gap:16px; flex-wrap:wrap; }
  .field { flex:1; min-width:240px; margin-bottom:16px; }
  .field.full { flex-basis:100%; }
  label { display:block; margin-bottom:6px; font-size:13px; color:var(--muted); }
  input[type=text], input[type=password], select, textarea {
    width:100%; padding:10px 12px; border-radius:8px; border:1px solid var(--line);
    background:#0b0e14; color:var(--txt); font-size:14px; }
  input[type=file] { color:var(--muted); font-size:13px; }
  .flash { background:#0f3f1d; color:#c5f7d2; padding:12px 16px; border-radius:10px; margin-bottom:18px; }
  .errors { background:#3f0f0f; color:#f7c5c5; padding:12px 16px; border-radius:10px; margin-bottom:18px; }
  .errors ul { margin:6px 0 0; padding-left:20px; }
  .muted { color:var(--muted); font-size:13px; }
  .actions-cell { display:flex; gap:8px; }
  .preview { margin-top:10px; }
  .preview img { max-width:160px; border-radius:8px; border:1px solid var(--line); }
  .login-box { max-width:380px; margin:8vh auto; }
  .login-box .brand-big { text-align:center; font-size:26px; font-weight:800; margin-bottom:6px; color:#fff; }
  .login-box .brand-big span { color:var(--gold2); }
  .login-box p.sub { text-align:center; color:var(--muted); margin:0 0 22px; font-size:14px; }
</style>
</head>
<body>
<?php if ($withNav): ?>
  <div class="topbar">
    <div class="brand">MB <span>CARS</span> DZ — Administration</div>
    <nav class="nav">
      <?php
        $current = basename($_SERVER['PHP_SELF']);
        $links = ['index.php' => 'Véhicules', 'edit.php' => 'Ajouter', 'brands.php' => 'Marques', 'selection.php' => 'Notre sélection', 'sections.php' => 'Sections accueil', 'settings.php' => 'Paramètres', 'password.php' => 'Mot de passe'];
        foreach ($links as $href => $label) {
            $active = ($current === $href) ? ' active' : '';
            echo '<a class="' . $active . '" href="' . $href . '">' . admin_e($label) . '</a>';
        }
      ?>
      <?php if ($user !== ''): ?><span class="user">👤 <?= admin_e($user) ?></span><?php endif; ?>
      <a href="logout.php">Déconnexion</a>
    </nav>
  </div>
<?php endif; ?>
<div class="wrap">
<?php
}

function admin_footer(): void
{
    ?>
</div>
</body>
</html>
<?php
}
