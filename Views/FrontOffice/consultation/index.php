<?php
$space = 'front';
require __DIR__ . '/../../Shared/header.php';

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError   = $_SESSION['flash_error'] ?? null;
$waDispatch   = $_SESSION['whatsapp_dispatch'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error'], $_SESSION['whatsapp_dispatch']);

$totalDispos = count($medecinsDispos) + count($rolesDispos);
?>

<main class="module-main">
    <?php if ($flashSuccess): ?>
        <div class="module-notice notice-success"><i class="fa-solid fa-circle-check"></i> <?= $flashSuccess ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="module-notice notice-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= $flashError ?></div>
    <?php endif; ?>

    <?php if ($waDispatch): ?>
        <div class="clara-dispatch-card" id="autoWhatsappDispatch" data-wa-url="<?= htmlspecialchars($waDispatch['url'] ?? '') ?>">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;">
                <div style="flex:1;min-width:260px;">
                    <span class="eyebrow">SECRÉTAIRE CLARA · ENVOI AUTOMATIQUE WHATSAPP</span>
                    <h3 style="margin-bottom:6px;color:#141B2D;">
                        <i class="fa-brands fa-whatsapp" style="color:#16A34A;"></i>
                        <?= !empty($waDispatch['whatsapp_api_sent'])
                            ? 'Message WhatsApp envoyé automatiquement par Clara à ' . htmlspecialchars($waDispatch['praticien'])
                            : 'Message WhatsApp préparé pour ' . htmlspecialchars($waDispatch['praticien']) . ' (+' . htmlspecialchars($waDispatch['phone']) . ')' ?>
                    </h3>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <?php if (!empty($waDispatch['whatsapp_api_sent'])): ?>
                            <span class="module-status status-ok">
                                <i class="fa-solid fa-check-double"></i> <?= htmlspecialchars($waDispatch['whatsapp_api_msg']) ?>
                            </span>
                        <?php else: ?>
                            <span class="module-status status-err">
                                <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($waDispatch['whatsapp_api_msg']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($waDispatch['whatsapp_api_sent'])): ?>
                        <div style="background:#FFF4DF;color:#9A6A14;border:1px solid #F3D999;border-radius:10px;padding:10px 14px;font-size:12.5px;margin-bottom:10px;">
                            <i class="fa-solid fa-plug-circle-exclamation"></i>
                            <strong>Action requise 1 seule fois (Admin) :</strong> pour que ce message parte réellement en arrière-plan vers le numéro du praticien (<strong>+<?= htmlspecialchars($waDispatch['phone']) ?></strong>) sans aucune manipulation, connectez votre compte expéditeur dans
                            <a href="index.php?space=back&controller=medecin&action=dashboard#config-clara" style="color:#141B2D;font-weight:700;text-decoration:underline;">Back Office → Configuration Clara (Green-API / UltraMsg / Pont WhatsApp local)</a>.
                        </div>
                    <?php endif; ?>

                    <pre style="background:#F4F1EA;padding:12px 14px;border-radius:10px;font-size:12px;border:1px solid #E6E1D7;white-space:pre-wrap;font-family:'DM Sans',sans-serif;color:#141B2D;"><?= htmlspecialchars($waDispatch['message']) ?></pre>
                </div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <?php if (!empty($waDispatch['url'])): ?>
                        <a href="<?= htmlspecialchars($waDispatch['url']) ?>" target="_blank" rel="noopener" class="module-btn module-btn-wa">
                            <i class="fa-brands fa-whatsapp"></i> Envoyer sur WhatsApp
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($waDispatch['id'])): ?>
                        <a href="index.php?space=front&controller=consultation&action=details&type=consultation&id=<?= (int)$waDispatch['id'] ?>" class="module-btn module-btn-light module-btn-sm">
                            <i class="fa-solid fa-print"></i> Ticket &amp; Détails RDV
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- =========================================
         1. PAGE D'INTRODUCTION (STYLE MARZOUK ADAPTÉ MEDLINK)
         ========================================= -->
    <section class="intro-hero" id="intro-hero">
        <div class="hero-float-decor" style="top:12px;left:18%;opacity:0.7;"><i class="fa-solid fa-stethoscope"></i></div>
        <div class="hero-float-decor" style="top:18px;right:8%;color:#141B2D;opacity:0.75;"><i class="fa-solid fa-location-dot"></i></div>
        <div class="hero-float-decor" style="bottom:48px;left:4%;color:#16805E;opacity:0.7;"><i class="fa-solid fa-calendar-check"></i></div>
        <div class="hero-float-decor" style="bottom:36px;right:4%;opacity:0.7;"><i class="fa-brands fa-whatsapp"></i></div>

        <div class="intro-hero-grid">
            <div class="intro-hero-left">
                <span class="eyebrow">SANTÉ &amp; PRISE DE RENDEZ-VOUS</span>
                <h1 class="intro-hero-title">
                    Consultez vite,<br><span>soignez mieux.</span>
                </h1>
                <p class="intro-hero-lead">Des médecins et professionnels de santé près de chez vous.</p>
                <p class="intro-hero-desc">
                    Localisez les cabinets médicaux sur notre carte interactive, vérifiez les disponibilités en direct sur le calendrier et réservez en présentiel ou par WhatsApp avec suivi automatique par Clara.
                </p>

                <div class="intro-hero-actions">
                    <a href="#praticiens-espace" class="module-btn module-btn-coral">
                        <i class="fa-solid fa-compass"></i> Explorer maintenant
                    </a>
                    <a href="index.php?space=front&controller=consultation&action=form" class="module-btn module-btn-light" style="background:#FFFFFF;border-color:#141B2D;">
                        <i class="fa-solid fa-calendar-plus"></i> Prendre rendez-vous
                    </a>
                </div>

                <div class="intro-hero-stats">
                    <div class="intro-mini-stat">
                        <strong><?= count($medecins) ?></strong>
                        Médecins répertoriés
                    </div>
                    <div class="intro-mini-stat">
                        <strong><?= count($roles) ?></strong>
                        Rôles médicaux
                    </div>
                    <div class="intro-mini-stat">
                        <strong style="color:#FF5A4E;"><?= $totalDispos ?></strong>
                        Disponibles maintenant
                    </div>
                </div>
            </div>

            <div class="intro-hero-right">
                <div class="hero-circle-showcase" id="heroCarousel">
                    <div class="hero-slide active" data-caption="Médecins &amp; Spécialistes près de vous">
                        <img src="Views/assets/img/hero/medecins.jpg?v=2" alt="Médecins &amp; Spécialistes" class="hero-slide-photo">
                        <div class="hero-slide-overlay">
                            <h3>Médecins &amp; Spécialistes</h3>
                            <span class="hero-slide-badge"><?= count($medecinsDispos) ?> médecin(s) disponible(s)</span>
                        </div>
                    </div>
                    <div class="hero-slide" data-caption="Carte réelle des cabinets en Tunisie">
                        <img src="Views/assets/img/hero/carte.jpg" alt="Carte des Cabinets" class="hero-slide-photo">
                        <div class="hero-slide-overlay">
                            <h3>Carte des Cabinets</h3>
                            <span class="hero-slide-badge">Géolocalisation Tunisie</span>
                        </div>
                    </div>
                    <div class="hero-slide" data-caption="Rôles Paramédicaux &amp; Nutritionnistes">
                        <img src="Views/assets/img/hero/roles.jpg" alt="Rôles Paramédicaux" class="hero-slide-photo">
                        <div class="hero-slide-overlay">
                            <h3>Rôles Paramédicaux</h3>
                            <span class="hero-slide-badge"><?= count($rolesDispos) ?> professionnel(s) dispo(s)</span>
                        </div>
                    </div>
                    <div class="hero-slide" data-caption="Clara &amp; Gemini IA · WhatsApp, Mail &amp; Conseils">
                        <img src="Views/assets/img/hero/clara_ia.jpg" alt="Clara &amp; Gemini IA" class="hero-slide-photo">
                        <div class="hero-slide-overlay">
                            <h3>Clara &amp; Gemini IA</h3>
                            <span class="hero-slide-badge">Assistance intelligente 24/7</span>
                        </div>
                    </div>
                </div>

                <div class="hero-carousel-controls">
                    <span class="hero-caption-pill" id="heroSlideCaption">
                        <i class="fa-solid fa-camera"></i> Médecins &amp; Spécialistes près de vous
                    </span>
                    <button type="button" class="hero-ctrl-btn coral" id="heroPauseBtn" title="Pause / Lecture">
                        <i class="fa-solid fa-pause"></i>
                    </button>
                    <button type="button" class="hero-ctrl-btn" id="heroPrevBtn" title="Précédent">
                        <i class="fa-solid fa-chevron-left"></i>
                    </button>
                    <div class="hero-dots" id="heroDots">
                        <button type="button" class="hero-dot active" data-index="0"></button>
                        <button type="button" class="hero-dot" data-index="1"></button>
                        <button type="button" class="hero-dot" data-index="2"></button>
                        <button type="button" class="hero-dot" data-index="3"></button>
                    </div>
                    <button type="button" class="hero-ctrl-btn" id="heroNextBtn" title="Suivant">
                        <i class="fa-solid fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="hero-step-footer">ÉTAPE 1 · RECHERCHE, CARTE &amp; RENDEZ-VOUS</div>
    </section>

    <!-- =========================================
         2. RECHERCHE PAR LOCALISATION, RÔLE & HORAIRE
         ========================================= -->
    <div class="module-panel" id="recherche-zone">
        <div class="module-title" style="margin-bottom:14px;">
            <span class="eyebrow">FILTRE INTELLIGENT</span>
            <h2 style="font-size:22px;">Rechercher un praticien dans votre zone</h2>
        </div>

        <form method="GET" action="index.php#praticiens-espace" id="smartFilterForm" class="med-form">
            <input type="hidden" name="space" value="front">
            <input type="hidden" name="controller" value="consultation">
            <input type="hidden" name="action" value="index">

            <div class="filter-grid" style="grid-template-columns:1.2fr 1.1fr 1.1fr 0.9fr auto;">
                <div>
                    <label for="filterLocalisation">Localisation / Zone</label>
                    <input type="text" id="filterLocalisation" name="localisation"
                           list="zonesList"
                           placeholder="Tunis, Ariana, Sousse..."
                           value="<?= htmlspecialchars($localisation) ?>">
                    <datalist id="zonesList">
                        <?php foreach ($localisations as $loc): ?>
                            <option value="<?= htmlspecialchars($loc) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div>
                    <label for="filterSpecialite">Médecins</label>
                    <?php
                    $allSpecialites = array_values(array_unique(array_merge([
                        'Généraliste',
                        'Médecin de famille',
                        'Cardiologue',
                        'Dermatologue',
                        'Neurologue',
                        'Pneumologue',
                        'Endocrinologue',
                        'Ophtalmologue',
                        'Orthopédiste',
                        'ORL',
                        'Gynécologue',
                        'Obstétricien',
                        'Psychiatre',
                        'Pédiatre',
                        'Pédopsychiatre',
                        'Dentiste',
                        'Orthodontiste',
                        'Parodontiste',
                        'Radiologue',
                    ], $specialites)));
                    sort($allSpecialites);
                    ?>
                    <select id="filterSpecialite" name="specialite">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach ($allSpecialites as $sp): ?>
                            <option value="<?= htmlspecialchars($sp) ?>" <?= $specialite === $sp ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sp) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="filterRoleType">Rôles médicaux</label>
                    <select id="filterRoleType" name="role_type">
                        <option value="">Tous les rôles</option>
                        <?php foreach (RoleMedical::ROLES_AUTORISES as $rt): ?>
                            <option value="<?= htmlspecialchars($rt) ?>" <?= $roleType === $rt ? 'selected' : '' ?>>
                                <?= htmlspecialchars($rt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="filterHeure">Temps</label>
                    <input type="time" id="filterHeure" name="heure_souhaitee" value="<?= htmlspecialchars($heureSouhaitee) ?>">
                </div>

                <div style="display:flex;gap:8px;">
                    <button type="submit" class="module-btn module-btn-coral" style="flex:1;">
                        <i class="fa-solid fa-search"></i> Filtrer
                    </button>
                    <a href="index.php?space=front&controller=consultation&action=index#recherche-zone" class="module-btn module-btn-light module-btn-sm" title="Réinitialiser">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                </div>
            </div>
        </form>
        <script>
        (function () {
            const form = document.getElementById('smartFilterForm');
            const specSel = document.getElementById('filterSpecialite');
            const roleSel = document.getElementById('filterRoleType');
            if (!form) return;

            form.addEventListener('submit', function () {
                const isRoles = (roleSel && roleSel.value !== '' && (!specSel || specSel.value === ''));
                form.action = 'index.php' + (isRoles ? '#roles-espace' : '#praticiens-espace');
            });
        })();
        </script>
    </div>

    <!-- =========================================
         3. BANNIÈRE CLARA (SECRÉTAIRE VIRTUELLE WHATSAPP AUTOMATIQUE)
         ========================================= -->
    <div class="apple-welcome" id="secretaire-section">
        <div style="flex:1;min-width:260px;">
            <span class="eyebrow" style="color:#FF8D83;">SECRÉTAIRE MÉDICALE · WHATSAPP AUTOMATIQUE</span>
            <h2 style="font-size:24px;margin-bottom:8px;">
                <?= htmlspecialchars($secretaireConfig['nom_secretaire']) ?> <span class="highlight">vous accompagne</span>
            </h2>
            <p style="font-size:13.5px;color:#DCE2EE;margin-bottom:14px;">
                <strong>Instructions :</strong> <?= nl2br(htmlspecialchars($secretaireConfig['instructions_globales'])) ?>
            </p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="index.php?space=front&controller=consultation&action=form&mode=presentiel<?= $localisation ? '&zone=' . urlencode($localisation) : '' ?>" class="module-btn module-btn-coral module-btn-sm">
                    <i class="fa-solid fa-hospital-user"></i> RDV Présentiel
                </a>
                <a href="index.php?space=front&controller=consultation&action=form&mode=whatsapp<?= $localisation ? '&zone=' . urlencode($localisation) : '' ?>" class="module-btn module-btn-wa module-btn-sm">
                    <i class="fa-brands fa-whatsapp"></i> RDV En ligne (WhatsApp)
                </a>
                <button type="button" class="module-btn module-btn-light module-btn-sm js-open-ai-chat">
                    <i class="fa-solid fa-robot"></i> Poser une question à l'IA
                </button>
            </div>
        </div>
    </div>

    <?php if ($aucunPraticienDispo): ?>
        <div class="module-notice notice-error" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <i class="fa-solid fa-circle-info"></i>
                <strong>Aucun praticien disponible actuellement<?= $localisation ? ' à ' . htmlspecialchars($localisation) : '' ?>.</strong>
                Notre Chatbot IA Gemini reste ouvert 24/7 pour répondre à vos questions ou transmettre une réclamation.
            </div>
            <button type="button" class="module-btn module-btn-coral module-btn-sm js-open-ai-chat">
                <i class="fa-solid fa-comments"></i> Ouvrir le Chatbot IA
            </button>
        </div>
    <?php endif; ?>

    <!-- =========================================
         4. MÉDECINS PAR SPÉCIALITÉ & LOCALISATION
         ========================================= -->
    <?php if ($categorie !== 'roles'): ?>
    <section id="praticiens-espace" style="margin-bottom:40px;">
        <div class="module-title">
            <span class="eyebrow">CORPS MÉDICAL</span>
            <h2>Médecins par Spécialité &amp; Localisation</h2>
        </div>

        <?php if (empty($medecins)): ?>
            <div class="module-panel" style="color:var(--text-muted);">
                <i class="fa-solid fa-user-doctor"></i> Aucun médecin ne correspond à votre recherche pour le moment.
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($medecins as $med): ?>
                    <?php
                        $drNom  = TunisiaHelper::formatDrName($med['prenom'], $med['nom']);
                        $hd     = !empty($med['heure_debut']) ? substr($med['heure_debut'], 0, 5) : '08:30';
                        $hf     = !empty($med['heure_fin']) ? substr($med['heure_fin'], 0, 5) : '17:30';
                        $jours  = !empty($med['jours_dispo']) ? $med['jours_dispo'] : 'Lun - Ven';
                        $telFmt = TunisiaHelper::formatDisplayPhone($med['telephone']);
                        $isDispo = (int) $med['disponible'] === 1;
                    ?>
                    <article class="med-card">
                        <div class="med-card-img">
                            <?php if (!empty($med['photo'])): ?>
                                <img src="<?= htmlspecialchars($med['photo']) ?>" alt="<?= htmlspecialchars($drNom) ?>">
                            <?php else: ?>
                                <div class="photo-placeholder">
                                    <i class="fa-solid fa-user-doctor"></i>
                                    <span>Photo du médecin</span>
                                </div>
                            <?php endif; ?>
                            <span class="card-badge-top module-status <?= $isDispo ? 'status-ok' : 'status-err' ?>">
                                <?= $isDispo ? 'Disponible' : 'Indisponible' ?>
                            </span>
                            <span class="card-badge-zone">
                                <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($med['localisation']) ?>
                            </span>
                        </div>
                        <div class="med-card-body">
                            <span class="med-card-meta"><?= htmlspecialchars($med['specialite']) ?></span>
                            <h3><?= htmlspecialchars($drNom) ?></h3>

                            <div class="med-card-info"><i class="fa-solid fa-map-pin"></i> <?= htmlspecialchars($med['adresse_cabinet']) ?></div>
                            <div class="med-card-info"><i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($telFmt) ?></div>
                            <div class="med-card-info"><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($med['email']) ?></div>
                            <div class="med-card-info"><i class="fa-regular fa-clock"></i> Dispo à partir de <?= htmlspecialchars($hd) ?> - <?= htmlspecialchars($hf) ?> (<?= htmlspecialchars($jours) ?>)</div>

                            <div class="price-tag"><?= number_format((float)$med['tarif'], 2) ?> DT</div>

                            <div class="card-actions-stack">
                                <a href="index.php?space=front&controller=consultation&action=details&type=medecin&id=<?= (int)$med['id'] ?>" class="module-btn module-btn-light module-btn-sm">
                                    <i class="fa-solid fa-circle-info"></i> Voir fiche &amp; carte
                                </a>
                                <?php if ($isDispo): ?>
                                    <div class="card-actions-row">
                                        <a href="index.php?space=front&controller=consultation&action=form&medecin_id=<?= (int)$med['id'] ?>&mode=presentiel" class="module-btn module-btn-sm">
                                            <i class="fa-solid fa-hospital-user"></i> Présentiel
                                        </a>
                                        <a href="index.php?space=front&controller=consultation&action=form&medecin_id=<?= (int)$med['id'] ?>&mode=whatsapp" class="module-btn module-btn-wa module-btn-sm">
                                            <i class="fa-brands fa-whatsapp"></i> WhatsApp
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <button type="button" class="module-btn module-btn-coral module-btn-sm js-open-ai-chat">
                                        <i class="fa-solid fa-robot"></i> Indisponible — Demander à l'IA
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- =========================================
         5. RÔLES MÉDICAUX (INFIRMIER, AIDE-SOIGNANT, SAGE-FEMME, PSYCHOLOGUE, NUTRITIONNISTE)
         ========================================= -->
    <?php if ($categorie !== 'medecins'): ?>
    <section id="roles-espace" style="margin-bottom:40px;">
        <div class="module-title">
            <span class="eyebrow">SOINS &amp; ACCOMPAGNEMENT</span>
            <h2>Rôles Médicaux (Infirmiers, Aides-soignants, Sages-femmes, Psychologues &amp; Nutritionnistes)</h2>
        </div>

        <?php if (empty($roles)): ?>
            <div class="module-panel" style="color:var(--text-muted);">
                <i class="fa-solid fa-user-nurse"></i> Aucun rôle médical ne correspond à votre recherche pour le moment.
            </div>
        <?php else: ?>
            <div class="grid-3">
                <?php foreach ($roles as $role): ?>
                    <?php
                        $hd     = !empty($role['heure_debut']) ? substr($role['heure_debut'], 0, 5) : '08:00';
                        $hf     = !empty($role['heure_fin']) ? substr($role['heure_fin'], 0, 5) : '19:00';
                        $jours  = !empty($role['jours_dispo']) ? $role['jours_dispo'] : 'Lun - Sam';
                        $telFmt = TunisiaHelper::formatDisplayPhone($role['telephone']);
                        $isDispo = (int) $role['disponible'] === 1;
                    ?>
                    <article class="med-card">
                        <div class="med-card-img">
                            <?php if (!empty($role['photo'])): ?>
                                <img src="<?= htmlspecialchars($role['photo']) ?>" alt="<?= htmlspecialchars($role['prenom'] . ' ' . $role['nom']) ?>">
                            <?php else: ?>
                                <div class="photo-placeholder">
                                    <i class="fa-solid fa-user-nurse"></i>
                                    <span>Photo <?= htmlspecialchars($role['role_type']) ?></span>
                                </div>
                            <?php endif; ?>
                            <span class="card-badge-top module-status <?= $isDispo ? 'status-ok' : 'status-err' ?>">
                                <?= $isDispo ? 'Disponible' : 'Indisponible' ?>
                            </span>
                            <span class="card-badge-zone">
                                <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($role['localisation']) ?>
                            </span>
                        </div>
                        <div class="med-card-body">
                            <span class="med-card-meta"><?= htmlspecialchars($role['role_type']) ?> · <?= htmlspecialchars($role['service']) ?></span>
                            <h3><?= htmlspecialchars($role['prenom'] . ' ' . $role['nom']) ?></h3>

                            <div class="med-card-info"><i class="fa-solid fa-map-pin"></i> <?= htmlspecialchars($role['adresse']) ?></div>
                            <div class="med-card-info"><i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($telFmt) ?></div>
                            <div class="med-card-info"><i class="fa-solid fa-envelope"></i> <?= htmlspecialchars($role['email']) ?></div>
                            <div class="med-card-info"><i class="fa-regular fa-clock"></i> Dispo à partir de <?= htmlspecialchars($hd) ?> - <?= htmlspecialchars($hf) ?> (<?= htmlspecialchars($jours) ?>)</div>

                            <div class="price-tag"><?= number_format((float)$role['tarif'], 2) ?> DT</div>

                            <div class="card-actions-stack">
                                <a href="index.php?space=front&controller=consultation&action=details&type=role&id=<?= (int)$role['id'] ?>" class="module-btn module-btn-light module-btn-sm">
                                    <i class="fa-solid fa-circle-info"></i> Voir fiche &amp; carte
                                </a>
                                <?php if ($isDispo): ?>
                                    <div class="card-actions-row">
                                        <a href="index.php?space=front&controller=consultation&action=form&role_medical_id=<?= (int)$role['id'] ?>&mode=presentiel" class="module-btn module-btn-sm">
                                            <i class="fa-solid fa-house-medical"></i> Présentiel
                                        </a>
                                        <a href="index.php?space=front&controller=consultation&action=form&role_medical_id=<?= (int)$role['id'] ?>&mode=whatsapp" class="module-btn module-btn-wa module-btn-sm">
                                            <i class="fa-brands fa-whatsapp"></i> WhatsApp
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <button type="button" class="module-btn module-btn-coral module-btn-sm js-open-ai-chat">
                                        <i class="fa-solid fa-robot"></i> Indisponible — Demander à l'IA
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <!-- =========================================
         6. CARTE RÉELLE DES CABINETS (LEAFLET + OPENSTREETMAP)
         ========================================= -->
    <section class="module-panel" id="carte-cabinets">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
            <div class="module-title" style="margin-bottom:0;">
                <span class="eyebrow">GÉOLOCALISATION RÉELLE</span>
                <h2 style="font-size:24px;">Carte Interactive des Cabinets &amp; Praticiens</h2>
                <p>Cliquez sur un marqueur pour voir l'adresse, les horaires, lancer l'itinéraire ou réserver directement.</p>
            </div>
            <button type="button" id="btnLocateMe" class="module-btn module-btn-coral module-btn-sm">
                <i class="fa-solid fa-location-crosshairs"></i> Me localiser autour de moi
            </button>
        </div>
        <div id="geoStatusInfo" style="font-size:12.5px;color:var(--text-muted);margin-bottom:10px;"></div>
        <div id="cabinetsMap" class="map-box" data-markers='<?= htmlspecialchars(json_encode($mapMarkers, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'></div>
    </section>

    <!-- =========================================
         7. CALENDRIER INTERACTIF DES CONSULTATIONS
         ========================================= -->
    <section class="module-panel" id="calendrier-rdv">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
            <div class="module-title" style="margin-bottom:0;">
                <span class="eyebrow">PLANNING EN DIRECT</span>
                <h2 style="font-size:24px;">Calendrier des Consultations &amp; Rendez-vous</h2>
                <p>Cliquez sur un jour pour prendre un nouveau rendez-vous, ou sur un créneau existant pour consulter ses détails.</p>
            </div>
            <div style="display:flex;gap:8px;align-items:center;font-size:12px;">
                <span class="module-status" style="background:#141B2D;color:#fff;">Présentiel</span>
                <span class="module-status" style="background:#FF5A4E;color:#fff;">En ligne WhatsApp</span>
            </div>
        </div>
        <div id="rdvCalendar" class="calendar-box med-fc-card" data-events='<?= htmlspecialchars(json_encode($calendarEvents, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'></div>
    </section>

    <!-- =========================================
         7b. DEMANDES INTER-MODULES & RÉPONSES AUTOMATIQUES DE CLARA
         ========================================= -->
    <section class="module-panel" id="demandes-clara">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
            <div class="module-title" style="margin-bottom:0;">
                <span class="eyebrow">SECRÉTAIRE CLARA · PASSERELLE INTER-MODULES</span>
                <h2 style="font-size:24px;">Demandes des modules &amp; Réponses automatiques de Clara</h2>
                <p>Clara lit automatiquement les demandes envoyées depuis <strong>Nutrition</strong> (Mariem), <strong>Santé mentale</strong> (Tasnim) et <strong>Assistance</strong> (Khadija) et propose en direct les praticiens disponibles.</p>
            </div>
        </div>

        <form method="POST" action="index.php?space=front&controller=consultation&action=demande_module" class="med-form" style="background:var(--ml-bg);padding:16px;border-radius:14px;border:1px solid var(--ml-border);margin-bottom:18px;">
            <div class="form-row">
                <div>
                    <label>Module source</label>
                    <select name="source_module">
                        <option value="nutrition">Nutrition — Mariem Marzouk</option>
                        <option value="sante_mentale">Santé mentale — Tasnim Debbiche</option>
                        <option value="assistance">Assistance — Khadija Arfa</option>
                    </select>
                </div>
                <div>
                    <label>Rôle médical demandé</label>
                    <select name="role_demande">
                        <option value="Nutritionniste">Nutritionniste</option>
                        <option value="Psychologue">Psychologue</option>
                        <option value="Infirmier">Infirmier</option>
                        <option value="Aide-soignant">Aide-soignant</option>
                        <option value="Sage-femme">Sage-femme</option>
                    </select>
                </div>
                <div>
                    <label>Nom du patient</label>
                    <input type="text" name="patient_nom" placeholder="Ex : Ahmed Ben Ali" required>
                </div>
                <div>
                    <label>Zone</label>
                    <input type="text" name="patient_localisation" placeholder="Ex : Tunis">
                </div>
            </div>
            <div class="form-row" style="margin-bottom:0;align-items:end;">
                <div style="grid-column:span 3;">
                    <label>Besoin / Motif envoyé par le module</label>
                    <input type="text" name="motif" placeholder="Ex : Suivi nutritionnel, accompagnement psychologique ou soin à domicile..." required>
                </div>
                <div>
                    <button type="submit" class="module-btn module-btn-coral" style="width:100%;">
                        <i class="fa-solid fa-paper-plane"></i> Envoyer à Clara
                    </button>
                </div>
            </div>
        </form>

        <?php if (empty($demandesModules)): ?>
            <p style="color:var(--ml-text-muted);font-size:13.5px;">Aucune demande inter-modules reçue pour le moment. Utilisez le formulaire ci-dessus pour simuler un envoi vers Clara.</p>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php foreach ($demandesModules as $dm): ?>
                    <div style="background:var(--ml-white);border:1px solid var(--ml-border);border-left:4px solid var(--ml-terracotta);border-radius:14px;padding:16px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <div>
                                <span class="module-status status-ok"><?= htmlspecialchars($dm['source_label'] ?? $dm['source_module']) ?></span>
                                <span class="module-status status-warn"><?= htmlspecialchars($dm['role_demande'] ?? '') ?></span>
                                <strong style="margin-left:6px;color:var(--ml-forest);"><?= htmlspecialchars($dm['patient_nom'] ?? '') ?></strong>
                            </div>
                            <small style="color:var(--ml-text-muted);"><?= htmlspecialchars($dm['created_at'] ?? '') ?></small>
                        </div>
                        <p style="font-size:13px;color:var(--ml-text-muted);margin-bottom:8px;"><strong>Besoin :</strong> <?= htmlspecialchars($dm['motif'] ?? '') ?></p>
                        <p style="font-size:13.5px;color:var(--ml-forest);background:var(--ml-terracotta-soft);padding:10px 12px;border-radius:10px;margin-bottom:10px;">
                            <i class="fa-solid fa-headset" style="color:var(--ml-terracotta);"></i>
                            <strong>Réponse automatique de Clara :</strong> <?= htmlspecialchars($dm['clara_reply'] ?? '') ?>
                        </p>
                        <?php if (!empty($dm['propositions'])): ?>
                            <div style="display:flex;flex-wrap:wrap;gap:10px;">
                                <?php foreach ($dm['propositions'] as $p): ?>
                                    <a href="<?= htmlspecialchars($p['bookUrl']) ?>" class="module-btn module-btn-light module-btn-sm">
                                        <i class="fa-solid fa-calendar-check" style="color:var(--ml-terracotta);"></i>
                                        <?= htmlspecialchars($p['nom']) ?> (<?= htmlspecialchars($p['meta']) ?> · <?= htmlspecialchars($p['tarif']) ?>)
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- =========================================
         8. MES CONSULTATIONS (CRUD FRONT OFFICE)
         ========================================= -->
    <section id="mes-rendez-vous" class="module-panel">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
            <div class="module-title" style="margin-bottom:0;">
                <span class="eyebrow">SUIVI DES RENDEZ-VOUS</span>
                <h2 style="font-size:24px;">Mes Consultations</h2>
            </div>
            <a href="index.php?space=front&controller=consultation&action=form" class="module-btn module-btn-coral module-btn-sm">
                <i class="fa-solid fa-plus"></i> Nouveau Rendez-vous
            </a>
        </div>

        <?php if (empty($consultations)): ?>
            <p style="color:var(--text-muted);font-size:13.5px;">Aucune consultation enregistrée pour le moment.</p>
        <?php else: ?>
            <div class="module-table-wrap">
                <table class="module-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Patient</th>
                            <th>Praticien</th>
                            <th>Date &amp; Heure</th>
                            <th>Mode</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($consultations as $c): ?>
                            <?php
                                if (!empty($c['medecin_id'])) {
                                    $pratNom  = TunisiaHelper::formatDrName($c['medecin_prenom'] ?? '', $c['medecin_nom'] ?? '');
                                    $pratMeta = $c['medecin_specialite'];
                                    $pratTel  = $c['medecin_telephone'] ?? '';
                                } else {
                                    $pratNom  = trim(($c['role_prenom'] ?? '') . ' ' . ($c['role_nom'] ?? 'Praticien'));
                                    $pratMeta = $c['role_type'] ?? 'Rôle médical';
                                }
                                $statusCls = $c['statut'] === 'confirmee' || $c['statut'] === 'terminee'
                                    ? 'status-ok'
                                    : ($c['statut'] === 'annulee' ? 'status-err' : 'status-warn');
                            ?>
                            <tr>
                                <td><strong>#<?= (int)$c['id'] ?></strong></td>
                                <td>
                                    <strong><?= htmlspecialchars($c['patient_nom']) ?></strong><br>
                                    <small style="color:var(--text-muted);"><?= htmlspecialchars($c['patient_localisation']) ?> · <?= htmlspecialchars(TunisiaHelper::formatDisplayPhone($c['patient_telephone'])) ?></small>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($pratNom) ?></strong><br>
                                    <span class="module-status status-ok" style="margin-top:3px;"><?= htmlspecialchars($pratMeta) ?></span>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars(TunisiaHelper::formatFrenchDate($c['date_rdv'])) ?></strong><br>
                                    <small><?= htmlspecialchars(substr($c['heure_rdv'], 0, 5)) ?></small>
                                </td>
                                <td>
                                    <?php if ($c['type_consultation'] === 'whatsapp'): ?>
                                        <span class="module-status status-ok"><i class="fa-brands fa-whatsapp"></i> WhatsApp</span>
                                    <?php else: ?>
                                        <span class="module-status status-warn"><i class="fa-solid fa-hospital-user"></i> Présentiel</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="module-status <?= $statusCls ?>">
                                        <?= htmlspecialchars(str_replace('_', ' ', ucfirst($c['statut']))) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <a href="index.php?space=front&controller=consultation&action=details&type=consultation&id=<?= (int)$c['id'] ?>" class="module-btn module-btn-light module-btn-sm" title="Détails & Ticket">
                                            <i class="fa-solid fa-eye"></i>
                                        </a>
                                        <a href="index.php?space=front&controller=consultation&action=edit&id=<?= (int)$c['id'] ?>" class="module-btn module-btn-sm" title="Modifier">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a href="index.php?space=front&controller=consultation&action=delete&id=<?= (int)$c['id'] ?>"
                                           class="module-btn module-btn-coral module-btn-sm"
                                           onclick="return confirm('Confirmer l\'annulation et suppression de ce rendez-vous ?');"
                                           title="Supprimer">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/../../Shared/footer.php'; ?>
