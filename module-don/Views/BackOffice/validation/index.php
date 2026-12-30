<?php
$hero = [
    'title' => 'Demandes à confirmer',
    'desc'  => 'Confirmez ou rejetez ce que les utilisateurs ont envoyé depuis le site.',
];
$titres = [
    'don'         => ['Dons publiés', 'fa-gift'],
    'demande'     => ['Demandes de dons', 'fa-hand-holding-medical'],
    'reservation' => ['Réservations', 'fa-clock'],
    'rdv'         => ['Rendez-vous', 'fa-calendar-check'],
];
?>
<?php foreach ($titres as $type => [$titre, $icone]): $lignes = $groupes[$type]; ?>
<section class="panel-box med-section-gap">
    <h3><i class="fas <?= e($icone) ?>"></i> <?= e($titre) ?> (<?= count($lignes) ?>)</h3>
    <?php if (!$lignes): ?>
        <p class="muted-txt">Rien à traiter.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="admin-table">
            <thead><tr><th>Objet</th><th>Demandé par</th><th>Détail</th><th>Date</th><th>Décision</th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td><strong><?= e($l['titre']) ?></strong></td>
                    <td><?= e($l['qui'] !== '' ? $l['qui'] : '—') ?></td>
                    <td><?= e($l['detail']) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($l['date']))) ?></td>
                    <td class="actions">
                        <form class="inline-form" method="post" action="<?= e(url('back', 'validation', 'decide')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="<?= e($type) ?>">
                            <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                            <button type="submit" name="decision" value="confirmer" class="btn btn-teal btn-sm"><i class="fas fa-check"></i> Confirmer</button>
                            <button type="submit" name="decision" value="rejeter" class="btn btn-outline-coral btn-sm" onclick="return confirm('Rejeter cette demande ?');"><i class="fas fa-xmark"></i> Rejeter</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php endforeach; ?>
