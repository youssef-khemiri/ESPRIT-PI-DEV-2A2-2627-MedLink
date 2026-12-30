<?php
/**
 * Contrôleur front office des demandes de dons publiées par les bénéficiaires.
 */
class FrontDemandeController
{
    public function index(): void
    {
        $filters = [
            'q'        => trim((string)($_GET['q'] ?? '')),
            'id_cat'   => (int)($_GET['id_cat'] ?? 0),
            'priorite' => trim((string)($_GET['priorite'] ?? '')),
            'statut'   => trim((string)($_GET['statut'] ?? '')),
            'ville'    => trim((string)($_GET['ville'] ?? '')),
        ];

        $hasFilter = $filters['q'] !== ''
            || $filters['id_cat'] > 0
            || $filters['priorite'] !== ''
            || $filters['statut'] !== ''
            || $filters['ville'] !== '';

        render('FrontOffice/demande/index', [
            'demandes'   => $hasFilter ? DemandeDon::filter($filters) : DemandeDon::all(),
            'categories' => Categorie::all(),
            'filters'    => $filters,
            'hasFilter'  => $hasFilter,
            'activeTab'  => 'all',
        ], 'front');
    }

    public function mesDemandes(): void
    {
        $demandes = DemandeDon::byOwner(AuthContext::userId(), AuthContext::actorToken());
        render('FrontOffice/demande/index', [
            'demandes'   => $demandes,
            'categories' => Categorie::all(),
            'filters'    => [],
            'hasFilter'  => false,
            'activeTab'  => 'mine',
        ], 'front');
    }

    public function show(?int $id = null): void
    {
        $id      = (int)($id ?? ($_GET['id'] ?? 0));
        $demande = DemandeDon::find($id);

        if (!$demande) {
            flash('Demande introuvable.', 'error');
            redirect(url('front', 'demande'));
        }

        $isOwner = AuthContext::owns(
            $demande['id_user'] !== null ? (int)$demande['id_user'] : null,
            $demande['owner_token'] ?? null
        );

        if (($demande['moderation_statut'] ?? 'normal') === 'en_attente_moderation' && !$isOwner && !AuthContext::isAdmin()) {
            flash('Cette demande est en cours de modération.', 'error');
            redirect(url('front', 'demande'));
        }

        $myDons = Don::byOwner(AuthContext::userId(), AuthContext::actorToken());

        render('FrontOffice/demande/show', [
            'demande'      => $demande,
            'isOwner'      => $isOwner,
            'propositions' => DemandeDon::propositionsByDemande($id),
            'myDons'       => $myDons,
            'profile'      => AuthContext::profile(),
        ], 'front');
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $prof = AuthContext::profile();
            render('FrontOffice/demande/form', [
                'demande'    => [
                    'nom_contact'        => $prof['nom'],
                    'prenom_contact'     => $prof['prenom'],
                    'telephone'          => $prof['telephone'],
                    'email_beneficiaire' => $prof['email'],
                    'type_utilisateur'   => in_array($prof['type_utilisateur'], ['beneficiaire', 'particulier', 'association', 'professionnel_sante'], true)
                        ? $prof['type_utilisateur']
                        : 'beneficiaire',
                    'ville'              => $prof['ville'],
                    'adresse'            => $prof['adresse'],
                    'priorite'           => 'moyen',
                    'quantite_necessaire'=> 1,
                ],
                'categories' => Categorie::all(),
                'errors'     => [],
            ], 'front');
            return;
        }

        Security::verifyCsrf();

        $ville        = trim((string)($_POST['ville'] ?? ''));
        $adresse      = trim((string)($_POST['adresse'] ?? ''));
        $localisation = trim((string)($_POST['localisation'] ?? ''));
        if ($localisation === '' && $ville !== '') {
            $localisation = $adresse !== '' ? ($ville . ', ' . $adresse) : $ville;
        }
        if ($ville === '' && $localisation !== '') {
            $ville = trim(explode(',', $localisation)[0]);
        }

        $d = [
            'titre'                   => trim((string)($_POST['titre'] ?? '')),
            'description'             => trim((string)($_POST['description'] ?? '')),
            'id_cat'                  => (int)($_POST['id_cat'] ?? 0),
            'categorie_personnalisee' => trim((string)($_POST['categorie_personnalisee'] ?? '')),
            'quantite_necessaire'     => $_POST['quantite_necessaire'] ?? 1,
            'priorite'                => trim((string)($_POST['priorite'] ?? 'moyen')),
            'ville'                   => $ville,
            'adresse'                 => $adresse,
            'localisation'            => $localisation,
            'geo_lat'                 => is_numeric($_POST['geo_lat'] ?? null) ? (float)$_POST['geo_lat'] : null,
            'geo_lng'                 => is_numeric($_POST['geo_lng'] ?? null) ? (float)$_POST['geo_lng'] : null,
            'nom_contact'             => trim((string)($_POST['nom_contact'] ?? '')),
            'prenom_contact'          => trim((string)($_POST['prenom_contact'] ?? '')),
            'telephone'               => trim((string)($_POST['telephone'] ?? '')),
            'afficher_telephone'      => !empty($_POST['afficher_telephone']) ? 1 : 0,
            'email_beneficiaire'      => trim((string)($_POST['email_beneficiaire'] ?? '')),
            'type_utilisateur'        => trim((string)($_POST['type_utilisateur'] ?? 'beneficiaire')),
            'photo'                   => null,
            'file_hash'               => null,
        ];

        $errors = [];
        if ($d['titre'] === '') {
            $errors[] = 'Le titre de la demande est obligatoire.';
        } elseif (mb_strlen($d['titre']) > 150) {
            $errors[] = 'Le titre ne doit pas dépasser 150 caractères.';
        }
        if (mb_strlen($d['description'], 'UTF-8') < 5) {
            $errors[] = 'La description détaillée du besoin est obligatoire (5 caractères minimum).';
        }

        $cat = $d['id_cat'] ? Categorie::find($d['id_cat']) : null;
        if (!$cat) {
            $errors[] = 'Veuillez choisir une catégorie valide.';
        } elseif (Categorie::isAutre($cat)) {
            if ($d['categorie_personnalisee'] === '') {
                $errors[] = 'Veuillez préciser le nom de la catégorie lorsque vous sélectionnez « Autre ».';
            } elseif (Categorie::existsName($d['categorie_personnalisee'])) {
                $ex = Categorie::findByName($d['categorie_personnalisee']);
                if ($ex && !Categorie::isAutre($ex)) {
                    $errors[] = "La catégorie « {$ex['nom_cat']} » existe déjà. Veuillez la sélectionner directement.";
                }
            }
        } else {
            $d['categorie_personnalisee'] = null;
        }

        if (filter_var($d['quantite_necessaire'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors[] = 'La quantité nécessaire doit être un entier >= 1.';
        } else {
            $d['quantite_necessaire'] = (int)$d['quantite_necessaire'];
        }
        if (!array_key_exists($d['priorite'], DemandeDon::PRIORITES)) {
            $errors[] = 'Veuillez choisir une priorité valide.';
        }
        if ($d['nom_contact'] === '' || $d['prenom_contact'] === '') {
            $errors[] = 'Le nom et le prénom sont obligatoires.';
        }
        if ($d['telephone'] === '' || preg_match('/^[0-9+\s().-]{6,25}$/', $d['telephone']) !== 1) {
            $errors[] = 'Veuillez saisir un numéro de téléphone valide.';
        }
        if (!in_array($d['type_utilisateur'], ['beneficiaire', 'particulier', 'association', 'professionnel_sante'], true)) {
            $d['type_utilisateur'] = 'beneficiaire';
        }
        if ($d['ville'] === '' || $d['localisation'] === '') {
            $errors[] = 'La ville et la localisation sont obligatoires.';
        }
        if ($d['email_beneficiaire'] !== '') {
            if (!filter_var($d['email_beneficiaire'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Adresse email invalide.';
            }
        } else {
            $d['email_beneficiaire'] = null;
        }

        $savedPhoto = null;
        if (!empty($_FILES['photo']['name'])) {
            $checked = Security::validateUploadedImage($_FILES['photo'], $errors);
            if ($checked && !$errors) {
                $stored = Security::storeUploadedImages([$checked], $errors);
                $savedPhoto = $stored[0] ?? null;
            }
        }

        if ($errors) {
            if ($savedPhoto) {
                Security::removeUploadedFile($savedPhoto['fichier']);
            }
            render('FrontOffice/demande/form', [
                'demande'    => $d,
                'categories' => Categorie::all(),
                'errors'     => $errors,
            ], 'front');
            return;
        }

        AuthContext::rememberProfile([
            'nom'              => $d['nom_contact'],
            'prenom'           => $d['prenom_contact'],
            'telephone'        => $d['telephone'],
            'email'            => $d['email_beneficiaire'],
            'type_utilisateur' => $d['type_utilisateur'],
            'ville'            => $d['ville'],
            'adresse'          => $d['adresse'],
        ]);

        $actor = AuthContext::actorSnapshot();
        $d['photo']       = $savedPhoto['fichier'] ?? null;
        $d['file_hash']   = $savedPhoto['hash'] ?? null;
        $d['id_user']     = $actor['id_user'];
        $d['owner_token'] = $actor['token'];

        $newId  = DemandeDon::create($d);
        $hashes = $d['file_hash'] ? [$d['file_hash']] : [];
        ModerationAnalyzer::analyzeAndSave('demande', $newId, $d, $hashes);
        Database::pdo()->prepare("UPDATE demandes_dons SET moderation_statut = 'en_attente_moderation' WHERE id_demande = ?")->execute([$newId]);

        flash("Votre demande a été enregistrée. Elle est en attente de confirmation.");
        redirect(url('front', 'demande', 'show', ['id' => $newId]));
    }

    public function update(?int $id = null): void
    {
        $id  = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $old = DemandeDon::find($id);

        if (!$old) {
            flash('Demande introuvable.', 'error');
            redirect(url('front', 'demande'));
        }

        if (!AuthContext::owns($old['id_user'] !== null ? (int)$old['id_user'] : null, $old['owner_token'] ?? null)) {
            flash('Accès refusé : vous ne pouvez modifier que vos propres demandes.', 'error');
            redirect(url('front', 'demande', 'show', ['id' => $id]));
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            render('FrontOffice/demande/edit', [
                'demande'    => $old,
                'categories' => Categorie::all(),
                'errors'     => [],
            ], 'front');
            return;
        }

        Security::verifyCsrf();

        $errors = [];
        $ville        = trim((string)($_POST['ville'] ?? ''));
        $adresse      = trim((string)($_POST['adresse'] ?? ''));
        $localisation = trim((string)($_POST['localisation'] ?? ''));
        if ($localisation === '' && $ville !== '') {
            $localisation = $adresse !== '' ? ($ville . ', ' . $adresse) : $ville;
        }

        $idCat   = (int)($_POST['id_cat'] ?? 0);
        $catPers = trim((string)($_POST['categorie_personnalisee'] ?? ''));
        $cat     = $idCat ? Categorie::find($idCat) : null;
        if (!$cat) {
            $errors[] = 'Veuillez choisir une catégorie valide.';
        } elseif (Categorie::isAutre($cat)) {
            if ($catPers === '') {
                $errors[] = 'Veuillez préciser le nom de la catégorie.';
            } elseif (Categorie::existsName($catPers)) {
                $ex = Categorie::findByName($catPers);
                if ($ex && !Categorie::isAutre($ex)) {
                    $errors[] = "La catégorie « {$ex['nom_cat']} » existe déjà.";
                }
            }
        } else {
            $catPers = null;
        }

        $titre    = trim((string)($_POST['titre'] ?? ''));
        $desc     = trim((string)($_POST['description'] ?? ''));
        $qte      = $_POST['quantite_necessaire'] ?? 1;
        $priorite = trim((string)($_POST['priorite'] ?? 'moyen'));
        $tel      = trim((string)($_POST['telephone'] ?? ''));
        $nom      = trim((string)($_POST['nom_contact'] ?? ''));
        $prenom   = trim((string)($_POST['prenom_contact'] ?? ''));
        $email    = trim((string)($_POST['email_beneficiaire'] ?? ''));

        if ($titre === '') $errors[] = 'Le titre est obligatoire.';
        if ($desc === '') $errors[] = 'La description est obligatoire.';
        if (filter_var($qte, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors[] = 'La quantité nécessaire doit être au moins de 1.';
        }
        if (!array_key_exists($priorite, DemandeDon::PRIORITES)) {
            $errors[] = 'Priorité invalide.';
        }
        if ($ville === '') $errors[] = 'La ville est obligatoire.';
        if ($tel === '' || preg_match('/^[0-9+\s().-]{6,25}$/', $tel) !== 1) {
            $errors[] = 'Numéro de téléphone invalide.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email invalide.';
        }

        $photoName = $old['photo'] ?? null;
        $fileHash  = $old['file_hash'] ?? null;
        if (!empty($_POST['delete_photo']) && $photoName) {
            Security::removeUploadedFile($photoName);
            $photoName = null;
            $fileHash  = null;
        }
        if (!empty($_FILES['photo']['name'])) {
            $checked = Security::validateUploadedImage($_FILES['photo'], $errors);
            if ($checked && !$errors) {
                $saved = Security::storeUploadedImages([$checked], $errors);
                if (!empty($saved[0])) {
                    if ($photoName) {
                        Security::removeUploadedFile($photoName);
                    }
                    $photoName = $saved[0]['fichier'];
                    $fileHash  = $saved[0]['hash'];
                }
            }
        }

        $upd = [
            'titre'                   => $titre,
            'description'             => $desc,
            'id_cat'                  => $idCat,
            'categorie_personnalisee' => $catPers,
            'quantite_necessaire'     => (int)$qte,
            'ville'                   => $ville,
            'adresse'                 => $adresse,
            'localisation'            => $localisation,
            'geo_lat'                 => is_numeric($_POST['geo_lat'] ?? null) ? (float)$_POST['geo_lat'] : ($old['geo_lat'] ?? null),
            'geo_lng'                 => is_numeric($_POST['geo_lng'] ?? null) ? (float)$_POST['geo_lng'] : ($old['geo_lng'] ?? null),
            'nom_contact'             => $nom,
            'prenom_contact'          => $prenom,
            'telephone'               => $tel,
            'afficher_telephone'      => !empty($_POST['afficher_telephone']) ? 1 : 0,
            'email_beneficiaire'      => $email !== '' ? $email : null,
            'type_utilisateur'        => $old['type_utilisateur'] ?? 'beneficiaire',
            'priorite'                => $priorite,
            'photo'                   => $photoName,
            'file_hash'               => $fileHash,
        ];

        if ($errors) {
            render('FrontOffice/demande/edit', [
                'demande'    => array_merge($old, $upd),
                'categories' => Categorie::all(),
                'errors'     => $errors,
            ], 'front');
            return;
        }

        DemandeDon::update($id, $upd);
        ModerationAnalyzer::analyzeAndSave('demande', $id, $upd, $fileHash ? [$fileHash] : []);

        flash('Demande modifiée avec succès.');
        redirect(url('front', 'demande', 'show', ['id' => $id]));
    }

    public function delete(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'demande'));
        }
        Security::verifyCsrf();

        $id  = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $old = DemandeDon::find($id);
        if (!$old) {
            flash('Demande introuvable.', 'error');
            redirect(url('front', 'demande'));
        }
        if (!AuthContext::owns($old['id_user'] !== null ? (int)$old['id_user'] : null, $old['owner_token'] ?? null)) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'demande'));
        }

        if (!empty($old['photo'])) {
            Security::removeUploadedFile($old['photo']);
        }
        DemandeDon::delete($id);
        flash('Demande supprimée.');
        redirect(url('front', 'demande', 'mesDemandes'));
    }

    public function updateStatut(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'demande'));
        }
        Security::verifyCsrf();

        $id  = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $old = DemandeDon::find($id);
        if (!$old || !AuthContext::owns($old['id_user'] !== null ? (int)$old['id_user'] : null, $old['owner_token'] ?? null)) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'demande'));
        }

        $statut = (string)($_POST['statut'] ?? '');
        if (!isset(DemandeDon::STATUTS[$statut])) {
            flash('Statut invalide.', 'error');
            redirect(url('front', 'demande', 'show', ['id' => $id]));
        }

        if ($statut !== 'annulee' && ($old['moderation_statut'] ?? '') !== 'approuve') {
            flash('Cette demande est en attente de confirmation.', 'error');
            redirect(url('front', 'demande', 'show', ['id' => $id]));
        }

        DemandeDon::updateStatut($id, $statut);
        flash('Statut de la demande mis à jour.');
        redirect(url('front', 'demande', 'show', ['id' => $id]));
    }

    /** Proposer un don correspondant à une demande. */
    public function propose(?int $id = null): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'demande'));
        }
        Security::verifyCsrf();

        $idDem = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $nom   = trim((string)($_POST['nom_donateur'] ?? ''));
        $tel   = trim((string)($_POST['telephone_donateur'] ?? ''));
        $email = trim((string)($_POST['email_donateur'] ?? ''));
        $qte   = (int)($_POST['quantite_proposee'] ?? 1);
        $msg   = trim((string)($_POST['message'] ?? ''));
        $idDon = !empty($_POST['id_dons']) ? (int)$_POST['id_dons'] : null;

        if ($nom === '' || $msg === '' || $qte < 1) {
            flash('Veuillez remplir votre nom, la quantité proposée et un message.', 'error');
            redirect(url('front', 'demande', 'show', ['id' => $idDem]));
        }

        if ($idDon) {
            $don = Don::find($idDon);
            if (!$don || !AuthContext::owns($don['id_user'] !== null ? (int)$don['id_user'] : null, $don['owner_token'] ?? null)) {
                $idDon = null;
            }
        }

        try {
            $actor = AuthContext::actorSnapshot();
            DemandeDon::addProposition([
                'id_demande'         => $idDem,
                'id_dons'            => $idDon,
                'id_user_donateur'   => $actor['id_user'],
                'donor_token'        => $actor['token'],
                'nom_donateur'       => $nom,
                'telephone_donateur' => $tel !== '' ? $tel : null,
                'email_donateur'     => $email !== '' ? $email : null,
                'quantite_proposee'  => $qte,
                'message'            => $msg,
            ]);
            flash('Votre proposition de don a été envoyée au bénéficiaire.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }

        redirect(url('front', 'demande', 'show', ['id' => $idDem]));
    }

    /** Le bénéficiaire accepte / refuse / marque remise une proposition. */
    public function updateProposition(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'demande'));
        }
        Security::verifyCsrf();

        $idProp = (int)($_POST['id_proposition'] ?? 0);
        $statut = (string)($_POST['statut'] ?? '');
        $prop   = DemandeDon::findProposition($idProp);

        if (!$prop) {
            flash('Proposition introuvable.', 'error');
            redirect(url('front', 'demande'));
        }

        $dem = DemandeDon::find((int)$prop['id_demande']);
        if (!$dem || !AuthContext::owns($dem['id_user'] !== null ? (int)$dem['id_user'] : null, $dem['owner_token'] ?? null)) {
            flash('Accès refusé.', 'error');
            redirect(url('front', 'demande'));
        }

        try {
            DemandeDon::updatePropositionStatut($idProp, $statut);
            flash('Proposition mise à jour.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect(url('front', 'demande', 'show', ['id' => (int)$prop['id_demande']]));
    }

    public function report(?int $id = null): void
    {
        if (!AuthContext::isAdmin()) {
            flash('Action non autorisée.', 'error');
            redirect(url('front', 'demande'));
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'demande'));
        }
        Security::verifyCsrf();

        $id = (int)($id ?? ($_POST['id_demande'] ?? 0));
        $dem = DemandeDon::find($id);
        if (!$dem) {
            flash('Demande introuvable.', 'error');
            redirect(url('front', 'demande'));
        }

        $motif   = trim((string)($_POST['motif'] ?? 'Contenu suspect'));
        $details = trim((string)($_POST['details'] ?? ''));
        ModerationAnalyzer::report('demande', $id, $motif, $details, AuthContext::actorSnapshot());
        flash('Signalement transmis à l\'équipe de modération.');
        redirect(url('front', 'demande', 'show', ['id' => $id]));
    }
}
