<?php
$hero = [
    'title' => 'Modération & Détection des annonces suspectes',
    'desc'  => "Analyse heuristique transparente (photos dupliquées, annonces identiques, descriptions répétitives, quantités incohérentes, signalements). Architecture prête pour un service IA externe.",
];
$queue   = $queue ?? [];
$history = $history ?? [];
?>

<section class="panel-box">
    <h3><i class="fas fa-shield-halved"></i> File de modération &amp; annonces signalées (<?= count($queue) ?>)</h3>
    <?php if (!$queue): ?>
        <div class="empty-state">
            <i class="fas fa-circle-check"></i>
            Aucune annonce suspecte ou signalée en attente de modération actuellement.
        </div>
    <?php else: ?>
        <div class="mod-cards-list">
            <?php foreach ($queue as $item):
                $photos = $item['photos'] ?? [];
            ?>
            <article class="mod-card risk-border-<?= e($item['niveau_risque']) ?>">
                <div class="mod-card-head">
                    <div>
                        <span class="etat-pill etat-bon_etat"><?= e($item['entite_type'] === 'don' ? 'Offre de don' : 'Demande de don') ?> #<?= (int)$item['entite_id'] ?></span>
                        <strong><?= e($item['titre'] ?: '(Annonce supprimée)') ?></strong>
                        <span class="risk-pill risk-<?= e($item['niveau_risque']) ?>">Risque <?= e($item['niveau_risque']) ?> · <?= (int)$item['score_risque'] ?>/100</span>
                    </div>
                    <span class="status-pill st-<?= e($item['decision_admin'] === 'approuve' ? 'accepte' : ($item['decision_admin'] === 'refuse' ? 'refuse' : 'en_attente')) ?>">
                        <?= e(ucfirst(str_replace('_', ' ', $item['decision_admin']))) ?>
                    </span>
                </div>

                <div class="mod-card-body">
                    <?php if ($photos): ?>
                    <div class="mod-photos">
                        <?php foreach ($photos as $p): ?>
                            <img src="<?= e(UPLOAD_URL . $p['fichier']) ?>" alt="" class="thumb">
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <p><strong>Description :</strong> <?= e($item['description'] ?? '-') ?></p>
                    <p><strong>Localisation :</strong> <?= e($item['localisation'] ?? '-') ?> · <strong>Signalements :</strong> <?= (int)($item['signalements_count'] ?? 0) ?></p>

                    <div class="mod-reasons">
                        <strong>Raisons de l'alerte (moteur <?= e($item['provider']) ?>) :</strong>
                        <ul>
                            <?php foreach ($item['raisons'] as $reason): ?>
                                <li><?= e($reason) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <?php if (!empty($item['commentaire_admin'])): ?>
                        <p class="admin-mail-hint"><strong>Note admin :</strong> <?= e($item['commentaire_admin']) ?> (par <?= e($item['admin_auteur'] ?? 'Admin') ?>)</p>
                    <?php endif; ?>

                    <form class="mod-decision-form" method="post" action="<?= e(url('back', 'moderation', 'decide', ['id' => $item['id_analyse']])) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_analyse" value="<?= (int)$item['id_analyse'] ?>">
                        <input type="text" name="commentaire_admin" placeholder="Commentaire administratif facultatif...">
                        <button type="submit" name="decision" value="approuve" class="btn btn-teal btn-sm"><i class="fas fa-check"></i> Accepter l'annonce</button>
                        <button type="submit" name="decision" value="refuse" class="btn btn-outline-coral btn-sm"><i class="fas fa-ban"></i> Refuser</button>
                    </form>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel-box med-section-gap">
    <h3><i class="fas fa-history"></i> Historique des analyses et décisions (<?= count($history) ?>)</h3>
    <?php if (!$history): ?>
        <p class="muted-txt">Aucune analyse enregistrée.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Date</th><th>Annonce</th><th>Moteur</th><th>Score</th><th>Décision auto</th><th>Décision admin</th><th>Commentaire</th></tr></thead>
            <tbody>
            <?php foreach ($history as $h): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($h['date_analyse']))) ?></td>
                    <td><strong><?= e($h['titre'] ?: ($h['entite_type'] . ' #' . $h['entite_id'])) ?></strong></td>
                    <td><small><?= e($h['provider']) ?></small></td>
                    <td><span class="risk-pill risk-<?= e($h['niveau_risque']) ?>"><?= (int)$h['score_risque'] ?>/100</span></td>
                    <td><?= e(str_replace('_', ' ', $h['decision_auto'])) ?></td>
                    <td><?= e(str_replace('_', ' ', $h['decision_admin'])) ?></td>
                    <td><?= e($h['commentaire_admin'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
