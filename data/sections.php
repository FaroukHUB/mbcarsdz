<?php
// data/sections.php
// -----------------------------------------------------------------------------
// Sections de la page d'accueil par catégorie (SUV, Berlines, Citadines).
//
// data/sections.json stocke, pour chaque catégorie, la liste ordonnée des id de
// véhicules à afficher dans la section correspondante de l'accueil. Géré depuis
// l'onglet « Sections accueil » de l'admin. Si une catégorie est vide, l'accueil
// affiche automatiquement quelques véhicules de cette catégorie.
// -----------------------------------------------------------------------------

if (!function_exists('sections_json_path')) {

    function sections_json_path(): string
    {
        return __DIR__ . '/sections.json';
    }

    function load_sections(): array
    {
        $path = sections_json_path();
        if (!is_file($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    function load_section_ids(string $category): array
    {
        $sections = load_sections();
        $ids = $sections[$category] ?? [];
        return is_array($ids) ? $ids : [];
    }

    // Véhicules choisis pour la section d'une catégorie, dans l'ordre. [] si vide.
    function section_vehicles(array $vehicles, string $category): array
    {
        $ids = load_section_ids($category);
        if (empty($ids)) {
            return [];
        }
        $byId = [];
        foreach ($vehicles as $v) {
            if (isset($v['id']) && $v['id'] !== '') {
                $byId[(string) $v['id']] = $v;
            }
        }
        $out = [];
        foreach ($ids as $id) {
            if (isset($byId[(string) $id])) {
                $out[] = $byId[(string) $id];
            }
        }
        return $out;
    }
}
