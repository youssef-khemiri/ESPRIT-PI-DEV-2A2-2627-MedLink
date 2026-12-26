<?php
/**
 * Contrôleur front office des dons : consultation, Mes dons, fiche détaillée,
 * publication unifiée (offre / demande), modification, suppression et signalement.
 */
class FrontDonController
{
    private const MAX_PHOTOS = 6;

    public function index(): void
    {
        $filters = [
            'q'      => trim((string)($_GET['q'] ?? '')),
            'id_cat' => (int)($_GET['id_cat'] ?? 0),
            'etat'   => trim((string)($_GET['etat'] ?? '')),
            'statut' => trim((string)($_GET['statut'] ?? '')),
            'urgent' => !empty($_GET['urgent']) ? 1 : 0,
        ];

        $hasFilter = $filters['q'] !== ''
            || $filters['id_cat'] > 0
            || $filters['etat'] !== ''
            || $filters['statut'] !== ''
            || $filters['urgent'] === 1;

        render('FrontOffice/don/index', [
            'dons'       => $hasFilter ? Don::filter($filters) : Don::all(),
            'categories' => Categorie::all(),
            'filters'    => $filters,
            'hasFilter'  => $hasFilter,
            'activeTab'  => 'all',
        ], 'front');
    }

    /** Espace « Mes dons » strictement limité aux publications de l'utilisateur courant. */
    public function mesDons(): void
    {
        $uid   = AuthContext::userId();
        $token = AuthContext::actorToken();

        $myDons      = Don::byOwner($uid, $token);
        $myDonorRes  = Reservation::byDonor($uid, $token);
        $myClaimRes  = Reservation::byBeneficiary($uid, $token);
        $myDemandes  = DemandeDon::byOwner($uid, $token);
        $myRdvs      = RendezVous::forActor($uid, $token);

        render('FrontOffice/don/mes_dons', [
            'dons'          => $myDons,
            'donorRes'      => $myDonorRes,
            'claimRes'      => $myClaimRes,
            'demandes'      => $myDemandes,
            'rdvs'          => $myRdvs,
            'activeTab'     => 'mine',
        ], 'front');
    }

    /** Fiche détaillée : quantités, réservation 24h, distributions, rendez-vous, timeline, contact. */
    public function show(?int $id = null): void
    {
        $id  = (int)($id ?? ($_GET['id'] ?? 0));
        $don = Don::find($id);

        if (!$don) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }

        $isOwner = AuthContext::owns(
            $don['id_user'] !== null ? (int)$don['id_user'] : null,
            $don['owner_token'] ?? null
        );

        // Si en attente de modération, seul le propriétaire ou l'admin peut voir
        if (($don['moderation_statut'] ?? 'normal') === 'en_attente_moderation' && !$isOwner && !AuthContext::isAdmin()) {
            flash('Cette annonce est en cours de modération.', 'error');
            redirect(url('front', 'don'));
        }

        render('FrontOffice/don/show', [
            'don'           => $don,
            'isOwner'       => $isOwner,
            'reservations'  => Reservation::byDon($id),
            'distributions' => Distribution::byDon($id),
            'historique'    => DonHistorique::byDon($id),
            'slots'         => RendezVous::slotsByDon($id),
            'rdvs'          => RendezVous::byDon($id),
            'profile'       => AuthContext::profile(),
            'actorToken'    => AuthContext::actorToken(),
            'actorUserId'   => AuthContext::userId(),
        ], 'front');
    }

    /** Formulaire unifié de publication (GET), ou enregistrement d'un don / d'une demande (POST). */
    public function create(): void
    {
        $defaultType = (($_GET['type'] ?? '') === 'demande') ? 'demande' : 'offre';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $prof = AuthContext::profile();
            render('FrontOffice/don/form', [
                'mode'       => 'create',
                'don'        => [
                    'type_publication' => $defaultType,
                    'nom_contact'      => $prof['nom'],
                    'prenom_contact'   => $prof['prenom'],
                    'telephone'        => $prof['telephone'],
                    'email_donateur'   => $prof['email'],
                    'type_utilisateur' => $prof['type_utilisateur'] ?: ($defaultType === 'demande' ? 'beneficiaire' : 'donateur'),
                    'ville'            => $prof['ville'],
                    'adresse'          => $prof['adresse'],
                ],
                'errors'     => [],
                'categories' => Categorie::all(),
                'activeTab'  => 'add',
            ], 'front');
            return;
        }

        Security::verifyCsrf();

        $pubType = (($_POST['type_publication'] ?? 'offre') === 'demande') ? 'demande' : 'offre';
        [$d, $validFiles, $errors] = $this->validateUnified($_POST, $_FILES, $pubType);

        if ($errors) {
            render('FrontOffice/don/form', [
                'mode'       => 'create',
                'don'        => $d,
                'errors'     => $errors,
                'categories' => Categorie::all(),
                'activeTab'  => 'add',
            ], 'front');
            return;
        }

        $saved = Security::storeUploadedImages($validFiles, $errors);
        if ($errors) {
            foreach ($saved as $item) {
                Security::removeUploadedFile($item['fichier']);
            }
            render('FrontOffice/don/form', [
                'mode'       => 'create',
                'don'        => $d,
                'errors'     => $errors,
                'categories' => Categorie::all(),
                'activeTab'  => 'add',
            ], 'front');
            return;
        }

        AuthContext::rememberProfile([
            'nom'              => $d['nom_contact'],
            'prenom'           => $d['prenom_contact'],
            'telephone'        => $d['telephone'],
            'email'            => $d['email_donateur'],
            'type_utilisateur' => $d['type_utilisateur'],
            'ville'            => $d['ville'],
            'adresse'          => $d['adresse'],
        ]);

        $actor = AuthContext::actorSnapshot();
        $hashes = array_values(array_filter(array_column($saved, 'hash')));

        if ($pubType === 'demande') {
            $demData = [
                'titre'                   => $d['titre'],
                'description'             => $d['description'],
                'id_cat'                  => $d['id_cat'],
                'categorie_personnalisee' => $d['categorie_personnalisee'],
                'quantite_necessaire'     => $d['quantite_necessaire'],
                'ville'                   => $d['ville'],
                'adresse'                 => $d['adresse'],
                'localisation'            => $d['localisation'],
                'geo_lat'                 => $d['geo_lat'],
                'geo_lng'                 => $d['geo_lng'],
                'nom_contact'             => $d['nom_contact'],
                'prenom_contact'          => $d['prenom_contact'],
                'telephone'               => $d['telephone'],
                'afficher_telephone'      => $d['afficher_telephone'],
                'email_beneficiaire'      => $d['email_donateur'],
                'type_utilisateur'        => in_array($d['type_utilisateur'], ['particulier', 'beneficiaire', 'association', 'professionnel_sante'], true) ? $d['type_utilisateur'] : 'beneficiaire',
                'priorite'                => $d['priorite'],
                'photo'                   => $saved[0]['fichier'] ?? null,
                'file_hash'               => $saved[0]['hash'] ?? null,
                'id_user'                 => $actor['id_user'],
                'owner_token'             => $actor['token'],
            ];
            $newDemId = DemandeDon::create($demData);
            ModerationAnalyzer::analyzeAndSave('demande', $newDemId, $demData, $hashes);

            flash("Votre demande de don a été enregistrée. Elle sera visible publiquement dès sa validation par l'administrateur.");
            redirect(url('front', 'demande', 'show', ['id' => $newDemId]));
        }

        // Publication d'une offre de don
        $d['photo']       = $saved[0]['fichier'] ?? null;
        $d['id_user']     = $actor['id_user'];
        $d['owner_token'] = $actor['token'];

        $newId = Don::create($d);
        foreach ($saved as $idx => $item) {
            DonPhoto::add($newId, $item['fichier'], $idx, $item['hash']);
        }

        DonHistorique::log($newId, 'don_publie', null, 'en_attente', $actor, 'Publication initiale du don.');
        $analysis = ModerationAnalyzer::analyzeAndSave('don', $newId, $d, $hashes);
        if ($analysis['niveau'] !== 'faible') {
            DonHistorique::log(
                $newId,
                'soumis_verification',
                'en_attente',
                'en_attente',
                ['id_user' => null, 'name' => 'Analyseur heuristique MEDLink', 'role' => 'system'],
                'Score de risque : ' . $analysis['score'] . '/100 (' . $analysis['niveau'] . ').'
            );
        }

        flash("Votre don a été enregistré. Il sera visible publiquement dès sa validation par l'administrateur.");
        redirect(url('front', 'don', 'show', ['id' => $newId]));
    }

    /** Formulaire de modification (GET), ou enregistrement des modifications (POST). */
    public function update(?int $id = null): void
    {
        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $old = Don::find($id);

        if (!$old) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }

        if (!AuthContext::owns($old['id_user'] !== null ? (int)$old['id_user'] : null, $old['owner_token'] ?? null)) {
            flash('Accès refusé : vous ne pouvez modifier que vos propres dons.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $id]));
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $old['type_publication'] = 'offre';
            render('FrontOffice/don/form', [
                'mode'       => 'edit',
                'don'        => $old,
                'errors'     => [],
                'categories' => Categorie::all(),
                'activeTab'  => 'mine',
            ], 'front');
            return;
        }

        Security::verifyCsrf();

        $deleteIds    = array_map('intval', (array)($_POST['delete_photos'] ?? []));
        $deleteLegacy = !empty($_POST['delete_legacy_photo']);

        $existingGallery = DonPhoto::byDon($id);
        $remainingCount  = 0;
        foreach ($existingGallery as $gp) {
            if (!in_array((int)$gp['id_photo'], $deleteIds, true)) {
                $remainingCount++;
            }
        }
        if (!$existingGallery && !empty($old['photo']) && !$deleteLegacy) {
            $remainingCount = 1;
        }

        [$d, $validFiles, $errors] = $this->validateUnified($_POST, $_FILES, 'offre', $old['photo'], $remainingCount);

        $minQty = (int)($old['quantite_reservee'] ?? 0) + (int)($old['quantite_distribuee'] ?? 0);
        if (!$errors && (int)$d['quantite'] < $minQty) {
            $errors[] = "La quantité ne peut pas être inférieure à {$minQty} (déjà réservée ou distribuée).";
        }

        if ($errors) {
            $d['id_dons']          = $id;
            $d['date_publication'] = $old['date_publication'];
            $d['statut']           = $old['statut'];
            $d['photos']           = $old['photos'] ?? [];
            render('FrontOffice/don/form', [
                'mode'       => 'edit',
                'don'        => $d,
                'errors'     => $errors,
                'categories' => Categorie::all(),
                'activeTab'  => 'mine',
            ], 'front');
            return;
        }

        $saved = Security::storeUploadedImages($validFiles, $errors);
        if ($errors) {
            foreach ($saved as $item) {
                Security::removeUploadedFile($item['fichier']);
            }
            $d['id_dons']          = $id;
            $d['date_publication'] = $old['date_publication'];
            $d['statut']           = $old['statut'];
            $d['photos']           = $old['photos'] ?? [];
            render('FrontOffice/don/form', [
                'mode'       => 'edit',
                'don'        => $d,
                'errors'     => $errors,
                'categories' => Categorie::all(),
                'activeTab'  => 'mine',
            ], 'front');
            return;
        }

        if (!$existingGallery && !empty($old['photo'])) {
            if ($deleteLegacy) {
                Security::removeUploadedFile($old['photo']);
                $d['photo'] = null;
            } else {
                DonPhoto::add($id, $old['photo'], 0);
            }
        }

        foreach ($existingGallery as $gp) {
            if (in_array((int)$gp['id_photo'], $deleteIds, true)) {
                DonPhoto::delete((int)$gp['id_photo']);
                Security::removeUploadedFile($gp['fichier']);
            }
        }

        $maxOrder = 0;
        foreach (DonPhoto::byDon($id) as $gp) {
            $maxOrder = max($maxOrder, (int)$gp['ordre'] + 1);
        }
        foreach ($saved as $offset => $item) {
            DonPhoto::add($id, $item['fichier'], $maxOrder + $offset, $item['hash']);
        }

        Don::update($id, $d);
        DonPhoto::syncCover($id);

        $actor  = AuthContext::actorSnapshot();
        $hashes = array_values(array_filter(array_column(DonPhoto::byDon($id), 'file_hash')));
        DonHistorique::log($id, 'don_modifie', $old['statut'], $old['statut'], $actor, 'Mise à jour des informations du don.');
        ModerationAnalyzer::analyzeAndSave('don', $id, $d, $hashes);

        flash(t('flash_updated'));
        redirect(url('front', 'don', 'show', ['id' => $id]));
    }

    public function delete(?int $id = null): void
    {
        $this->mustPost();
        Security::verifyCsrf();

        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $don = Don::find($id);

        if (!$don) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }

        if (!AuthContext::owns($don['id_user'] !== null ? (int)$don['id_user'] : null, $don['owner_token'] ?? null)) {
            flash('Accès refusé : vous ne pouvez supprimer que vos propres dons.', 'error');
            redirect(url('front', 'don', 'show', ['id' => $id]));
        }

        // Règle métier : impossible de supprimer un don ayant des réservations actives ou des distributions confirmées
        if ((int)($don['quantite_reservee'] ?? 0) > 0 || (int)($don['quantite_distribuee'] ?? 0) > 0) {
            flash('Suppression impossible : ce don possède déjà des réservations actives ou des distributions enregistrées.', 'error');
            redirect(url('front', 'don', 'mesDons'));
        }

        Don::delete($id);

        foreach ($don['photos'] ?? [] as $p) {
            Security::removeUploadedFile($p['fichier'] ?? null);
        }
        if (!empty($don['photo'])) {
            Security::removeUploadedFile($don['photo']);
        }

        flash(t('flash_deleted'));
        redirect(url('front', 'don', 'mesDons'));
    }

    /** Signalement réservé exclusivement à l'administrateur. */
    public function report(?int $id = null): void
    {
        if (!AuthContext::isAdmin()) {
            flash('Action réservée à l\'administrateur.', 'error');
            redirect(url('front', 'don'));
        }
        $this->mustPost();
        Security::verifyCsrf();

        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $don = Don::find($id);
        if (!$don) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }

        $motif   = trim((string)($_POST['motif'] ?? 'Contenu suspect'));
        $details = trim((string)($_POST['details'] ?? ''));
        if ($motif === '') {
            $motif = 'Contenu suspect';
        }

        ModerationAnalyzer::report('don', $id, $motif, $details, AuthContext::actorSnapshot());
        flash('Merci : votre signalement a été enregistré et transmis à l\'équipe de modération.');
        redirect(url('front', 'don', 'show', ['id' => $id]));
    }

    private function mustPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'don'));
        }
    }

    /**
     * Validation unifiée Front & Serveur pour les offres de dons et demandes de dons.
     */
    private function validateUnified(
        array $in,
        array $files,
        string $pubType = 'offre',
        ?string $oldPhoto = null,
        int $existingCount = 0
    ): array {
        $ville        = trim((string)($in['ville'] ?? ''));
        $adresse      = trim((string)($in['adresse'] ?? ''));
        $localisation = trim((string)($in['localisation'] ?? ''));
        if ($localisation === '' && $ville !== '') {
            $localisation = $adresse !== '' ? ($ville . ', ' . $adresse) : $ville;
        }
        if ($ville === '' && $localisation !== '') {
            $ville = trim(explode(',', $localisation)[0]);
        }

        $d = [
            'type_publication'        => $pubType,
            'titre'                   => trim((string)($in['titre'] ?? '')),
            'description'             => trim((string)($in['description'] ?? '')),
            'quantite'                => $in['quantite'] ?? 1,
            'quantite_necessaire'     => $in['quantite_necessaire'] ?? ($in['quantite'] ?? 1),
            'etat_produit'            => trim((string)($in['etat_produit'] ?? 'bon_etat')),
            'priorite'                => trim((string)($in['priorite'] ?? 'moyen')),
            'urgent'                  => !empty($in['urgent']) ? 1 : 0,
            'ville'                   => $ville,
            'adresse'                 => $adresse,
            'localisation'            => $localisation,
            'geo_lat'                 => is_numeric($in['geo_lat'] ?? null) ? (float)$in['geo_lat'] : null,
            'geo_lng'                 => is_numeric($in['geo_lng'] ?? null) ? (float)$in['geo_lng'] : null,
            'nom_contact'             => trim((string)($in['nom_contact'] ?? '')),
            'prenom_contact'          => trim((string)($in['prenom_contact'] ?? '')),
            'telephone'               => trim((string)($in['telephone'] ?? '')),
            'afficher_telephone'      => !empty($in['afficher_telephone']) ? 1 : 0,
            'type_utilisateur'        => trim((string)($in['type_utilisateur'] ?? ($pubType === 'demande' ? 'beneficiaire' : 'donateur'))),
            'email_donateur'          => trim((string)($in['email_donateur'] ?? '')),
            'id_cat'                  => (int)($in['id_cat'] ?? 0),
            'categorie_personnalisee' => trim((string)($in['categorie_personnalisee'] ?? '')),
            'photo'                   => $oldPhoto,
        ];
        $errors = [];

        if ($d['titre'] === '') {
            $errors[] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($d['titre']) > 150) {
            $errors[] = 'Le titre ne doit pas dépasser 150 caractères.';
        }

        if ($d['description'] === '' || mb_strlen($d['description']) < 5) {
            $errors[] = 'La description détaillée est obligatoire (5 caractères minimum).';
        }

        $cat = $d['id_cat'] ? Categorie::find($d['id_cat']) : null;
        if (!$cat) {
            $errors[] = 'Veuillez choisir une catégorie valide.';
        } elseif (Categorie::isAutre($cat)) {
            if ($d['categorie_personnalisee'] === '') {
                $errors[] = 'Veuillez préciser le nom de la catégorie lorsque vous sélectionnez « Autre ».';
            } elseif (mb_strlen($d['categorie_personnalisee']) > 100) {
                $errors[] = 'Le nom de la catégorie personnalisée ne doit pas dépasser 100 caractères.';
            } elseif (Categorie::existsName($d['categorie_personnalisee'])) {
                $existingCat = Categorie::findByName($d['categorie_personnalisee']);
                if ($existingCat && !Categorie::isAutre($existingCat)) {
                    $errors[] = "La catégorie « {$existingCat['nom_cat']} » existe déjà dans la liste. Veuillez la sélectionner directement.";
                } elseif (mb_strtolower($d['categorie_personnalisee'], 'UTF-8') === 'autre') {
                    $errors[] = 'Veuillez saisir un nom précis différent de « Autre ».';
                }
            }
        } else {
            $d['categorie_personnalisee'] = null;
        }

        if ($pubType === 'offre') {
            if (filter_var($d['quantite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                $errors[] = 'La quantité disponible doit être un entier supérieur ou égal à 1.';
            } else {
                $d['quantite'] = (int)$d['quantite'];
            }
            if (!array_key_exists($d['etat_produit'], Don::ETATS)) {
                $errors[] = "Veuillez choisir un état du produit valide.";
            }
        } else {
            if (filter_var($d['quantite_necessaire'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                $errors[] = 'La quantité nécessaire doit être un entier supérieur ou égal à 1.';
            } else {
                $d['quantite_necessaire'] = (int)$d['quantite_necessaire'];
            }
            if (!array_key_exists($d['priorite'], DemandeDon::PRIORITES)) {
                $errors[] = 'Veuillez choisir un niveau de priorité valide.';
            }
        }

        if ($d['nom_contact'] === '' || $d['prenom_contact'] === '') {
            $errors[] = 'Le nom et le prénom du contact sont obligatoires.';
        }

        if ($d['telephone'] === '' || preg_match('/^[0-9+\s().-]{6,25}$/', $d['telephone']) !== 1) {
            $errors[] = 'Veuillez saisir un numéro de téléphone valide.';
        }

        if (!array_key_exists($d['type_utilisateur'], Don::TYPES_UTILISATEUR)) {
            $errors[] = "Type d'utilisateur invalide.";
        }

        if ($d['ville'] === '') {
            $errors[] = 'La ville est obligatoire.';
        }
        if ($d['localisation'] === '') {
            $errors[] = 'La localisation est obligatoire.';
        }

        if ($d['email_donateur'] !== '') {
            if (mb_strlen($d['email_donateur']) > 150 || !filter_var($d['email_donateur'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = "L'adresse email n'est pas valide.";
            }
        } else {
            $d['email_donateur'] = null;
        }

        $validFiles = $this->collectUploadFiles($files, $errors);
        $maxPhotos  = ($pubType === 'demande') ? 1 : self::MAX_PHOTOS;
        if (($existingCount + count($validFiles)) > $maxPhotos) {
            $errors[] = "Vous ne pouvez pas associer plus de {$maxPhotos} photo(s).";
        }

        return [$d, $validFiles, $errors];
    }

    private function collectUploadFiles(array $files, array &$errors): array
    {
        $rawList = [];

        if (!empty($files['photos']['name']) && is_array($files['photos']['name'])) {
            foreach ($files['photos']['name'] as $i => $name) {
                if ((string)$name === '') {
                    continue;
                }
                $rawList[] = [
                    'name'     => $name,
                    'tmp_name' => $files['photos']['tmp_name'][$i] ?? '',
                    'error'    => $files['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $files['photos']['size'][$i] ?? 0,
                ];
            }
        }

        if (!empty($files['photo']['name']) && is_string($files['photo']['name'])) {
            $rawList[] = $files['photo'];
        }

        $valid = [];
        foreach ($rawList as $f) {
            $checked = Security::validateUploadedImage($f, $errors);
            if ($checked !== null) {
                $valid[] = $checked;
            }
        }

        return $valid;
    }
}
