<?php
$space = 'back';
require __DIR__ . '/../../Shared/header.php';

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<div class="bo-panel-head" style="border:none;padding-bottom:0;margin-bottom:16px;">
    <div>
        <h1 style="font-size:24px;">Consultations — Suivi &amp; Calendrier Back Office</h1>
        <p style="color:var(--bo-muted);font-size:13px;">Consultez les rendez-vous réservés, filtrez par mode ou statut et mettez à jour leur avancement.</p>
    </div>
</div>

<?php if ($flashSuccess): ?>
    <div class="bo-notice ok"><i class="fa-solid fa-circle-check"></i> <?= $flashSuccess ?></div>
<?php endif; ?>
<?php if ($flashError): ?>
    <div class="bo-notice err"><i class="fa-solid fa-triangle-exclamation"></i> <?= $flashError ?></div>
<?php endif; ?>

<div class="bo-panel">
    <form method="GET" action="index.php" class="bo-form">
        <input type="hidden" name="space" value="back">
        <input type="hidden" name="controller" value="consultation">
        <input type="hidden" name="action" value="index">
        <div class="form-row">
            <div>
                <label>Mode de consultation</label>
                <select name="type_consultation">
                    <option value="">Tous</option>
                    <option value="presentiel" <?= ($filters['type_consultation'] ?? '') === 'presentiel' ? 'selected' : '' ?>>Présentiel</option>
                    <option value="whatsapp" <?= ($filters['type_consultation'] ?? '') === 'whatsapp' ? 'selected' : '' ?>>En ligne (WhatsApp)</option>
                </select>
            </div>
            <div>
                <label>Statut</label>
                <select name="statut">
                    <option value="">Tous</option>
                    <option value="en_attente" <?= ($filters['statut'] ?? '') === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                    <option value="confirmee" <?= ($filters['statut'] ?? '') === 'confirmee' ? 'selected' : '' ?>>Confirmée</option>
                    <option value="terminee" <?= ($filters['statut'] ?? '') === 'terminee' ? 'selected' : '' ?>>Terminée</option>
                    <option value="annulee" <?= ($filters['statut'] ?? '') === 'annulee' ? 'selected' : '' ?>>Annulée</option>
                </select>
            </div>
            <div>
                <label>Zone patient</label>
                <input type="text" name="localisation" placeholder="Ex: Tunis" value="<?= htmlspecialchars($filters['localisation'] ?? '') ?>">
            </div>
            <div style="display:flex;align-items:flex-end;gap:8px;">
                <button type="submit" class="bo-btn bo-btn-coral" style="flex:1;"><i class="fa-solid fa-filter"></i> Filtrer</button>
                <a href="index.php?space=back&controller=consultation&action=index" class="bo-btn bo-btn-light"><i class="fa-solid fa-rotate-left"></i></a>
            </div>
        </div>
    </form>
</div>

<div class="bo-panel">
    <div class="bo-table-wrap">
        <table class="bo-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Zone</th>
                    <th>Praticien</th>
                    <th>Date &amp; Heure</th>
                    <th>Mode</th>
                    <th>Statut</th>
                    <th>Fiche Clara</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($consultations)): ?>
                    <tr><td colspan="8" style="text-align:center;color:var(--bo-muted);">Aucune consultation trouvée.</td></tr>
                <?php else: ?>
                    <?php foreach ($consultations as $c): ?>
                        <tr>
                            <td><strong>#<?= (int)$c['id'] ?></strong></td>
                            <td>
                                <strong><?= htmlspecialchars($c['patient_nom']) ?></strong><br>
                                <small><?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($c['patient_telephone'])) ?> · <?= htmlspecialchars($c['patient_email']) ?></small><br>
                                <?php if (!empty($c['user_email'])): ?>
                                    <small title="Compte MEDLINK qui a pris le rendez-vous"><i class="fa-regular fa-circle-user"></i> <?= htmlspecialchars(trim($c['user_first_name'] . ' ' . $c['user_last_name'])) ?> (<?= htmlspecialchars($c['user_email']) ?>)</small>
                                <?php else: ?>
                                    <small style="color:var(--bo-muted);"><i class="fa-regular fa-circle-user"></i> Sans compte</small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($c['patient_localisation']) ?></td>
                            <td>
                                <?php if (!empty($c['medecin_id'])): ?>
                                    <strong><?= htmlspecialchars(TunisiaHelper::formatDrName($c['medecin_prenom'] ?? '', $c['medecin_nom'] ?? '')) ?></strong><br>
                                    <span class="bo-pill ink"><?= htmlspecialchars($c['medecin_specialite']) ?></span>
                                <?php else: ?>
                                    <strong><?= htmlspecialchars(($c['role_prenom'] ?? '') . ' ' . ($c['role_nom'] ?? '')) ?></strong><br>
                                    <span class="bo-pill warn"><?= htmlspecialchars($c['role_type'] ?? 'Rôle médical') ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($c['date_rdv']) ?><br>
                                <small><?= htmlspecialchars(substr($c['heure_rdv'], 0, 5)) ?></small>
                            </td>
                            <td>
                                <span class="bo-pill <?= $c['type_consultation'] === 'whatsapp' ? 'ok' : 'ink' ?>">
                                    <?= $c['type_consultation'] === 'whatsapp' ? 'WhatsApp' : 'Présentiel' ?>
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="index.php?space=back&controller=consultation&action=update_statut&id=<?= (int)$c['id'] ?>
<?= csrf_field() ?>" style="display:flex;gap:5px;">
                                    <input type="hidden" name="redirect" value="index.php?space=back&controller=consultation&action=index">
                                    <select name="statut" style="padding:5px;border:1px solid #D8DFE0;border-radius:7px;font-size:12px;">
                                        <?php foreach (['en_attente' => 'En attente', 'confirmee' => 'Confirmée', 'terminee' => 'Terminée', 'annulee' => 'Annulée'] as $k => $lbl): ?>
                                            <option value="<?= $k ?>" <?= $c['statut'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="bo-btn bo-btn-sm">OK</button>
                                </form>
                            </td>
                            <td>
                                <small style="display:block;max-width:240px;white-space:pre-line;color:var(--bo-muted);">
                                    <?= htmlspecialchars(mb_strimwidth($c['whatsapp_message'] ?? 'Aucun message', 0, 110, '...')) ?>
                                </small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
