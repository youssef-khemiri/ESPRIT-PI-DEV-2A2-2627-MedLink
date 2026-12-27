<?php
/**
 * Architecture extensible d'analyse des publications (Module Dons).
 *
 * IMPORTANT :
 * - Par défaut, utilise un moteur heuristique transparent (`HeuristicAnalyzerProvider`),
 *   jamais présenté comme une véritable intelligence artificielle.
 * - L'interface `ModerationProviderInterface` permet de brancher ultérieurement
 *   un service IA externe (HTTP/API) sans dépendre d'une API payante ni modifier les contrôleurs.
 */
interface ModerationProviderInterface
{
    public function name(): string;

    /**
     * Retourne ['score' => int (0..100), 'reasons' => string[]].
     */
    public function analyze(string $entityType, array $data, array $photoHashes, ?int $excludeId = null): array;
}

class HeuristicAnalyzerProvider implements ModerationProviderInterface
{
    public function name(): string
    {
        return 'heuristic_v1';
    }

    public function analyze(string $entityType, array $data, array $photoHashes, ?int $excludeId = null): array
    {
        $pdo     = Database::pdo();
        $score   = 0;
        $reasons = [];

        $titre = trim((string)($data['titre'] ?? ''));
        $desc  = trim((string)($data['description'] ?? ''));
        $loc   = trim((string)($data['localisation'] ?? ''));
        $qte   = (int)($data['quantite'] ?? $data['quantite_necessaire'] ?? 1);
        $idCat = (int)($data['id_cat'] ?? 0);

        // 1. Photos potentiellement dupliquées (SHA-256)
        $cleanHashes = array_values(array_unique(array_filter($photoHashes)));
        if ($cleanHashes) {
            $placeholders = implode(',', array_fill(0, count($cleanHashes), '?'));
            $sql = "SELECT COUNT(*) FROM don_photos WHERE file_hash IN ($placeholders)";
            $params = $cleanHashes;
            if ($entityType === 'don' && $excludeId) {
                $sql .= ' AND id_dons <> ?';
                $params[] = $excludeId;
            }
            $st = $pdo->prepare($sql);
            $st->execute($params);
            $dupPhotos = (int)$st->fetchColumn();

            $sqlDem = "SELECT COUNT(*) FROM demandes_dons WHERE file_hash IN ($placeholders)";
            $paramsDem = $cleanHashes;
            if ($entityType === 'demande' && $excludeId) {
                $sqlDem .= ' AND id_demande <> ?';
                $paramsDem[] = $excludeId;
            }
            $stDem = $pdo->prepare($sqlDem);
            $stDem->execute($paramsDem);
            $dupPhotos += (int)$stDem->fetchColumn();

            if ($dupPhotos > 0) {
                $score += 35;
                $reasons[] = "Photo potentiellement dupliquée détectée sur une autre annonce ({$dupPhotos} correspondance(s)).";
            }
        }

        // 2. Annonces identiques ou quasi-identiques
        $normTitle = mb_strtolower(preg_replace('/\s+/', ' ', $titre) ?? $titre, 'UTF-8');
        if ($normTitle !== '') {
            if ($entityType === 'don') {
                $sql = 'SELECT COUNT(*) FROM dons WHERE LOWER(TRIM(titre)) = ? AND id_cat = ? AND id_dons <> ?';
                $st  = $pdo->prepare($sql);
                $st->execute([$normTitle, $idCat, (int)($excludeId ?? 0)]);
            } else {
                $sql = 'SELECT COUNT(*) FROM demandes_dons WHERE LOWER(TRIM(titre)) = ? AND id_cat = ? AND id_demande <> ?';
                $st  = $pdo->prepare($sql);
                $st->execute([$normTitle, $idCat, (int)($excludeId ?? 0)]);
            }
            if ((int)$st->fetchColumn() > 0) {
                $score += 40;
                $reasons[] = "Annonce identique (même titre et même catégorie) déjà présente.";
            }
        }

        // 3. Descriptions répétitives ou trop pauvres / commerciales
        $descLower = mb_strtolower($desc, 'UTF-8');
        if (mb_strlen($desc, 'UTF-8') < 15) {
            $score += 20;
            $reasons[] = "Description très courte ou insuffisamment détaillée.";
        }

        if (preg_match('/(.)\1{5,}/u', $titre . ' ' . $desc) === 1) {
            $score += 25;
            $reasons[] = "Répétition anormale de caractères dans le texte.";
        }

        $words = preg_split('/\s+/u', preg_replace('/[^\p{L}0-9\s]/u', ' ', $descLower) ?? '') ?: [];
        $words = array_values(array_filter($words, fn($w) => mb_strlen($w, 'UTF-8') >= 3));
        if (count($words) >= 8) {
            $uniqueRatio = count(array_unique($words)) / count($words);
            if ($uniqueRatio < 0.45) {
                $score += 25;
                $reasons[] = "Description fortement répétitive (faible diversité lexicale).";
            }
        }

        // Mots commerciaux / liens suspects dans un module solidaire gratuit
        if (preg_match('/\b(vendre|vente|prix|tarif|acheter|promo|cash|paiement|virement|paypal|crypto|http|https|www\.)\b/i', $titre . ' ' . $desc) === 1) {
            $score += 35;
            $reasons[] = "Termes commerciaux ou liens externes détectés dans une publication solidaire gratuite.";
        }

        // 4. Quantités incohérentes
        if ($qte > 500) {
            $score += 35;
            $reasons[] = "Quantité déclarée exceptionnellement élevée ({$qte} unités) nécessitant un contrôle.";
        } elseif ($qte > 50 && preg_match('/\b(fauteuil|lit|concentrateur|oxygene|oxygen|wheelchair|bed)\b/i', $titre) === 1) {
            $score += 30;
            $reasons[] = "Quantité incohérente ({$qte}) pour ce type d'équipement médical lourd.";
        }

        // 5. Titre suspect ou texte de test
        if (preg_match('/^(test+|azerty|qwerty|asdf+|xxx+|aaa+|1234+)$/i', $titre) === 1) {
            $score += 35;
            $reasons[] = "Titre générique ou de test détecté.";
        }

        // 6. Localisation incohérente
        if (mb_strlen($loc, 'UTF-8') < 2) {
            $score += 15;
            $reasons[] = "Localisation imprécise.";
        }

        // 7. Signalements existants (en cas de mise à jour / réévaluation)
        $sigCount = (int)($data['signalements_count'] ?? 0);
        if ($sigCount >= 3) {
            $score += 45;
            $reasons[] = "Annonce signalée {$sigCount} fois par les utilisateurs.";
        } elseif ($sigCount >= 1) {
            $score += 20 * $sigCount;
            $reasons[] = "Annonce signalée ({$sigCount} signalement(s)).";
        }

        return [
            'score'   => min(100, $score),
            'reasons' => $reasons ?: ['Aucun indicateur suspect détecté par l\'analyse heuristique.'],
        ];
    }
}

class ModerationAnalyzer
{
    private static ?ModerationProviderInterface $customProvider = null;

    public static function setProvider(ModerationProviderInterface $provider): void
    {
        self::$customProvider = $provider;
    }

    public static function provider(): ModerationProviderInterface
    {
        return self::$customProvider ?? new HeuristicAnalyzerProvider();
    }

    /**
     * Analyse une publication et enregistre le résultat dans `don_analyses` + met à jour l'entité.
     */
    public static function analyzeAndSave(string $entityType, int $entityId, array $data, array $photoHashes = []): array
    {
        $provider = self::provider();
        $res      = $provider->analyze($entityType, $data, $photoHashes, $entityId);
        $score    = max(0, min(100, (int)($res['score'] ?? 0)));
        $reasons  = (array)($res['reasons'] ?? []);

        if ($score >= 65) {
            $niveau       = 'eleve';
            $decisionAuto = 'en_attente_moderation';
        } elseif ($score >= 30) {
            $niveau       = 'moyen';
            $decisionAuto = 'verification_complementaire';
        } else {
            $niveau       = 'faible';
            $decisionAuto = 'publication_normale';
        }
        // Règle métier : TOUTE publication doit être validée par l'admin avant affichage public
        $modStatut = 'en_attente_moderation';

        $pdo = Database::pdo();
        $st = $pdo->prepare(
            'INSERT INTO don_analyses (entite_type, entite_id, provider, score_risque, niveau_risque, raisons_json, decision_auto, decision_admin)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $entityType,
            $entityId,
            $provider->name(),
            $score,
            $niveau,
            json_encode($reasons, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $decisionAuto,
            'en_attente',
        ]);

        if ($entityType === 'don') {
            $upd = $pdo->prepare(
                'UPDATE dons SET risk_score = ?, risk_level = ?, moderation_statut = ? WHERE id_dons = ?'
            );
            $upd->execute([$score, $niveau, $modStatut, $entityId]);
        } else {
            $upd = $pdo->prepare(
                'UPDATE demandes_dons SET risk_score = ?, risk_level = ?, moderation_statut = ? WHERE id_demande = ?'
            );
            $upd->execute([$score, $niveau, $modStatut, $entityId]);
        }

        return [
            'score'         => $score,
            'niveau'        => $niveau,
            'decision_auto' => $decisionAuto,
            'mod_statut'    => $modStatut,
            'reasons'       => $reasons,
            'provider'      => $provider->name(),
        ];
    }

    /**
     * Enregistre un signalement utilisateur et réévalue le niveau de risque de l'annonce.
     */
    public static function report(string $entityType, int $entityId, string $motif, string $details, array $actor): void
    {
        $pdo = Database::pdo();
        $st = $pdo->prepare(
            'INSERT INTO signalements (entite_type, entite_id, reporter_token, id_user_reporter, motif, details)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $entityType,
            $entityId,
            $actor['token'],
            $actor['id_user'],
            $motif,
            $details !== '' ? $details : null,
        ]);

        if ($entityType === 'don') {
            $pdo->prepare('UPDATE dons SET signalements_count = signalements_count + 1 WHERE id_dons = ?')
                ->execute([$entityId]);
            $don = Don::find($entityId);
            if ($don) {
                $hashes = array_values(array_filter(array_column($don['photos'] ?? [], 'file_hash')));
                $res = self::analyzeAndSave('don', $entityId, $don, $hashes);
                if (class_exists('DonHistorique')) {
                    DonHistorique::log($entityId, 'signalement_recu', $don['statut'], $don['statut'], $actor, "Signalement : {$motif} (risque {$res['niveau']}).");
                }
            }
        } else {
            $pdo->prepare('UPDATE demandes_dons SET signalements_count = signalements_count + 1 WHERE id_demande = ?')
                ->execute([$entityId]);
            $dem = DemandeDon::find($entityId);
            if ($dem) {
                $hashes = !empty($dem['file_hash']) ? [$dem['file_hash']] : [];
                self::analyzeAndSave('demande', $entityId, $dem, $hashes);
            }
        }
    }

    /**
     * Liste des annonces nécessitant une attention ou historique de modération pour le Back Office.
     */
    public static function moderationQueue(): array
    {
        $sql = "SELECT a.*,
                       COALESCE(d.titre, dm.titre) AS titre,
                       COALESCE(d.description, dm.description) AS description,
                       COALESCE(d.statut, dm.statut) AS entite_statut,
                       COALESCE(d.moderation_statut, dm.moderation_statut) AS moderation_statut,
                       COALESCE(d.signalements_count, dm.signalements_count, 0) AS signalements_count,
                       COALESCE(d.localisation, dm.localisation) AS localisation,
                       COALESCE(d.photo, dm.photo) AS photo
                FROM don_analyses a
                LEFT JOIN dons d ON a.entite_type = 'don' AND a.entite_id = d.id_dons
                LEFT JOIN demandes_dons dm ON a.entite_type = 'demande' AND a.entite_id = dm.id_demande
                WHERE a.id_analyse IN (
                    SELECT MAX(id_analyse) FROM don_analyses GROUP BY entite_type, entite_id
                )
                  AND (a.niveau_risque IN ('moyen', 'eleve') OR a.decision_admin <> 'approuve' OR COALESCE(d.signalements_count, dm.signalements_count, 0) > 0)
                ORDER BY FIELD(a.decision_admin, 'en_attente', 'refuse', 'approuve'), a.score_risque DESC, a.date_analyse DESC";

        $rows = Database::pdo()->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['raisons'] = json_decode($r['raisons_json'] ?? '[]', true) ?: [];
            if ($r['entite_type'] === 'don' && class_exists('DonPhoto')) {
                $r['photos'] = DonPhoto::byDon((int)$r['entite_id']);
            } else {
                $r['photos'] = !empty($r['photo']) ? [['fichier' => $r['photo']]] : [];
            }
        }
        unset($r);
        return $rows;
    }

    public static function history(int $limit = 30): array
    {
        $limit = max(1, (int)$limit);
        $sql = "SELECT a.*, COALESCE(d.titre, dm.titre) AS titre
                FROM don_analyses a
                LEFT JOIN dons d ON a.entite_type = 'don' AND a.entite_id = d.id_dons
                LEFT JOIN demandes_dons dm ON a.entite_type = 'demande' AND a.entite_id = dm.id_demande
                ORDER BY a.date_analyse DESC, a.id_analyse DESC
                LIMIT $limit";
        $rows = Database::pdo()->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['raisons'] = json_decode($r['raisons_json'] ?? '[]', true) ?: [];
        }
        unset($r);
        return $rows;
    }

    public static function decide(int $idAnalyse, string $decision, string $comment, string $adminName): bool
    {
        if (!in_array($decision, ['approuve', 'refuse'], true)) {
            return false;
        }
        $pdo = Database::pdo();
        $st = $pdo->prepare('SELECT * FROM don_analyses WHERE id_analyse = ?');
        $st->execute([$idAnalyse]);
        $row = $st->fetch();
        if (!$row) {
            return false;
        }

        $pdo->prepare(
            'UPDATE don_analyses SET decision_admin = ?, commentaire_admin = ?, admin_auteur = ?, date_decision = NOW()
             WHERE id_analyse = ?'
        )->execute([$decision, $comment !== '' ? $comment : null, $adminName, $idAnalyse]);

        $entType = $row['entite_type'];
        $entId   = (int)$row['entite_id'];
        $actor   = ['id_user' => AuthContext::userId(), 'name' => $adminName, 'role' => 'admin'];

        if ($entType === 'don') {
            $don = Don::find($entId);
            if ($don) {
                $newMod = $decision === 'approuve' ? 'approuve' : 'rejete';
                $newStatut = $decision === 'approuve'
                    ? ($don['statut'] === 'en_attente' ? 'accepte' : $don['statut'])
                    : 'refuse';

                $pdo->prepare(
                    'UPDATE dons SET moderation_statut = ?, moderation_note = ?, statut = ?, date_validation = COALESCE(date_validation, NOW()) WHERE id_dons = ?'
                )->execute([$newMod, $comment !== '' ? $comment : null, $newStatut, $entId]);

                $pdo->prepare("UPDATE signalements SET statut = ? WHERE entite_type = 'don' AND entite_id = ?")
                    ->execute([$decision === 'approuve' ? 'rejete' : 'traite', $entId]);

                if (class_exists('DonHistorique')) {
                    DonHistorique::log(
                        $entId,
                        $decision === 'approuve' ? 'moderation_approuvee' : 'moderation_refusee',
                        $don['statut'],
                        $newStatut,
                        $actor,
                        $comment !== '' ? $comment : 'Décision administrative de modération'
                    );
                }
            }
        } else {
            $dem = DemandeDon::find($entId);
            if ($dem) {
                $newMod = $decision === 'approuve' ? 'approuve' : 'rejete';
                $newStatut = $decision === 'approuve' ? $dem['statut'] : 'annulee';
                $pdo->prepare('UPDATE demandes_dons SET moderation_statut = ?, statut = ? WHERE id_demande = ?')
                    ->execute([$newMod, $newStatut, $entId]);
                $pdo->prepare("UPDATE signalements SET statut = ? WHERE entite_type = 'demande' AND entite_id = ?")
                    ->execute([$decision === 'approuve' ? 'rejete' : 'traite', $entId]);
            }
        }

        return true;
    }

    public static function pendingCount(): int
    {
        return (int)Database::pdo()
            ->query("SELECT COUNT(*) FROM don_analyses WHERE id_analyse IN (SELECT MAX(id_analyse) FROM don_analyses GROUP BY entite_type, entite_id) AND niveau_risque IN ('moyen','eleve') AND decision_admin = 'en_attente'")
            ->fetchColumn();
    }
}
