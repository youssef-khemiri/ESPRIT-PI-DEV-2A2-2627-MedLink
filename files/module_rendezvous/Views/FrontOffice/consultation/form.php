<?php
$space = 'front';
require __DIR__ . '/../../Shared/header.php';

$flashError  = $_SESSION['flash_error'] ?? null;
$fieldErrors = $_SESSION['field_errors'] ?? [];
$old         = $_SESSION['old_input'] ?? [];
unset($_SESSION['flash_error'], $_SESSION['field_errors'], $_SESSION['old_input']);

$actionUrl = $isEdit
    ? 'index.php?space=front&controller=consultation&action=update&id=' . (int)$consultation['id']
    : 'index.php?space=front&controller=consultation&action=create';

$allMedecins      = $allMedecins ?? $medecins;
$allRoles         = $allRoles ?? $roles;
$medecinsIndispos = array_values(array_filter($allMedecins, static fn($m) => (int)$m['disponible'] === 0));
$rolesIndispos    = array_values(array_filter($allRoles, static fn($r) => (int)$r['disponible'] === 0));

// Pré-sélection automatique du 1er praticien disponible
if (empty($selectedMedecinId) && !empty($medecins)) {
    $selectedMedecinId = (int)$medecins[0]['id'];
    if ($patientZone !== '') {
        foreach ($medecins as $m) {
            if (stripos($m['localisation'], $patientZone) !== false) {
                $selectedMedecinId = (int)$m['id'];
                break;
            }
        }
    }
}
if (empty($selectedRoleId) && !empty($roles)) {
    $selectedRoleId = (int)$roles[0]['id'];
    if ($patientZone !== '') {
        foreach ($roles as $r) {
            if (stripos($r['localisation'], $patientZone) !== false) {
                $selectedRoleId = (int)$r['id'];
                break;
            }
        }
    }
}

if (!empty($old['praticien_type'])) {
    $defaultType = $old['praticien_type'];
} elseif (!empty($_GET['role_medical_id']) || !empty($consultation['role_medical_id'])) {
    $defaultType = 'role';
} elseif (empty($medecins) && !empty($roles) && empty($_GET['medecin_id'])) {
    $defaultType = 'role';
} else {
    $defaultType = 'medecin';
}

$dateDefault = $consultation['date_rdv'] ?? $old['date_rdv'] ?? (!empty($selectedDate) ? $selectedDate : date('Y-m-d', strtotime('+1 day')));
$telDefault  = TunisiaHelper::normalizePhone((string)($consultation['patient_telephone'] ?? $old['patient_telephone'] ?? ''));
?>

<?php
// Parcours guidé (Nutrition ou Santé mentale) : cartes des professionnels au-dessus du formulaire.
$fromNutrition = !empty($fromNutrition);
$fromSante = !empty($fromSante);
$guided = $fromNutrition || $fromSante;
$chosenType = $old['praticien_type'] ?? 'role';
$cards = [];
if ($guided) {
    foreach (['role' => $roles, 'medecin' => $fromSante ? $medecins : []] as $type => $list) {
        foreach ($list as $p) {
            $cards[] = $p + ['card_type' => $type,
                'card_info' => ($fromSante ? ($type === 'role' ? $p['role_type'] : $p['specialite']) : $p['service']) . ' · ' . $p['localisation'],
                'card_chosen' => $type === $chosenType && (int) ($old[$type === 'role' ? 'role_medical_id' : 'medecin_id'] ?? ($type === 'role' ? $selectedRoleId : $selectedMedecinId)) === (int) $p['id']];
        }
    }
}
$proLabel = $fromSante ? 'psychologue' : 'nutritionniste';
?>
<?php if ($guided): ?>
<style>
    .nutri-booking #selPratName { color:#fff !important; }
    .nutri-booking .nutri-card { cursor:pointer; }
    .nutri-booking .nutri-card.is-chosen { border:2px solid #D62828 !important; box-shadow:0 0 0 3px rgba(214,40,40,.18) !important; }
    .nutri-booking .nutri-card.is-chosen h4 { color:#D62828 !important; }
    .nutri-booking #consultationForm { scroll-margin-top:80px; }
    .nutri-booking .praticien-chip.active { border:2px solid #D62828 !important; background:#FDECEC !important; box-shadow:0 0 0 3px rgba(214,40,40,.18) !important; }
    .nutri-booking .praticien-chip.active strong { color:#D62828 !important; }
    .nutri-booking .praticien-chip.active span, .nutri-booking .praticien-chip.active small { color:#7A1F1F !important; }
    .nutri-booking .radio-card-group.nutri-hide, .nutri-booking #role_medical_id, .nutri-booking #medecin_id { display:none !important; }
</style>
<?php endif; ?>

<main class="module-main<?= $guided ? ' nutri-booking' : '' ?>">
    <?php if ($fromSante && !$cards): ?>
    <div class="module-notice notice-error">Aucun autre psychologue n'est disponible pour le moment. Si vous vous sentez en danger, appelez le SAMU au 190.</div>
    <?php endif; ?>
    <?php if ($cards): ?>
    <section class="module-panel" id="nutriCards">
        <div class="module-title" style="margin-bottom:16px;">
            <span class="eyebrow"><?= $fromSante ? 'PSYCHOLOGUES ET PSYCHIATRES DISPONIBLES' : 'NUTRITIONNISTES DISPONIBLES' ?></span>
            <h2 style="font-size:24px;">Choisissez votre <?= $proLabel ?></h2>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:18px;">
            <?php foreach ($cards as $r): ?>
                <?php $chosen = $r['card_chosen']; ?>
                <article class="med-card nutri-card<?= $chosen ? ' is-chosen' : '' ?>" data-id="<?= (int) $r['id'] ?>" data-type="<?= $r['card_type'] ?>">
                    <div class="med-card-img">
                        <?php if (!empty($r['photo'])): ?>
                            <img src="<?= htmlspecialchars($r['photo']) ?>" alt="<?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?>">
                        <?php else: ?>
                            <div class="photo-placeholder"><i class="fa-solid fa-user-doctor"></i></div>
                        <?php endif; ?>
                    </div>
                    <div style="padding:14px 16px 16px;">
                        <h4 style="margin:0 0 4px;font-size:18px;"><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></h4>
                        <p style="margin:0 0 4px;font-size:13px;"><?= htmlspecialchars($r['card_info']) ?></p>
                        <p style="margin:0 0 12px;font-size:13px;"><?= htmlspecialchars($r['horaires']) ?> · <strong><?= number_format((float) $r['tarif'], 2) ?> DT</strong></p>
                        <button type="button" class="module-btn module-btn-coral module-btn-sm" aria-pressed="<?= $chosen ? 'true' : 'false' ?>">Choisir</button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <div class="module-title">
        <span class="eyebrow">RÉSERVATION RAPIDE</span>
        <h1><?= $isEdit ? 'Modifier le rendez-vous #' . (int)$consultation['id'] : 'Prendre un rendez-vous' ?></h1>
        <p><?= $guided
            ? 'Choisissez votre ' . $proLabel . ' (en rouge) et un créneau libre : vos informations et votre bilan sont déjà remplis.'
            : 'Choisissez votre médecin ou rôle médical, sélectionnez un créneau libre et laissez Clara envoyer automatiquement le message WhatsApp au praticien.' ?></p>
    </div>

    <?php if ($flashError): ?>
        <div class="module-notice notice-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= $flashError ?></div>
    <?php endif; ?>

    <div class="split-2">
        <div class="module-panel">
            <h2 style="font-size:20px;margin-bottom:6px;">Informations du rendez-vous</h2>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px;">
                Les champs marqués d'un * sont obligatoires. Numéro de téléphone tunisien : 8 chiffres uniquement.
            </p>

            <form id="consultationForm"
                  method="POST"
                  action="<?= $actionUrl ?>"
                  class="med-form"
                  data-exclude-id="<?= $isEdit ? (int)$consultation['id'] : '' ?>"
                  novalidate>

                <?php if ($fromNutrition): ?><input type="hidden" name="from" value="nutrition"><?php endif; ?>
                <?php if ($fromSante): ?>
                <input type="hidden" name="from" value="sante">
                <input type="hidden" name="idbilan_sante" value="<?= (int) $santeBilanId ?>">
                <?php endif; ?>
                <div class="form-group"<?= $guided ? ' style="display:none"' : '' ?>>
                    <label>Type de praticien souhaité *</label>
                    <div class="radio-card-group">
                        <label class="radio-card">
                            <input type="radio" name="praticien_type" value="medecin" <?= $defaultType === 'medecin' ? 'checked' : '' ?>>
                            <span>Un Médecin (<?= count($medecins) ?> dispo)</span>
                        </label>
                        <label class="radio-card">
                            <input type="radio" name="praticien_type" value="role" <?= $defaultType === 'role' ? 'checked' : '' ?>>
                            <span>Rôle Médical (<?= count($roles) ?> dispo)</span>
                        </label>
                    </div>
                </div>

                <!-- SÉLECTION MÉDECIN -->
                <div class="form-group" id="medecinSelectGroup">
                    <label for="medecin_id">Médecin disponible *</label>
                    <select id="medecin_id" name="medecin_id" class="<?= !empty($fieldErrors['medecin_id']) ? 'input-invalid' : '' ?>">
                        <?php if (empty($medecins)): ?>
                            <option value="">-- Aucun médecin disponible actuellement --</option>
                        <?php else: ?>
                            <option value="">-- Choisir un médecin disponible --</option>
                            <?php foreach ($medecins as $m): ?>
                                <?php
                                    $drNom = TunisiaHelper::formatDrName($m['prenom'], $m['nom']);
                                    $hd    = substr($m['heure_debut'] ?? '08:30', 0, 5);
                                    $hf    = substr($m['heure_fin'] ?? '17:30', 0, 5);
                                    $jours = $m['jours_dispo'] ?: 'Lun-Ven';
                                    $selId = (int)($old['medecin_id'] ?? $selectedMedecinId);
                                ?>
                                <option value="<?= (int)$m['id'] ?>"
                                        data-name="<?= htmlspecialchars($drNom) ?>"
                                        data-meta="<?= htmlspecialchars($m['specialite']) ?>"
                                        data-zone="<?= htmlspecialchars($m['localisation'] . ' — ' . $m['adresse_cabinet']) ?>"
                                        data-horaires="<?= htmlspecialchars('Dispo à partir de ' . $hd . ' à ' . $hf . ' (' . $jours . ')') ?>"
                                        data-tarif="<?= number_format((float)$m['tarif'], 2) ?> DT"
                                        data-start="<?= htmlspecialchars($hd) ?>"
                                        data-end="<?= htmlspecialchars($hf) ?>"
                                        <?= $selId === (int)$m['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($drNom) ?> — <?= htmlspecialchars($m['specialite']) ?> (<?= htmlspecialchars($m['localisation']) ?> · <?= $hd ?>-<?= $hf ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($medecinsIndispos)): ?>
                            <optgroup label="Indisponibles actuellement">
                                <?php foreach ($medecinsIndispos as $mi): ?>
                                    <option value="" disabled>
                                        [Indisponible] <?= htmlspecialchars(TunisiaHelper::formatDrName($mi['prenom'], $mi['nom'])) ?> — <?= htmlspecialchars($mi['specialite']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    </select>
                    <?php if (!empty($fieldErrors['medecin_id'])): ?>
                        <span class="field-error"><?= htmlspecialchars($fieldErrors['medecin_id']) ?></span>
                    <?php endif; ?>

                    <?php if (!empty($medecins)): ?>
                        <div class="praticien-quick-list" data-target="medecin_id">
                            <?php foreach ($medecins as $m): ?>
                                <?php
                                    $drNom = TunisiaHelper::formatDrName($m['prenom'], $m['nom']);
                                    $hd    = substr($m['heure_debut'] ?? '08:30', 0, 5);
                                    $hf    = substr($m['heure_fin'] ?? '17:30', 0, 5);
                                    $selId = (int)($old['medecin_id'] ?? $selectedMedecinId);
                                ?>
                                <button type="button" class="praticien-chip <?= $selId === (int)$m['id'] ? 'active' : '' ?>" data-id="<?= (int)$m['id'] ?>">
                                    <strong><?= htmlspecialchars($drNom) ?></strong>
                                    <span><?= htmlspecialchars($m['specialite']) ?> · <?= htmlspecialchars($m['localisation']) ?></span>
                                    <small><i class="fa-regular fa-clock"></i> Dispo à partir de <?= $hd ?> - <?= $hf ?></small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="module-notice notice-error" style="margin-top:10px;">
                            <strong>Aucun médecin disponible pour un rendez-vous immédiat.</strong><br>
                            Utilisez notre Chatbot IA Gemini ou activez un médecin depuis l'espace administration.
                        </div>
                    <?php endif; ?>
                </div>

                <!-- SÉLECTION RÔLE MÉDICAL -->
                <div class="form-group" id="roleSelectGroup" style="display:none;">
                    <label for="role_medical_id"><?= $guided ? 'Choisissez votre ' . $proLabel . ' *' : 'Rôle médical disponible (Infirmier, Aide-soignant, Sage-femme, Psychologue, Nutritionniste) *' ?></label>
                    <select id="role_medical_id" name="role_medical_id" class="<?= !empty($fieldErrors['role_medical_id']) ? 'input-invalid' : '' ?>">
                        <?php if (empty($roles)): ?>
                            <option value="">-- Aucun rôle médical disponible actuellement --</option>
                        <?php else: ?>
                            <option value="">-- Choisir un rôle médical disponible --</option>
                            <?php foreach ($roles as $r): ?>
                                <?php
                                    $hd    = substr($r['heure_debut'] ?? '08:00', 0, 5);
                                    $hf    = substr($r['heure_fin'] ?? '19:00', 0, 5);
                                    $jours = $r['jours_dispo'] ?: 'Lun-Sam';
                                    $selId = (int)($old['role_medical_id'] ?? $selectedRoleId);
                                ?>
                                <option value="<?= (int)$r['id'] ?>"
                                        data-name="<?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?>"
                                        data-meta="<?= htmlspecialchars($r['role_type'] . ' · ' . $r['service']) ?>"
                                        data-zone="<?= htmlspecialchars($r['localisation'] . ' — ' . $r['adresse']) ?>"
                                        data-horaires="<?= htmlspecialchars('Dispo à partir de ' . $hd . ' à ' . $hf . ' (' . $jours . ')') ?>"
                                        data-tarif="<?= number_format((float)$r['tarif'], 2) ?> DT"
                                        data-start="<?= htmlspecialchars($hd) ?>"
                                        data-end="<?= htmlspecialchars($hf) ?>"
                                        <?= $selId === (int)$r['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?> — <?= htmlspecialchars($r['role_type']) ?> (<?= htmlspecialchars($r['localisation']) ?> · <?= $hd ?>-<?= $hf ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <?php if (!empty($fieldErrors['role_medical_id'])): ?>
                        <span class="field-error"><?= htmlspecialchars($fieldErrors['role_medical_id']) ?></span>
                    <?php endif; ?>

                    <?php if (!empty($roles)): ?>
                        <div class="praticien-quick-list" data-target="role_medical_id">
                            <?php foreach ($roles as $r): ?>
                                <?php
                                    $hd    = substr($r['heure_debut'] ?? '08:00', 0, 5);
                                    $hf    = substr($r['heure_fin'] ?? '19:00', 0, 5);
                                    $selId = (int)($old['role_medical_id'] ?? $selectedRoleId);
                                ?>
                                <button type="button" class="praticien-chip <?= $selId === (int)$r['id'] ? 'active' : '' ?>" data-id="<?= (int)$r['id'] ?>">
                                    <strong><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></strong>
                                    <span><?= htmlspecialchars($r['role_type']) ?> · <?= htmlspecialchars($r['localisation']) ?></span>
                                    <small><i class="fa-regular fa-clock"></i> Dispo à partir de <?= $hd ?> - <?= $hf ?></small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="module-notice notice-error" style="margin-top:10px;">
                            Aucun rôle médical disponible pour le moment.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div>
                        <label for="patient_nom">Nom complet *</label>
                        <input type="text" id="patient_nom" name="patient_nom"
                               class="<?= !empty($fieldErrors['patient_nom']) ? 'input-invalid' : '' ?>"
                               value="<?= htmlspecialchars($consultation['patient_nom'] ?? $old['patient_nom'] ?? '') ?>"
                               placeholder="Votre nom et prénom">
                        <?php if (!empty($fieldErrors['patient_nom'])): ?>
                            <span class="field-error"><?= htmlspecialchars($fieldErrors['patient_nom']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label for="patient_telephone">Téléphone Tunisien (8 chiffres) *</label>
                        <input type="text" id="patient_telephone" name="patient_telephone"
                               maxlength="8" inputmode="numeric" pattern="[0-9]{8}"
                               class="<?= !empty($fieldErrors['patient_telephone']) ? 'input-invalid' : '' ?>"
                               value="<?= htmlspecialchars($telDefault) ?>"
                               placeholder="Ex : 20123456">
                        <?php if (!empty($fieldErrors['patient_telephone'])): ?>
                            <span class="field-error"><?= htmlspecialchars($fieldErrors['patient_telephone']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label for="patient_email">Adresse E-mail *</label>
                        <input type="email" id="patient_email" name="patient_email"
                               class="<?= !empty($fieldErrors['patient_email']) ? 'input-invalid' : '' ?>"
                               value="<?= htmlspecialchars($consultation['patient_email'] ?? $old['patient_email'] ?? '') ?>"
                               placeholder="exemple@domaine.tn">
                        <?php if (!empty($fieldErrors['patient_email'])): ?>
                            <span class="field-error"><?= htmlspecialchars($fieldErrors['patient_email']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label for="patient_localisation">Votre Ville / Zone *</label>
                        <input type="text" id="patient_localisation" name="patient_localisation"
                               class="<?= !empty($fieldErrors['patient_localisation']) ? 'input-invalid' : '' ?>"
                               value="<?= htmlspecialchars($consultation['patient_localisation'] ?? $old['patient_localisation'] ?? $patientZone) ?>"
                               placeholder="Ex : Tunis, Ariana, Sousse">
                        <?php if (!empty($fieldErrors['patient_localisation'])): ?>
                            <span class="field-error"><?= htmlspecialchars($fieldErrors['patient_localisation']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label for="date_rdv">Date du rendez-vous *</label>
                        <div class="med-date-trigger-wrap">
                            <input type="text" id="date_rdv_display" readonly class="med-date-display <?= !empty($fieldErrors['date_rdv']) ? 'input-invalid' : '' ?>" value="<?= htmlspecialchars(date('d/m/Y', strtotime($dateDefault))) ?>" placeholder="JJ/MM/AAAA">
                            <input type="hidden" id="date_rdv" name="date_rdv" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($dateDefault) ?>">
                            <button type="button" id="openDateModalBtn" class="med-date-icon-btn" title="Choisir une date">
                                <i class="fa-regular fa-calendar"></i>
                            </button>
                        </div>
                        <?php if (!empty($fieldErrors['date_rdv'])): ?>
                            <span class="field-error"><?= htmlspecialchars($fieldErrors['date_rdv']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label for="heure_rdv">Heure du rendez-vous *</label>
                        <input type="time" id="heure_rdv" name="heure_rdv"
                               min="08:00" max="20:00"
                               class="<?= !empty($fieldErrors['heure_rdv']) ? 'input-invalid' : '' ?>"
                               value="<?= htmlspecialchars(isset($consultation['heure_rdv']) ? substr($consultation['heure_rdv'], 0, 5) : ($old['heure_rdv'] ?? '10:00')) ?>">
                        <?php if (!empty($fieldErrors['heure_rdv'])): ?>
                            <span class="field-error"><?= htmlspecialchars($fieldErrors['heure_rdv']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Sélecteur intelligent de créneaux libres / occupés -->
                <div class="form-group">
                    <label>Créneaux disponibles en direct (cliquez pour choisir l'heure)</label>
                    <div id="smartSlotPicker" class="slot-grid"></div>
                </div>

                <div class="form-group">
                    <label>Mode de consultation *</label>
                    <div class="radio-card-group">
                        <?php $modeVal = $old['type_consultation'] ?? $selectedMode; ?>
                        <label class="radio-card">
                            <input type="radio" name="type_consultation" value="presentiel" <?= $modeVal !== 'whatsapp' ? 'checked' : '' ?>>
                            <span><i class="fa-solid fa-hospital-user" style="color:var(--coral);"></i> En présentiel</span>
                        </label>
                        <label class="radio-card">
                            <input type="radio" name="type_consultation" value="whatsapp" <?= $modeVal === 'whatsapp' ? 'checked' : '' ?>>
                            <span><i class="fa-brands fa-whatsapp" style="color:#16A34A;"></i> En ligne par WhatsApp</span>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="motif">Cas / Motif de la consultation *</label>
                    <textarea id="motif" name="motif" rows="<?= $fromNutrition ? 7 : 3 ?>"
                              class="<?= !empty($fieldErrors['motif']) ? 'input-invalid' : '' ?>"
                              placeholder="Décrivez vos symptômes ou votre besoin pour que Clara informe le praticien..."><?= htmlspecialchars($consultation['motif'] ?? $old['motif'] ?? '') ?></textarea>
                    <?php if (!empty($fieldErrors['motif'])): ?>
                        <span class="field-error"><?= htmlspecialchars($fieldErrors['motif']) ?></span>
                    <?php endif; ?>
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" class="module-btn module-btn-coral">
                        <i class="fa-solid fa-calendar-check"></i>
                        <?= $isEdit ? 'Mettre à jour &amp; Notifier' : 'Confirmer &amp; Envoyer via Clara (WhatsApp + Mail)' ?>
                    </button>
                    <a href="index.php?space=front&controller=consultation&action=index" class="module-btn module-btn-light">
                        Retour
                    </a>
                </div>
            </form>
        </div>

        <!-- Panneau d'informations droit -->
        <div>
            <div class="apple-welcome" id="selectedPraticienCard" style="display:none;flex-direction:column;align-items:flex-start;gap:6px;">
                <span class="eyebrow" style="color:#FF8D83;">PRATICIEN SÉLECTIONNÉ</span>
                <h3 id="selPratName" style="font-size:21px;"></h3>
                <div id="selPratMeta" style="font-size:13px;color:#e1eae3;"></div>
                <div id="selPratHoraires" style="font-size:13px;font-weight:700;color:#FF8D83;margin-top:4px;"></div>
                <div id="selPratZone" style="font-size:12.5px;color:#e1eae3;"></div>
                <div id="selPratTarif" style="font-size:16px;font-weight:800;margin-top:6px;"></div>
            </div>

            <div class="module-panel">
                <span class="eyebrow">SECRÉTAIRE CLARA</span>
                <h3 style="font-size:18px;margin-bottom:10px;">Relation directe Secrétaire ↔ Praticien</h3>
                <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px;">
                    Dès validation, <strong>Clara</strong> rédige une fiche professionnelle mentionnant le jour, l'heure, le mode de consultation et votre cas clinique, puis l'envoie automatiquement par <strong>WhatsApp</strong> directement sur le numéro du praticien.
                </p>
                <div class="module-notice" style="margin-bottom:14px;">
                    <strong>Consignes :</strong><br>
                    <?= nl2br(htmlspecialchars($secretaireConfig['instructions_globales'])) ?>
                </div>
                <button type="button" class="module-btn module-btn-light js-open-ai-chat" style="width:100%;">
                    <i class="fa-solid fa-robot" style="color:var(--coral);"></i> Besoin d'aide ? Parler à l'Assistant IA
                </button>
            </div>
        </div>
    </div>
</main>

<?php if ($guided): ?>
<script>
// Une carte choisie sélectionne le même professionnel dans le formulaire (et inversement).
document.addEventListener('DOMContentLoaded', function () {
    var cards = Array.prototype.slice.call(document.querySelectorAll('.nutri-card'));
    function chipFor(type, id) {
        var list = type === 'role' ? 'role_medical_id' : 'medecin_id';
        return document.querySelector('.praticien-quick-list[data-target="' + list + '"] .praticien-chip[data-id="' + id + '"]');
    }
    function mark(type, id) {
        cards.forEach(function (card) {
            var on = card.dataset.type === type && card.dataset.id === id;
            card.classList.toggle('is-chosen', on);
            card.querySelector('button').setAttribute('aria-pressed', on);
        });
    }
    cards.forEach(function (card) {
        var chip = chipFor(card.dataset.type, card.dataset.id);
        if (chip) chip.addEventListener('click', function () { mark(card.dataset.type, card.dataset.id); });
        card.addEventListener('click', function () {
            if (!chip) return;
            var radio = document.querySelector('input[name="praticien_type"][value="' + card.dataset.type + '"]');
            radio.checked = true;
            radio.dispatchEvent(new Event('change'));
            chip.click();
            document.getElementById('consultationForm').scrollIntoView({ behavior: 'smooth' });
        });
    });
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
