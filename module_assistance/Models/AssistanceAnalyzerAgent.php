<?php
/**
 * Premier Agent IA : Assistant intelligent d'analyse des demandes MEDLink.
 * - Passe 1 : Analyse la demande, identifie profession, spécialité, mode d'intervention,
 *   extrait les contraintes et détecte les cas nécessitant une validation humaine.
 *   Ne pose jamais de diagnostic médical.
 * - Passe 2 : Compare et classe uniquement les professionnels vérifiés retournés par le module Rendez-vous.
 */
class AssistanceAnalyzerAgent {

    /**
     * Passe 1 : Analyse de la demande soumise par le patient.
     */
    public function analyzeRequest(array $demande, ?array $patient = null): array {
        $details = DemandeAssistance::decodeDetails($demande['details_json'] ?? null);
        $baseAnalysis = $this->ruleBasedAnalyze($demande, $details);

        if (empty($baseAnalysis['requires_rdv_search'])) {
            $baseAnalysis['source'] = 'rules';
            return $baseAnalysis;
        }

        $aiResult = $this->callGeminiAnalysis($demande, $details, $patient);
        if (is_array($aiResult)) {
            $merged = $this->mergeAnalysis($baseAnalysis, $aiResult);
            $merged['source'] = 'gemini+rules';
            return $merged;
        }

        $baseAnalysis['source'] = 'rules';
        return $baseAnalysis;
    }

    /**
     * Passe 2 : Comparaison et classement des professionnels retournés par `rendezvous`.
     * Utilise strictement les données vérifiées reçues du module Rendez-vous.
     */
    public function rankProfessionals(array $demande, array $analysis, array $rawProfessionals): array {
        if (empty($rawProfessionals)) {
            return [];
        }

        $targetProf = mb_strtolower(trim((string)($analysis['profession_recherchee'] ?? '')), 'UTF-8');
        $targetSpec = mb_strtolower(trim((string)($analysis['specialite'] ?? '')), 'UTF-8');
        $targetMode = mb_strtolower(trim((string)($analysis['mode_intervention'] ?? '')), 'UTF-8');
        $targetLoc  = mb_strtolower(trim((string)($analysis['localisation'] ?? ($demande['localisation'] ?? ''))), 'UTF-8');

        $scored = [];
        foreach ($rawProfessionals as $pro) {
            if (!is_array($pro) || empty($pro['id'])) {
                continue;
            }

            $score = 0;
            $reasons = [];

            $proProf = mb_strtolower(trim((string)($pro['profession'] ?? '')), 'UTF-8');
            $proSpec = mb_strtolower(trim((string)($pro['specialite'] ?? '')), 'UTF-8');
            $proZone = mb_strtolower(trim((string)($pro['zone_intervention'] ?? ($pro['localisation'] ?? ''))), 'UTF-8');
            $proService = mb_strtolower(trim((string)($pro['type_service'] ?? '')), 'UTF-8');
            $acceptsHome = !empty($pro['accepte_domicile']) || strpos($proService, 'domicile') !== false;
            $dispos = $pro['disponibilites'] ?? [];

            // 1. Correspondance profession (filtrage strict : uniquement la profession demandée)
            if ($targetProf !== '' && $proProf !== '') {
                $profMatch = (strpos($proProf, $targetProf) !== false || strpos($targetProf, $proProf) !== false);
                if (!$profMatch) {
                    continue;
                }
                $score += 40;
                $reasons[] = 'Profession adaptée';
            }

            // 2. Correspondance spécialité
            if ($targetSpec !== '' && $targetSpec !== 'générale' && $targetSpec !== 'aucune' && $proSpec !== '') {
                if (strpos($proSpec, $targetSpec) !== false || strpos($targetSpec, $proSpec) !== false) {
                    $score += 25;
                    $reasons[] = 'Spécialité correspondante';
                }
            } elseif ($targetSpec === '' || $targetSpec === 'générale' || $targetSpec === 'aucune') {
                $score += 10;
            }

            // 3. Mode d'intervention (domicile vs établissement)
            if ($targetMode === 'domicile') {
                if ($acceptsHome) {
                    $score += 20;
                    $reasons[] = 'Intervient à domicile';
                } else {
                    $score -= 15;
                }
            } elseif ($targetMode === 'etablissement') {
                $score += 15;
                $reasons[] = 'Accueil en établissement';
            } else {
                $score += 10;
            }

            // 4. Localisation / zone d'intervention
            if ($targetLoc !== '' && $proZone !== '') {
                $tokens = array_filter(preg_split('/[\s,;\/\-]+/u', $targetLoc), function ($t) {
                    return mb_strlen($t, 'UTF-8') >= 3;
                });
                foreach ($tokens as $tok) {
                    if (strpos($proZone, $tok) !== false) {
                        $score += 10;
                        $reasons[] = 'Zone géographique proche';
                        break;
                    }
                }
            }

            // 5. Disponibilités vérifiées
            if ((is_array($dispos) && !empty($dispos)) || (is_string($dispos) && trim($dispos) !== '')) {
                $score += 15;
                $reasons[] = 'Disponibilités confirmées';
            }

            $pro['match_score'] = max(0, min(100, $score));
            $pro['match_reasons'] = array_values(array_unique($reasons));
            $scored[] = $pro;
        }

        usort($scored, function ($a, $b) {
            return ($b['match_score'] ?? 0) <=> ($a['match_score'] ?? 0);
        });

        return $scored;
    }

    private function ruleBasedAnalyze(array $demande, array $details): array {
        $type = trim((string)($demande['type_assistance'] ?? ''));
        $desc = trim((string)($demande['description'] ?? ''));
        $loc  = trim((string)($demande['localisation'] ?? ''));
        $date = trim((string)($demande['date_demande'] ?? date('Y-m-d')));

        $heure = $details['heure_souhaitee']
            ?? $details['heure_rdv']
            ?? $details['heure_livraison']
            ?? $details['heure_depart']
            ?? '';

        $datePref = $details['date_souhaitee']
            ?? $details['date_rdv']
            ?? $details['date_transport']
            ?? $details['date_debut']
            ?? $date;

        $isMedical = true;
        $profession = 'Médecin';
        $specialite = 'Médecine générale';
        $mode = 'domicile';
        $requiresRdvSearch = false;
        $needsHuman = false;
        $validationReason = '';

        switch ($type) {
            case 'Soins infirmiers à domicile':
                $profession = 'Infirmier';
                $specialite = trim((string)($details['type_soin'] ?? 'Soins infirmiers'));
                $mode = 'domicile';
                $requiresRdvSearch = true;
                break;

            case 'Assistance à la rééducation':
                $profession = 'Kinésithérapeute';
                $specialite = trim((string)($details['type_reeducation'] ?? 'Rééducation fonctionnelle'));
                $mode = 'domicile';
                $requiresRdvSearch = true;
                break;

            case 'Accompagnement médical':
                $profession = 'Médecin';
                $specialite = trim((string)($details['type_rdv'] ?? 'Consultation médicale'));
                $mode = 'etablissement';
                // Envoyé au module Rendez-vous uniquement si le patient demande un accompagnement
                $hasAccomp = (($details['accompagnement_retour'] ?? '') === 'Oui')
                    || (($details['aide_mobilite'] ?? '') === 'Oui');
                $requiresRdvSearch = $hasAccomp;
                break;

            case 'Assistance à domicile':
                $isMedical = false;
                $profession = 'Assistant à domicile';
                $specialite = trim((string)($details['type_aide'] ?? 'Aide à domicile'));
                $mode = 'domicile';
                $requiresRdvSearch = true;
                break;

            case 'Transport médical':
                $profession = 'Service de transport médical';
                $specialite = trim((string)($details['type_transport'] ?? 'Transport sanitaire'));
                $mode = 'transport';
                $requiresRdvSearch = false;
                break;

            case 'Assistance sociale et accompagnement':
                $isMedical = false;
                $profession = 'Assistant social';
                $specialite = trim((string)($details['type_accompagnement'] ?? 'Accompagnement social'));
                $mode = 'domicile';
                $requiresRdvSearch = false;
                break;

            case 'Livraison de médicaments':
                $isMedical = false;
                $profession = 'Livraison de médicaments';
                $specialite = trim((string)($details['type_service'] ?? 'Livraison de médicaments'));
                $mode = 'domicile';
                $requiresRdvSearch = false;
                break;

            default:
                $needsHuman = true;
                $requiresRdvSearch = false;
                $validationReason = "Type d'assistance non standard nécessitant une vérification humaine.";
                break;
        }

        // Détection d'ambiguïté / demande incomplète
        if (mb_strlen($desc, 'UTF-8') < 8 && empty($details)) {
            $needsHuman = true;
            $validationReason = 'Description trop courte et aucun détail complémentaire fourni.';
        }

        $contraintes = [];
        foreach (['aide_mobilite', 'vehicule_adapte', 'fauteuil_roulant', 'accompagnateur', 'aller_retour', 'ordonnance_disponible', 'prescription_disponible', 'frequence', 'frequence_soins', 'frequence_seances', 'duree_intervention', 'duree_estimee'] as $ck) {
            if (!empty($details[$ck])) {
                $contraintes[$ck] = $details[$ck];
            }
        }

        return [
            'is_medical' => $isMedical,
            'requires_rdv_search' => $requiresRdvSearch,
            'profession_recherchee' => $profession,
            'specialite' => $specialite,
            'mode_intervention' => $mode,
            'localisation' => $loc,
            'date_souhaitee' => $datePref,
            'heure_souhaitee' => $heure,
            'contraintes' => $contraintes,
            'needs_human_validation' => $needsHuman,
            'validation_reason' => $validationReason,
            'summary' => "Orientation vers $profession ($specialite) — mode : $mode.",
            'disclaimer' => 'Analyse d\'orientation uniquement, sans diagnostic médical.',
        ];
    }

    private function callGeminiAnalysis(array $demande, array $details, ?array $patient): ?array {
        $apiKey = defined('AI_API_KEY') ? trim((string)AI_API_KEY) : '';
        $model  = defined('AI_MODEL') ? trim((string)AI_MODEL) : 'gemini-3.5-flash-lite';
        if ($apiKey === '' || !function_exists('curl_init')) {
            return null;
        }

        $prompt = "Tu es l'Agent IA d'orientation de la plateforme MEDLink. "
            . "Analyse cette demande d'assistance et réponds UNIQUEMENT en JSON valide (sans markdown).\n"
            . "RÈGLES STRICTES :\n"
            . "- Ne pose JAMAIS de diagnostic médical.\n"
            . "- Distingue demande médicale (is_medical=true) vs non médicale (is_medical=false).\n"
            . "- Identifie profession_recherchee UNIQUEMENT parmi : Infirmier, Kinésithérapeute, Médecin, Assistant à domicile.\n"
            . "- Identifie specialite (ex: Cardiologie, Soins infirmiers, Kinésithérapie motrice, Médecine générale...).\n"
            . "- mode_intervention doit être 'domicile', 'etablissement' ou 'transport'.\n"
            . "- Mets needs_human_validation=true si la demande est ambiguë, contradictoire, ou nécessite une évaluation professionnelle humaine.\n"
            . "Format JSON attendu : {\"is_medical\":bool,\"profession_recherchee\":string,\"specialite\":string,\"mode_intervention\":string,\"needs_human_validation\":bool,\"validation_reason\":string,\"summary\":string}\n\n"
            . "Données de la demande :\n"
            . json_encode([
                'type_assistance' => $demande['type_assistance'] ?? '',
                'description' => $demande['description'] ?? '',
                'localisation' => $demande['localisation'] ?? '',
                'priorite' => $demande['priorite'] ?? '',
                'details' => $details,
                'patient_age_info' => $patient['date_naissance'] ?? null,
            ], JSON_UNESCAPED_UNICODE);

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);
        $body = json_encode([
            'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 350],
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $code < 200 || $code >= 300) {
            return null;
        }
        $decoded = json_decode($raw, true);
        $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!is_string($text) || trim($text) === '') {
            return null;
        }
        $text = preg_replace('/^```json\s*|\s*```$/i', '', trim($text));
        $parsed = json_decode($text, true);
        return is_array($parsed) ? $parsed : null;
    }

    private function mergeAnalysis(array $base, array $ai): array {
        if (isset($ai['is_medical'])) $base['is_medical'] = (bool)$ai['is_medical'];
        $allowedProfs = ['Infirmier', 'Kinésithérapeute', 'Médecin', 'Assistant à domicile'];
        if (!empty($ai['profession_recherchee']) && in_array(trim((string)$ai['profession_recherchee']), $allowedProfs, true)) {
            $base['profession_recherchee'] = trim((string)$ai['profession_recherchee']);
        }
        if (!empty($ai['specialite'])) $base['specialite'] = trim((string)$ai['specialite']);
        if (in_array($ai['mode_intervention'] ?? '', ['domicile', 'etablissement', 'transport'], true)) {
            $base['mode_intervention'] = $ai['mode_intervention'];
        }
        if (!empty($ai['needs_human_validation'])) {
            $base['needs_human_validation'] = true;
            if (!empty($ai['validation_reason'])) {
                $base['validation_reason'] = trim((string)$ai['validation_reason']);
            }
        }
        if (!empty($ai['summary'])) {
            $base['summary'] = trim((string)$ai['summary']);
        }
        return $base;
    }
}
