<?php
// data/vehicles.php
// -----------------------------------------------------------------------------
// Chargeur de la liste des véhicules.
//
// Les véhicules sont désormais stockés dans data/vehicles.json et gérés depuis
// l'espace d'administration (/admin). Ce fichier lit ce JSON et reconstruit les
// mêmes variables qu'avant ($vehicles et $vehicleSelectOptions), pour que toutes
// les pages du site continuent de fonctionner sans modification.
//
// Champs de chaque véhicule : brand, model, full_name, price, image, logo, category
// -----------------------------------------------------------------------------

$vehiclesJsonPath = __DIR__ . '/vehicles.json';

$vehicles = [];
if (is_file($vehiclesJsonPath)) {
    $decoded = json_decode((string) file_get_contents($vehiclesJsonPath), true);
    if (is_array($decoded)) {
        $vehicles = $decoded;
    }
}

// -----------------------------------------------------------------------------
// Tableau dérivé pour les formulaires : liste des options de sélection de véhicule
// Clé = identifiant numérique, valeur = nom complet du véhicule
// À utiliser dans les <select> de formulaire (home, contact, etc.)
// -----------------------------------------------------------------------------

$vehicleSelectOptions = [];
foreach ($vehicles as $index => $v) {
    $vehicleSelectOptions[$index + 1] = $v['full_name'] ?? '';
}
