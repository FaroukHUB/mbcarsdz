<?php
// data/brands.php
// -----------------------------------------------------------------------------
// Gestion des marques.
//
// Les marques sont stockées dans data/brands.json (nom, libellé affiché, logo)
// et gérées depuis l'onglet « Marques » de l'admin.
//
// Le menu du site (« Rechercher par marque ») n'affiche que les marques qui ont
// au moins un véhicule en stock.
// -----------------------------------------------------------------------------

if (!function_exists('brands_json_path')) {

    function brands_json_path(): string
    {
        return __DIR__ . '/brands.json';
    }

    function load_brands(): array
    {
        $path = brands_json_path();
        if (!is_file($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    // Logo associé à une marque (recherche insensible à la casse). '' si inconnu.
    function brand_logo_for(string $name): string
    {
        foreach (load_brands() as $b) {
            if (mb_strtolower($b['name'] ?? '') === mb_strtolower($name)) {
                return $b['logo'] ?? '';
            }
        }
        return '';
    }

    // Libellé affiché d'une marque (insensible à la casse). Le nom brut sinon.
    function brand_label_for(string $name): string
    {
        foreach (load_brands() as $b) {
            if (mb_strtolower($b['name'] ?? '') === mb_strtolower($name)) {
                return ($b['label'] ?? '') !== '' ? $b['label'] : $name;
            }
        }
        return $name;
    }

    // Compte les véhicules par marque (clé = nom de marque en minuscules).
    function brand_vehicle_counts(): array
    {
        $path = __DIR__ . '/vehicles.json';
        $vehicles = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        $counts = [];
        foreach ($vehicles as $v) {
            $k = mb_strtolower(trim($v['brand'] ?? ''));
            if ($k !== '') {
                $counts[$k] = ($counts[$k] ?? 0) + 1;
            }
        }
        return $counts;
    }

    /**
     * Marques à afficher dans la navigation : celles qui ont au moins un véhicule.
     * Renvoie [ ['name'=>, 'label'=>, 'logo'=>], ... ] trié par libellé.
     */
    function mb_nav_brands(): array
    {
        $counts = brand_vehicle_counts();
        $nav = [];
        $seen = [];

        foreach (load_brands() as $b) {
            $name = trim($b['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $k = mb_strtolower($name);
            if (($counts[$k] ?? 0) > 0) {
                $nav[] = [
                    'name'  => $name,
                    'label' => ($b['label'] ?? '') !== '' ? $b['label'] : $name,
                    'logo'  => $b['logo'] ?? '',
                ];
                $seen[$k] = true;
            }
        }

        // Sécurité : marques présentes dans les véhicules mais absentes de brands.json.
        $path = __DIR__ . '/vehicles.json';
        $vehicles = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        foreach ($vehicles as $v) {
            $name = trim($v['brand'] ?? '');
            $k = mb_strtolower($name);
            if ($name !== '' && empty($seen[$k])) {
                $nav[] = ['name' => $name, 'label' => $name, 'logo' => $v['logo'] ?? ''];
                $seen[$k] = true;
            }
        }

        usort($nav, static function ($a, $b) {
            return strnatcasecmp($a['label'], $b['label']);
        });

        return $nav;
    }
}
