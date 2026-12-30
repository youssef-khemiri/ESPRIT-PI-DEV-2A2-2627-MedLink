<?php

/**
 * Service Assistant IA Intelligent MEDLINK (Propulsé par Google Gemini API + Base en direct)
 */
class GeminiAssistant
{
    public static function ask(
        string $message,
        string $localisation,
        array $history,
        array $medecins,
        array $roles,
        array $config
    ): array {
        $apiKey = trim($config['gemini_api_key'] ?? '');
        $model  = trim($config['gemini_model'] ?? 'gemini-2.5-flash') ?: 'gemini-2.5-flash';

        $context = self::buildPlatformContext($localisation, $medecins, $roles);

        if ($apiKey !== '' && function_exists('curl_init')) {
            $geminiReply = self::callGemini($apiKey, $model, $message, $history, $context);
            if ($geminiReply !== null) {
                return [
                    'reply'    => $geminiReply,
                    'provider' => 'gemini',
                ];
            }
        }

        // Repli intelligent multi-domaines si la clé API Gemini n'est pas encore renseignée
        return [
            'reply'    => self::smartFallback($message, $localisation, $medecins, $roles, $apiKey === ''),
            'provider' => 'fallback',
        ];
    }

    private static function buildPlatformContext(string $localisation, array $medecins, array $roles): string
    {
        $lines = [
            "Tu es MediBot (Assistant Santé & Orientation MEDLINK), une IA médicale bienveillante, cultivée, polyvalente et très intelligente qui répond en français à TOUTES les questions de l'utilisateur (santé, symptômes, nutrition, psychologie, premiers secours, bien-être, fonctionnement de la plateforme MEDLINK, réclamations, ou même questions générales).",
            "Règles importantes :",
            "- Réponds toujours avec clarté, chaleur humaine, précision et conseils concrets et structurés.",
            "- Pour les questions médicales, donne des conseils utiles et prudents (hydratation, repos, surveillance, quand consulter) et rappelle d'appeler le SAMU (190 en Tunisie) en cas d'urgence vitale.",
            "- Si l'utilisateur veut signaler un problème ou déposer une réclamation, indique-lui qu'il peut cliquer sur l'onglet « Réclamation » juste en haut du chatbot.",
            "- Voici l'état en temps réel de la base MEDLINK (zone actuelle utilisateur : " . ($localisation !== '' ? $localisation : 'non précisée') . ") :",
        ];

        $lines[] = "MÉDECINS ENREGISTRÉS :";
        if (empty($medecins)) {
            $lines[] = "- Aucun médecin enregistré actuellement.";
        } else {
            foreach ($medecins as $m) {
                $stat = ((int) $m['disponible'] === 1) ? 'DISPONIBLE' : 'Indisponible';
                $hd = substr($m['heure_debut'] ?? '08:30', 0, 5);
                $hf = substr($m['heure_fin'] ?? '17:30', 0, 5);
                $lines[] = "- " . TunisiaHelper::formatDrName($m['prenom'], $m['nom'])
                    . " | Spécialité: {$m['specialite']} | Zone: {$m['localisation']} ({$m['adresse_cabinet']}) | Statut: {$stat} | Dispo: {$hd}-{$hf} ({$m['jours_dispo']}) | Tarif: {$m['tarif']} DT | Tél: +216 {$m['telephone']}";
            }
        }

        $lines[] = "RÔLES MÉDICAUX (Infirmier, Aide-soignant, Sage-femme, Psychologue, Nutritionniste) :";
        if (empty($roles)) {
            $lines[] = "- Aucun rôle médical enregistré actuellement.";
        } else {
            foreach ($roles as $r) {
                $stat = ((int) $r['disponible'] === 1) ? 'DISPONIBLE' : 'Indisponible';
                $hd = substr($r['heure_debut'] ?? '08:00', 0, 5);
                $hf = substr($r['heure_fin'] ?? '19:00', 0, 5);
                $lines[] = "- {$r['prenom']} {$r['nom']} ({$r['role_type']} - {$r['service']}) | Zone: {$r['localisation']} | Statut: {$stat} | Dispo: {$hd}-{$hf} ({$r['jours_dispo']}) | Tarif: {$r['tarif']} DT";
            }
        }

        return implode("\n", $lines);
    }

    private static function callGemini(
        string $apiKey,
        string $model,
        string $message,
        array $history,
        string $systemContext
    ): ?string {
        $contents = [];
        foreach (array_slice($history, -8) as $turn) {
            $role = ($turn['role'] ?? 'user') === 'model' ? 'model' : 'user';
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text !== '') {
                $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
            }
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemContext]],
            ],
            'contents'         => $contents,
            'generationConfig' => [
                'temperature'     => 0.7,
                'maxOutputTokens' => 700,
            ],
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300 || !$raw) {
            return null;
        }

        $json = json_decode($raw, true);
        $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }

    private static function smartFallback(
        string $text,
        string $localisation,
        array $medecins,
        array $roles,
        bool $missingKey
    ): string {
        $clean = mb_strtolower(trim($text), 'UTF-8');
        $clean = strtr($clean, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);

        // Chercher un praticien dispo
        $dispoMeds = array_values(array_filter($medecins, static fn($m) => (int) $m['disponible'] === 1));
        $dispoRoles = array_values(array_filter($roles, static fn($r) => (int) $r['disponible'] === 1));

        $orient = '';
        if (!empty($dispoMeds)) {
            $m = $dispoMeds[0];
            $orient = " 💡 Praticien disponible : " . TunisiaHelper::formatDrName($m['prenom'], $m['nom'])
                . " ({$m['specialite']}, {$m['localisation']}, Dispo à partir de " . substr($m['heure_debut'] ?? '08:30', 0, 5) . ").";
        } elseif (!empty($dispoRoles)) {
            $r = $dispoRoles[0];
            $orient = " 💡 Professionnel disponible : {$r['prenom']} {$r['nom']} ({$r['role_type']}, {$r['localisation']}).";
        }

        if (preg_match('/^(bonjour|salut|bonsoir|coucou|hello|hey|slm|salam|cc)/i', $clean)) {
            return "Bonjour ! Je suis MediBot, votre assistant IA MEDLINK. Je peux répondre à toutes vos questions de santé, nutrition, psychologie, prise de rendez-vous ou enregistrer une réclamation." . $orient;
        }

        if (str_contains($clean, 'poitrine') || str_contains($clean, 'coeur') || str_contains($clean, 'respir') || str_contains($clean, 'urgence') || str_contains($clean, 'malaise') || str_contains($clean, 'saignement')) {
            return "⚠️ Si vous ressentez une douleur thoracique, un essoufflement important, un malaise ou un saignement abondant, appelez immédiatement le SAMU (190 en Tunisie) ou rendez-vous aux urgences les plus proches. Ne restez pas seul(e).";
        }

        if (str_contains($clean, 'nutrition') || str_contains($clean, 'regime') || str_contains($clean, 'poids') || str_contains($clean, 'manger') || str_contains($clean, 'diabete') || str_contains($clean, 'anemie') || str_contains($clean, 'aliment')) {
            return "🥗 En nutrition : privilégiez des repas équilibrés (légumes de saison, protéines maigres, céréales complètes), buvez 1,5L à 2L d'eau/jour et limitez les sucres rapides. Pour un bilan personnalisé, vous pouvez réserver avec un Nutritionniste dans notre section Rôles Médicaux." . $orient;
        }

        if (str_contains($clean, 'tete') || str_contains($clean, 'migraine') || str_contains($clean, 'vertige')) {
            return "Reposez-vous dans une pièce calme et sombre, hydratez-vous régulièrement et évitez les écrans. Si la douleur est brutale, inhabituelle ou s'accompagne de fièvre/troubles visuels, consultez rapidement un médecin." . $orient;
        }

        if (str_contains($clean, 'fievre') || str_contains($clean, 'grippe') || str_contains($clean, 'rhume') || str_contains($clean, 'toux') || str_contains($clean, 'gorge')) {
            return "Hydratez-vous beaucoup (eau, infusions), reposez-vous et surveillez votre température toutes les 4 heures. Si la fièvre dépasse 39°C ou dure plus de 48h, prenez rendez-vous en présentiel ou par WhatsApp." . $orient;
        }

        if (str_contains($clean, 'ventre') || str_contains($clean, 'estomac') || str_contains($clean, 'nausee') || str_contains($clean, 'diarrhee')) {
            return "Buvez de l'eau par petites gorgées, adoptez une alimentation douce (riz, compote, bouillon) et évitez le café/épices pendant 24h. Consultez sans délai en cas de douleur aiguë ou fièvre." . $orient;
        }

        if (str_contains($clean, 'stress') || str_contains($clean, 'anxiet') || str_contains($clean, 'triste') || str_contains($clean, 'psy') || str_contains($clean, 'sommeil') || str_contains($clean, 'fatigue')) {
            return "Prenez soin de votre santé mentale : essayez la respiration 4-6 (inspirez 4s, expirez 6s), aérez votre esprit et parlez-en. Vous pouvez aussi consulter un Psychologue sur MEDLINK en présentiel ou par WhatsApp." . $orient;
        }

        if (str_contains($clean, 'map') || str_contains($clean, 'carte') || str_contains($clean, 'adresse') || str_contains($clean, 'cabinet') || str_contains($clean, 'ou')) {
            return "📍 Vous pouvez localiser chaque cabinet sur notre carte interactive directement sur la page d'accueil (section « Carte des Cabinets »), filtrer par zone et lancer l'itinéraire Google Maps en un clic." . $orient;
        }

        if (str_contains($clean, 'reclamation') || str_contains($clean, 'plainte') || str_contains($clean, 'probleme') || str_contains($clean, 'bug')) {
            return "Je suis désolé pour ce désagrément ! Cliquez sur l'onglet « 📝 Réclamation » en haut de cette fenêtre de chat pour envoyer directement votre réclamation à l'administrateur MEDLINK.";
        }

        if (str_contains($clean, 'rdv') || str_contains($clean, 'rendez') || str_contains($clean, 'calendrier') || str_contains($clean, 'clara')) {
            return "Pour réserver : choisissez un médecin ou rôle médical (Infirmier, Aide-soignant, Sage-femme, Psychologue, Nutritionniste), sélectionnez un créneau libre sur le calendrier et validez ! Clara transmet aussitôt un message WhatsApp professionnel au praticien." . $orient;
        }

        $keyHint = $missingKey
            ? "\n\n(💡 Astuce Admin : ajoutez votre clé API Google Gemini gratuite dans Administration > Configuration Clara & IA pour activer le mode IA générative complète sur n'importe quel sujet.)"
            : "";

        return "Voici mon conseil par rapport à votre demande (« " . mb_strimwidth(trim($text), 0, 80, '...') . " ») : restez attentif(ve) à l'évolution de votre situation, hydratez-vous bien et n'hésitez pas à consulter un professionnel MEDLINK (en cabinet ou par WhatsApp)." . $orient . $keyHint;
    }
}
