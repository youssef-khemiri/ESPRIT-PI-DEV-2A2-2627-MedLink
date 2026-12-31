<?php

/**
 * Service de communication professionnelle de Clara (Secrétaire Médicale MEDLINK)
 * - Rédaction d'un message formel secrétaire ↔ médecin / rôle médical
 * - Envoi automatique et direct par WhatsApp en arrière-plan dès la confirmation du RDV
 *   (Green-API, UltraMsg, Meta WhatsApp Cloud API, CallMeBot, Pont Node.js local ou Webhook)
 */
class ClaraMessenger
{
    public static function buildMessages(array $rdv, array $praticien, array $config, bool $isUpdate = false): array
    {
        $isMedecin   = !empty($praticien['specialite']);
        $salutation  = $isMedecin
            ? 'Cher/Chère ' . TunisiaHelper::formatDrName($praticien['prenom'], $praticien['nom'])
            : 'Cher/Chère ' . trim(($praticien['prenom'] ?? '') . ' ' . ($praticien['nom'] ?? '')) . ' (' . ($praticien['role_type'] ?? 'Praticien') . ')';

        $dateFr      = TunisiaHelper::formatFrenchDate($rdv['date_rdv']);
        $heure       = str_replace(':', 'h', substr($rdv['heure_rdv'], 0, 5));
        $modeLabel   = ($rdv['type_consultation'] ?? 'presentiel') === 'whatsapp'
            ? 'Téléconsultation en ligne par WhatsApp'
            : 'Consultation en présentiel (au cabinet / domicile)';

        $patientTel  = TunisiaHelper::formatDisplayPhone($rdv['patient_telephone']);
        $instructions = !empty($praticien['instructions_secretaire'])
            ? $praticien['instructions_secretaire']
            : ($config['instructions_globales'] ?? '');

        $actionTitle = $isUpdate
            ? 'Modification d\'un rendez-vous patient'
            : 'Nouvelle demande de rendez-vous patient';

        $waMessage = "Bonjour {$salutation},\n"
            . "Je suis Clara, votre secrétaire médicale sur la plateforme MEDLINK.\n\n"
            . "📌 *{$actionTitle}*\n"
            . "J'ai l'honneur de vous informer qu'un(e) patient(e) sollicite une consultation auprès de vous aux coordonnées suivantes :\n\n"
            . "🗓️ *Jour du rendez-vous :* {$dateFr}\n"
            . "⏰ *Heure prévue :* {$heure}\n"
            . "🏥 *Modalité :* {$modeLabel}\n\n"
            . "👤 *Informations du patient :*\n"
            . "• Nom complet : {$rdv['patient_nom']}\n"
            . "• Téléphone / WhatsApp : {$patientTel}\n"
            . "• Email : {$rdv['patient_email']}\n"
            . "• Zone / Localisation : {$rdv['patient_localisation']}\n\n"
            . "🩺 *Cas clinique / Motif exposé par le patient :*\n"
            . "{$rdv['motif']}\n\n"
            . ($instructions !== '' ? "📋 *Consigne rappelée au patient :* {$instructions}\n\n" : '')
            . "Merci de bien vouloir confirmer votre disponibilité ou de me transmettre toute consigne complémentaire pour le patient.\n\n"
            . "Bien confraternellement,\n"
            . ($config['nom_secretaire'] ?? 'Clara — Secrétaire Médicale MEDLINK');

        $pratWaPhone = TunisiaHelper::formatWhatsAppNumber($praticien['telephone']);
        $waUrl       = $pratWaPhone !== '' ? ('https://wa.me/' . $pratWaPhone . '?text=' . rawurlencode($waMessage)) : '';

        return [
            'phone'   => $pratWaPhone,
            'message' => $waMessage,
            'url'     => $waUrl,
        ];
    }

    public static function dispatch(array $rdv, array $praticien, array $config, bool $isUpdate = false): array
    {
        $payload = self::buildMessages($rdv, $praticien, $config, $isUpdate);

        $waApiResult = self::sendWhatsAppDirect(
            $payload['phone'],
            $payload['message'],
            $config,
            $praticien['display_name'] ?? '',
            $rdv['patient_nom'] ?? ''
        );

        return [
            'phone'             => $payload['phone'],
            'message'           => $payload['message'],
            'url'               => $payload['url'],
            'whatsapp_api_sent' => $waApiResult['sent'],
            'whatsapp_api_msg'  => $waApiResult['message'],
            'whatsapp_provider' => $config['whatsapp_api_provider'] ?? 'none',
        ];
    }

    /**
     * Test direct depuis le Back Office pour vérifier l'envoi WhatsApp automatique
     */
    public static function testDispatch(string $testPhone, array $config): array
    {
        $dummyPrat = [
            'prenom'     => 'Test',
            'nom'        => 'MEDLINK',
            'specialite' => 'Vérification WhatsApp',
            'telephone'  => $testPhone,
        ];
        $dummyRdv = [
            'date_rdv'             => date('Y-m-d', strtotime('+1 day')),
            'heure_rdv'            => '10:00:00',
            'type_consultation'    => 'presentiel',
            'patient_nom'          => 'Patient Test MEDLINK',
            'patient_telephone'    => '20123456',
            'patient_email'        => 'patient@medlink.tn',
            'patient_localisation' => 'Tunis',
            'motif'                => 'Test d\'envoi automatique WhatsApp par Clara sans intervention manuelle.',
        ];

        $payload = self::buildMessages($dummyRdv, $dummyPrat, $config, false);
        $waRes   = self::sendWhatsAppDirect($payload['phone'], $payload['message'], $config, 'Test MEDLINK', 'Admin');

        return [
            'phone'   => $payload['phone'],
            'wa_sent' => $waRes['sent'],
            'wa_msg'  => $waRes['message'],
        ];
    }

    private static function sendWhatsAppDirect(
        string $phone,
        string $message,
        array $config,
        string $praticienName = '',
        string $patientName = ''
    ): array {
        if ($phone === '') {
            return ['sent' => false, 'message' => 'Numéro WhatsApp du praticien invalide ou manquant.'];
        }

        if (!function_exists('curl_init')) {
            return ['sent' => false, 'message' => 'Extension PHP cURL requise pour l\'envoi automatique WhatsApp.'];
        }

        $provider = $config['whatsapp_api_provider'] ?? 'none';
        $instance = trim((string) ($config['whatsapp_api_instance'] ?? ''));
        $token    = trim((string) ($config['whatsapp_api_token'] ?? ''));

        // 1. Pont WhatsApp local Node.js (ex: http://127.0.0.1:3001/send)
        if ($provider === 'local_bridge') {
            $bridgeUrl = $instance !== '' ? $instance : 'http://127.0.0.1:3001/send';
            $ch = curl_init($bridgeUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS     => json_encode([
                    'phone'     => $phone,
                    'message'   => $message,
                    'praticien' => $praticienName,
                    'patient'   => $patientName,
                ], JSON_UNESCAPED_UNICODE),
            ]);
            $resp = curl_exec($ch);
            $err  = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $json = is_string($resp) ? json_decode($resp, true) : null;
            if ($code >= 200 && $code < 300 && is_array($json) && !empty($json['ok'])) {
                return ['sent' => true, 'message' => "Message WhatsApp envoyé automatiquement par Clara au +{$phone} (Pont WhatsApp local)."];
            }
            $reason = is_array($json) && !empty($json['error']) ? $json['error'] : ($err ?: "Serveur WhatsApp local arrêté (HTTP {$code})");
            return ['sent' => false, 'message' => "Pont WhatsApp local indisponible ({$reason})."];
        }

        // 2. Green-API (https://green-api.com - QR scan unique, gratuit développeur)
        if ($provider === 'greenapi') {
            if ($instance === '' || $token === '') {
                return ['sent' => false, 'message' => 'Green-API sélectionnée mais idInstance ou apiTokenInstance manquant dans Back Office.'];
            }
            $url = "https://api.green-api.com/waInstance{$instance}/sendMessage/{$token}";
            $ch  = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_POSTFIELDS     => json_encode([
                    'chatId'  => $phone . '@c.us',
                    'message' => $message,
                ], JSON_UNESCAPED_UNICODE),
            ]);
            $resp = curl_exec($ch);
            $err  = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $json = is_string($resp) ? json_decode($resp, true) : null;
            if ($code >= 200 && $code < 300 && is_array($json) && !empty($json['idMessage'])) {
                return ['sent' => true, 'message' => "Message WhatsApp envoyé automatiquement et directement au +{$phone} via Green-API."];
            }
            return ['sent' => false, 'message' => "Échec Green-API (" . ($err ?: "HTTP {$code}") . ")."];
        }

        // 3. UltraMsg (https://ultramsg.com - QR scan unique)
        if ($provider === 'ultramsg') {
            if ($instance === '' || $token === '') {
                return ['sent' => false, 'message' => 'UltraMsg sélectionné mais Instance ID ou Token manquant dans Back Office.'];
            }
            $ch = curl_init("https://api.ultramsg.com/{$instance}/messages/chat");
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_POSTFIELDS     => http_build_query([
                    'token' => $token,
                    'to'    => '+' . $phone,
                    'body'  => $message,
                ]),
            ]);
            $resp = curl_exec($ch);
            $err  = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $json = is_string($resp) ? json_decode($resp, true) : null;
            if ($code >= 200 && $code < 300 && is_array($json) && empty($json['error']) && (($json['sent'] ?? '') === 'true' || !empty($json['id']))) {
                return ['sent' => true, 'message' => "Message WhatsApp envoyé automatiquement et directement au +{$phone} via UltraMsg."];
            }
            $apiErr = is_array($json) && !empty($json['error'])
                ? (is_string($json['error']) ? $json['error'] : json_encode($json['error']))
                : ($err ?: "HTTP {$code}");
            return ['sent' => false, 'message' => "Échec UltraMsg ({$apiErr})."];
        }

        // 4. Meta WhatsApp Cloud API officielle
        if ($provider === 'meta_cloud') {
            if ($instance === '' || $token === '') {
                return ['sent' => false, 'message' => 'Meta Cloud API sélectionnée mais Phone Number ID ou Access Token manquant.'];
            }
            $url = "https://graph.facebook.com/v20.0/{$instance}/messages";
            $ch  = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $token,
                ],
                CURLOPT_POSTFIELDS     => json_encode([
                    'messaging_product' => 'whatsapp',
                    'recipient_type'    => 'individual',
                    'to'                => $phone,
                    'type'              => 'text',
                    'text'              => ['preview_url' => false, 'body' => $message],
                ], JSON_UNESCAPED_UNICODE),
            ]);
            $resp = curl_exec($ch);
            $err  = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $json = is_string($resp) ? json_decode($resp, true) : null;
            if ($code >= 200 && $code < 300 && is_array($json) && !empty($json['messages'][0]['id'])) {
                return ['sent' => true, 'message' => "Message WhatsApp envoyé automatiquement et directement au +{$phone} via Meta Cloud API."];
            }
            $metaErr = $json['error']['message'] ?? ($err ?: "HTTP {$code}");
            return ['sent' => false, 'message' => "Échec Meta Cloud API ({$metaErr})."];
        }

        // 5. CallMeBot
        if ($provider === 'callmebot') {
            if ($token === '') {
                return ['sent' => false, 'message' => 'CallMeBot sélectionné mais API Key manquante.'];
            }
            $url = 'https://api.callmebot.com/whatsapp.php?phone=' . urlencode('+' . $phone)
                . '&text=' . urlencode($message)
                . '&apikey=' . urlencode($token);
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 12]);
            $resp = (string) curl_exec($ch);
            $err  = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 200 && $code < 300 && (stripos($resp, 'queued') !== false || stripos($resp, 'sent') !== false)) {
                return ['sent' => true, 'message' => "Message WhatsApp envoyé automatiquement au +{$phone} via CallMeBot."];
            }
            return ['sent' => false, 'message' => "Échec CallMeBot (" . ($err ?: trim(strip_tags($resp))) . ")."];
        }

        // 6. Webhook HTTP personnalisé
        if ($provider === 'webhook') {
            if (!filter_var($instance, FILTER_VALIDATE_URL)) {
                return ['sent' => false, 'message' => 'Webhook WhatsApp sélectionné mais URL invalide.'];
            }
            $headers = ['Content-Type: application/json'];
            if ($token !== '') {
                $headers[] = 'Authorization: Bearer ' . $token;
            }
            $ch = curl_init($instance);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_POSTFIELDS     => json_encode([
                    'phone'      => $phone,
                    'phone_e164' => '+' . $phone,
                    'praticien'  => $praticienName,
                    'patient'    => $patientName,
                    'message'    => $message,
                ], JSON_UNESCAPED_UNICODE),
            ]);
            $resp = curl_exec($ch);
            $err  = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 200 && $code < 300 && $resp !== false) {
                return ['sent' => true, 'message' => "Message WhatsApp envoyé automatiquement au +{$phone} via Webhook."];
            }
            return ['sent' => false, 'message' => "Échec Webhook (" . ($err ?: "HTTP {$code}") . ")."];
        }

        return [
            'sent'    => false,
            'message' => "Aucune passerelle WhatsApp expéditrice connectée dans Back Office > Config Clara (le message destiné au +{$phone} est enregistré en base).",
        ];
    }
}
