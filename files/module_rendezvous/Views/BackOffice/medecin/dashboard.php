<?php
$space = 'back';
require __DIR__ . '/../../Shared/header.php';

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
$testResult   = $_SESSION['clara_test_result'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['clara_test_result']);

$waProvider = $secretaireConfig['whatsapp_api_provider'] ?? 'none';
$waApiReady = ($waProvider !== 'none' && $waProvider !== 'wa_me')
    && ($waProvider === 'local_bridge' || !empty($secretaireConfig['whatsapp_api_token']));

// Préparer les données Chart.js
$monthLabels = [];
$monthValues = [];
foreach ($monthlyRaw as $mr) {
    $monthLabels[] = $mr['mois'];
    $monthValues[] = (int) $mr['total'];
}
if (empty($monthLabels)) {
    $monthLabels = [date('Y-m', strtotime('-1 month')), date('Y-m')];
    $monthValues = [0, 0];
}

$donutLabels = ['Médecins', 'Rôles Médicaux', 'RDV Présentiel', 'RDV WhatsApp'];
$donutValues = [
    (int) $stats['medecins_total'],
    (int) $stats['roles_total'],
    max(0, (int) $stats['consultations_total'] - (int) $stats['consultations_wa']),
    (int) $stats['consultations_wa'],
];
?>

<?php if ($flashSuccess): ?>
    <div class="bo-notice ok"><i class="fa-solid fa-circle-check"></i> <?= $flashSuccess ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="bo-notice err"><i class="fa-solid fa-triangle-exclamation"></i> <?= $flashError ?></div>
<?php endif; ?>

<!-- RACCOURCIS RAPIDES (STYLE MAQUETTE) -->
<div class="bo-quickbar">
    <div class="bo-quickbar-title"><i class="fa-solid fa-bolt"></i> Raccourcis rapides</div>
    <div class="bo-quick-actions">
        <a href="index.php?space=back&controller=medecin&action=index" class="bo-quick-pill">
            <i class="fa-solid fa-user-doctor"></i> Médecins
        </a>
        <a href="index.php?space=back&controller=role_medical&action=index" class="bo-quick-pill">
            <i class="fa-solid fa-user-nurse"></i> Rôles Médicaux (incl. Nutritionniste)
        </a>
        <a href="index.php?space=back&controller=consultation&action=index" class="bo-quick-pill">
            <i class="fa-solid fa-calendar-check"></i> Consultations
        </a>
        <a href="#config-clara" class="bo-quick-pill">
            <i class="fa-brands fa-whatsapp"></i> Configurer Clara WhatsApp &amp; IA
        </a>
        <a href="index.php?space=front&controller=consultation&action=index" class="bo-quick-pill">
            <i class="fa-solid fa-globe"></i> Voir le site
        </a>
    </div>
</div>

<!-- 4 CARTES KPI COLORÉES IDENTIQUES À LA MAQUETTE -->
<div class="bo-kpi-grid">
    <div class="bo-kpi-card kpi-ink">
        <div>
            <div class="bo-kpi-label">Médecins</div>
            <div class="bo-kpi-value"><?= (int)$stats['medecins_total'] ?></div>
            <div class="bo-kpi-sub"><?= (int)$stats['medecins_dispos'] ?> disponible(s)</div>
        </div>
        <i class="fa-solid fa-user-doctor bo-kpi-icon"></i>
    </div>

    <div class="bo-kpi-card kpi-emerald">
        <div>
            <div class="bo-kpi-label">Praticiens Dispos</div>
            <div class="bo-kpi-value"><?= (int)$stats['praticiens_dispos'] ?></div>
            <div class="bo-kpi-sub">Médecins &amp; rôles actifs</div>
        </div>
        <i class="fa-solid fa-shield-heart bo-kpi-icon"></i>
    </div>

    <div class="bo-kpi-card kpi-slate">
        <div>
            <div class="bo-kpi-label">Rôles Médicaux</div>
            <div class="bo-kpi-value"><?= (int)$stats['roles_total'] ?></div>
            <div class="bo-kpi-sub"><?= (int)$stats['roles_dispos'] ?> disponible(s)</div>
        </div>
        <i class="fa-solid fa-user-nurse bo-kpi-icon"></i>
    </div>

    <div class="bo-kpi-card kpi-coral">
        <div>
            <div class="bo-kpi-label">Ce mois-ci</div>
            <div class="bo-kpi-value"><?= (int)$stats['consultations_mois'] ?></div>
            <div class="bo-kpi-sub"><?= (int)$stats['consultations_total'] ?> RDV au total</div>
        </div>
        <i class="fa-regular fa-calendar-plus bo-kpi-icon"></i>
    </div>
</div>

<!-- 2 GRAPHIQUES CÔTE À CÔTE (BARRES CORAIL + DONUT) -->
<div class="bo-charts-grid">
    <div class="bo-panel">
        <div class="bo-panel-head">
            <h3><i class="fa-solid fa-chart-column"></i> Consultations par mois</h3>
            <small>Historique des rendez-vous</small>
        </div>
        <div style="height:240px;">
            <canvas id="boMonthlyChart"
                    data-labels='<?= htmlspecialchars(json_encode($monthLabels), ENT_QUOTES, 'UTF-8') ?>'
                    data-values='<?= htmlspecialchars(json_encode($monthValues), ENT_QUOTES, 'UTF-8') ?>'></canvas>
        </div>
    </div>

    <div class="bo-panel">
        <div class="bo-panel-head">
            <h3><i class="fa-solid fa-chart-pie"></i> Répartition MEDLINK</h3>
            <small><?= (int)($stats['medecins_total'] + $stats['roles_total']) ?> praticiens</small>
        </div>
        <div style="height:240px;">
            <canvas id="boDonutChart"
                    data-labels='<?= htmlspecialchars(json_encode($donutLabels), ENT_QUOTES, 'UTF-8') ?>'
                    data-values='<?= htmlspecialchars(json_encode($donutValues), ENT_QUOTES, 'UTF-8') ?>'></canvas>
        </div>
    </div>
</div>

<!-- CALENDRIER BACK OFFICE DES RENDEZ-VOUS -->
<div class="bo-panel">
    <div class="bo-panel-head">
        <h3><i class="fa-solid fa-calendar-days"></i> Calendrier des Rendez-vous</h3>
        <small>Vue planning global (Foncé = Présentiel · Vert-bleu = WhatsApp)</small>
    </div>
    <div id="boCalendar" class="med-fc-card" style="min-height:420px;"
         data-events='<?= htmlspecialchars(json_encode($calendarEvents, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'></div>
</div>

<!-- CONFIGURATION CLARA (SECRÉTAIRE WHATSAPP AUTOMATIQUE & IA GEMINI) -->
<div class="bo-panel" id="config-clara">
    <div class="bo-panel-head">
        <div>
            <h3><i class="fa-brands fa-whatsapp" style="color:#16A34A;"></i> Configuration de Clara (Envoi WhatsApp Automatique &amp; Gemini IA)</h3>
            <small>Dès qu'un patient confirme un rendez-vous, Clara envoie automatiquement un message WhatsApp au numéro du médecin / rôle médical (sans ouvrir WhatsApp manuellement)</small>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="bo-pill <?= $waApiReady ? 'ok' : 'warn' ?>">
                <i class="fa-brands fa-whatsapp"></i> WhatsApp Auto : <?= $waApiReady ? 'Connecté (' . htmlspecialchars($waProvider) . ')' : 'À connecter' ?>
            </span>
        </div>
    </div>

    <form method="POST" action="index.php?space=back&controller=medecin&action=save_instructions" class="bo-form">
        <div class="form-row">
            <div>
                <label>Nom de la Secrétaire *</label>
                <input type="text" name="nom_secretaire" required value="<?= htmlspecialchars($secretaireConfig['nom_secretaire']) ?>">
            </div>
            <div>
                <label>Téléphone WhatsApp Clinique (8 chiffres tunisiens) *</label>
                <input type="text" name="whatsapp_clinique" maxlength="8" pattern="[0-9]{8}" required
                       value="<?= htmlspecialchars(TunisiaHelper::normalizePhone($secretaireConfig['whatsapp_clinique'])) ?>">
            </div>
            <div>
                <label>Passerelle d'envoi WhatsApp automatique *</label>
                <select name="whatsapp_api_provider">
                    <option value="none" <?= ($waProvider === 'none' || $waProvider === 'wa_me') ? 'selected' : '' ?>>Non connecté (enregistrement uniquement)</option>
                    <option value="greenapi" <?= $waProvider === 'greenapi' ? 'selected' : '' ?>>Green-API (envoi direct automatique - QR scan)</option>
                    <option value="ultramsg" <?= $waProvider === 'ultramsg' ? 'selected' : '' ?>>UltraMsg API (envoi direct automatique - QR scan)</option>
                    <option value="local_bridge" <?= $waProvider === 'local_bridge' ? 'selected' : '' ?>>Pont WhatsApp local Node.js (localhost:3001)</option>
                    <option value="meta_cloud" <?= $waProvider === 'meta_cloud' ? 'selected' : '' ?>>Meta WhatsApp Cloud API officielle</option>
                    <option value="callmebot" <?= $waProvider === 'callmebot' ? 'selected' : '' ?>>CallMeBot API</option>
                    <option value="webhook" <?= $waProvider === 'webhook' ? 'selected' : '' ?>>Webhook HTTP personnalisé (n8n / Make)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Instructions générales de Clara aux patients &amp; praticiens *</label>
            <textarea name="instructions_globales" rows="2" required><?= htmlspecialchars($secretaireConfig['instructions_globales']) ?></textarea>
        </div>

        <hr style="border:none;border-top:1px solid #efede4;margin:18px 0;">

        <h4 style="font-size:14px;margin-bottom:6px;"><i class="fa-brands fa-whatsapp" style="color:#16A34A;"></i> Connexion expéditeur WhatsApp (100% automatique dès validation du patient)</h4>
        <p style="font-size:12px;color:var(--bo-muted);margin-bottom:12px;">
            Avec <strong>Green-API</strong> ou <strong>UltraMsg</strong> : connectez le numéro WhatsApp de votre secrétaire en scannant le QR code 1 seule fois sur leur tableau de bord, puis collez <strong>idInstance / Instance ID</strong> et <strong>Token</strong> ci-dessous. Chaque confirmation de RDV enverra ensuite le message directement au numéro du médecin (+216...) sans aucune confirmation manuelle.
        </p>

        <div class="form-row">
            <div>
                <label>Instance ID / Phone Number ID / URL Pont local</label>
                <input type="text" name="whatsapp_api_instance" value="<?= htmlspecialchars($secretaireConfig['whatsapp_api_instance'] ?? '') ?>" placeholder="Ex: 7103xxxxxx ou instanceXXXX ou http://127.0.0.1:3001/send">
            </div>
            <div>
                <label>Token / API Key WhatsApp (laisser vide pour conserver)</label>
                <input type="password" name="whatsapp_api_token" placeholder="<?= !empty($secretaireConfig['whatsapp_api_token']) ? '•••••• (configuré)' : 'Collez votre Token API WhatsApp' ?>">
            </div>
        </div>

        <div class="form-row">
            <div>
                <label><i class="fa-solid fa-robot" style="color:#3f6660;"></i> Clé API Google Gemini (pour Chatbot IA complet)</label>
                <input type="password" name="gemini_api_key"
                       placeholder="<?= !empty($secretaireConfig['gemini_api_key']) ? '•••••••••••• (clé configurée)' : 'AIza...' ?>">
            </div>
            <div>
                <label>Modèle Gemini</label>
                <select name="gemini_model">
                    <option value="gemini-2.5-flash" <?= ($secretaireConfig['gemini_model'] ?? '') === 'gemini-2.5-flash' ? 'selected' : '' ?>>gemini-2.5-flash (Recommandé)</option>
                    <option value="gemini-2.0-flash" <?= ($secretaireConfig['gemini_model'] ?? '') === 'gemini-2.0-flash' ? 'selected' : '' ?>>gemini-2.0-flash</option>
                </select>
            </div>
        </div>

        <button type="submit" class="bo-btn bo-btn-coral">
            <i class="fa-solid fa-floppy-disk"></i> Enregistrer la configuration WhatsApp &amp; IA
        </button>
    </form>

    <hr style="border:none;border-top:1px solid #efede4;margin:20px 0;">

    <!-- TESTEUR DIRECT WHATSAPP -->
    <form method="POST" action="index.php?space=back&controller=medecin&action=test_clara_dispatch" class="bo-form" style="background:#f8f7f3;padding:16px;border-radius:12px;border:1px solid #e6e4d7;">
        <h4 style="font-size:14px;margin-bottom:8px;"><i class="fa-brands fa-whatsapp" style="color:#16A34A;"></i> Tester l'envoi automatique WhatsApp maintenant</h4>
        <div class="form-row" style="align-items:end;margin-bottom:0;">
            <div>
                <label>Numéro WhatsApp destinataire (8 chiffres tunisiens)</label>
                <input type="text" name="test_phone" maxlength="8" pattern="[0-9]{8}" required placeholder="Ex: 20123456">
            </div>
            <div>
                <button type="submit" class="bo-btn">
                    <i class="fa-solid fa-paper-plane"></i> Envoyer un test WhatsApp automatique
                </button>
            </div>
        </div>
    </form>

    <?php if ($testResult): ?>
        <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap;">
            <span class="bo-pill <?= !empty($testResult['wa_sent']) ? 'ok' : 'err' ?>">
                <i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($testResult['wa_msg']) ?>
            </span>
        </div>
    <?php endif; ?>
</div>

<!-- JOURNAL DES ENVOIS WHATSAPP DE CLARA -->
<?php if (!empty($dispatchLogs)): ?>
<div class="bo-panel">
    <div class="bo-panel-head">
        <h3><i class="fa-brands fa-whatsapp" style="color:#16A34A;"></i> Historique récent des messages WhatsApp envoyés par Clara</h3>
        <small>Suivi automatique (stockage JSON local)</small>
    </div>
    <div class="bo-table-wrap">
        <table class="bo-table">
            <thead>
                <tr>
                    <th>Date / Heure</th>
                    <th>RDV</th>
                    <th>Praticien &amp; Numéro</th>
                    <th>Statut d'envoi WhatsApp</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dispatchLogs as $log): ?>
                    <tr>
                        <td><small><?= htmlspecialchars($log['created_at'] ?? '') ?></small></td>
                        <td><?= !empty($log['rdv_id']) ? '#' . (int)$log['rdv_id'] : '<span class="bo-pill ink">Test</span>' ?></td>
                        <td>
                            <strong><?= htmlspecialchars($log['praticien'] ?? '') ?></strong><br>
                            <small style="color:var(--bo-muted);">+<?= htmlspecialchars($log['phone'] ?? '') ?></small>
                        </td>
                        <td>
                            <span class="bo-pill <?= !empty($log['wa_sent']) ? 'ok' : 'err' ?>">
                                <?= !empty($log['wa_sent']) ? 'Envoyé automatiquement' : 'Non envoyé' ?>
                            </span><br>
                            <small style="color:var(--bo-muted);"><?= htmlspecialchars($log['wa_msg'] ?? '') ?></small>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- DERNIÈRES CONSULTATIONS -->
<div class="bo-panel">
    <div class="bo-panel-head">
        <h3><i class="fa-solid fa-calendar-check"></i> Dernières Consultations</h3>
        <a href="index.php?space=back&controller=consultation&action=index" class="bo-btn bo-btn-light bo-btn-sm">Voir tout</a>
    </div>
    <?php if (empty($recentConsultations)): ?>
        <p style="color:var(--bo-muted);font-size:13px;">Aucune consultation enregistrée pour le moment.</p>
    <?php else: ?>
        <div class="bo-table-wrap">
            <table class="bo-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Praticien</th>
                        <th>Date / Heure</th>
                        <th>Mode</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentConsultations as $c): ?>
                        <tr>
                            <td><strong>#<?= (int)$c['id'] ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($c['patient_nom']) ?></strong><br>
                                <small style="color:var(--bo-muted);"><?= htmlspecialchars($c['patient_localisation']) ?> · <?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($c['patient_telephone'])) ?></small>
                            </td>
                            <td>
                                <?= !empty($c['medecin_id'])
                                    ? htmlspecialchars(TunisiaHelper::formatDrName($c['medecin_prenom'] ?? '', $c['medecin_nom'] ?? ''))
                                    : htmlspecialchars(($c['role_prenom'] ?? '') . ' ' . ($c['role_nom'] ?? '') . ' (' . ($c['role_type'] ?? '') . ')') ?>
                            </td>
                            <td><?= htmlspecialchars($c['date_rdv']) ?> à <?= htmlspecialchars(substr($c['heure_rdv'], 0, 5)) ?></td>
                            <td>
                                <span class="bo-pill <?= $c['type_consultation'] === 'whatsapp' ? 'ok' : 'ink' ?>">
                                    <?= $c['type_consultation'] === 'whatsapp' ? 'WhatsApp' : 'Présentiel' ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="index.php?space=back&controller=consultation&action=update_statut&id=<?= (int)$c['id'] ?>" style="display:flex;gap:6px;">
                                    <input type="hidden" name="redirect" value="index.php?space=back&controller=medecin&action=dashboard">
                                    <select name="statut" style="padding:5px 8px;border:1px solid #D8DFE0;border-radius:7px;font-size:12px;">
                                        <?php foreach (['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'terminee' => 'Terminée', 'annulee' => 'Annulée'] as $k => $lbl): ?>
                                            <option value="<?= $k ?>" <?= $c['statut'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="bo-btn bo-btn-sm">OK</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- DEMANDES INTER-MODULES & RÉPONSES AUTOMATIQUES DE CLARA -->
<div class="bo-panel" id="demandes-clara">
    <div class="bo-panel-head">
        <div>
            <h3><i class="fa-solid fa-bell" style="color:var(--ml-terracotta);"></i> Demandes des modules &amp; Réponses automatiques de Clara</h3>
            <small>Nutrition (Mariem), Santé mentale (Tasnim) et Assistance (Khadija)</small>
        </div>
        <span class="bo-pill ink"><?= count($demandesModules ?? []) ?> demande(s)</span>
    </div>

    <?php if (empty($demandesModules)): ?>
        <p style="color:var(--bo-muted);font-size:13px;">Aucune demande inter-modules reçue pour le moment.</p>
    <?php else: ?>
        <div class="bo-table-wrap">
            <table class="bo-table">
                <thead>
                    <tr>
                        <th>Date / Heure</th>
                        <th>Module source</th>
                        <th>Profession / Rôle</th>
                        <th>Patient &amp; Motif</th>
                        <th>Réponse automatique de Clara</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($demandesModules as $dm): ?>
                        <tr>
                            <td><small><?= htmlspecialchars($dm['created_at'] ?? '') ?></small></td>
                            <td><span class="bo-pill ok"><?= htmlspecialchars($dm['source_label'] ?? $dm['source_module'] ?? '') ?></span></td>
                            <td><span class="bo-pill warn"><?= htmlspecialchars($dm['role_demande'] ?? '') ?></span></td>
                            <td>
                                <strong><?= htmlspecialchars($dm['patient_nom'] ?? '') ?></strong><br>
                                <small style="color:var(--bo-muted);"><?= htmlspecialchars($dm['motif'] ?? '') ?></small>
                            </td>
                            <td><small><?= htmlspecialchars($dm['clara_reply'] ?? '') ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if (!empty($santeMentaleReferrals)): ?>
        <div style="margin-top:18px;border-top:1px solid var(--ml-border);padding-top:14px;">
            <h4 style="font-size:14px;margin-bottom:10px;">
                <i class="fa-solid fa-brain" style="color:var(--ml-terracotta);"></i> Demandes « Consulter un spécialiste » — Santé Mentale (APPLE)
            </h4>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <thead>
                        <tr>
                            <th>Bilan</th>
                            <th>Score / 18</th>
                            <th>Profil IA recommandé</th>
                            <th>Spécialiste</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($santeMentaleReferrals as $ref):
                            $sc = (int) ($ref['score'] ?? 0);
                            $aiProfil = $sc >= 12 ? 'Psychiatre (stress aigu)' : ($sc >= 6 ? 'Psychologue clinicien (TCC)' : 'Psychologue (prévention)');
                        ?>
                            <tr>
                                <td><strong>#<?= htmlspecialchars((string) ($ref['idbilan'] ?? '')) ?></strong></td>
                                <td><span class="bo-pill <?= $sc >= 12 ? 'err' : ($sc >= 6 ? 'warn' : 'ok') ?>"><?= $sc ?>/18</span></td>
                                <td><?= htmlspecialchars($aiProfil) ?></td>
                                <td><?= htmlspecialchars((string) ($ref['name'] ?? 'En attente d\'assignation')) ?></td>
                                <td><span class="bo-pill ink"><?= htmlspecialchars((string) ($ref['status'] ?? 'en_attente_rdv')) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- RÉCLAMATIONS ENVOYÉES DEPUIS LE CHATBOT IA -->
<div class="bo-panel" id="reclamations">
    <div class="bo-panel-head">
        <h3><i class="fa-solid fa-comment-medical"></i> Réclamations reçues via le Chatbot IA</h3>
        <span class="bo-pill <?= (int)$stats['reclamations_new'] > 0 ? 'err' : 'ok' ?>">
            <?= (int)$stats['reclamations_new'] ?> nouvelle(s)
        </span>
    </div>
    <?php if (empty($reclamations)): ?>
        <p style="color:var(--bo-muted);font-size:13px;">Aucune réclamation enregistrée depuis le Chatbot.</p>
    <?php else: ?>
        <div class="bo-table-wrap">
            <table class="bo-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Sujet &amp; Description</th>
                        <th>Réponse IA</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reclamations as $rec): ?>
                        <tr>
                            <td>#<?= (int)$rec['id'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($rec['patient_nom']) ?></strong><br>
                                <small><?= htmlspecialchars($rec['patient_email']) ?> · <?= htmlspecialchars($rec['patient_localisation']) ?></small>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($rec['sujet']) ?></strong><br>
                                <small><?= nl2br(htmlspecialchars($rec['description'])) ?></small>
                            </td>
                            <td><small><?= nl2br(htmlspecialchars($rec['reponse_ia'] ?? '')) ?></small></td>
                            <td>
                                <form method="POST" action="index.php?space=back&controller=medecin&action=update_reclamation&id=<?= (int)$rec['id'] ?>" style="display:flex;gap:6px;">
                                    <select name="statut" style="padding:5px 8px;border:1px solid #D8DFE0;border-radius:7px;font-size:12px;">
                                        <option value="nouvelle" <?= ($rec['statut'] ?? '') === 'nouvelle' ? 'selected' : '' ?>>Nouvelle</option>
                                        <option value="en_cours" <?= ($rec['statut'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                        <option value="resolue" <?= ($rec['statut'] ?? '') === 'resolue' ? 'selected' : '' ?>>Résolue</option>
                                    </select>
                                    <button type="submit" class="bo-btn bo-btn-sm">OK</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
