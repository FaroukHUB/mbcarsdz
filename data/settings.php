<?php
// data/settings.php
// -----------------------------------------------------------------------------
// Paramètres du site (coordonnées, réseaux sociaux) modifiables depuis l'admin.
//
// Les valeurs par défaut ci-dessous correspondent au contenu actuel du site :
// tant que rien n'est enregistré dans data/settings.json, le site reste
// identique. Dès que l'admin enregistre, data/settings.json prend le dessus.
// -----------------------------------------------------------------------------

if (!function_exists('settings_json_path')) {

    function settings_json_path(): string
    {
        return __DIR__ . '/settings.json';
    }

    function site_settings_defaults(): array
    {
        return [
            'whatsapp'  => '213656697788',
            'phones'    => [
                '+213 656 69 77 88',
                '+213 560 98 95 43',
                '+213 560 98 94 83',
                '+213 560 98 95 41',
            ],
            'email'     => 'contact@mbcarsdzrouiba.com',
            'address'   => 'Rouiba, Alger',
            'hours'     => 'Ouvert 7j/7 — 24h/24',
            'facebook'  => 'https://www.facebook.com/MBcarsdzrouiba',
            'instagram' => 'https://www.instagram.com/mbcarsdzrouiba',
            'snapchat'  => 'https://www.snapchat.com/add/MBcarsdzrouiba',
            'tiktok'    => 'https://www.tiktok.com/@mb.carsdzrouiba',
            'twitter'   => 'https://twitter.com/MBcarsdzrouiba',
        ];
    }

    function site_settings(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $settings = site_settings_defaults();
        $path = settings_json_path();
        if (is_file($path)) {
            $saved = json_decode((string) file_get_contents($path), true);
            if (is_array($saved)) {
                $settings = array_merge($settings, $saved);
            }
        }
        $cache = $settings;
        return $settings;
    }

    // Valeur d'un paramètre (scalaire).
    function site_setting(string $key, string $default = ''): string
    {
        $s = site_settings();
        $v = $s[$key] ?? $default;
        return is_string($v) ? $v : $default;
    }

    // Liste des numéros de téléphone (chaînes d'affichage).
    function site_phones(): array
    {
        $s = site_settings();
        $phones = $s['phones'] ?? [];
        if (is_string($phones)) {
            $phones = preg_split('/\r\n|\r|\n/', $phones);
        }
        return array_values(array_filter(array_map('trim', (array) $phones), fn($p) => $p !== ''));
    }

    // Transforme un numéro affiché en lien tel: (garde chiffres et +).
    function site_tel(string $phone): string
    {
        return 'tel:' . preg_replace('/[^\d+]/', '', $phone);
    }

    // Numéro de téléphone principal au format tel: (1er de la liste).
    function site_primary_tel(): string
    {
        $phones = site_phones();
        return $phones ? site_tel($phones[0]) : 'tel:+213656697788';
    }

    // Lien WhatsApp (avec message optionnel).
    function site_wa_url(string $text = ''): string
    {
        $num = preg_replace('/\D/', '', site_setting('whatsapp', '213656697788'));
        $url = 'https://wa.me/' . $num;
        if ($text !== '') {
            $url .= '?text=' . rawurlencode($text);
        }
        return $url;
    }
}
