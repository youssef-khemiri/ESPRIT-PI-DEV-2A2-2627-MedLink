<?php
/**
 * Service de synchronisation inter-modules : module_assistance <-> rendezvous
 * - Stockage du lien (id_rdv <-> id_demande, callback_url, return_url) dans storage/assistance_links.json
 * - Envoi du callback POST JSON signé (X-MEDLINK-KEY + X-MEDLINK-SIGNATURE HMAC-SHA256)
 */
class AssistanceSync
{
    private static function linksFile(): string
    {
        $dir = defined('STORAGE_DIR') ? STORAGE_DIR : (__DIR__ . '/../storage');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir . '/assistance_links.json';
    }

    public static function saveLink(int $rdvId, array $meta): void
    {
        $links = self::getAllLinks();
        $links[(string) $rdvId] = array_merge([
            'id_rdv'       => (string) $rdvId,
            'id_demande'   => (int) ($meta['id_demande'] ?? 0),
            'id_pro'       => (string) ($meta['id_pro'] ?? ''),
            'callback_url' => !empty($meta['callback_url']) ? $meta['callback_url'] : DEFAULT_ASSISTANCE_CALLBACK_URL,
            'return_url'   => (string) ($meta['return_url'] ?? ''),
            'updated_at'   => date('Y-m-d H:i:s'),
        ], $meta);

        file_put_contents(
            self::linksFile(),
            json_encode($links, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public static function getLink(int $rdvId): ?array
    {
        $links = self::getAllLinks();
        return $links[(string) $rdvId] ?? null;
    }

    public static function getAllLinks(): array
    {
        $file = self::linksFile();
        if (!file_exists($file)) {
            return [];
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    /**
     * Envoie le callback signé au module_assistance
     * @param string $statutConfirmation 'confirmé' | 'annulé' | 'terminé'
     */
    public static function sendCallback(
        string $callbackUrl,
        int $idDemande,
        string $idProfessionnel,
        string $professionnelNom,
        int $idRdv,
        string $dateRdv,
        string $heureRdv,
        string $statutConfirmation = 'confirmé'
    ): array {
        $url = trim($callbackUrl) !== '' ? trim($callbackUrl) : DEFAULT_ASSISTANCE_CALLBACK_URL;
        $payload = [
            'id_demande'          => $idDemande,
            'id_professionnel'    => (string) $idProfessionnel,
            'professionnel_nom'   => $professionnelNom,
            'id_rdv'              => (string) $idRdv,
            'date_rdv'            => $dateRdv,
            'heure_rdv'           => substr($heureRdv, 0, 5),
            'statut_confirmation' => $statutConfirmation,
        ];

        $jsonBody  = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $signature = hash_hmac('sha256', (string) $jsonBody, MEDLINK_API_SECRET);

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'http_code' => 0, 'error' => 'Extension PHP cURL indisponible'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-MEDLINK-KEY: ' . MEDLINK_API_SECRET,
                'X-MEDLINK-SIGNATURE: ' . $signature,
            ],
            CURLOPT_POSTFIELDS     => $jsonBody,
        ]);

        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'ok'        => ($code >= 200 && $code < 300),
            'http_code' => $code,
            'response'  => $resp,
            'error'     => $err,
            'payload'   => $payload,
        ];
    }

    public static function verifyBookingToken(string $idDemande, string $idPro, string $token): bool
    {
        $expected = hash_hmac('sha256', $idDemande . ':' . $idPro, MEDLINK_API_SECRET);
        return $token !== '' && hash_equals($expected, $token);
    }
}
