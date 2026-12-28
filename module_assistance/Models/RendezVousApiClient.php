
<?php
/**
 * Client API REST sécurisé pour communiquer avec le module Rendez-vous (`rendezvous`).
 */
class RendezVousApiClient {

    public function searchProfessionals(array $payload): array {
        $url = defined('RDV_API_SEARCH_URL') ? trim((string)RDV_API_SEARCH_URL) : '';

        if ($url === '' || !function_exists('curl_init')) {
            return [
                'ok' => false,
                'professionals' => [],
                'error' => 'Client API ou URL du module Rendez-vous non configuré.',
            ];
        }

        $secret = defined('MEDLINK_API_SECRET') ? (string)MEDLINK_API_SECRET : '';

        if ($secret === '') {
            return [
                'ok' => false,
                'professionals' => [],
                'error' => 'Secret API MEDLink non configuré.',
            ];
        }

        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!is_string($jsonBody)) {
            return [
                'ok' => false,
                'professionals' => [],
                'error' => 'Impossible de préparer la requête API.',
            ];
        }

        $signature = hash_hmac('sha256', $jsonBody, $secret);
        $timeout = defined('RDV_API_TIMEOUT') ? (int)RDV_API_TIMEOUT : 8;

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json; charset=utf-8',
                'Accept: application/json',
                'X-MEDLINK-KEY: ' . $secret,
                'X-MEDLINK-SIGNATURE: ' . $signature,
            ],
        ]);

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if (!is_string($raw) || $raw === '' || $curlErr !== '') {
            return [
                'ok' => false,
                'professionals' => [],
                'error' => 'Module Rendez-vous injoignable (' . ($curlErr ?: 'aucune réponse') . ').',
            ];
        }

        $decoded = json_decode($raw, true);

        if ($httpCode < 200 || $httpCode >= 300 || !is_array($decoded)) {
            return [
                'ok' => false,
                'professionals' => [],
                'error' => 'Réponse invalide du module Rendez-vous (HTTP ' . $httpCode . ').',
            ];
        }

        $pros = $decoded['professionals'] ?? $decoded['data'] ?? [];

        if (!is_array($pros)) {
            $pros = [];
        }

        return [
            'ok' => true,
            'professionals' => $pros,
            'error' => null,
        ];
    }

    /**
     * Construit l'URL directe vers la fiche du professionnel dans le module `rendezvous`
     * sans réserver automatiquement (le patient confirme lui-même son créneau).
     */
    public static function buildBookingUrl(string $proId, int $demandeId, array $analysis = []): string {
        $base = defined('RDV_BOOKING_URL') ? (string)RDV_BOOKING_URL : '/rendezvous/index.php';
        $secret = defined('MEDLINK_API_SECRET') ? (string)MEDLINK_API_SECRET : '';

        $token = hash_hmac('sha256', $demandeId . ':' . $proId, $secret);

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        $returnUrl = $scheme . '://' . $host . BASE_URL
            . '/views/FrontOffice/assistance.php?entity=demande&action=show&id=' . $demandeId;

        $callbackUrl = $scheme . '://' . $host . BASE_URL
            . '/module_assistance/index.php?entity=rdv_sync&action=callback';

        $params = [
            'action' => 'book',
            'id_pro' => $proId,
            'id_demande' => $demandeId,
            'date' => (string)($analysis['date_souhaitee'] ?? ''),
            'heure' => (string)($analysis['heure_souhaitee'] ?? ''),
            'mode' => (string)($analysis['mode_intervention'] ?? ''),
            'return_url' => $returnUrl,
            'callback_url' => $callbackUrl,
            'token' => $token,
        ];

        $sep = strpos($base, '?') === false ? '?' : '&';

        return $base . $sep . http_build_query($params);
    }

    /**
     * Vérifie obligatoirement la clé API et la signature HMAC.
     */
    public static function verifySignature(string $rawBody, string $providedKey, string $providedSig): bool {
        $secret = defined('MEDLINK_API_SECRET') ? (string)MEDLINK_API_SECRET : '';

        // Refuser si une information de sécurité est absente.
        if ($secret === '' || $providedKey === '' || $providedSig === '') {
            return false;
        }

        // Vérifier la clé API.
        if (!hash_equals($secret, $providedKey)) {
            return false;
        }

        // Vérifier la signature du corps exact de la requête.
        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $providedSig);
    }
}
