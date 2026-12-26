<?php
$catLbl = $demande['nom_cat_affiche'] ?? $demande['nom_cat'];
$hero = [
    'sub'   => $catLbl,
    'title' => $demande['titre'],
    'desc'  => 'Demande publiée le ' . date('d/m/Y', strtotime($demande['date_publication'])) . ' · ' . $demande['ville'],
];
$needed = max(1, (int)$demande['quantite_necessaire']);
$sat    = (int)$demande['quantite_satisfaite'];
$pct    = min(100, (int)round(($sat / $needed) * 100));
$fullName = trim(($profile['prenom'] ?? '') . ' ' . ($profile['nom'] ?? ''));
?>

<div class="list-head">
    <div class="card-actions">
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande')) ?>"><i class="fas fa-arrow-left"></i> Demandes de dons</a>
        <?php if ($isOwner): ?>
            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande', 'update', ['id' => $demande['id_demande']])) ?>"><i class="fas fa-pen"></i> <?= e(t('btn_edit')) ?></a>
            <form class="inline-form" method="post" action="<?= e(url('front', 'demande', 'delete', ['id' => $demande['id_demande']])) ?>" onsubmit="return confirm('Supprimer cette demande ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id_demande" value="<?= (int)$demande['id_demande'] ?>">
                <button type="submit" class="btn btn-outline-coral btn-sm"><i class="fas fa-trash"></i> <?= e(t('btn_delete')) ?></button>
            </form>
        <?php endif; ?>
    </div>
    <div class="card-actions">
        <span class="status-pill st-prio-<?= e($demande['priorite']) ?>">Priorité : <?= e(tPriorite($demande['priorite'])) ?></span>
        <span class="status-pill st-dem-<?= e($demande['statut']) ?>"><?= e(tDemandeStatut($demande['statut'])) ?></span>
    </div>
</div>

<div class="don-detail-grid">
    <div class="don-detail-main">
        <section class="panel-box">
            <?php if (!empty($demande['photo'])): ?>
                <div class="detail-gallery">
                    <img src="<?= e(UPLOAD_URL . $demande['photo']) ?>" alt="<?= e($demande['titre']) ?>" class="detail-main-photo">
                </div>
            <?php endif; ?>

            <div class="detail-meta-pills">
                <span class="meta-chip"><i class="fas fa-tag"></i> <?= e($catLbl) ?></span>
                <span class="meta-chip"><i class="fas fa-city"></i> <?= e($demande['ville']) ?></span>
                <span class="meta-chip"><i class="fas fa-map-marker-alt"></i> <?= e($demande['localisation']) ?></span>
            </div>

            <h2 class="detail-section-title">Besoin détaillé</h2>
            <p class="detail-description"><?= nl2br(e($demande['description'])) ?></p>

            <div class="qty-kpi-strip">
                <div class="qty-kpi"><span>Quantité nécessaire</span><strong><?= $needed ?></strong></div>
                <div class="qty-kpi is-dist"><span>Quantité satisfaite</span><strong><?= $sat ?></strong></div>
                <div class="qty-kpi is-disp"><span>Reste à combler</span><strong><?= max(0, $needed - $sat) ?></strong></div>
                <div class="qty-kpi"><span>Avancement</span><strong><?= $pct ?>%</strong></div>
            </div>
            <div class="progress-bar-wrap"><div class="progress-bar-fill" style="width: <?= $pct ?>%"></div></div>

            <?php if ($isOwner): ?>
            <form class="med-form light-form med-section-gap" method="post" action="<?= e(url('front', 'demande', 'updateStatut', ['id' => $demande['id_demande']])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_demande" value="<?= (int)$demande['id_demande'] ?>">
                <div class="form-row">
                    <div>
                        <label for="dem_st">Mettre à jour le statut de la demande</label>
                        <select id="dem_st" name="statut">
                            <?php foreach (DemandeDon::STATUTS as $k => $lbl): ?>
                                <option value="<?= e($k) ?>" <?= $demande['statut'] === $k ? 'selected' : '' ?>><?= e(tDemandeStatut($k)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex;align-items:flex-end;">
                        <button type="submit" class="btn btn-teal btn-sm">Enregistrer le statut</button>
                    </div>
                </div>
            </form>
            <?php endif; ?>
        </section>

        <!-- Propositions reçues -->
        <section class="panel-box">
            <h3><i class="fas fa-handshake-angle"></i> Propositions de dons reçues (<?= count($propositions) ?>)</h3>
            <?php if (!$propositions): ?>
                <p class="muted-txt">Aucune proposition reçue pour le moment.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Donateur</th><th>Quantité</th><th>Message</th><th>Statut</th><?php if ($isOwner): ?><th>Action</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php foreach ($propositions as $p): ?>
                            <tr>
                                <td>
                                    <strong><?= e($p['nom_donateur']) ?></strong>
                                    <?php if (!empty($p['don_titre'])): ?><br><small>Don lié : <?= e($p['don_titre']) ?></small><?php endif; ?>
                                </td>
                                <td><?= (int)$p['quantite_proposee'] ?></td>
                                <td><?= e($p['message']) ?></td>
                                <td><span class="status-pill st-<?= e($p['statut'] === 'remise' ? 'distribue' : ($p['statut'] === 'acceptee' ? 'accepte' : ($p['statut'] === 'refusee' ? 'refuse' : 'en_attente'))) ?>"><?= e(ucfirst($p['statut'])) ?></span></td>
                                <?php if ($isOwner): ?>
                                <td class="actions">
                                    <?php if ($p['statut'] === 'proposee'): ?>
                                    <form class="inline-form" method="post" action="<?= e(url('front', 'demande', 'updateProposition')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_proposition" value="<?= (int)$p['id_proposition'] ?>">
                                        <input type="hidden" name="statut" value="acceptee">
                                        <button type="submit" class="btn btn-outline-teal btn-sm">Accepter</button>
                                    </form>
                                    <form class="inline-form" method="post" action="<?= e(url('front', 'demande', 'updateProposition')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_proposition" value="<?= (int)$p['id_proposition'] ?>">
                                        <input type="hidden" name="statut" value="refusee">
                                        <button type="submit" class="btn btn-outline-coral btn-sm">Refuser</button>
                                    </form>
                                    <?php endif; ?>
                                    <?php if (in_array($p['statut'], ['proposee', 'acceptee'], true)): ?>
                                    <form class="inline-form" method="post" action="<?= e(url('front', 'demande', 'updateProposition')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_proposition" value="<?= (int)$p['id_proposition'] ?>">
                                        <input type="hidden" name="statut" value="remise">
                                        <button type="submit" class="btn btn-teal btn-sm">Marquer remise</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="don-detail-side">
        <?php if (!$isOwner && !in_array($demande['statut'], ['satisfaite', 'annulee'], true)): ?>
        <section class="panel-box action-highlight-card">
            <h3><i class="fas fa-hand-holding-heart"></i> <?= e(t('btn_propose_don')) ?></h3>
            <form class="med-form light-form" method="post" action="<?= e(url('front', 'demande', 'propose', ['id' => $demande['id_demande']])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_demande" value="<?= (int)$demande['id_demande'] ?>">
                <?php if ($myDons): ?>
                <div class="form-group">
                    <label for="prop_don">Associer un de mes dons (optionnel)</label>
                    <select id="prop_don" name="id_dons">
                        <option value="">-- Nouvelle proposition directe --</option>
                        <?php foreach ($myDons as $md): ?>
                            <option value="<?= (int)$md['id_dons'] ?>"><?= e($md['titre']) ?> (<?= (int)$md['quantite_disponible'] ?> disp.)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div class="form-group">
                    <label for="prop_nom">Votre nom *</label>
                    <input type="text" id="prop_nom" name="nom_donateur" value="<?= e($fullName) ?>" required>
                </div>
                <div class="form-group">
                    <label for="prop_qte">Quantité proposée *</label>
                    <input type="number" id="prop_qte" name="quantite_proposee" min="1" max="<?= max(1, $needed) ?>" value="1" required>
                </div>
                <div class="form-group">
                    <label for="prop_tel">Téléphone</label>
                    <input type="tel" id="prop_tel" name="telephone_donateur" value="<?= e($profile['telephone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="prop_msg">Message *</label>
                    <textarea id="prop_msg" name="message" rows="3" placeholder="Je dispose de ce matériel..." required></textarea>
                </div>
                <button type="submit" class="btn btn-teal btn-full"><i class="fas fa-paper-plane"></i> Envoyer ma proposition</button>
            </form>
        </section>

        <section class="panel-box">
            <h3><i class="fas fa-comments"></i> <?= e(t('btn_contact_benef')) ?></h3>
            <?php if (!empty($demande['afficher_telephone']) && !empty($demande['telephone'])): ?>
                <div class="phone-consent-box">
                    <i class="fas fa-phone"></i>
                    <div>
                        <small>Téléphone autorisé par le bénéficiaire :</small>
                        <a href="tel:<?= e($demande['telephone']) ?>"><strong><?= e($demande['telephone']) ?></strong></a>
                    </div>
                </div>
            <?php else: ?>
                <p class="muted-txt"><i class="fas fa-shield-alt"></i> Numéro masqué pour protéger la vie privée. Contactez via la messagerie interne :</p>
            <?php endif; ?>
            <form class="med-form light-form" method="post" action="<?= e(url('front', 'messagerie', 'contactUser')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="demande_echange">
                <input type="hidden" name="id_demande" value="<?= (int)$demande['id_demande'] ?>">
                <div class="form-group">
                    <label for="ben_msg_nom">Votre nom *</label>
                    <input type="text" id="ben_msg_nom" name="expediteur_nom" value="<?= e($fullName) ?>" required>
                </div>
                <div class="form-group">
                    <label for="ben_msg_txt">Message *</label>
                    <textarea id="ben_msg_txt" name="message" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-outline-teal btn-full"><i class="fas fa-paper-plane"></i> Contacter</button>
            </form>
        </section>
        <?php endif; ?>

        <section class="panel-box">
            <h3><i class="fas fa-headset"></i> Assistance</h3>
            <p class="muted-txt">Besoin d'aide concernant cette demande ? Contactez l'administrateur MEDLink.</p>
            <a class="btn btn-outline-teal btn-sm btn-full" href="<?= e(url('front', 'messagerie')) ?>#contact-admin">
                <i class="fas fa-headset"></i> <?= e(t('btn_contact_admin')) ?>
            </a>
        </section>
    </aside>
</div>
