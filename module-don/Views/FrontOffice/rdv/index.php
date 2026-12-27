<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => t('nav_appointments'),
    'desc'  => 'Consultez vos rendez-vous de remise de dons, confirmez, reprogrammez ou annulez en un clic.',
];
$rdvs = $rdvs ?? [];
$dons = $dons ?? [];
?>

<section class="panel-box">
    <div class="section-head-inline">
        <h3><i class="fas fa-calendar-check"></i> Mes rendez-vous (<?= count($rdvs) ?>)</h3>
        <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'don')) ?>"><i class="fas fa-plus"></i> Choisir un don</a>
    </div>

    <?php if (!$rdvs): ?>
        <div class="empty-state">
            <i class="fas fa-calendar-days"></i>
            Vous n'avez aucun rendez-vous planifié pour le moment. Ouvrez la fiche d'un don pour réserver un créneau.
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Don</th>
                    <th>Date &amp; Créneau</th>
                    <th>Lieu</th>
                    <th>Rôle / Contact</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rdvs as $rv):
                $isDonor = AuthContext::owns(
                    isset($rv['don_id_user']) && $rv['don_id_user'] !== null ? (int)$rv['don_id_user'] : null,
                    $rv['don_owner_token'] ?? null
                );
                $canAct = in_array($rv['statut'], ['en_attente', 'confirme'], true);
            ?>
                <tr>
                    <td>
                        <a href="<?= e(url('front', 'don', 'show', ['id' => (int)$rv['id_dons']])) ?>">
                            <strong><?= e($rv['don_titre']) ?></strong>
                        </a>
                        <?php if (!empty($rv['note'])): ?><br><small class="muted-txt"><?= e($rv['note']) ?></small><?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e(date('d/m/Y', strtotime($rv['date_rdv']))) ?></strong><br>
                        <span class="meta-chip"><?= e($rv['creneau_horaire']) ?></span>
                    </td>
                    <td><?= e($rv['lieu']) ?></td>
                    <td>
                        <?= $isDonor ? '<span class="etat-pill etat-bon_etat">Donateur</span>' : '<span class="etat-pill etat-neuf">Bénéficiaire</span>' ?>
                        <br><small><?= e($rv['beneficiaire_nom']) ?></small>
                    </td>
                    <td><span class="status-pill st-rdv-<?= e($rv['statut']) ?>"><?= e(tRdvStatut($rv['statut'])) ?></span></td>
                    <td class="actions">
                        <?php if ($canAct): ?>
                            <?php if ($isDonor && $rv['statut'] === 'en_attente'): ?>
                            <form class="inline-form" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="statut" value="confirme">
                                <button type="submit" class="btn btn-teal btn-sm">Confirmer</button>
                            </form>
                            <?php endif; ?>

                            <?php if ($isDonor && $rv['statut'] === 'confirme'): ?>
                            <form class="inline-form" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="statut" value="termine">
                                <button type="submit" class="btn btn-teal btn-sm">Terminé</button>
                            </form>
                            <form class="inline-form" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="statut" value="non_honore">
                                <button type="submit" class="btn btn-outline-coral btn-sm">Non honoré</button>
                            </form>
                            <?php endif; ?>

                            <button type="button" class="btn btn-outline-teal btn-sm js-toggle-reschedule" data-rdv="<?= (int)$rv['id_rdv'] ?>">
                                Reprogrammer
                            </button>

                            <form class="inline-form" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>" onsubmit="return confirm('Annuler ce rendez-vous ?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="statut" value="annule">
                                <button type="submit" class="btn btn-outline-coral btn-sm">Annuler</button>
                            </form>

                            <form class="reschedule-inline-form" id="resched-<?= (int)$rv['id_rdv'] ?>" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>" hidden>
                                <?= csrf_field() ?>
                                <input type="hidden" name="statut" value="<?= e($rv['statut']) ?>">
                                <input type="date" name="new_date_rdv" min="<?= date('Y-m-d') ?>" value="<?= e($rv['date_rdv']) ?>" required>
                                <select name="new_creneau" required>
                                    <?php foreach (RendezVous::CRENEAUX_DEFAUT as $cr): ?>
                                        <option value="<?= e($cr) ?>" <?= $rv['creneau_horaire'] === $cr ? 'selected' : '' ?>><?= e($cr) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-teal btn-sm">Valider</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'show', ['id' => (int)$rv['id_dons']])) ?>">Voir le don</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<script>
document.querySelectorAll('.js-toggle-reschedule').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var el = document.getElementById('resched-' + btn.getAttribute('data-rdv'));
        if (el) el.hidden = !el.hidden;
    });
});
</script>
