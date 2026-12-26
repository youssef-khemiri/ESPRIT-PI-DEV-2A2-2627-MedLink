<?php
$hero = [
    'title' => 'Gestion des demandes de dons',
    'desc'  => "Supervisez les besoins publiés par les bénéficiaires et mettez à jour leur statut.",
];
$demandes = $demandes ?? [];
?>
<section class="panel-box">
    <h3>Toutes les demandes (<?= count($demandes) ?>)</h3>
    <?php if (!$demandes): ?>
        <div class="empty-state"><i class="fas fa-hand-holding-medical"></i>Aucune demande de don pour le moment.</div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>ID</th><th>Titre</th><th>Catégorie</th><th>Priorité</th><th>Avancement</th><th>Ville</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($demandes as $dm): ?>
                <tr>
                    <td><?= (int)$dm['id_demande'] ?></td>
                    <td><strong><?= e($dm['titre']) ?></strong></td>
                    <td><?= e($dm['nom_cat_affiche'] ?? $dm['nom_cat']) ?></td>
                    <td><span class="status-pill st-prio-<?= e($dm['priorite']) ?>"><?= e(tPriorite($dm['priorite'])) ?></span></td>
                    <td><?= (int)$dm['quantite_satisfaite'] ?> / <?= (int)$dm['quantite_necessaire'] ?></td>
                    <td><?= e($dm['ville']) ?></td>
                    <td><span class="status-pill st-dem-<?= e($dm['statut']) ?>"><?= e(tDemandeStatut($dm['statut'])) ?></span></td>
                    <td class="actions">
                        <form class="inline-form" method="post" action="<?= e(url('back', 'demande', 'updateStatut', ['id' => $dm['id_demande']])) ?>">
                            <?= csrf_field() ?>
                            <select name="statut" class="select-compact">
                                <?php foreach (DemandeDon::STATUTS as $k => $lbl): ?>
                                    <option value="<?= e($k) ?>" <?= $dm['statut'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-teal btn-sm">OK</button>
                        </form>
                        <form class="inline-form" method="post" action="<?= e(url('back', 'demande', 'delete', ['id' => $dm['id_demande']])) ?>" onsubmit="return confirm('Supprimer cette demande ?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-coral btn-sm"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
