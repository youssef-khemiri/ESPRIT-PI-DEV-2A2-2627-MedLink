<?php
$space = 'front';
require __DIR__ . '/../../Shared/header.php';
?>

<main class="module-main">
    <a href="index.php?space=front&controller=consultation&action=index" class="module-btn module-btn-light module-btn-sm" style="margin-bottom:20px;">
        <i class="fa-solid fa-arrow-left"></i> Retour à la liste
    </a>

    <?php if ($medecin): ?>
        <?php
            $drNom = TunisiaHelper::formatDrName($medecin['prenom'], $medecin['nom']);
            $hd = substr($medecin['heure_debut'] ?? '08:30', 0, 5);
            $hf = substr($medecin['heure_fin'] ?? '17:30', 0, 5);
            [$lat, $lng] = TunisiaHelper::resolveCoordinates($medecin['localisation'], $medecin['latitude'] ?? null, $medecin['longitude'] ?? null, (int)$medecin['id']);
        ?>
        <div class="module-panel split-2">
            <div>
                <div class="med-card-img" style="height:310px;border-radius:14px;margin-bottom:16px;">
                    <?php if (!empty($medecin['photo'])): ?>
                        <img src="<?= htmlspecialchars($medecin['photo']) ?>" alt="<?= htmlspecialchars($drNom) ?>">
                    <?php else: ?>
                        <div class="photo-placeholder">
                            <i class="fa-solid fa-user-doctor"></i>
                            <span>Photo du médecin</span>
                        </div>
                    <?php endif; ?>
                </div>
                <div id="detailMap" class="map-box" style="height:230px;"
                     data-lat="<?= $lat ?>" data-lng="<?= $lng ?>"
                     data-title="<?= htmlspecialchars($drNom) ?>"
                     data-addr="<?= htmlspecialchars($medecin['adresse_cabinet']) ?>"></div>
            </div>
            <div>
                <span class="module-status <?= (int)$medecin['disponible'] === 1 ? 'status-ok' : 'status-err' ?>">
                    <?= (int)$medecin['disponible'] === 1 ? 'Disponible' : 'Indisponible' ?>
                </span>
                <h1 style="font-size:28px;margin-top:10px;margin-bottom:12px;"><?= htmlspecialchars($drNom) ?></h1>
                <p><strong>Spécialité :</strong> <?= htmlspecialchars($medecin['specialite']) ?></p>
                <p><strong>Localisation :</strong> <?= htmlspecialchars($medecin['localisation']) ?> — <?= htmlspecialchars($medecin['adresse_cabinet']) ?></p>
                <p><strong>Téléphone / WhatsApp :</strong> <?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($medecin['telephone'])) ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($medecin['email']) ?></p>
                <p><strong>Disponibilité horaire :</strong> Dispo à partir de <?= htmlspecialchars($hd) ?> à <?= htmlspecialchars($hf) ?> (<?= htmlspecialchars($medecin['jours_dispo'] ?? 'Lun-Ven') ?>)</p>
                <p class="price-tag"><?= number_format((float)$medecin['tarif'], 2) ?> DT</p>

                <?php if (!empty($medecin['instructions_secretaire'])): ?>
                    <div class="module-notice">
                        <strong><i class="fa-solid fa-headset"></i> Consignes de Clara :</strong><br>
                        <?= nl2br(htmlspecialchars($medecin['instructions_secretaire'])) ?>
                    </div>
                <?php endif; ?>

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;">
                    <?php if ((int)$medecin['disponible'] === 1): ?>
                        <a href="index.php?space=front&controller=consultation&action=form&medecin_id=<?= (int)$medecin['id'] ?>&mode=presentiel" class="module-btn">
                            <i class="fa-solid fa-hospital-user"></i> RDV Présentiel
                        </a>
                        <a href="index.php?space=front&controller=consultation&action=form&medecin_id=<?= (int)$medecin['id'] ?>&mode=whatsapp" class="module-btn module-btn-wa">
                            <i class="fa-brands fa-whatsapp"></i> RDV En ligne (WhatsApp)
                        </a>
                    <?php endif; ?>
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= $lat ?>,<?= $lng ?>" target="_blank" rel="noopener" class="module-btn module-btn-light">
                        <i class="fa-solid fa-diamond-turn-right"></i> Itinéraire Maps
                    </a>
                </div>
            </div>
        </div>

    <?php elseif ($roleMedical): ?>
        <?php
            $hd = substr($roleMedical['heure_debut'] ?? '08:00', 0, 5);
            $hf = substr($roleMedical['heure_fin'] ?? '19:00', 0, 5);
            [$lat, $lng] = TunisiaHelper::resolveCoordinates($roleMedical['localisation'], $roleMedical['latitude'] ?? null, $roleMedical['longitude'] ?? null, (int)$roleMedical['id'] + 50);
        ?>
        <div class="module-panel split-2">
            <div>
                <div class="med-card-img" style="height:310px;border-radius:14px;margin-bottom:16px;">
                    <?php if (!empty($roleMedical['photo'])): ?>
                        <img src="<?= htmlspecialchars($roleMedical['photo']) ?>" alt="<?= htmlspecialchars($roleMedical['prenom'] . ' ' . $roleMedical['nom']) ?>">
                    <?php else: ?>
                        <div class="photo-placeholder">
                            <i class="fa-solid fa-user-nurse"></i>
                            <span>Photo <?= htmlspecialchars($roleMedical['role_type']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div id="detailMap" class="map-box" style="height:230px;"
                     data-lat="<?= $lat ?>" data-lng="<?= $lng ?>"
                     data-title="<?= htmlspecialchars($roleMedical['prenom'] . ' ' . $roleMedical['nom']) ?>"
                     data-addr="<?= htmlspecialchars($roleMedical['adresse']) ?>"></div>
            </div>
            <div>
                <span class="module-status <?= (int)$roleMedical['disponible'] === 1 ? 'status-ok' : 'status-err' ?>">
                    <?= (int)$roleMedical['disponible'] === 1 ? 'Disponible' : 'Indisponible' ?>
                </span>
                <h1 style="font-size:28px;margin-top:10px;margin-bottom:12px;"><?= htmlspecialchars($roleMedical['prenom'] . ' ' . $roleMedical['nom']) ?></h1>
                <p><strong>Rôle médical :</strong> <?= htmlspecialchars($roleMedical['role_type']) ?> (<?= htmlspecialchars($roleMedical['service']) ?>)</p>
                <p><strong>Localisation :</strong> <?= htmlspecialchars($roleMedical['localisation']) ?> — <?= htmlspecialchars($roleMedical['adresse']) ?></p>
                <p><strong>Téléphone / WhatsApp :</strong> <?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($roleMedical['telephone'])) ?></p>
                <p><strong>Email :</strong> <?= htmlspecialchars($roleMedical['email']) ?></p>
                <p><strong>Disponibilité horaire :</strong> Dispo à partir de <?= htmlspecialchars($hd) ?> à <?= htmlspecialchars($hf) ?> (<?= htmlspecialchars($roleMedical['jours_dispo'] ?? 'Lun-Sam') ?>)</p>
                <p class="price-tag"><?= number_format((float)$roleMedical['tarif'], 2) ?> DT</p>

                <?php if (!empty($roleMedical['instructions_secretaire'])): ?>
                    <div class="module-notice">
                        <strong><i class="fa-solid fa-headset"></i> Consignes de Clara :</strong><br>
                        <?= nl2br(htmlspecialchars($roleMedical['instructions_secretaire'])) ?>
                    </div>
                <?php endif; ?>

                <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px;">
                    <?php if ((int)$roleMedical['disponible'] === 1): ?>
                        <a href="index.php?space=front&controller=consultation&action=form&role_medical_id=<?= (int)$roleMedical['id'] ?>&mode=presentiel" class="module-btn">
                            <i class="fa-solid fa-house-medical"></i> RDV Présentiel
                        </a>
                        <a href="index.php?space=front&controller=consultation&action=form&role_medical_id=<?= (int)$roleMedical['id'] ?>&mode=whatsapp" class="module-btn module-btn-wa">
                            <i class="fa-brands fa-whatsapp"></i> RDV En ligne (WhatsApp)
                        </a>
                    <?php endif; ?>
                    <a href="https://www.google.com/maps/search/?api=1&query=<?= $lat ?>,<?= $lng ?>" target="_blank" rel="noopener" class="module-btn module-btn-light">
                        <i class="fa-solid fa-diamond-turn-right"></i> Itinéraire Maps
                    </a>
                </div>
            </div>
        </div>

    <?php elseif ($consultation): ?>
        <?php
            $isMed   = !empty($consultation['medecin_id']);
            $pratTel = $isMed ? ($consultation['medecin_telephone'] ?? '') : ($consultation['role_telephone'] ?? '');
            $waPhone = TunisiaHelper::formatWhatsAppNumber((string)$pratTel);
            $waUrl   = $waPhone ? 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($consultation['whatsapp_message'] ?? '') : '#';
        ?>
        <div class="module-panel" id="ticketPrintArea">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
                <div>
                    <span class="eyebrow">TICKET DE CONFIRMATION</span>
                    <h2>Consultation #<?= (int)$consultation['id'] ?></h2>
                </div>
                <button type="button" onclick="window.print()" class="module-btn module-btn-light module-btn-sm">
                    <i class="fa-solid fa-print"></i> Imprimer le ticket
                </button>
            </div>
            <div class="split-2">
                <div>
                    <p><strong>Patient :</strong> <?= htmlspecialchars($consultation['patient_nom']) ?></p>
                    <p><strong>Téléphone :</strong> <?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($consultation['patient_telephone'])) ?></p>
                    <p><strong>Email :</strong> <?= htmlspecialchars($consultation['patient_email']) ?></p>
                    <p><strong>Zone patient :</strong> <?= htmlspecialchars($consultation['patient_localisation']) ?></p>
                    <p><strong>Date &amp; Heure :</strong> <?= htmlspecialchars(TunisiaHelper::formatFrenchDate($consultation['date_rdv'])) ?> à <?= htmlspecialchars(substr($consultation['heure_rdv'], 0, 5)) ?></p>
                    <p><strong>Mode :</strong> <?= $consultation['type_consultation'] === 'whatsapp' ? 'Téléconsultation WhatsApp' : 'Présentiel' ?></p>
                    <p><strong>Statut :</strong> <?= htmlspecialchars($consultation['statut']) ?></p>
                    <p><strong>Motif / Cas :</strong> <?= nl2br(htmlspecialchars($consultation['motif'])) ?></p>
                </div>
                <div>
                    <h4>Praticien Assigné</h4>
                    <?php if ($isMed): ?>
                        <p><strong>Médecin :</strong> <?= htmlspecialchars(TunisiaHelper::formatDrName($consultation['medecin_prenom'], $consultation['medecin_nom'])) ?></p>
                        <p><strong>Spécialité :</strong> <?= htmlspecialchars($consultation['medecin_specialite']) ?></p>
                        <p><strong>Cabinet :</strong> <?= htmlspecialchars($consultation['medecin_adresse']) ?></p>
                    <?php else: ?>
                        <p><strong>Rôle Médical :</strong> <?= htmlspecialchars($consultation['role_prenom'] . ' ' . $consultation['role_nom']) ?> (<?= htmlspecialchars($consultation['role_type']) ?>)</p>
                        <p><strong>Service :</strong> <?= htmlspecialchars($consultation['role_service']) ?></p>
                    <?php endif; ?>
                    <h4 style="margin-top:16px;">Message Secrétaire Clara (WhatsApp : +<?= htmlspecialchars($waPhone) ?>)</h4>
                    <pre style="background:#F4F1EA;padding:12px;border-radius:10px;font-size:12px;white-space:pre-wrap;border:1px solid #E6E1D7;font-family:'DM Sans',sans-serif;"><?= htmlspecialchars($consultation['whatsapp_message'] ?? '') ?></pre>
                    <p style="margin-top:10px;font-size:12.5px;">
                        <span class="module-status <?= !empty($consultation['whatsapp_envoye']) ? 'status-ok' : 'status-warn' ?>">
                            <?= !empty($consultation['whatsapp_envoye']) ? 'Envoyé automatiquement par WhatsApp' : 'Enregistré (passerelle WhatsApp non connectée)' ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
