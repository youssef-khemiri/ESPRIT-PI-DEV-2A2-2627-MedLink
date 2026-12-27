<?php
$catLabel = $don['nom_cat_affiche'] ?? $don['nom_cat'];
$hero = [
    'sub'   => $catLabel,
    'title' => $don['titre'],
    'desc'  => 'Localisation : ' . $don['localisation'] . ' · Publié le ' . date('d/m/Y à H:i', strtotime($don['date_publication'])),
];

$photos = $don['photos'] ?? [];
if (!$photos && !empty($don['photo'])) {
    $photos = [['id_photo' => 0, 'fichier' => $don['photo']]];
}
$photoUrls   = array_map(fn($p) => UPLOAD_URL . $p['fichier'], $photos);
$galleryJson = json_encode($photoUrls, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$qInit = (int)($don['quantite_initiale'] ?? $don['quantite'] ?? 1);
$qRes  = (int)($don['quantite_reservee'] ?? 0);
$qDist = (int)($don['quantite_distribuee'] ?? 0);
$qDisp = (int)($don['quantite_disponible'] ?? max(0, $qInit - $qRes - $qDist));

$canReserve = $qDisp > 0
    && in_array($don['statut'], ['accepte', 'partiellement_distribue', 'reserve'], true)
    && !in_array($don['moderation_statut'] ?? 'normal', ['en_attente_moderation', 'rejete'], true);

$fullName = trim(($profile['prenom'] ?? '') . ' ' . ($profile['nom'] ?? ''));
$bookedMap = [];
foreach ($rdvs as $rv) {
    if (in_array($rv['statut'], ['en_attente', 'confirme'], true)) {
        $bookedMap[$rv['date_rdv']][] = $rv['creneau_horaire'];
    }
}
?>

<div class="list-head">
    <div class="card-actions">
        <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don')) ?>"><i class="fas fa-arrow-left"></i> <?= e(t('tab_all_dons')) ?></a>
        <?php if ($isOwner): ?>
            <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'don', 'update', ['id' => $don['id_dons']])) ?>"><i class="fas fa-pen"></i> <?= e(t('btn_edit')) ?></a>
        <?php endif; ?>
    </div>
    <div class="card-actions">
        <span class="status-pill st-<?= e($don['statut']) ?>"><?= e(tStatut($don['statut'])) ?></span>
        <?php if (!empty($don['urgent'])): ?>
            <span class="badge-urgent-sm"><i class="fas fa-bolt"></i> <?= e(t('urgent_badge')) ?></span>
        <?php endif; ?>
    </div>
</div>

<!-- Grille principale Fiche Don -->
<div class="don-detail-grid">
    <!-- Colonne gauche : Galerie + Description + Quantités + Réservations + Rendez-vous + Timeline -->
    <div class="don-detail-main">
        <!-- Photos + Description -->
        <section class="panel-box">
            <?php if ($photoUrls): ?>
            <div class="detail-gallery">
                <img src="<?= e($photoUrls[0]) ?>" alt="<?= e($don['titre']) ?>"
                     class="detail-main-photo card-gallery-trigger"
                     data-gallery="<?= e($galleryJson) ?>"
                     data-gallery-title="<?= e($don['titre']) ?>"
                     data-gallery-index="0">
                <?php if (count($photoUrls) > 1): ?>
                <div class="detail-thumbs">
                    <?php foreach ($photoUrls as $idx => $pu): ?>
                    <button type="button" class="card-thumb-btn" data-gallery="<?= e($galleryJson) ?>" data-gallery-title="<?= e($don['titre']) ?>" data-gallery-index="<?= (int)$idx ?>">
                        <img src="<?= e($pu) ?>" alt="">
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="detail-meta-pills">
                <span class="etat-pill etat-<?= e($don['etat_produit']) ?>"><?= e(tEtat($don['etat_produit'])) ?></span>
                <span class="meta-chip"><i class="fas fa-tag"></i> <?= e($catLabel) ?></span>
                <span class="meta-chip"><i class="fas fa-map-marker-alt"></i> <?= e($don['localisation']) ?></span>
                <?php if (!empty($don['type_utilisateur'])): ?>
                    <span class="meta-chip"><i class="fas fa-user"></i> <?= e(Don::TYPES_UTILISATEUR[$don['type_utilisateur']] ?? $don['type_utilisateur']) ?></span>
                <?php endif; ?>
            </div>

            <h2 class="detail-section-title">Description</h2>
            <p class="detail-description"><?= nl2br(e($don['description'])) ?></p>

            <!-- Compteurs quantités partielles -->
            <div class="qty-kpi-strip">
                <div class="qty-kpi"><span><?= e(t('qty_initial')) ?></span><strong><?= $qInit ?></strong></div>
                <div class="qty-kpi is-res"><span><?= e(t('qty_reserved')) ?></span><strong><?= $qRes ?></strong></div>
                <div class="qty-kpi is-disp"><span><?= e(t('qty_available')) ?></span><strong><?= $qDisp ?></strong></div>
                <div class="qty-kpi is-dist"><span><?= e(t('qty_distributed')) ?></span><strong><?= $qDist ?></strong></div>
            </div>
        </section>

        <!-- Réservations actives sur ce don (24h) -->
        <section class="panel-box">
            <h3><i class="fas fa-clock"></i> Réservations temporaires (24h)</h3>
            <?php if (!$reservations): ?>
                <p class="muted-txt">Aucune réservation enregistrée pour ce don.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Bénéficiaire</th><th>Qté</th><th>Statut</th><th>Compte à rebours</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($reservations as $r):
                            $isClaimer = AuthContext::owns($r['id_user_beneficiaire'] !== null ? (int)$r['id_user_beneficiaire'] : null, $r['claimer_token']);
                        ?>
                            <tr>
                                <td><?= ($isOwner || $isClaimer) ? e($r['nom_beneficiaire']) : 'Bénéficiaire #' . (int)$r['id_reservation'] ?></td>
                                <td><?= (int)$r['quantite_reservee'] ?></td>
                                <td><span class="status-pill st-<?= e($r['statut'] === 'active' ? 'reserve' : ($r['statut'] === 'confirmee' ? 'distribue' : 'en_attente')) ?>"><?= e(Reservation::STATUTS[$r['statut']] ?? $r['statut']) ?></span></td>
                                <td>
                                    <?php if ($r['statut'] === 'active'): ?>
                                        <span class="countdown-pill" data-countdown-end="<?= strtotime($r['date_expiration']) ?>"></span>
                                    <?php else: ?>
                                        <?= e(date('d/m/Y H:i', strtotime($r['date_reservation']))) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <?php if ($r['statut'] === 'active' && ($isClaimer || $isOwner)): ?>
                                        <form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'confirm', ['id' => $r['id_reservation']])) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-teal btn-sm"><?= e(t('btn_confirm_pickup')) ?></button>
                                        </form>
                                        <form class="inline-form" method="post" action="<?= e(url('front', 'reservation', 'cancel', ['id' => $r['id_reservation']])) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-coral btn-sm"><?= e(t('btn_cancel_res')) ?></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted-txt">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Historique des distributions partielles -->
        <section class="panel-box">
            <h3><i class="fas fa-boxes-packing"></i> Historique des distributions partielles</h3>
            <?php if ($isOwner && $qDisp > 0 && !in_array($don['statut'], ['en_attente', 'refuse', 'cloture'], true)): ?>
            <form class="med-form light-form inline-box-form" method="post" action="<?= e(url('front', 'distribution', 'create')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
                <h4>Enregistrer une remise directe</h4>
                <div class="form-row">
                    <div>
                        <label for="dist_ben">Nom du bénéficiaire *</label>
                        <input type="text" id="dist_ben" name="beneficiaire_nom" required placeholder="Ex: Association Espoir / Patient">
                    </div>
                    <div>
                        <label for="dist_qte">Quantité remise (max <?= $qDisp ?>) *</label>
                        <input type="number" id="dist_qte" name="quantite_distribuee" min="1" max="<?= $qDisp ?>" value="1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="dist_rem">Remarque</label>
                    <input type="text" id="dist_rem" name="remarque" placeholder="Remise en main propre...">
                </div>
                <button type="submit" class="btn btn-teal btn-sm"><i class="fas fa-check"></i> Valider la distribution</button>
            </form>
            <?php endif; ?>

            <?php if (!$distributions): ?>
                <p class="muted-txt">Aucune distribution effectuée pour le moment.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Date</th><th>Bénéficiaire</th><th>Quantité</th><th>Remarque</th></tr></thead>
                        <tbody>
                        <?php foreach ($distributions as $dist): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i', strtotime($dist['date_distribution']))) ?></td>
                                <td><strong><?= e($dist['beneficiaire_nom']) ?></strong></td>
                                <td><?= (int)$dist['quantite_distribuee'] ?> unité(s)</td>
                                <td><?= e($dist['remarque'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <?php if (!$isOwner || !empty($rdvs)): ?>
        <!-- Prise de rendez-vous (réservée aux bénéficiaires ; le donateur voit uniquement les demandes reçues) -->
        <section class="panel-box" id="rdv-section">
            <h3><i class="fas fa-calendar-check"></i> <?= e($isOwner ? 'Rendez-vous reçus' : t('btn_book_rdv')) ?></h3>

            <?php if (!$isOwner && !in_array($don['statut'], ['refuse', 'cloture', 'distribue'], true)): ?>
            <form class="med-form light-form rdv-book-form" method="post" action="<?= e(url('front', 'rdv', 'book')) ?>" id="rdv-book-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
                <input type="hidden" name="id_dispo" id="rdv_id_dispo" value="">

                <div class="rdv-calendar-bar" id="rdv-calendar-bar"></div>

                <div class="form-row">
                    <div>
                        <label for="rdv_date">Date souhaitée *</label>
                        <input type="date" id="rdv_date" name="date_rdv" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                    </div>
                    <div>
                        <label for="rdv_creneau">Créneau horaire *</label>
                        <select id="rdv_creneau" name="creneau_horaire" required>
                            <?php foreach (RendezVous::CRENEAUX_DEFAUT as $cr): ?>
                                <option value="<?= e($cr) ?>"><?= e($cr) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label for="rdv_nom">Votre nom complet *</label>
                        <input type="text" id="rdv_nom" name="beneficiaire_nom" value="<?= e($fullName) ?>" required>
                    </div>
                    <div>
                        <label for="rdv_tel">Téléphone</label>
                        <input type="tel" id="rdv_tel" name="beneficiaire_tel" value="<?= e($profile['telephone'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label for="rdv_lieu">Lieu de rencontre *</label>
                        <input type="text" id="rdv_lieu" name="lieu" value="<?= e($don['localisation']) ?>" required>
                    </div>
                    <div>
                        <label for="rdv_note">Note (optionnelle)</label>
                        <input type="text" id="rdv_note" name="note" placeholder="Précision horaire ou point de rendez-vous...">
                    </div>
                </div>
                <button type="submit" class="btn btn-teal"><i class="fas fa-calendar-plus"></i> Confirmer la demande de rendez-vous</button>
            </form>
            <?php endif; ?>

            <?php if ($rdvs): ?>
            <div class="table-wrap med-section-gap">
                <table class="admin-table">
                    <thead><tr><th>Date</th><th>Créneau</th><th>Bénéficiaire</th><th>Statut</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($rdvs as $rv):
                        $canActRdv = $isOwner || AuthContext::owns($rv['id_user_beneficiaire'] !== null ? (int)$rv['id_user_beneficiaire'] : null, $rv['beneficiaire_token']);
                    ?>
                        <tr>
                            <td><?= e(date('d/m/Y', strtotime($rv['date_rdv']))) ?></td>
                            <td><?= e($rv['creneau_horaire']) ?></td>
                            <td><?= ($isOwner || $canActRdv) ? e($rv['beneficiaire_nom']) : 'Membre MEDLink' ?></td>
                            <td><span class="status-pill st-rdv-<?= e($rv['statut']) ?>"><?= e(tRdvStatut($rv['statut'])) ?></span></td>
                            <td class="actions">
                                <?php if ($canActRdv && in_array($rv['statut'], ['en_attente', 'confirme'], true)): ?>
                                    <?php if ($isOwner && $rv['statut'] === 'en_attente'): ?>
                                    <form class="inline-form" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="redirect_to" value="don">
                                        <input type="hidden" name="statut" value="confirme">
                                        <button type="submit" class="btn btn-teal btn-sm">Confirmer</button>
                                    </form>
                                    <?php endif; ?>
                                    <form class="inline-form" method="post" action="<?= e(url('front', 'rdv', 'updateStatut', ['id' => $rv['id_rdv']])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="redirect_to" value="don">
                                        <input type="hidden" name="statut" value="annule">
                                        <button type="submit" class="btn btn-outline-coral btn-sm">Annuler</button>
                                    </form>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <!-- Timeline immuable de traçabilité -->
        <section class="panel-box">
            <h3><i class="fas fa-timeline"></i> Historique et traçabilité du don</h3>
            <?php if (!$historique): ?>
                <p class="muted-txt">Aucun événement historique enregistré.</p>
            <?php else: ?>
                <ol class="don-timeline">
                    <?php foreach ($historique as $ev): ?>
                    <li class="timeline-item">
                        <span class="timeline-dot"></span>
                        <div class="timeline-content">
                            <div class="timeline-top">
                                <strong><?= e(DonHistorique::ACTIONS[$ev['action']] ?? $ev['action']) ?></strong>
                                <time><?= e(date('d/m/Y H:i', strtotime($ev['date_evenement']))) ?></time>
                            </div>
                            <div class="timeline-badges">
                                <?php if (!empty($ev['ancien_statut'])): ?>
                                    <span class="status-pill st-<?= e($ev['ancien_statut']) ?>"><?= e(tStatut($ev['ancien_statut'])) ?></span>
                                    <i class="fas fa-arrow-right"></i>
                                <?php endif; ?>
                                <?php if (!empty($ev['nouveau_statut'])): ?>
                                    <span class="status-pill st-<?= e($ev['nouveau_statut']) ?>"><?= e(tStatut($ev['nouveau_statut'])) ?></span>
                                <?php endif; ?>
                                <span class="timeline-actor"><i class="fas fa-user-shield"></i> <?= e($ev['utilisateur_responsable']) ?></span>
                            </div>
                            <?php if (!empty($ev['commentaire'])): ?>
                                <p><?= e($ev['commentaire']) ?></p>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <!-- Colonne droite : Réserver ce don + Contact donateur + Signaler -->
    <aside class="don-detail-side">
        <!-- Carte Réservation temporaire 24h -->
        <section class="panel-box action-highlight-card">
            <h3><i class="fas fa-bookmark"></i> <?= e(t('btn_reserve')) ?></h3>
            <?php if ($canReserve && !$isOwner): ?>
                <p class="muted-txt">Réservez gratuitement la quantité souhaitée pendant <strong>24 heures</strong>. Sans confirmation de récupération, elle redevient disponible automatiquement.</p>
                <form class="med-form light-form" method="post" action="<?= e(url('front', 'reservation', 'create')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
                    <div class="form-group">
                        <label for="res_qte">Quantité à réserver (max <?= $qDisp ?>) *</label>
                        <input type="number" id="res_qte" name="quantite_reservee" min="1" max="<?= $qDisp ?>" value="1" required>
                    </div>
                    <div class="form-group">
                        <label for="res_nom">Votre nom complet *</label>
                        <input type="text" id="res_nom" name="nom_beneficiaire" value="<?= e($fullName) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="res_email">Email (rappel avant expiration)</label>
                        <input type="email" id="res_email" name="email_beneficiaire" value="<?= e($profile['email'] ?? '') ?>" placeholder="nom@exemple.com">
                    </div>
                    <div class="form-group">
                        <label for="res_tel">Téléphone</label>
                        <input type="tel" id="res_tel" name="telephone_beneficiaire" value="<?= e($profile['telephone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="res_comm">Motif / Message au donateur</label>
                        <input type="text" id="res_comm" name="commentaire" placeholder="Précisez votre besoin...">
                    </div>
                    <button type="submit" class="btn btn-teal btn-full"><i class="fas fa-lock"></i> <?= e(t('btn_reserve')) ?> (24h)</button>
                </form>
            <?php elseif ($isOwner): ?>
                <p class="muted-txt">Vous êtes l'auteur de ce don. Gérez les réservations reçues et les distributions depuis cette fiche ou « Mes dons ».</p>
                <a class="btn btn-outline-teal btn-full" href="<?= e(url('front', 'don', 'mesDons')) ?>"><?= e(t('tab_my_dons')) ?></a>
            <?php else: ?>
                <p class="muted-txt">Ce don n'est pas disponible à la réservation actuellement (statut : <strong><?= e(tStatut($don['statut'])) ?></strong>, disponible : <strong><?= $qDisp ?></strong>).</p>
            <?php endif; ?>
        </section>

        <!-- Carte Contact Donateur (Messagerie interne + téléphone si autorisé) -->
        <?php if (!$isOwner): ?>
        <section class="panel-box">
            <h3><i class="fas fa-comments"></i> <?= e(t('btn_contact_donor')) ?></h3>
            <?php if (!empty($don['afficher_telephone']) && !empty($don['telephone'])): ?>
                <div class="phone-consent-box">
                    <i class="fas fa-phone"></i>
                    <div>
                        <small>Téléphone autorisé par le donateur :</small>
                        <a href="tel:<?= e($don['telephone']) ?>"><strong><?= e($don['telephone']) ?></strong></a>
                    </div>
                </div>
            <?php else: ?>
                <p class="muted-txt"><i class="fas fa-shield-alt"></i> Les coordonnées téléphoniques sont protégées. Utilisez la messagerie interne sécurisée ci-dessous :</p>
            <?php endif; ?>

            <form class="med-form light-form" method="post" action="<?= e(url('front', 'messagerie', 'contactUser')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="type" value="don_echange">
                <input type="hidden" name="id_dons" value="<?= (int)$don['id_dons'] ?>">
                <div class="form-group">
                    <label for="msg_exp_nom">Votre nom *</label>
                    <input type="text" id="msg_exp_nom" name="expediteur_nom" value="<?= e($fullName) ?>" required>
                </div>
                <div class="form-group">
                    <label for="msg_body">Votre message *</label>
                    <textarea id="msg_body" name="message" rows="3" placeholder="Bonjour, ce don est-il toujours disponible pour..." required></textarea>
                </div>
                <button type="submit" class="btn btn-outline-teal btn-full"><i class="fas fa-paper-plane"></i> Envoyer un message</button>
            </form>
        </section>
        <?php endif; ?>

        <!-- Carte Assistance (la modération / signalement est réservée à l'administrateur) -->
        <section class="panel-box">
            <h3><i class="fas fa-headset"></i> Assistance</h3>
            <p class="muted-txt">Besoin d'aide ou d'une vérification concernant ce don ? Contactez directement l'équipe d'administration MEDLink.</p>
            <a class="btn btn-outline-teal btn-sm btn-full" href="<?= e(url('front', 'messagerie')) ?>#contact-admin">
                <i class="fas fa-headset"></i> <?= e(t('btn_contact_admin')) ?>
            </a>
        </section>
    </aside>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var bookedMap = <?= json_encode($bookedMap, JSON_UNESCAPED_UNICODE) ?>;
    var dateInput = document.getElementById('rdv_date');
    var slotSelect = document.getElementById('rdv_creneau');
    var dispoInput = document.getElementById('rdv_id_dispo');
    var lieuInput  = document.getElementById('rdv_lieu');
    var calBar     = document.getElementById('rdv-calendar-bar');

    // Calendrier MEDLINK inline (synchronisé avec #rdv_date et les créneaux déjà pris)
    var inlineCalApi = null;
    if (calBar && dateInput && window.MedlinkCalendar) {
        inlineCalApi = window.MedlinkCalendar.build(calBar, {
            inline: true,
            initialDate: dateInput.value,
            min: dateInput.getAttribute('min') || '',
            onPick: function (iso) {
                dateInput.value = iso;
                if (dispoInput) dispoInput.value = '';
                refreshBookedSlots();
            },
            onConfirm: function (iso) {
                dateInput.value = iso;
                if (dispoInput) dispoInput.value = '';
                refreshBookedSlots();
                if (slotSelect) slotSelect.focus();
            }
        });
    }

    function refreshBookedSlots() {
        if (!dateInput || !slotSelect) return;
        var taken = bookedMap[dateInput.value] || [];
        Array.prototype.forEach.call(slotSelect.options, function (opt) {
            var isTaken = taken.indexOf(opt.value) !== -1;
            opt.disabled = isTaken;
            opt.textContent = isTaken ? (opt.value + ' (Occupé)') : opt.value;
        });
    }

    if (dateInput) {
        dateInput.addEventListener('change', function () {
            if (dispoInput) dispoInput.value = '';
            if (inlineCalApi) inlineCalApi.setDate(dateInput.value);
            refreshBookedSlots();
        });
        refreshBookedSlots();
    }

    document.querySelectorAll('.js-pick-slot').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (dispoInput) dispoInput.value = btn.getAttribute('data-slot-id') || '';
            if (dateInput) dateInput.value = btn.getAttribute('data-slot-date') || '';
            if (lieuInput && btn.getAttribute('data-slot-lieu')) lieuInput.value = btn.getAttribute('data-slot-lieu');
            var t = btn.getAttribute('data-slot-time') || '';
            if (slotSelect && t) {
                var exists = false;
                Array.prototype.forEach.call(slotSelect.options, function (o) {
                    if (o.value === t) exists = true;
                });
                if (!exists) {
                    var o = document.createElement('option');
                    o.value = t; o.textContent = t;
                    slotSelect.appendChild(o);
                }
                slotSelect.value = t;
            }
            var bookForm = document.getElementById('rdv-book-form');
            if (bookForm) bookForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });
});
</script>
