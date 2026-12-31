<?php
declare(strict_types=1);

/**
 * Service d'appel réel à l'API IA côté serveur (chatbot et génération de bilans).
 */
final class AiService
{
    private const LABELS_FREQ = [
        0 => 'Jamais (0/3)',
        1 => 'Rarement (1/3)',
        2 => 'Souvent (2/3)',
        3 => 'Très souvent (3/3)',
    ];

    public function isConfigured(): bool
    {
        return defined('APPLE_AI_API_KEY') && APPLE_AI_API_KEY !== '';
    }

    /**
     * Échange conversationnel multi-tours avec le chatbot APPLE.
     */
    public function chat(string $message, array $history = [], string $mode = 'parler'): string
    {
        $this->assertConfigured();

        $modeInstructions = [
            'parler' => 'Mode actif : "Je veux parler". Privilégie l’écoute active, la reformulation bienveillante et les questions ouvertes douces.',
            'detendre' => 'Mode actif : "Je veux me détendre". Propose des exercices simples de respiration, d’ancrage sensoriel ou de relaxation courte.',
            'conseil' => 'Mode actif : "Je cherche un conseil". Donne des repères pratiques, concrets et progressifs de bien-être quotidien.',
            'bilan' => 'Mode actif : "Je veux comprendre mon bilan". Aide à comprendre les termes généraux d’un bilan ou d’un score de manière pédagogique, sans jamais poser de diagnostic.',
        ];
        $modeNote = $modeInstructions[$mode] ?? $modeInstructions['parler'];

        $messages = [
            [
                'role' => 'system',
                'content' => 'Tu es un assistant intelligent, bienveillant et polyvalent de soutien et d’information en santé mentale sur la plateforme MEDLINK. '
                    . $modeNote . ' '
                    . 'Comprends précisément chaque question posée par l’utilisateur et réponds-y de manière directe, structurée, naturelle et intelligente, dans la même langue que l’utilisateur (français, arabe ou anglais). '
                    . 'Ne donne jamais de réponse générique toute faite : adapte-toi au contexte exact de la question. '
                    . 'Ne pose jamais de diagnostic médical, ne prescris jamais de traitement ou de médicament et ne prétends jamais remplacer un psychologue ou un médecin. '
                    . 'Encourage à consulter un professionnel de santé si la difficulté persiste. '
                    . 'Si la personne exprime une détresse aiguë, un danger immédiat, des idées suicidaires ou l’envie de se faire du mal, invite-la avec tact à contacter immédiatement les services d’urgence locaux (en Tunisie : SAMU 190), ainsi qu’une personne de confiance, sans rester seule. '
                    . 'Reste concis, chaleureux et utile.',
            ],
        ];

        $recent = array_slice($history, -12);
        foreach ($recent as $turn) {
            if (!is_array($turn)) {
                continue;
            }
            $role = $turn['role'] ?? '';
            $content = trim((string)($turn['content'] ?? ''));
            if (!in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }
            $messages[] = [
                'role' => $role,
                'content' => mb_substr($content, 0, 1500),
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        return $this->callCompletion($messages, 0.5, 550);
    }

    /**
     * Génère un bilan structuré à partir des réponses du test et du score calculé.
     *
     * @return array{niveaustress:string,etatpsychologique:string,interpretation:string,recommandation:string}
     */
    public function generateBilan(array $test, int $score): array
    {
        // Sans clé d'API, le bilan est rédigé par le site à partir de règles : rien n'est envoyé à l'extérieur.
        if (!$this->isConfigured()) {
            return $this->bilanAutomatique($test, $score);
        }

        $prompt = "Voici les résultats d'un questionnaire de bien-être psychologique (échelle de 0 à 3 par question, score total calculé côté serveur : {$score}/18) :\n"
            . "- Nom du test : " . ($test['nomtest'] ?? 'Test de bien-être psychologique') . "\n"
            . "- État mental (perte de sens) : " . (self::LABELS_FREQ[(int)$test['etatmental']] ?? $test['etatmental']) . "\n"
            . "- Idées noires / détresse : " . (self::LABELS_FREQ[(int)$test['ideenoir']] ?? $test['ideenoir']) . "\n"
            . "- Estime de soi (dévalorisation) : " . (self::LABELS_FREQ[(int)$test['estimesoi']] ?? $test['estimesoi']) . "\n"
            . "- Isolement : " . (self::LABELS_FREQ[(int)$test['isolement']] ?? $test['isolement']) . "\n"
            . "- Désespoir : " . (self::LABELS_FREQ[(int)$test['desepoir']] ?? $test['desepoir']) . "\n"
            . "- Souffrance émotionnelle : " . (self::LABELS_FREQ[(int)$test['souffrance']] ?? $test['souffrance']) . "\n\n"
            . "Réponds EXCLUSIVEMENT par un objet JSON valide sans texte avant ni après, avec exactement ces 4 clés en français :\n"
            . "{\n"
            . "  \"niveaustress\": \"Chaîne courte (max 80 caractères), ex: Léger, Modéré, Élevé ou Très élevé (indicatif)\",\n"
            . "  \"etatpsychologique\": \"Synthèse courte non diagnostique (max 130 caractères)\",\n"
            . "  \"interpretation\": \"Analyse bienveillante, claire et nuancée des 6 réponses et du score {$score}/18, précisant qu'il s'agit d'un repère informatif et non d'un diagnostic médical.\",\n"
            . "  \"recommandation\": \"Conseils pratiques et prudents de bien-être, d'écoute et d'orientation vers un professionnel de santé ou une personne de confiance si besoin.\"\n"
            . "}";

        $raw = $this->callCompletion([
            [
                'role' => 'system',
                'content' => 'Tu es un module d’analyse informative en santé mentale sur MEDLINK. '
                    . 'Tu réponds en français uniquement par un JSON valide. '
                    . 'Tu ne poses aucun diagnostic médical et ne prescris aucun médicament. '
                    . 'Si des idées noires ou un désespoir élevé apparaissent, tu encourages fortement à consulter un professionnel ou à contacter une ligne de crise (en Tunisie : SAMU 190, ou les urgences les plus proches).',
            ],
            ['role' => 'user', 'content' => $prompt],
        ], 0.3, 850);

        return $this->parseAndValidateBilan($raw, $test, $score);
    }

    /** Vrai si les réponses demandent d'orienter la personne vers une aide immédiate. */
    public static function aideUrgente(array $test, int $score): bool
    {
        return (int)$test['ideenoir'] >= 2 || (int)$test['desepoir'] >= 2 || $score >= 12;
    }

    /** @return array{niveaustress:string,etatpsychologique:string,interpretation:string,recommandation:string} */
    private function bilanAutomatique(array $test, int $score): array
    {
        [$niveau, $etat] = match (true) {
            $score <= 4 => ['Faible (indicatif)', 'Équilibre globalement préservé d\'après vos réponses'],
            $score <= 8 => ['Modéré (indicatif)', 'Quelques signes de fatigue ou de tension à surveiller'],
            $score <= 12 => ['Élevé (indicatif)', 'Une souffrance qui mérite un accompagnement'],
            default => ['Très élevé (indicatif)', 'Une souffrance importante : ne restez pas seul(e)'],
        };

        $conseils = [
            'etatmental' => ['une perte de sens', 'Reprenez une petite activité qui comptait pour vous, sans objectif de performance.'],
            'ideenoir' => ['des idées noires', 'Dites-le à une personne de confiance et à un professionnel de santé, sans attendre.'],
            'estimesoi' => ['une dévalorisation de vous-même', 'Notez chaque soir une chose que vous avez réussie, même très petite.'],
            'isolement' => ['de l\'isolement', 'Contactez un proche cette semaine, même pour un message ou un court appel.'],
            'desepoir' => ['du désespoir', 'Découpez la journée en petites étapes et ne portez pas cela seul(e) : parlez-en.'],
            'souffrance' => ['une souffrance émotionnelle', 'Essayez une respiration lente (4 secondes à l\'inspiration, 6 à l\'expiration) pendant cinq minutes.'],
        ];
        $marques = [];
        $pistes = [];
        foreach ($conseils as $cle => [$signe, $conseil]) {
            if ((int)$test[$cle] >= 2) {
                $marques[] = $signe;
                $pistes[] = '• ' . $conseil;
            }
        }

        $interpretation = "Votre score est de {$score}/18. "
            . ($marques
                ? 'Vos réponses signalent souvent ou très souvent : ' . implode(', ', $marques) . '.'
                : 'Aucune des six dimensions n\'est signalée comme fréquente.')
            . "\n\nCe bilan automatique s'appuie uniquement sur vos réponses et ne constitue pas un diagnostic médical.";

        if (!$pistes) {
            $pistes = ['• Gardez un sommeil régulier, une activité physique et des moments avec vos proches.'];
        }
        $recommandation = implode("\n", $pistes)
            . "\n\nUn psychologue ou un médecin peut vous aider à faire le point. Vous pouvez prendre rendez-vous depuis MedLink.";
        if (self::aideUrgente($test, $score)) {
            $recommandation = "Important : si vous pensez à vous faire du mal ou si vous vous sentez en danger, appelez le SAMU au 190 ou allez aux urgences les plus proches, et restez avec une personne de confiance.\n\n" . $recommandation;
        }

        return [
            'niveaustress' => $niveau,
            'etatpsychologique' => $etat,
            'interpretation' => $interpretation,
            'recommandation' => $recommandation,
        ];
    }

    private function assertConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException(
                'Service IA non configuré : définissez la variable serveur APPLE_AI_API_KEY.'
            );
        }
    }

    private function callCompletion(array $messages, float $temperature, int $maxTokens): string
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException("L'extension PHP cURL est requise pour contacter l'API IA.");
        }

        $body = [
            'model' => APPLE_AI_MODEL,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
        ];

        $ch = curl_init(APPLE_AI_API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . APPLE_AI_API_KEY,
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $raw = curl_exec($ch);
        $curlError = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Erreur réseau lors de l’appel à l’API IA : ' . $curlError);
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('L’API IA a renvoyé un code HTTP ' . $status . '.');
        }

        $data = json_decode($raw, true);
        $reply = $data['choices'][0]['message']['content'] ?? '';
        if (!is_string($reply) || trim($reply) === '') {
            throw new RuntimeException('Réponse vide ou invalide reçue de l’API IA.');
        }
        return trim($reply);
    }

    /**
     * Valide la complétude et la sécurité clinique de la réponse IA avant toute publication.
     *
     * @return array{niveaustress:string,etatpsychologique:string,interpretation:string,recommandation:string}
     */
    private function parseAndValidateBilan(string $raw, array $test, int $score): array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/is', $clean, $m)) {
            $clean = $m[1];
        } elseif (preg_match('/(\{.*\})/s', $clean, $m)) {
            $clean = $m[1];
        }

        $parsed = json_decode($clean, true);
        if (!is_array($parsed)) {
            throw new RuntimeException('La réponse générée par l’IA n’est pas un JSON structuré valide.');
        }

        $required = ['niveaustress', 'etatpsychologique', 'interpretation', 'recommandation'];
        $result = [];
        foreach ($required as $key) {
            $val = trim((string)($parsed[$key] ?? ''));
            if ($val === '') {
                throw new RuntimeException("Le champ '{$key}' généré par l’IA est vide.");
            }
            $result[$key] = $val;
        }

        $result['niveaustress'] = mb_substr($result['niveaustress'], 0, 100);
        $result['etatpsychologique'] = mb_substr($result['etatpsychologique'], 0, 150);

        // Contrôle de sécurité : refus des formulations diagnostiques ou prescriptives.
        $combined = mb_strtolower($result['interpretation'] . ' ' . $result['recommandation']);
        $forbiddenPatterns = [
            '/\bje vous diagnostique\b/u',
            '/\bdiagnostic confirm[eé]\b/u',
            '/\bposologie\b/u',
            '/\bordonnance\b/u',
            '/\bprenez \d+\s*mg\b/u',
        ];
        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $combined)) {
                throw new RuntimeException('Le contenu généré ne respecte pas les règles de sécurité non diagnostiques.');
            }
        }

        // Garantie de la mention non diagnostique.
        if (mb_stripos($result['interpretation'], 'diagnostic') === false) {
            $result['interpretation'] .= "\n\nNote informative : ce bilan s'appuie uniquement sur vos réponses déclaratives et ne constitue pas un diagnostic médical.";
        }

        // Garantie d'orientation vers une aide humaine en cas d'indicateurs élevés.
        $highRisk = ((int)$test['ideenoir'] >= 2) || ((int)$test['desepoir'] >= 2) || ($score >= 12);
        if ($highRisk && mb_stripos($result['recommandation'], 'urgence') === false && mb_stripos($result['recommandation'], '190') === false) {
            $result['recommandation'] .= "\n\nImportant : si vous ressentez une détresse importante ou des idées sombres, contactez sans attendre un professionnel de santé, un proche de confiance ou les services d'aide et d'urgence (en Tunisie : SAMU 190, ou les urgences les plus proches).";
        }

        return $result;
    }
}
