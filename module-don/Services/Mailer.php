<?php
/**
 * Service d'envoi d'emails (SMTP autonome ou PHP mail()).
 * Aucune dépendance externe requise.
 */
class Mailer
{
    /**
     * Envoie un email de notification de changement de statut au donateur.
     * Retourne ['statut' => 'envoye'|'non_configure'|'erreur', 'detail' => string].
     */
    public static function sendStatusNotification(
        string $to,
        string $titreDon,
        string $nouveauStatut,
        string $statutLabel,
        string $commentaire = ''
    ): array {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['statut' => 'aucun_email', 'detail' => 'Adresse email absente ou invalide.'];
        }

        $subject = '[MEDLink Dons] Mise à jour de votre don : ' . $statutLabel;
        $html    = self::buildHtmlBody($titreDon, $nouveauStatut, $statutLabel, $commentaire);
        $plain   = self::buildTextBody($titreDon, $nouveauStatut, $statutLabel, $commentaire);

        if (defined('MAIL_HOST') && trim((string)MAIL_HOST) !== '') {
            return self::sendSmtp($to, $subject, $html, $plain);
        }

        // Vérifie si sendmail_path ou un serveur local sur le port 25/1025 est actif avant mail()
        $sendmail = trim((string)ini_get('sendmail_path'));
        $iniHost  = trim((string)ini_get('SMTP'));
        $iniPort  = (int)ini_get('smtp_port');

        $localServerUp = false;
        if ($sendmail !== '') {
            $localServerUp = true;
        } elseif ($iniHost !== '' && $iniPort > 0) {
            $probe = @fsockopen($iniHost, $iniPort, $errno, $errstr, 0.8);
            if ($probe) {
                fclose($probe);
                $localServerUp = true;
            }
        }

        if (!$localServerUp) {
            return [
                'statut' => 'non_configure',
                'detail' => 'SMTP non configuré dans config.php (notification interne enregistrée).',
            ];
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . self::encodeHeader((string)MAIL_FROM_NAME) . ' <' . MAIL_FROM . '>',
        ];

        $ok = @mail($to, self::encodeHeader($subject), $html, implode("\r\n", $headers));
        if ($ok) {
            return ['statut' => 'envoye', 'detail' => 'Email envoyé via mail() à ' . $to];
        }

        return ['statut' => 'erreur', 'detail' => "Échec de l'envoi via mail()."];
    }

    private static function sendSmtp(string $to, string $subject, string $html, string $plain): array
    {
        $host       = (string)MAIL_HOST;
        $port       = (int)MAIL_PORT;
        $encryption = strtolower((string)MAIL_ENCRYPTION);
        $user       = trim((string)MAIL_USER);
        $pass       = (string)MAIL_PASS;
        if (stripos($host, 'gmail.com') !== false) {
            $pass = str_replace(' ', '', $pass);
        }
        // Compte SMTP renseigné sans mot de passe : inutile de tenter une connexion qui échouera
        if ($user !== '' && $pass === '') {
            return [
                'statut' => 'non_configure',
                'detail' => 'Mot de passe SMTP (MAIL_PASS) vide dans config.php : notification interne enregistrée.',
            ];
        }
        $from       = trim((string)MAIL_FROM);
        $fromName   = (string)MAIL_FROM_NAME;

        $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);

        $fp = @stream_socket_client($remote, $errno, $errstr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return ['statut' => 'erreur', 'detail' => "Connexion SMTP impossible ($errstr)"];
        }

        stream_set_timeout($fp, 8);

        try {
            self::expect($fp, 220);
            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            self::cmd($fp, 'EHLO ' . $ehloHost, 250);

            if ($encryption === 'tls') {
                self::cmd($fp, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Échec STARTTLS');
                }
                self::cmd($fp, 'EHLO ' . $ehloHost, 250);
            }

            if ($user !== '') {
                self::cmd($fp, 'AUTH LOGIN', 334);
                self::cmd($fp, base64_encode($user), 334);
                self::cmd($fp, base64_encode($pass), 235);
            }

            self::cmd($fp, 'MAIL FROM:<' . $from . '>', 250);
            self::cmd($fp, 'RCPT TO:<' . $to . '>', 250);
            self::cmd($fp, 'DATA', 354);

            $boundary  = '=_Medlink_' . bin2hex(random_bytes(12));
            $domain    = str_contains($from, '@') ? substr(strrchr($from, '@'), 1) : 'medlink.local';
            $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';

            $headers = [
                'Date: ' . date('r'),
                'Message-ID: ' . $messageId,
                'From: ' . self::encodeHeader($fromName) . ' <' . $from . '>',
                'Reply-To: ' . $from,
                'To: <' . $to . '>',
                'Subject: ' . self::encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $mimeBody = implode("\r\n", $headers) . "\r\n\r\n"
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plain))
                . '--' . $boundary . "\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($html))
                . '--' . $boundary . "--\r\n.";

            fwrite($fp, $mimeBody . "\r\n");
            $dataAck = self::expect($fp, 250);
            self::cmd($fp, 'QUIT', 221);
            fclose($fp);

            return ['statut' => 'envoye', 'detail' => 'Email SMTP envoyé à ' . $to . ' (' . trim($dataAck) . ')'];
        } catch (Throwable $ex) {
            if (is_resource($fp)) {
                @fclose($fp);
            }
            return ['statut' => 'erreur', 'detail' => $ex->getMessage()];
        }
    }

    private static function cmd($fp, string $command, int $expectedCode): void
    {
        fwrite($fp, $command . "\r\n");
        self::expect($fp, $expectedCode);
    }

    private static function expect($fp, int $expectedCode): string
    {
        $response = '';
        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new RuntimeException('Erreur SMTP (' . $code . ') : ' . trim($response));
        }
        return $response;
    }

    private static function buildTextBody(
        string $titreDon,
        string $nouveauStatut,
        string $statutLabel,
        string $commentaire
    ): string {
        $introMap = [
            'accepte'    => "Bonne nouvelle ! Votre don a été validé par l'administrateur et est désormais visible comme accepté sur MEDLink.",
            'refuse'     => "Votre publication de don n'a pas été retenue lors de la validation par l'administrateur.",
            'distribue'  => "Votre don a été marqué comme distribué. Merci infiniment pour votre générosité !",
            'en_attente' => "Votre don a été replacé en attente d'examen par l'administrateur.",
        ];
        $intro = $introMap[$nouveauStatut] ?? 'Le statut de votre don a été mis à jour.';

        $text = "Bonjour,\n\n"
            . $intro . "\n\n"
            . "Don concerné : " . $titreDon . "\n"
            . "Nouveau statut : " . $statutLabel . "\n";

        if (trim($commentaire) !== '') {
            $text .= "\nMessage de l'administrateur :\n" . $commentaire . "\n";
        }

        return $text . "\n-- \nMEDLink - Module Dons\n";
    }

    private static function encodeHeader(string $str): string
    {
        return '=?UTF-8?B?' . base64_encode($str) . '?=';
    }

    private static function buildHtmlBody(
        string $titreDon,
        string $nouveauStatut,
        string $statutLabel,
        string $commentaire
    ): string {
        $colors = [
            'accepte'    => '#28a76a',
            'refuse'     => '#FF5A4E',
            'distribue'  => '#141B2D',
            'en_attente' => '#E8A317',
        ];
        $badgeColor = $colors[$nouveauStatut] ?? '#141B2D';

        $introMap = [
            'accepte'    => "Bonne nouvelle ! Votre don a été validé par l'administrateur et est désormais visible comme accepté sur MEDLink.",
            'refuse'     => "Votre publication de don n'a pas été retenue lors de la validation par l'administrateur.",
            'distribue'  => "Votre don a été marqué comme distribué. Merci infiniment pour votre générosité !",
            'en_attente' => "Votre don a été replacé en attente d'examen par l'administrateur.",
        ];
        $intro = $introMap[$nouveauStatut] ?? 'Le statut de votre don a été mis à jour.';

        $commentBlock = '';
        if (trim($commentaire) !== '') {
            $commentBlock = '<div style="margin-top:16px;padding:12px 14px;background:#F4F1EA;border-left:4px solid #FF5A4E;border-radius:4px;">'
                . '<strong style="color:#141B2D;display:block;margin-bottom:4px;">Message de l\'administrateur :</strong>'
                . '<span style="color:#141B2D;">' . nl2br(htmlspecialchars($commentaire, ENT_QUOTES, 'UTF-8')) . '</span>'
                . '</div>';
        }

        return '<!DOCTYPE html><html lang="fr"><body style="margin:0;padding:24px;background:#F4F1EA;font-family:Arial,sans-serif;color:#141B2D;">'
            . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #E9E4D8;">'
            . '<div style="background:#141B2D;color:#F4F1EA;padding:20px 24px;">'
            . '<h1 style="margin:0;font-size:22px;">MED<span style="color:#FF5A4E;">Link</span> · Gestion des dons</h1>'
            . '</div>'
            . '<div style="padding:24px;">'
            . '<p style="margin-top:0;font-size:15px;">Bonjour,</p>'
            . '<p style="font-size:14px;line-height:1.6;">' . htmlspecialchars($intro, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<div style="margin:18px 0;padding:14px 16px;border:1px solid #E9E4D8;border-radius:8px;">'
            . '<div style="font-size:12px;color:#5F6678;text-transform:uppercase;letter-spacing:1px;">Don concerné</div>'
            . '<div style="font-size:17px;font-weight:bold;margin:4px 0 10px;">' . htmlspecialchars($titreDon, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<span style="display:inline-block;padding:4px 12px;border-radius:4px;font-size:12px;font-weight:bold;color:#ffffff;background:' . $badgeColor . ';">'
            . htmlspecialchars($statutLabel, ENT_QUOTES, 'UTF-8') . '</span>'
            . '</div>'
            . $commentBlock
            . '<p style="margin-top:22px;font-size:12px;color:#5F6678;">Cet email a été envoyé automatiquement par la plateforme solidaire MEDLink.</p>'
            . '</div></div></body></html>';
    }
}
