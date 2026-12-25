<?php
declare(strict_types=1);

/**
 * Gère les notifications persistantes destinées à l'administrateur (nouveaux tests reçus).
 */
final class NotificationService
{
    private static function storagePath(): string
    {
        $baseDir = defined('APPLE_PDF_STORAGE_DIR')
            ? dirname(APPLE_PDF_STORAGE_DIR)
            : (__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage');
        return $baseDir . DIRECTORY_SEPARATOR . 'admin_notifications.json';
    }

    public static function notifyAdminNewTest(int $testId, string $testName, int $score, array $answers = []): void
    {
        $score = max(0, min(18, $score));
        if ($score >= 15) {
            $priority = 'urgent';
            $typeLabel = 'Alerte urgente';
            $message = 'Alerte urgente : un test nécessite une attention immédiate.';
        } elseif ($score >= 10) {
            $priority = 'eleve';
            $typeLabel = 'Notification prioritaire';
            $message = 'Notification prioritaire : un test présente un score élevé.';
        } else {
            $priority = 'normal';
            $typeLabel = 'Notification standard';
            $message = 'Un nouveau test de santé mentale a été reçu.';
        }

        $reasons = [];
        if ((int)($answers['ideenoir'] ?? 0) >= 2) {
            $reasons[] = 'Idées noires signalées';
        }
        if ((int)($answers['desepoir'] ?? 0) >= 3) {
            $reasons[] = 'Désespoir élevé';
        }
        if ((int)($answers['souffrance'] ?? 0) >= 3) {
            $reasons[] = 'Souffrance élevée';
        }
        $securityAlert = $reasons !== [];
        if ($securityAlert && $priority !== 'urgent') {
            $priority = 'urgent';
            $typeLabel = 'Alerte sécurité';
            $message = 'Alerte sécurité : réponse préoccupante détectée malgré un score global modéré.';
        }

        $items = self::load();
        array_unshift($items, [
            'id' => bin2hex(random_bytes(8)),
            'idtest' => $testId,
            'test_name' => mb_substr($testName, 0, 120),
            'score' => $score,
            'priority' => $priority,
            'type_label' => $typeLabel,
            'security_alert' => $securityAlert,
            'security_reason' => implode(' · ', $reasons),
            'message' => $message,
            'detail' => mb_substr($testName, 0, 120) . ' · Score : ' . $score . '/18',
            'date' => date('Y-m-d H:i:s'),
            'read' => false,
            'status' => 'en_attente',
            'handled_at' => '',
            'handled_by' => '',
            'action_note' => '',
        ]);
        $items = array_slice($items, 0, 50);
        self::save($items);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pendingUrgentAlerts(): array
    {
        return array_values(array_filter(
            self::load(),
            static fn(array $n): bool => ($n['priority'] ?? 'normal') === 'urgent' && ($n['status'] ?? 'en_attente') !== 'traitee'
        ));
    }

    public static function markAlertHandled(string $alertId, string $actionNote = ''): void
    {
        if ($alertId === '') {
            return;
        }
        $note = trim($actionNote);
        if ($note === '') {
            $note = 'Alerte examinée et marquée comme traitée.';
        }
        $items = self::load();
        $changed = false;
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $alertId) {
                $item['status'] = 'traitee';
                $item['read'] = true;
                $item['handled_at'] = date('Y-m-d H:i:s');
                $item['handled_by'] = 'admin';
                $item['action_note'] = mb_substr($note, 0, 240);
                $changed = true;
                break;
            }
        }
        unset($item);
        if ($changed) {
            self::save($items);
        }
    }

    public static function all(int $limit = 15): array
    {
        return array_slice(self::load(), 0, $limit);
    }

    public static function unread(): array
    {
        return array_values(array_filter(
            self::load(),
            static fn(array $n): bool => empty($n['read'])
        ));
    }

    public static function unreadCount(): int
    {
        return count(self::unread());
    }

    public static function markReadByTest(int $testId): void
    {
        if ($testId <= 0) {
            return;
        }
        $items = self::load();
        $changed = false;
        foreach ($items as &$item) {
            if ((int)($item['idtest'] ?? 0) === $testId && empty($item['read'])) {
                $item['read'] = true;
                $changed = true;
            }
        }
        unset($item);
        if ($changed) {
            self::save($items);
        }
    }

    public static function markAllRead(): void
    {
        $items = self::load();
        $changed = false;
        foreach ($items as &$item) {
            if (empty($item['read'])) {
                $item['read'] = true;
                $changed = true;
            }
        }
        unset($item);
        if ($changed) {
            self::save($items);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function load(): array
    {
        $path = self::storagePath();
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private static function save(array $items): void
    {
        $path = self::storagePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents(
            $path,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    private static function dailyPositivePath(): string
    {
        $baseDir = defined('APPLE_PDF_STORAGE_DIR')
            ? dirname(APPLE_PDF_STORAGE_DIR)
            : (__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage');
        return $baseDir . DIRECTORY_SEPARATOR . 'positive_daily.json';
    }

    /**
     * Retourne la notification positive du jour destinée aux patients.
     *
     * @return array{title: string, message: string, date: string}
     */
    public static function getDailyPositive(): array
    {
        $defaultMessage = 'Prendre soin de soi commence par un petit pas.';
        $today = date('Y-m-d');
        $path = self::dailyPositivePath();

        if (is_file($path)) {
            $raw = @file_get_contents($path);
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded['message'])) {
                    return [
                        'title' => 'Notification positive du jour',
                        'message' => trim((string)$decoded['message']),
                        'date' => (string)($decoded['date'] ?? $today),
                    ];
                }
            }
        }

        return [
            'title' => 'Notification positive du jour',
            'message' => $defaultMessage,
            'date' => $today,
        ];
    }

    public static function setDailyPositive(string $message): void
    {
        $clean = trim($message);
        if ($clean === '') {
            $clean = 'Prendre soin de soi commence par un petit pas.';
        }
        $clean = mb_substr($clean, 0, 240);

        $path = self::dailyPositivePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        @file_put_contents(
            $path,
            json_encode([
                'title' => 'Notification positive du jour',
                'message' => $clean,
                'date' => date('Y-m-d'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    private static function wellnessBreakPath(): string
    {
        $baseDir = defined('APPLE_PDF_STORAGE_DIR')
            ? dirname(APPLE_PDF_STORAGE_DIR)
            : (__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage');
        return $baseDir . DIRECTORY_SEPARATOR . 'wellness_break.json';
    }

    /**
     * Retourne la notification pause bien-être destinée aux patients.
     *
     * @return array{title: string, message: string, date: string}
     */
    public static function getWellnessBreak(): array
    {
        $defaultMessage = 'Prenez 1 minute pour inspirer profondément pendant 4 secondes, retenir 4 secondes, puis expirer doucement pendant 6 secondes.';
        $today = date('Y-m-d');
        $path = self::wellnessBreakPath();

        if (is_file($path)) {
            $raw = @file_get_contents($path);
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && !empty($decoded['message'])) {
                    return [
                        'title' => 'Notification pause bien-être',
                        'message' => trim((string)$decoded['message']),
                        'date' => (string)($decoded['date'] ?? $today),
                    ];
                }
            }
        }

        return [
            'title' => 'Notification pause bien-être',
            'message' => $defaultMessage,
            'date' => $today,
        ];
    }

    public static function setWellnessBreak(string $message): void
    {
        $clean = trim($message);
        if ($clean === '') {
            $clean = 'Prenez 1 minute pour inspirer profondément pendant 4 secondes, retenir 4 secondes, puis expirer doucement pendant 6 secondes.';
        }
        $clean = mb_substr($clean, 0, 260);

        $path = self::wellnessBreakPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }

        @file_put_contents(
            $path,
            json_encode([
                'title' => 'Notification pause bien-être',
                'message' => $clean,
                'date' => date('Y-m-d'),
                'updated_at' => date('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    /**
     * Génère une suggestion personnalisée selon les activités récentes du patient.
     *
     * @param array<int, int|string> $patientTestIds
     * @return array{title: string, message: string, cta_label: string, cta_url: string}
     */
    public static function getPersonalizedSuggestion(PDO $db, array $patientTestIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $patientTestIds), static fn(int $id): bool => $id > 0));

        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare(
                "SELECT idbilan FROM BILAN WHERE statut = 'publie' AND idtest IN ($placeholders) ORDER BY idbilan DESC LIMIT 1"
            );
            $stmt->execute($ids);
            $bilanId = (int)$stmt->fetchColumn();

            if ($bilanId > 0) {
                return [
                    'title' => 'Suggestion personnalisée · Recommandation',
                    'message' => 'Votre dernier bilan publié contient des recommandations personnalisées à consulter.',
                    'cta_label' => 'Consulter ma recommandation',
                    'cta_url' => 'index.php?space=front&page=front.bilan.show&id=' . $bilanId,
                ];
            }

            return [
                'title' => 'Suggestion personnalisée · Exercice de relaxation',
                'message' => 'Suite à votre dernier test, accordez-vous 3 minutes de respiration guidée pour apaiser votre esprit.',
                'cta_label' => 'Voir mes tests',
                'cta_url' => 'index.php?space=front&page=front.tests',
            ];
        }

        return [
            'title' => 'Suggestion personnalisée · Conseil de bien-être',
            'message' => 'Commencez votre suivi personnel en douceur : prenez quelques minutes pour évaluer votre état mental.',
            'cta_label' => 'Passer un test',
            'cta_url' => 'index.php?space=front&page=front.test.create',
        ];
    }

    /**
     * Retourne le résumé hebdomadaire personnel du patient (7 derniers jours).
     *
     * @param array<int, int|string> $patientTestIds
     * @return array{period: string, testsCount: int, activitiesCount: int, bilansViewedCount: int}
     */
    public static function getWeeklySummary(PDO $db, array $patientTestIds): array
    {
        $cutoff = date('Y-m-d', strtotime('-7 days'));
        $ids = array_values(array_filter(array_map('intval', $patientTestIds), static fn(int $id): bool => $id > 0));

        $testsCount = 0;
        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM TESTMENTAL WHERE idtest IN ($placeholders) AND date >= ?"
            );
            $stmt->execute(array_merge($ids, [$cutoff]));
            $testsCount = (int)$stmt->fetchColumn();
        }

        $activities = $_SESSION['apple_weekly_activities'] ?? [];
        $activitiesCount = 0;
        if (is_array($activities)) {
            foreach ($activities as $d) {
                if (is_string($d) && $d >= $cutoff) {
                    $activitiesCount++;
                }
            }
        }

        $viewedBilans = $_SESSION['apple_weekly_viewed_bilans'] ?? [];
        $bilansViewedCount = 0;
        if (is_array($viewedBilans)) {
            foreach ($viewedBilans as $d) {
                if (is_string($d) && $d >= $cutoff) {
                    $bilansViewedCount++;
                }
            }
        }

        return [
            'period' => '7 derniers jours',
            'testsCount' => $testsCount,
            'activitiesCount' => $activitiesCount,
            'bilansViewedCount' => $bilansViewedCount,
        ];
    }

    /**
     * Retourne la capsule positive du jour dans la langue choisie par le patient.
     *
     * @return array{title: string, message: string}
     */
    public static function getDailyCapsule(string $locale = 'fr'): array
    {
        $titles = [
            'fr' => 'Capsule positive du jour',
            'ar' => 'كبسولة اليوم الإيجابية',
            'en' => 'Daily positive capsule',
        ];

        $capsules = [
            [
                'fr' => 'Prendre soin de soi commence par un petit pas. Accordez-vous de la bienveillance aujourd’hui.',
                'ar' => 'العناية بالنفس تبدأ بخطوة صغيرة. امنح نفسك اللطف والاهتمام اليوم.',
                'en' => 'Self-care starts with a small step. Be kind to yourself today.',
            ],
            [
                'fr' => 'Respirez profondément : vous n’avez pas à tout résoudre en une seule journée.',
                'ar' => 'تنفس بعمق: لست مضطراً لحل كل شيء في يوم واحد.',
                'en' => 'Take a deep breath: you do not have to solve everything in a single day.',
            ],
            [
                'fr' => 'Chaque pause que vous prenez est un investissement pour votre équilibre intérieur.',
                'ar' => 'كل استراحة تأخذها هي استثمار في توازنك الداخلي.',
                'en' => 'Every break you take is an investment in your inner balance.',
            ],
            [
                'fr' => 'Écoutez vos émotions sans les juger : elles sont des repères précieux.',
                'ar' => 'استمع لمشاعرك دون حكم: فهي مؤشرات ثمينة.',
                'en' => 'Listen to your emotions without judgment: they are valuable signals.',
            ],
            [
                'fr' => 'Un verre d’eau, quelques pas et une respiration lente peuvent transformer votre après-midi.',
                'ar' => 'كوب من الماء وبضع خطوات وتنفس بطيء كفيلة بتحسين يومك.',
                'en' => 'A glass of water, a short walk, and slow breathing can refresh your day.',
            ],
            [
                'fr' => 'Félicitez-vous pour chaque effort accompli, même le plus discret.',
                'ar' => 'هنّئ نفسك على كل مجهود تبذله، حتى وإن كان بسيطاً.',
                'en' => 'Congratulate yourself for every effort you make, even the quietest ones.',
            ],
            [
                'fr' => 'Votre rythme est le bon. Avancez sereinement, un moment après l’autre.',
                'ar' => 'إيقاعك هو الأفضل لك. تقدّم بهدوء، لحظة بعد لحظة.',
                'en' => 'Your pace is the right pace. Move forward calmly, one moment at a time.',
            ],
        ];

        $lang = in_array($locale, ['fr', 'ar', 'en'], true) ? $locale : 'fr';
        $index = ((int)date('z')) % count($capsules);

        return [
            'title' => $titles[$lang],
            'message' => $capsules[$index][$lang],
        ];
    }

    private static function questionsPath(): string
    {
        $baseDir = defined('APPLE_PDF_STORAGE_DIR')
            ? dirname(APPLE_PDF_STORAGE_DIR)
            : (__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage');
        return $baseDir . DIRECTORY_SEPARATOR . 'confidential_questions.json';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getAllQuestions(): array
    {
        $path = self::questionsPath();
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getPatientQuestions(string $sessionId): array
    {
        return array_values(array_filter(
            self::getAllQuestions(),
            static fn(array $q): bool => ($q['session_id'] ?? '') === $sessionId
        ));
    }

    public static function addConfidentialQuestion(string $sessionId, string $question): void
    {
        $clean = trim($question);
        if ($clean === '') {
            return;
        }
        $items = self::getAllQuestions();
        array_unshift($items, [
            'id' => bin2hex(random_bytes(8)),
            'session_id' => $sessionId,
            'question' => mb_substr($clean, 0, 1500),
            'answer' => '',
            'created_at' => date('Y-m-d H:i'),
            'answered_at' => '',
        ]);
        $items = array_slice($items, 0, 100);
        self::saveQuestions($items);
    }

    public static function answerConfidentialQuestion(string $questionId, string $answer): void
    {
        $clean = trim($answer);
        if ($questionId === '' || $clean === '') {
            return;
        }
        $items = self::getAllQuestions();
        $changed = false;
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $questionId) {
                $item['answer'] = mb_substr($clean, 0, 2000);
                $item['answered_at'] = date('Y-m-d H:i');
                $changed = true;
                break;
            }
        }
        unset($item);
        if ($changed) {
            self::saveQuestions($items);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private static function saveQuestions(array $items): void
    {
        $path = self::questionsPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents(
            $path,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    private static function patientStatePath(?int $userId): string
    {
        $baseDir = defined('APPLE_PDF_STORAGE_DIR')
            ? dirname(APPLE_PDF_STORAGE_DIR)
            : (__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage');
        $suffix = ($userId !== null && $userId > 0) ? (string)$userId : 'guest';
        return $baseDir . DIRECTORY_SEPARATOR . 'patient_' . $suffix . '.json';
    }

    private const PATIENT_STATE_KEYS = [
        'apple_emotions',
        'apple_avatar',
        'apple_private_journal',
        'apple_memories_museum',
        'apple_calm_room',
        'apple_weekly_activities',
        'apple_weekly_viewed_bilans',
    ];

    public static function loadPatientState(?int $userId): void
    {
        $path = self::patientStatePath($userId);
        if (!is_file($path)) {
            return;
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            return;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return;
        }
        foreach (self::PATIENT_STATE_KEYS as $key) {
            if (array_key_exists($key, $decoded)) {
                $_SESSION[$key] = $decoded[$key];
            }
        }
    }

    public static function savePatientState(?int $userId): void
    {
        $data = [];
        foreach (self::PATIENT_STATE_KEYS as $key) {
            if (isset($_SESSION[$key])) {
                $data[$key] = $_SESSION[$key];
            }
        }
        $path = self::patientStatePath($userId);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents(
            $path,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }

    private static function referralsPath(): string
    {
        $baseDir = defined('APPLE_PDF_STORAGE_DIR')
            ? dirname(APPLE_PDF_STORAGE_DIR)
            : (__DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'storage');
        return $baseDir . DIRECTORY_SEPARATOR . 'specialist_referrals.json';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function getSpecialistReferrals(): array
    {
        $path = self::referralsPath();
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function getPatientReferralForBilan(int $bilanId): ?array
    {
        foreach (self::getSpecialistReferrals() as $ref) {
            if ((int)($ref['idbilan'] ?? 0) === $bilanId) {
                return $ref;
            }
        }
        return null;
    }

    public static function requestSpecialistConsultation(int $bilanId, int $score, string $stressLevel, string $recommendation): void
    {
        $items = self::getSpecialistReferrals();
        foreach ($items as $existing) {
            if ((int)($existing['idbilan'] ?? 0) === $bilanId) {
                return;
            }
        }
        array_unshift($items, [
            'id' => bin2hex(random_bytes(8)),
            'idbilan' => $bilanId,
            'score' => $score,
            'stress' => mb_substr($stressLevel, 0, 100),
            'recommendation' => mb_substr($recommendation, 0, 300),
            'status' => 'en_attente_rdv',
            'created_at' => date('Y-m-d H:i'),
            'psy' => null,
        ]);
        self::saveReferrals(array_slice($items, 0, 50));
    }

    public static function assignSpecialistWithAi(string $referralId): void
    {
        $items = self::getSpecialistReferrals();
        $changed = false;
        foreach ($items as &$item) {
            if (($item['id'] ?? '') === $referralId) {
                $score = (int)($item['score'] ?? 0);
                if ($score >= 12) {
                    $psy = [
                        'name' => 'Dr. Amira Ben Salem',
                        'specialty' => 'Psychiatre · Gestion du stress aigu & crises',
                        'phone' => '+216 71 000 101',
                        'email' => 'a.bensalem@medlink.tn',
                        'ai_reason' => 'Filtrage IA : score élevé (' . $score . '/18), orientation prioritaire vers un psychiatre.',
                    ];
                } elseif ($score >= 6) {
                    $psy = [
                        'name' => 'Mme. Sarra Trabelsi',
                        'specialty' => 'Psychologue clinicienne · Thérapie cognitive (TCC)',
                        'phone' => '+216 71 000 202',
                        'email' => 's.trabelsi@medlink.tn',
                        'ai_reason' => 'Filtrage IA : score modéré (' . $score . '/18), suivi TCC recommandé.',
                    ];
                } else {
                    $psy = [
                        'name' => 'M. Karim Mansouri',
                        'specialty' => 'Psychologue · Prévention & bien-être',
                        'phone' => '+216 71 000 303',
                        'email' => 'k.mansouri@medlink.tn',
                        'ai_reason' => 'Filtrage IA : score léger (' . $score . '/18), accompagnement préventif adapté.',
                    ];
                }
                $item['status'] = 'psy_envoye';
                $item['assigned_at'] = date('Y-m-d H:i');
                $item['psy'] = $psy;
                $changed = true;
                break;
            }
        }
        unset($item);
        if ($changed) {
            self::saveReferrals($items);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private static function saveReferrals(array $items): void
    {
        $path = self::referralsPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        @file_put_contents(
            $path,
            json_encode($items, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            LOCK_EX
        );
    }
}
