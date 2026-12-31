<?php
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => t('nav_messages'),
    'desc'  => 'Échangez en toute confidentialité avec les donateurs, bénéficiaires et l\'administration MEDLink.',
];
$conversations = $conversations ?? [];
$supportCats   = $supportCats ?? Messagerie::SUPPORT_CATEGORIES;
$dons          = $dons ?? [];
$profile       = $profile ?? [];
$fullName      = trim(($profile['prenom'] ?? '') . ' ' . ($profile['nom'] ?? ''));
?>

<div class="don-detail-grid">
    <!-- Liste des conversations -->
    <div class="don-detail-main">
        <section class="panel-box">
            <h3><i class="fas fa-comments"></i> Mes conversations (<?= count($conversations) ?>)</h3>
            <?php if (!$conversations): ?>
                <div class="empty-state">
                    <i class="fas fa-envelope-open-text"></i>
                    Aucune conversation pour le moment. Contactez un donateur depuis la fiche d'un don ou écrivez à l'administration ci-contre.
                </div>
            <?php else: ?>
                <div class="conv-list">
                    <?php foreach ($conversations as $c):
                        $typeLabel = $c['type'] === 'support_admin'
                            ? 'Support Admin'
                            : ($c['type'] === 'don_echange' ? 'Échange Don' : 'Échange Demande');
                    ?>
                    <a href="<?= e(url('front', 'messagerie', 'show', ['id' => (int)$c['id_conv']])) ?>" class="conv-item">
                        <div class="conv-item-top">
                            <strong><?= e($c['sujet']) ?></strong>
                            <span class="status-pill st-conv-<?= e($c['statut']) ?>"><?= e(Messagerie::STATUTS[$c['statut']] ?? $c['statut']) ?></span>
                        </div>
                        <div class="conv-item-meta">
                            <span class="etat-pill etat-bon_etat"><?= e($typeLabel) ?></span>
                            <span><i class="far fa-clock"></i> <?= e(date('d/m/Y H:i', strtotime($c['date_dernier_msg']))) ?></span>
                        </div>
                        <?php if (!empty($c['dernier_message'])): ?>
                            <p class="conv-preview"><?= e(mb_strimwidth($c['dernier_message'], 0, 120, '…')) ?></p>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Formulaire Contacter l'administrateur -->
    <aside class="don-detail-side" id="contact-admin">
        <section class="panel-box action-highlight-card">
            <h3><i class="fas fa-headset"></i> <?= e(t('btn_contact_admin')) ?></h3>
            <p class="muted-txt">Posez une question, signalez un problème, demandez de l'assistance ou signalez un don suspect.</p>

            <form class="med-form light-form" method="post" action="<?= e(url('front', 'messagerie', 'contactAdmin')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="sup_cat">Objet de la demande *</label>
                    <select id="sup_cat" name="categorie_support" required>
                        <?php foreach ($supportCats as $k => $lbl): ?>
                            <option value="<?= e($k) ?>"><?= e($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="sup_nom">Votre nom complet *</label>
                    <input type="text" id="sup_nom" name="initiateur_nom" value="<?= e($fullName) ?>" required>
                </div>
                <div class="form-group">
                    <label for="sup_sujet">Sujet *</label>
                    <input type="text" id="sup_sujet" name="sujet" maxlength="180" placeholder="Ex: Problème de réservation..." required>
                </div>
                <?php if ($dons): ?>
                <div class="form-group">
                    <label for="sup_don">Don concerné (optionnel)</label>
                    <select id="sup_don" name="id_dons">
                        <option value="">-- Aucun --</option>
                        <?php foreach (array_slice($dons, 0, 30) as $d): ?>
                            <option value="<?= (int)$d['id_dons'] ?>">#<?= (int)$d['id_dons'] ?> — <?= e($d['titre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="sup_msg">Votre message *</label>
                    <textarea id="sup_msg" name="message" rows="4" placeholder="Décrivez votre demande ou le problème rencontré..." required></textarea>
                </div>
                <button type="submit" class="btn btn-teal btn-full"><i class="fas fa-paper-plane"></i> Envoyer à l'administrateur</button>
            </form>
        </section>
    </aside>
</div>
