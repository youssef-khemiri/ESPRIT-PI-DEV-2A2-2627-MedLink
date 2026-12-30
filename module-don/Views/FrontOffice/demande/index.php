<?php
$activeTab  = $activeTab ?? 'all';
$isMine     = ($activeTab === 'mine');
$hero = [
    'sub'   => t('kicker_solidarity'),
    'title' => $isMine ? 'Mes demandes de dons' : t('nav_demandes'),
    'desc'  => $isMine
        ? 'Consultez et gérez vos besoins publiés ainsi que les propositions des donateurs.'
        : 'Découvrez les besoins médicaux exprimés par les bénéficiaires et proposez un don correspondant.',
];
$filters    = $filters ?? [];
$hasFilter  = $hasFilter ?? false;
$categories = $categories ?? [];
?>

<div class="don-subnav">
    <a href="<?= e(url('front', 'demande')) ?>" class="don-subnav-tab <?= !$isMine ? 'is-active' : '' ?>">
        <i class="fas fa-list"></i> <span>Toutes les demandes</span>
    </a>
    <a href="<?= e(url('front', 'demande', 'create')) ?>" class="don-subnav-tab">
        <i class="fas fa-circle-plus"></i> <span>Publier une demande</span>
    </a>
    <a href="<?= e(url('front', 'demande', 'mesDemandes')) ?>" class="don-subnav-tab <?= $isMine ? 'is-active' : '' ?>">
        <i class="fas fa-user-check"></i> <span>Mes demandes</span>
    </a>
</div>

<?php if (!$isMine): ?>
<form class="filter-bar" method="get" action="<?= e(BASE_URL . '/public/') ?>">
    <input type="hidden" name="page" value="demande">
    <input type="hidden" name="action" value="index">
    <div class="filter-grid">
        <div class="filter-field">
            <label for="dm-q"><?= e(t('filter_kw_label')) ?></label>
            <input type="text" id="dm-q" name="q" placeholder="Ex: oxygène, Tunis..." value="<?= e($filters['q'] ?? '') ?>">
        </div>
        <div class="filter-field">
            <label for="dm-cat"><?= e(t('filter_cat_label')) ?></label>
            <select id="dm-cat" name="id_cat">
                <option value=""><?= e(t('filter_all')) ?></option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id_cat'] ?>" <?= ((int)($filters['id_cat'] ?? 0) === (int)$c['id_cat']) ? 'selected' : '' ?>><?= e($c['nom_cat']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="dm-prio">Priorité</label>
            <select id="dm-prio" name="priorite">
                <option value="">Toutes priorités</option>
                <?php foreach (DemandeDon::PRIORITES as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= (($filters['priorite'] ?? '') === $k) ? 'selected' : '' ?>><?= e(tPriorite($k)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="dm-st">Statut</label>
            <select id="dm-st" name="statut">
                <option value="">Tous statuts</option>
                <?php foreach (DemandeDon::STATUTS as $k => $lbl): ?>
                    <option value="<?= e($k) ?>" <?= (($filters['statut'] ?? '') === $k) ? 'selected' : '' ?>><?= e(tDemandeStatut($k)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-field">
            <label for="dm-ville">Ville</label>
            <input type="text" id="dm-ville" name="ville" placeholder="Ex: Sfax" value="<?= e($filters['ville'] ?? '') ?>">
        </div>
    </div>
    <div class="filter-bottom">
        <div></div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-teal btn-sm"><i class="fas fa-search"></i> <?= e(t('btn_filter')) ?></button>
            <?php if ($hasFilter): ?>
                <a class="btn btn-outline-coral btn-sm" href="<?= e(url('front', 'demande')) ?>"><?= e(t('btn_reset')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</form>
<?php endif; ?>

<?php if (!$demandes): ?>
    <div class="empty-state">
        <i class="fas fa-hand-holding-medical"></i>
        <?= e($isMine ? "Vous n'avez publié aucune demande de don depuis cette session." : "Aucune demande de don trouvée.") ?>
    </div>
<?php else: ?>
<div class="grid-3">
    <?php foreach ($demandes as $dm):
        $catLbl  = $dm['nom_cat_affiche'] ?? $dm['nom_cat'];
        $isOwner = AuthContext::owns($dm['id_user'] !== null ? (int)$dm['id_user'] : null, $dm['owner_token'] ?? null);
        $pct     = (int)$dm['quantite_necessaire'] > 0
            ? min(100, (int)round(((int)$dm['quantite_satisfaite'] / (int)$dm['quantite_necessaire']) * 100))
            : 0;
    ?>
    <article class="med-card <?= $dm['priorite'] === 'urgent' ? 'is-urgent' : '' ?>">
        <div class="med-card-img">
            <?php if (!empty($dm['photo'])): ?>
                <img src="<?= e(UPLOAD_URL . $dm['photo']) ?>" alt="<?= e($dm['titre']) ?>">
            <?php else: ?>
                <div class="card-noimg"><i class="fas fa-hand-holding-medical"></i>Besoin médical</div>
            <?php endif; ?>
            <span class="card-badge-top card-badge-teal"><?= e($catLbl) ?></span>
            <span class="card-badge-top card-badge-right st-dem-<?= e($dm['statut']) ?>"><?= e(tDemandeStatut($dm['statut'])) ?></span>
            <span class="card-badge-urgent prio-badge-<?= e($dm['priorite']) ?>">
                <i class="fas fa-flag"></i> <?= e(tPriorite($dm['priorite'])) ?>
            </span>
        </div>

        <div class="med-card-body">
            <div class="card-sub-row">
                <span class="med-card-meta"><i class="far fa-calendar-alt"></i> <?= e(date('d/m/Y', strtotime($dm['date_publication']))) ?></span>
                <span class="etat-pill etat-bon_etat"><?= (int)$dm['quantite_satisfaite'] ?>/<?= (int)$dm['quantite_necessaire'] ?> unités</span>
            </div>

            <h3><a href="<?= e(url('front', 'demande', 'show', ['id' => (int)$dm['id_demande']])) ?>"><?= e($dm['titre']) ?></a></h3>
            <p><?= e(mb_strimwidth($dm['description'], 0, 125, '…')) ?></p>

            <div class="progress-bar-wrap" title="<?= $pct ?>% satisfait">
                <div class="progress-bar-fill" style="width: <?= $pct ?>%"></div>
            </div>

            <ul class="don-meta">
                <li><i class="fas fa-map-marker-alt"></i> <?= e($dm['ville']) ?> · <?= e($dm['localisation']) ?></li>
            </ul>

            <div class="card-actions">
                <a class="btn btn-teal btn-sm" href="<?= e(url('front', 'demande', 'show', ['id' => (int)$dm['id_demande']])) ?>">
                    <i class="fas fa-hand-holding-heart"></i> <?= e($isOwner ? 'Gérer' : t('btn_propose_don')) ?>
                </a>
                <?php if ($isOwner): ?>
                    <a class="btn btn-outline-teal btn-sm" href="<?= e(url('front', 'demande', 'update', ['id' => (int)$dm['id_demande']])) ?>"><i class="fas fa-pen"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>
