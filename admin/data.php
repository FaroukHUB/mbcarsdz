<?php
// =============================================================
//  Accès aux données véhicules (data/vehicles.json)
//  et marques (data/brands.json)
// =============================================================

require_once __DIR__ . '/../data/brands.php';
require_once __DIR__ . '/../data/selection.php';
require_once __DIR__ . '/../data/settings.php';
require_once __DIR__ . '/../data/sections.php';

// Enregistre la liste ordonnée d'une section d'accueil (suv/berline/citadine).
function save_section_ids(string $category, array $ids): bool
{
    $sections = load_sections();
    $sections[$category] = array_values(array_map('intval', $ids));
    $path = sections_json_path();
    $json = json_encode($sections, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

// Enregistre les paramètres du site (coordonnées, réseaux) dans settings.json.
function save_settings(array $settings): bool
{
    $path = settings_json_path();
    $json = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

function vehicles_json_path(): string
{
    return __DIR__ . '/../data/vehicles.json';
}

function load_vehicles(): array
{
    $path = vehicles_json_path();
    if (!is_file($path)) {
        return [];
    }
    $data = json_decode((string) file_get_contents($path), true);
    return is_array($data) ? $data : [];
}

function save_vehicles(array $vehicles): bool
{
    $path = vehicles_json_path();
    $json = json_encode(
        array_values($vehicles),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
        return false;
    }
    // Écriture atomique : on écrit dans un fichier temporaire puis on remplace.
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

function vehicle_categories(): array
{
    return [
        'suv'      => 'SUV',
        'berline'  => 'Berline',
        'citadine' => 'Citadine',
    ];
}

// ----------------------------------------------------------------------------
//  Identifiants des véhicules (id stable, pour la sélection)
// ----------------------------------------------------------------------------

// Prochain id disponible (max + 1).
function next_vehicle_id(array $vehicles): int
{
    $max = 0;
    foreach ($vehicles as $v) {
        if (isset($v['id'])) {
            $max = max($max, (int) $v['id']);
        }
    }
    return $max + 1;
}

// S'assure que chaque véhicule possède un id stable. Persiste si nécessaire.
// (auto-réparation : fonctionne quel que soit l'état du catalogue en ligne.)
function ensure_vehicle_ids(): array
{
    $vehicles = load_vehicles();
    $changed  = false;
    $next     = next_vehicle_id($vehicles);
    foreach ($vehicles as &$v) {
        if (empty($v['id'])) {
            $v['id'] = $next++;
            $changed = true;
        }
    }
    unset($v);
    if ($changed) {
        save_vehicles($vehicles);
    }
    return $vehicles;
}

// ----------------------------------------------------------------------------
//  Sélection « Notre sélection » (data/selection.json)
// ----------------------------------------------------------------------------

function save_selection_ids(array $ids): bool
{
    $ids  = array_values(array_map('intval', $ids));
    $path = selection_json_path();
    $json = json_encode($ids, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

// Retire un id de la sélection (ex : véhicule supprimé).
function remove_from_selection(int $id): void
{
    $ids = load_selection_ids();
    $new = array_values(array_filter($ids, static fn($x) => (int) $x !== $id));
    if (count($new) !== count($ids)) {
        save_selection_ids($new);
    }
}

// ----------------------------------------------------------------------------
//  Marques (data/brands.json)
// ----------------------------------------------------------------------------

function save_brands(array $brands): bool
{
    $path = brands_json_path();
    $json = json_encode(
        array_values($brands),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

// Recherche l'index d'une marque par son nom (insensible à la casse). -1 si absente.
function find_brand_index(array $brands, string $name): int
{
    foreach ($brands as $i => $b) {
        if (mb_strtolower($b['name'] ?? '') === mb_strtolower($name)) {
            return $i;
        }
    }
    return -1;
}

// Nombre de véhicules rattachés à une marque (insensible à la casse).
function count_vehicles_for_brand(string $name): int
{
    $n = 0;
    foreach (load_vehicles() as $v) {
        if (mb_strtolower(trim($v['brand'] ?? '')) === mb_strtolower($name)) {
            $n++;
        }
    }
    return $n;
}

// Quand une marque change (renommage et/ou nouveau logo), on répercute sur
// tous les véhicules concernés pour garder le site cohérent.
function propagate_brand_change(string $oldName, string $newName, string $newLogo): void
{
    $vehicles = load_vehicles();
    $changed = false;
    foreach ($vehicles as &$v) {
        if (mb_strtolower(trim($v['brand'] ?? '')) === mb_strtolower($oldName)) {
            $v['brand'] = $newName;
            if ($newLogo !== '') {
                $v['logo'] = $newLogo;
            }
            $changed = true;
        }
    }
    unset($v);
    if ($changed) {
        save_vehicles($vehicles);
    }
}

// Marque -> logo connu, déduit des véhicules existants (pré-remplissage).
function brand_logos(): array
{
    $map = [];
    foreach (load_vehicles() as $v) {
        $b = trim($v['brand'] ?? '');
        if ($b !== '' && !isset($map[$b]) && !empty($v['logo'])) {
            $map[$b] = $v['logo'];
        }
    }
    ksort($map);
    return $map;
}

// Liste des marques connues (triées).
function known_brands(): array
{
    $brands = [];
    foreach (load_vehicles() as $v) {
        $b = trim($v['brand'] ?? '');
        if ($b !== '') {
            $brands[$b] = true;
        }
    }
    $brands = array_keys($brands);
    sort($brands, SORT_NATURAL | SORT_FLAG_CASE);
    return $brands;
}

// Gestion de l'upload d'une image vers /assets. Renvoie le chemin relatif
// (ex: "assets/ma-voiture.webp") ou null si aucun fichier n'a été envoyé.
function handle_image_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Erreur lors de l'envoi de l'image.");
    }
    if ($f['size'] > 8 * 1024 * 1024) {
        throw new RuntimeException("Image trop lourde (8 Mo maximum).");
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException("Format non autorisé. Formats acceptés : " . implode(', ', $allowed) . ".");
    }

    $base = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($f['name'], PATHINFO_FILENAME));
    $base = trim((string) $base, '-');
    if ($base === '') {
        $base = 'vehicule';
    }

    $assetsDir = __DIR__ . '/../assets';
    $filename  = $base . '.' . $ext;
    $i = 1;
    while (file_exists($assetsDir . '/' . $filename)) {
        $filename = $base . '-' . $i . '.' . $ext;
        $i++;
    }

    if (!move_uploaded_file($f['tmp_name'], $assetsDir . '/' . $filename)) {
        throw new RuntimeException("Impossible d'enregistrer l'image sur le serveur.");
    }

    return 'assets/' . $filename;
}
