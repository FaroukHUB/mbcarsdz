<?php
// data/selection.php
// -----------------------------------------------------------------------------
// « Notre sélection » : véhicules mis en avant sur la page d'accueil.
//
// On stocke dans data/selection.json la liste ordonnée des identifiants (id) des
// véhicules choisis depuis l'onglet « Notre sélection » de l'admin.
// -----------------------------------------------------------------------------

if (!function_exists('selection_json_path')) {

    function selection_json_path(): string
    {
        return __DIR__ . '/selection.json';
    }

    // Liste ordonnée des id de véhicules sélectionnés.
    function load_selection_ids(): array
    {
        $path = selection_json_path();
        if (!is_file($path)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    // Renvoie les véhicules sélectionnés, dans l'ordre choisi.
    function selected_vehicles(array $vehicles): array
    {
        $ids = load_selection_ids();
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
