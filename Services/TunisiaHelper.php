<?php

class TunisiaHelper
{
    public static function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (strlen($digits) === 11 && str_starts_with($digits, '216')) {
            $digits = substr($digits, 3);
        } elseif (strlen($digits) === 13 && str_starts_with($digits, '00216')) {
            $digits = substr($digits, 5);
        }
        return $digits;
    }

    public static function isValidTunisianPhone(string $digits): bool
    {
        return preg_match('/^\d{8}$/', $digits) === 1;
    }

    public static function formatWhatsAppNumber(string $raw): string
    {
        $digits = self::normalizePhone($raw);
        return strlen($digits) === 8 ? ('216' . $digits) : $digits;
    }

    public static function formatDisplayPhone(string $raw): string
    {
        $digits = self::normalizePhone($raw);
        if (strlen($digits) === 8) {
            return '+216 ' . substr($digits, 0, 2) . ' ' . substr($digits, 2, 3) . ' ' . substr($digits, 5, 3);
        }
        return $digits;
    }

    public static function formatDrName(string $prenom, string $nom): string
    {
        $p = trim($prenom);
        $n = trim($nom);
        $prefix = (stripos($p, 'Dr ') === 0 || stripos($p, 'Dr.') === 0) ? '' : 'Dr ';
        return $prefix . $p . ' ' . $n;
    }

    public static function formatFrenchDate(string $dateYmd): string
    {
        $ts = strtotime($dateYmd);
        if ($ts === false) {
            return $dateYmd;
        }
        $jours = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        $mois  = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $j = $jours[(int) date('w', $ts)];
        $d = date('d', $ts);
        $m = $mois[(int) date('n', $ts)];
        $y = date('Y', $ts);
        return "{$j} {$d} {$m} {$y}";
    }

    /**
     * Géocodage automatique complet pour toute adresse tunisienne :
     * 1) Décodage Google Plus Code (ex: V5MM+MJ9) si présent dans l'adresse
     * 2) Géocodage réel OpenStreetMap Nominatim + Photon (filtré strictement Tunisie)
     * 3) Repli précis sur les quartiers et villes tunisiennes
     */
    public static function geocodeAddress(string $adresse, string $localisation, int $seed = 0): array
    {
        $adresse      = trim($adresse);
        $localisation = trim($localisation);

        // Référence géographique du quartier / ville en Tunisie
        [$refLat, $refLng] = self::resolveCoordinates($localisation, null, null, 0, $adresse);

        // 1. Détection et décodage de Google Plus Code (Open Location Code)
        if ($adresse !== '' && preg_match('/\b([23456789CFGHJMPQRVWX]{4,8}\+[23456789CFGHJMPQRVWX]{2,5})\b/i', $adresse, $m)) {
            $decoded = self::decodePlusCode($m[1], $refLat, $refLng);
            if ($decoded !== null && self::isInTunisia($decoded[0], $decoded[1])) {
                return [
                    'lat'    => round($decoded[0], 6),
                    'lng'    => round($decoded[1], 6),
                    'approx' => false,
                    'source' => 'pluscode',
                    'label'  => "Plus Code ({$m[1]})",
                ];
            }
        }

        // 2. Requêtes progressives classées du plus précis (rue/quartier) au plus général (ville)
        [$specificQueries, $cityQueries] = self::buildGeocodeQueries($adresse, $localisation);

        if (function_exists('curl_init')) {
            // 2a. Essayer d'abord chaque requête spécifique sur Nominatim puis Photon
            foreach ($specificQueries as $q) {
                $hit = self::queryNominatim($q);
                if ($hit !== null && !self::isGenericCityResult($hit['label'], $localisation)) {
                    return [
                        'lat'    => $hit['lat'],
                        'lng'    => $hit['lng'],
                        'approx' => false,
                        'source' => 'nominatim',
                        'label'  => $hit['label'],
                    ];
                }
                $hit = self::queryPhoton($q, $refLat, $refLng);
                if ($hit !== null) {
                    return [
                        'lat'    => $hit['lat'],
                        'lng'    => $hit['lng'],
                        'approx' => false,
                        'source' => 'photon',
                        'label'  => $hit['label'],
                    ];
                }
            }
        }

        // 3. Repli précis sur dictionnaire quartiers tunisiens (si quartier précis détecté dans l'adresse)
        [$lat, $lng, $approx, $matchedKey] = self::resolveCoordinatesWithKey($localisation, $seed, $adresse);
        if ($matchedKey !== '' && !in_array($matchedKey, ['tunis', 'ariana', 'ben arous', 'manouba', 'sousse', 'sfax', 'nabeul', 'bizerte'], true)) {
            return [
                'lat'    => $lat,
                'lng'    => $lng,
                'approx' => false,
                'source' => 'neighborhood',
                'label'  => ucwords($matchedKey) . ($localisation !== '' ? " ({$localisation})" : ''),
            ];
        }

        // 4. Sinon géocodage ville via Nominatim/Photon ou dictionnaire
        if (function_exists('curl_init')) {
            foreach ($cityQueries as $q) {
                $hit = self::queryNominatim($q) ?? self::queryPhoton($q, $refLat, $refLng);
                if ($hit !== null) {
                    return [
                        'lat'    => $hit['lat'],
                        'lng'    => $hit['lng'],
                        'approx' => true,
                        'source' => 'nominatim-city',
                        'label'  => $hit['label'],
                    ];
                }
            }
        }

        return [
            'lat'    => $lat,
            'lng'    => $lng,
            'approx' => $approx,
            'source' => 'dictionary',
            'label'  => trim($adresse !== '' ? "{$adresse} ({$localisation})" : $localisation),
        ];
    }

    /**
     * Coordonnées GPS tunisiennes par défaut selon le quartier / ville si latitude/longitude absentes
     */
    public static function resolveCoordinates(string $localisation, $lat = null, $lng = null, int $seed = 0, string $adresse = ''): array
    {
        if ($lat !== null && $lat !== '' && $lng !== null && $lng !== '') {
            return [(float) $lat, (float) $lng, false];
        }
        [$resolvedLat, $resolvedLng, $approx] = self::resolveCoordinatesWithKey($localisation, $seed, $adresse);
        return [$resolvedLat, $resolvedLng, $approx];
    }

    private static function resolveCoordinatesWithKey(string $localisation, int $seed = 0, string $adresse = ''): array
    {

        // Quartiers précis en premier, puis grandes villes
        $places = [
            'centre urbain nord' => [36.8465, 10.1955],
            'urbain nord'        => [36.8465, 10.1955],
            'golden towers'      => [36.8458, 10.1965],
            'la gazelle'         => [36.8895, 10.1845],
            'el ghazela'         => [36.8895, 10.1845],
            'ghazela'            => [36.8895, 10.1845],
            'borj louzir'        => [36.8825, 10.2055],
            'ennasr'             => [36.8615, 10.1635],
            'menzah'             => [36.8452, 10.1680],
            'manar'              => [36.8390, 10.1480],
            'mutuelleville'      => [36.8260, 10.1710],
            'montplaisir'        => [36.8170, 10.1865],
            'lafayette'          => [36.8105, 10.1815],
            'cite olympique'     => [36.8365, 10.1835],
            'charguia'           => [36.8425, 10.2095],
            'lac 2'              => [36.8445, 10.2680],
            'lac 1'              => [36.8335, 10.2335],
            'berges du lac'      => [36.8375, 10.2360],
            'lac'                => [36.8375, 10.2360],
            'aouina'             => [36.8575, 10.2580],
            'soukra'             => [36.8850, 10.2450],
            'sokra'              => [36.8850, 10.2450],
            'raoued'             => [36.9520, 10.1870],
            'gammarth'           => [36.9170, 10.2890],
            'sidi bou said'      => [36.8687, 10.3417],
            'marsa'              => [36.8782, 10.3247],
            'carthage'           => [36.8529, 10.3233],
            'kram'               => [36.8330, 10.3120],
            'goulette'           => [36.8185, 10.3050],
            'bardo'              => [36.8092, 10.1406],
            'mourouj'            => [36.7330, 10.2140],
            'ezzahra'            => [36.7439, 10.3083],
            'rades'              => [36.7681, 10.2753],
            'hammam lif'         => [36.7287, 10.3416],
            'megrine'            => [36.7708, 10.2364],
            'ariana'             => [36.8625, 10.1956],
            'ben arous'          => [36.7531, 10.2189],
            'manouba'            => [36.8080, 10.0972],
            'tunis'              => [36.8065, 10.1815],
            'bizerte'            => [37.2744, 9.8739],
            'nabeul'             => [36.4561, 10.7376],
            'hammamet'           => [36.4000, 10.6167],
            'kantaoui'           => [35.8920, 10.5940],
            'sousse'             => [35.8256, 10.6084],
            'monastir'           => [35.7779, 10.8262],
            'mahdia'             => [35.5047, 11.0622],
            'sakiet ezzit'       => [34.7980, 10.7740],
            'sfax'               => [34.7406, 10.7603],
            'kairouan'           => [35.6781, 10.0963],
            'gabes'              => [33.8815, 10.0982],
            'medenine'           => [33.3549, 10.5055],
            'djerba'             => [33.8076, 10.8451],
            'gafsa'              => [34.4250, 8.7842],
            'tozeur'             => [33.9197, 8.1335],
            'beja'               => [36.7256, 9.1817],
            'jendouba'           => [36.5011, 8.7802],
            'kef'                => [36.1742, 8.7049],
            'zaghouan'           => [36.4029, 10.1429],
            'siliana'            => [36.0849, 9.3708],
            'kasserine'          => [35.1676, 8.8365],
            'sidi bouzid'        => [35.0382, 9.4849],
            'tataouine'          => [32.9297, 10.4518],
            'kebili'             => [33.7044, 8.9690],
        ];

        $haystack   = self::normalizeGeoText(trim($adresse . ' ' . $localisation));
        $matchedKey = '';
        $base       = [36.8065, 10.1815]; // Tunis par défaut
        foreach ($places as $name => $coords) {
            if (str_contains($haystack, $name)) {
                $base       = $coords;
                $matchedKey = $name;
                break;
            }
        }

        if ($seed === 0) {
            return [$base[0], $base[1], true, $matchedKey];
        }

        // Léger décalage déterministe uniquement quand plusieurs cabinets sans GPS précis partagent la même zone
        $offsetLat = (($seed % 7) - 3) * 0.0014;
        $offsetLng = ((($seed * 3) % 7) - 3) * 0.0018;

        return [round($base[0] + $offsetLat, 6), round($base[1] + $offsetLng, 6), true, $matchedKey];
    }

    private static function isGenericCityResult(string $displayName, string $localisation): bool
    {
        $cleanDisplay = self::normalizeGeoText($displayName);
        $cleanCity    = trim(preg_replace('/\b(tunisie|tunisia)\b/', '', self::normalizeGeoText($localisation)), " ,");
        // Si Nominatim renvoie juste la capitale "Bab Bhar, Tunis" sans match réel sur la rue
        return $cleanCity !== '' && str_contains($cleanDisplay, 'باب بحر');
    }

    private static function buildGeocodeQueries(string $adresse, string $localisation): array
    {
        $specific = [];
        $cityOnly = [];
        $city     = trim(preg_replace('/\b(tunisie|tunisia)\b/i', '', $localisation));
        $city     = trim($city, " ,\t\n\r");

        // Nettoyer les détails d'étage / bloc / bureau / plus code qui bloquent souvent Nominatim
        $cleanedAddr = preg_replace('/\b(bloc|bureau|bur\.?|etage|étage|apt\.?|appartement|porte|n°|immeuble|imm\.?|résidence|residence)\s*[a-z0-9\.\-\/]*/iu', '', $adresse);
        $cleanedAddr = preg_replace('/\b[23456789CFGHJMPQRVWX]{4,8}\+[23456789CFGHJMPQRVWX]{2,5}\b/i', '', (string) $cleanedAddr);
        $cleanedAddr = preg_replace('/\s*,\s*,+/', ', ', (string) $cleanedAddr);
        $cleanedAddr = trim((string) preg_replace('/\s+/', ' ', $cleanedAddr), " ,");

        if ($adresse !== '') {
            $specific[] = $city !== '' ? "{$adresse}, {$city}, Tunisia" : "{$adresse}, Tunisia";
        }
        if ($cleanedAddr !== '' && $cleanedAddr !== $adresse) {
            $specific[] = $city !== '' ? "{$cleanedAddr}, {$city}, Tunisia" : "{$cleanedAddr}, Tunisia";
        }

        if ($cleanedAddr !== '') {
            $parts = array_values(array_filter(array_map('trim', explode(',', $cleanedAddr)), static fn($p) => mb_strlen($p) >= 3));
            // Filtrer 'Tunisie' / 'Tunisia' et la ville seule de la fin
            $meaningful = array_values(array_filter($parts, static function ($p) use ($city) {
                $low = mb_strtolower($p, 'UTF-8');
                return $low !== 'tunisie' && $low !== 'tunisia' && ($city === '' || strcasecmp($p, $city) !== 0);
            }));

            if (count($meaningful) >= 2) {
                $tail2      = implode(', ', array_slice($meaningful, -2));
                $specific[] = $city !== '' ? "{$tail2}, {$city}, Tunisia" : "{$tail2}, Tunisia";
            }
            if (count($meaningful) >= 1) {
                $last       = end($meaningful);
                $specific[] = $city !== '' ? "{$last}, {$city}, Tunisia" : "{$last}, Tunisia";
            }
        }

        if ($city !== '') {
            $cityOnly[] = "{$city}, Tunisia";
        }

        return [
            array_values(array_unique(array_filter($specific))),
            array_values(array_unique(array_filter($cityOnly))),
        ];
    }

    private static function queryNominatim(string $query): ?array
    {
        $url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=tn&q=' . urlencode($query);
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_USERAGENT      => 'MEDLINK-Tunisia/1.0',
        ]);
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300 || !is_string($raw)) {
            return null;
        }
        $arr = json_decode($raw, true);
        if (!is_array($arr) || empty($arr[0]['lat']) || empty($arr[0]['lon'])) {
            return null;
        }
        $lat = (float) $arr[0]['lat'];
        $lng = (float) $arr[0]['lon'];
        if (!self::isInTunisia($lat, $lng)) {
            return null;
        }
        return [
            'lat'   => round($lat, 6),
            'lng'   => round($lng, 6),
            'label' => (string) ($arr[0]['display_name'] ?? $query),
        ];
    }

    private static function queryPhoton(string $query, float $refLat, float $refLng): ?array
    {
        $url = 'https://photon.komoot.io/api/?limit=3&lat=' . $refLat . '&lon=' . $refLng
            . '&bbox=7.4,30.2,11.7,37.6&q=' . urlencode($query);
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_USERAGENT      => 'MEDLINK-Tunisia/1.0',
        ]);
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300 || !is_string($raw)) {
            return null;
        }
        $json = json_decode($raw, true);
        if (empty($json['features']) || !is_array($json['features'])) {
            return null;
        }

        foreach ($json['features'] as $feat) {
            $cc     = strtoupper((string) ($feat['properties']['countrycode'] ?? ''));
            $coords = $feat['geometry']['coordinates'] ?? null;
            if (!is_array($coords) || count($coords) < 2) {
                continue;
            }
            $lng = (float) $coords[0];
            $lat = (float) $coords[1];
            if (($cc === '' || $cc === 'TN') && self::isInTunisia($lat, $lng)) {
                $props = $feat['properties'] ?? [];
                $label = implode(', ', array_filter([
                    $props['name'] ?? '',
                    $props['street'] ?? '',
                    $props['locality'] ?? '',
                    $props['city'] ?? '',
                ]));
                return [
                    'lat'   => round($lat, 6),
                    'lng'   => round($lng, 6),
                    'label' => $label !== '' ? $label : $query,
                ];
            }
        }
        return null;
    }

    /**
     * Décodage pur PHP d'un Google Plus Code (Open Location Code) complet ou raccourci
     */
    private static function decodePlusCode(string $code, float $refLat, float $refLng): ?array
    {
        $alpha   = '23456789CFGHJMPQRVWX';
        $code    = strtoupper(trim($code));
        $plusPos = strpos($code, '+');
        if ($plusPos === false || $plusPos > 8) {
            return null;
        }

        // Compléter un Plus Code raccourci (ex: V5MM+MJ9) grâce à la latitude/longitude de référence
        if ($plusPos < 8) {
            $padPairs = intdiv(8 - $plusPos, 2);
            if ((8 - $plusPos) % 2 !== 0) {
                return null;
            }
            $pref = '';
            $vLat = $refLat + 90.0;
            $vLng = $refLng + 180.0;
            $res  = [20.0, 1.0, 0.05];
            for ($i = 0; $i < $padPairs; $i++) {
                $dLat = max(0, min(19, (int) floor($vLat / $res[$i])));
                $dLng = max(0, min(19, (int) floor($vLng / $res[$i])));
                $vLat -= $dLat * $res[$i];
                $vLng -= $dLng * $res[$i];
                $pref .= $alpha[$dLat] . $alpha[$dLng];
            }
            $code = $pref . $code;
        }

        $clean = str_replace('+', '', $code);
        if (strlen($clean) < 8) {
            return null;
        }

        $latLo = -90.0;
        $lngLo = -180.0;
        $step  = 20.0;
        $pairCount = min(10, strlen($clean));

        for ($i = 0; $i < $pairCount; $i += 2) {
            $dLat = strpos($alpha, $clean[$i]);
            $dLng = strpos($alpha, $clean[$i + 1]);
            if ($dLat === false || $dLng === false) {
                return null;
            }
            $latLo += $dLat * $step;
            $lngLo += $dLng * $step;
            if ($i < 8) {
                $step /= 20.0;
            }
        }

        $latHi = $latLo + $step;
        $lngHi = $lngLo + $step;

        if (strlen($clean) > 10) {
            $gLat = $step;
            $gLng = $step;
            for ($k = 10; $k < strlen($clean); $k++) {
                $idx = strpos($alpha, $clean[$k]);
                if ($idx === false) {
                    return null;
                }
                $gLat /= 5.0;
                $gLng /= 4.0;
                $row = intdiv($idx, 4);
                $col = $idx % 4;
                $latLo += $row * $gLat;
                $lngLo += $col * $gLng;
            }
            $latHi = $latLo + $gLat;
            $lngHi = $lngLo + $gLng;
        }

        $lat = ($latLo + $latHi) / 2.0;
        $lng = ($lngLo + $lngHi) / 2.0;

        if ($plusPos < 8) {
            $regionRes = pow(20.0, 2 - intdiv(8 - $plusPos, 2));
            $half      = $regionRes / 2.0;
            if ($lat - $refLat > $half) {
                $lat -= $regionRes;
            } elseif ($lat - $refLat < -$half) {
                $lat += $regionRes;
            }
            if ($lng - $refLng > $half) {
                $lng -= $regionRes;
            } elseif ($lng - $refLng < -$half) {
                $lng += $regionRes;
            }
        }

        return [$lat, $lng];
    }

    private static function isInTunisia(float $lat, float $lng): bool
    {
        return $lat >= 30.0 && $lat <= 37.65 && $lng >= 7.4 && $lng <= 11.75;
    }

    private static function normalizeGeoText(string $text): string
    {
        $clean = mb_strtolower($text, 'UTF-8');
        return strtr($clean, [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'à' => 'a', 'â' => 'a',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u',
            'ç' => 'c',
        ]);
    }
}
