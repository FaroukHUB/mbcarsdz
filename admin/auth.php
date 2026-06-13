<?php
// =============================================================
//  Authentification de l'espace d'administration
// =============================================================

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function admin_credentials_path(): string
{
    return __DIR__ . '/admin-credentials.php';
}

function admin_credentials(): array
{
    $creds = @include admin_credentials_path();
    if (!is_array($creds)) {
        $creds = [];
    }
    return [
        'user'      => $creds['user'] ?? 'admin',
        'pass_hash' => $creds['pass_hash'] ?? '',
    ];
}

function admin_save_credentials(string $user, string $passHash): bool
{
    $content = "<?php\n"
        . "// Identifiants de l'espace d'administration — FICHIER SENSIBLE.\n"
        . "// Fichier généré automatiquement, ne pas partager.\n\n"
        . "return [\n"
        . "    'user'      => " . var_export($user, true) . ",\n"
        . "    'pass_hash' => " . var_export($passHash, true) . ",\n"
        . "];\n";

    return file_put_contents(admin_credentials_path(), $content, LOCK_EX) !== false;
}

function admin_is_logged_in(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

function admin_require_login(): void
{
    if (!admin_is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_attempt_login(string $user, string $pass): bool
{
    $creds = admin_credentials();
    if ($creds['pass_hash'] === '') {
        return false;
    }
    if (hash_equals((string) $creds['user'], $user) && password_verify($pass, $creds['pass_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user']      = $user;
        return true;
    }
    return false;
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// --------- Protection CSRF ---------

function admin_csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function admin_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(admin_csrf_token(), ENT_QUOTES) . '">';
}

function admin_csrf_check(): bool
{
    return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', (string) $_POST['csrf']);
}
