<?php
// data/brands.php
// -----------------------------------------------------------------------------
// Liste des marques pour la navigation du site, déduite automatiquement du
// catalogue (data/vehicles.json). Dès qu'un véhicule d'une nouvelle marque est
// ajouté depuis l'admin, la marque apparaît toute seule dans les menus.
// -----------------------------------------------------------------------------

if (!function_exists('mb_nav_brands')) {

    /**
     * Renvoie la liste des marques présentes dans le catalogue, sous la forme :
     *   [ ['name' => 'Audi', 'label' => 'Audi', 'logo' => 'assets/Audi.webp'], ... ]
     * triée par ordre alphabétique (du libellé affiché).
     */
    function mb_nav_brands(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $path = __DIR__ . '/vehicles.json';
        $all  = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];

        // Libellés "jolis" pour quelques marques (sinon on affiche le nom tel quel).
        $labels = [
            'vw'    => 'Volkswagen',
            'bmw'   => 'BMW',
            'kia'   => 'Kia',
            'seat'  => 'SEAT',
            'skoda' => 'Škoda',
            'suv'   => 'SUV',
        ];

        $brands = [];
        foreach ($all as $v) {
            $name = trim($v['brand'] ?? '');
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower($name);
            if (!isset($brands[$key])) {
                $brands[$key] = [
                    'name'  => $name,
                    'label' => $labels[$key] ?? $name,
                    'logo'  => $v['logo'] ?? '',
                ];
            }
        }

        uasort($brands, static function ($a, $b) {
            return strnatcasecmp($a['label'], $b['label']);
        });

        $cache = array_values($brands);
        return $cache;
    }
}
