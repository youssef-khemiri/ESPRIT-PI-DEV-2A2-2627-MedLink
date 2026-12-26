<?php
$hero = [
    'title' => 'Supervision des rendez-vous',
    'desc'  => "Consultez et mettez à jour l'ensemble des rendez-vous planifiés entre donateurs et bénéficiaires.",
];
$rdvs = $rdvs ?? [];
?>
<section class="panel-box">
    <h3>Tous les rendez-vous (<?= count($rdvs) ?>)</h3>
    <?php if (!$rdvs): ?>
        <div class="empty-state"><i class="fas fa-calendar-days"></i>Aucun rendez-vous enregistré.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Don</th><th>Date &amp; Créneau</th><th>Bénéficiaire</th><th>Lieu</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($rdvs as $rv): ?>
                <tr>
                    <td><?= (int)$rv['id_rdv'] ?></td>
                    <td><a href="<?= e(url('back', 'don', 'show', ['id' => $rv['id_dons']])) ?>"><strong><?= e($rv['don_titre']) ?></strong></a></td>
                    <td><?= e(date('d/m/Y', strtotime($rv['date_rdv']))) ?> · <?= e($rv['creneau_horaire']) ?></td>
                    <td><?= e($rv['beneficiaire_nom']) ?></td>
                    <td><?= e($rv['lieu']) ?></td>
                    <td><span class="status-pill st-rdv-<?= e($rv['statut']) ?>"><?= e(tRdvStatut($rv['statut'])) ?></span></td>
                    <td>
                        <form class="inline-form" method="post" action="<?= e(url('back', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>">
                            <?= csrf_field() ?>
                            <select name="statut" class="select-compact">
                                <?php foreach (RendezVous::STATUTS as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= $rv['statut'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-teal btn-sm">OK</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
