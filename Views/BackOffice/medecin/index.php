<?php
$space = 'back';
require __DIR__ . '/../../Shared/header.php';

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
$fieldErrors  = $_SESSION['field_errors'] ?? [];
$old          = $_SESSION['old_input'] ?? [];
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['field_errors'], $_SESSION['old_input']);

$isEdit = !empty($editMedecin);
$formAction = $isEdit
    ? 'index.php?space=back&controller=medecin&action=update&id=' . (int)$editMedecin['id']
    : 'index.php?space=back&controller=medecin&action=create';

$val = static fn(string $key, $default = '') => $editMedecin[$key] ?? $old[$key] ?? $default;
$latInit = $val('latitude', '36.8065');
$lngInit = $val('longitude', '10.1815');
?>

<div class="bo-panel-head" style="border:none;padding-bottom:0;margin-bottom:16px;">
    <div>
        <h1 style="font-size:24px;">Gestion des Médecins (C / R / U / D)</h1>
        <p style="color:var(--bo-muted);font-size:13px;">Ajoutez vos médecins, choisissez leurs horaires et épinglez leur cabinet sur la carte réelle.</p>
    </div>
</div>

<?php if ($flashSuccess): ?>
    <div class="bo-notice ok"><i class="fa-solid fa-circle-check"></i> <?= $flashSuccess ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="bo-notice err"><i class="fa-solid fa-triangle-exclamation"></i> <?= $flashError ?></div>
<?php endif; ?>

<div class="bo-split-2">
    <div class="bo-panel">
        <div class="bo-panel-head">
            <h3><i class="fa-solid fa-user-doctor"></i> <?= $isEdit ? 'Modifier ' . htmlspecialchars(TunisiaHelper::formatDrName($editMedecin['prenom'], $editMedecin['nom'])) : 'Ajouter un Médecin' ?></h3>
        </div>

        <form method="POST" action="<?= $formAction ?>" enctype="multipart/form-data" class="bo-form js-validate-praticien" novalidate>
            <div class="form-row">
                <div>
                    <label>Nom *</label>
                    <input type="text" name="nom" required value="<?= htmlspecialchars($val('nom')) ?>">
                </div>
                <div>
                    <label>Prénom *</label>
                    <input type="text" name="prenom" required value="<?= htmlspecialchars($val('prenom')) ?>">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Spécialité *</label>
                    <input type="text" name="specialite" list="specList" required placeholder="Cardiologie, Pédiatrie..." value="<?= htmlspecialchars($val('specialite')) ?>">
                    <datalist id="specList">
                        <!-- Médecine générale -->
                        <option value="Généraliste">
                        <option value="Médecin de famille">
                        <!-- Spécialistes -->
                        <option value="Cardiologue">
                        <option value="Dermatologue">
                        <option value="Neurologue">
                        <option value="Pneumologue">
                        <option value="Endocrinologue">
                        <option value="Ophtalmologue">
                        <option value="Orthopédiste">
                        <option value="ORL">
                        <!-- Santé de la femme -->
                        <option value="Gynécologue">
                        <option value="Obstétricien">
                        <!-- Santé mentale -->
                        <option value="Psychiatre">
                        <!-- Enfants -->
                        <option value="Pédiatre">
                        <option value="Pédopsychiatre">
                        <!-- Santé bucco-dentaire -->
                        <option value="Dentiste">
                        <option value="Orthodontiste">
                        <option value="Parodontiste">
                        <!-- Autres spécialités médicales -->
                        <option value="Radiologue">
                    </datalist>
                </div>
                <div>
                    <label>Localisation / Ville *</label>
                    <input type="text" id="boLocInput" name="localisation" required placeholder="Ex: Tunis, Ariana, Sousse" value="<?= htmlspecialchars($val('localisation')) ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Adresse complète du Cabinet *</label>
                <input type="text" id="boAddrInput" name="adresse_cabinet" required value="<?= htmlspecialchars($val('adresse_cabinet')) ?>" placeholder="Rue, avenue, bâtiment...">
            </div>

            <!-- Carte GPS Picker -->
            <div class="form-group">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <label style="margin-bottom:0;">Position du cabinet sur la carte (cliquez pour déplacer le repère)</label>
                    <button type="button" id="boGeocodeBtn" class="bo-btn bo-btn-light bo-btn-sm">
                        <i class="fa-solid fa-location-dot"></i> Localiser par adresse
                    </button>
                </div>
                <div id="boMapPicker" class="bo-map-picker" data-lat="<?= htmlspecialchars($latInit ?: '36.8065') ?>" data-lng="<?= htmlspecialchars($lngInit ?: '10.1815') ?>"></div>
                <div class="form-row" style="margin-top:8px;margin-bottom:0;">
                    <div>
                        <label>Latitude</label>
                        <input type="text" id="boLatInput" name="latitude" value="<?= htmlspecialchars($val('latitude')) ?>" placeholder="Ex: 36.8065">
                    </div>
                    <div>
                        <label>Longitude</label>
                        <input type="text" id="boLngInput" name="longitude" value="<?= htmlspecialchars($val('longitude')) ?>" placeholder="Ex: 10.1815">
                    </div>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Numéro Tunisien WhatsApp (8 chiffres) *</label>
                    <input type="text" name="telephone" maxlength="8" inputmode="numeric" pattern="[0-9]{8}" required
                           placeholder="Ex: 22334455" value="<?= htmlspecialchars(TunisiaHelper::normalizePhone((string)$val('telephone'))) ?>">
                    <?php if (!empty($fieldErrors['telephone'])): ?>
                        <span class="field-error"><?= htmlspecialchars($fieldErrors['telephone']) ?></span>
                    <?php endif; ?>
                </div>
                <div>
                    <label>Adresse Email (pour Clara) *</label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($val('email')) ?>">
                    <?php if (!empty($fieldErrors['email'])): ?>
                        <span class="field-error"><?= htmlspecialchars($fieldErrors['email']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Jours de disponibilité *</label>
                <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:4px;">
                    <?php
                    $joursEdit = array_map('trim', explode(',', (string)$val('jours_dispo', 'Lun,Mar,Mer,Jeu,Ven')));
                    foreach (['Lun','Mar','Mer','Jeu','Ven','Sam','Dim'] as $j):
                    ?>
                    <label style="cursor:pointer;display:flex;align-items:center;gap:5px;font-weight:500;">
                        <input type="checkbox" name="jours_dispo[]" value="<?= $j ?>" style="width:auto;accent-color:#FF5A4E;"
                            <?= in_array($j, $joursEdit, true) ? 'checked' : '' ?>>
                        <?= $j ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Dispo à partir de *</label>
                    <input type="time" name="heure_debut" value="<?= htmlspecialchars(substr((string)$val('heure_debut', '08:30'), 0, 5)) ?>">
                </div>
                <div>
                    <label>Jusqu'à *</label>
                    <input type="time" name="heure_fin" value="<?= htmlspecialchars(substr((string)$val('heure_fin', '17:30'), 0, 5)) ?>">
                </div>
                <div>
                    <label>Tarif (DT) *</label>
                    <input type="number" step="0.5" name="tarif" required value="<?= htmlspecialchars($val('tarif', '60')) ?>">
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label>Importer une Photo</label>
                    <input type="file" name="photo_file" accept="image/*">
                </div>
                <div>
                    <label>Ou URL Photo</label>
                    <input type="text" name="photo" placeholder="Optionnel" value="<?= htmlspecialchars($val('photo')) ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Consignes pour Clara (Secrétaire)</label>
                <textarea name="instructions_secretaire" rows="2" placeholder="Consignes spécifiques envoyées au patient..."><?= htmlspecialchars($val('instructions_secretaire')) ?></textarea>
            </div>

            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="disponible" value="1" style="width:auto;accent-color:#FF5A4E;"
                        <?= (!isset($editMedecin['disponible']) || (int)$editMedecin['disponible'] === 1) ? 'checked' : '' ?>>
                    Médecin disponible pour prise de rendez-vous
                </label>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" class="bo-btn bo-btn-coral">
                    <i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Mettre à jour' : 'Ajouter le médecin' ?>
                </button>
                <?php if ($isEdit): ?>
                    <a href="index.php?space=back&controller=medecin&action=index" class="bo-btn bo-btn-light">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="bo-panel">
        <div class="bo-panel-head">
            <h3><i class="fa-solid fa-list"></i> Liste des Médecins (<?= count($medecins) ?>)</h3>
        </div>
        <?php if (empty($medecins)): ?>
            <p style="color:var(--bo-muted);font-size:13px;">Aucun médecin ajouté pour le moment.</p>
        <?php else: ?>
            <div class="bo-table-wrap">
                <table class="bo-table">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Médecin &amp; Spécialité</th>
                            <th>Zone &amp; Contact</th>
                            <th>Dispo</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($medecins as $m): ?>
                            <?php
                                $drNom  = TunisiaHelper::formatDrName($m['prenom'], $m['nom']);
                                $hDebut = !empty($m['heure_debut']) ? substr($m['heure_debut'], 0, 5) : '08:30';
                                $hFin   = !empty($m['heure_fin']) ? substr($m['heure_fin'], 0, 5) : '17:30';
                                $jours  = !empty($m['jours_dispo']) ? $m['jours_dispo'] : 'Lun - Ven';
                            ?>
                            <tr>
                                <td>
                                    <?php if (!empty($m['photo'])): ?>
                                        <img src="<?= htmlspecialchars($m['photo']) ?>" alt="" style="width:46px;height:46px;object-fit:cover;border-radius:10px;">
                                    <?php else: ?>
                                        <i class="fa-solid fa-user-doctor" style="font-size:22px;color:#FF5A4E;"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($drNom) ?></strong><br>
                                    <span class="bo-pill ink"><?= htmlspecialchars($m['specialite']) ?></span><br>
                                    <small><?= number_format((float)$m['tarif'], 2) ?> DT</small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($m['localisation']) ?></strong><br>
                                    <small><?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($m['telephone'])) ?></small>
                                </td>
                                <td>
                                    <a href="index.php?space=back&controller=medecin&action=toggle_dispo&id=<?= (int)$m['id'] ?>" title="Cliquer pour basculer Disponible/Indisponible">
                                        <span class="bo-pill <?= (int)$m['disponible'] === 1 ? 'ok' : 'err' ?>">
                                            <?= (int)$m['disponible'] === 1 ? 'Disponible' : 'Indisponible' ?>
                                        </span>
                                    </a>
                                    <div style="font-size:11px;color:var(--bo-muted);margin-top:4px;line-height:1.35;">
                                        <strong>Dispo à partir de <?= htmlspecialchars($hDebut) ?></strong> à <?= htmlspecialchars($hFin) ?><br>
                                        <?= htmlspecialchars($jours) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;">
                                        <a href="index.php?space=back&controller=medecin&action=index&edit_id=<?= (int)$m['id'] ?>" class="bo-btn bo-btn-sm" title="Modifier">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a href="index.php?space=back&controller=medecin&action=delete&id=<?= (int)$m['id'] ?>"
                                           class="bo-btn bo-btn-coral bo-btn-sm"
                                           onclick="return confirm('Supprimer ce médecin ?');"
                                           title="Supprimer">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
