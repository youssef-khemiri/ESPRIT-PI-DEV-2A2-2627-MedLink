<?php
/**
 * Contrôleur front office des dons : consultation, recherche, carte et publication.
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
            'urgent' => !empty($_GET['urgent']) ? 1 : 0,
            'mine'   => !empty($_GET['mine']) ? 1 : 0,
        ];

        // « Mes dons » : réservé à l'utilisateur connecté
        if ($filters['mine']) {
            $user = require_login(t('login_required_mine'));
            $filters['id_user'] = $user['id'];
        }

        $hasFilter = $filters['q'] !== ''
            || $filters['id_cat'] > 0
            || $filters['etat'] !== ''
            || $filters['urgent'] === 1
            || $filters['mine'] === 1;

        // Page Dons complète (/public/) : on ajoute les sections Catégories et Mes dons sous la liste
        $overview = defined('DON_OVERVIEW') && DON_OVERVIEW;
        $me = current_user();

        render('FrontOffice/don/index', [
            'dons'       => $hasFilter ? Don::filter($filters) : Don::all(),
            'categories' => Categorie::all(),
            'filters'    => $filters,
            'hasFilter'  => $hasFilter,
            'overview'   => $overview,
            'mesDons'    => ($overview && $me) ? Don::filter(['id_user' => $me['id']]) : [],
        ], 'front');
    }

    /** Formulaire de publication (GET), ou enregistrement du don (POST). */
    public function create(): void
    {
        // Publier un don exige un compte MEDLINK : le don est rattaché à ce compte (id_user)
        $user = require_login(t('login_required_publish'));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            render('FrontOffice/don/form', [
                'mode'       => 'create',
                'don'        => ['email_donateur' => $user['email']],
                'errors'     => [],
                'categories' => Categorie::all(),
            ], 'front');
            return;
        }

        [$d, $newFiles, $errors] = $this->validate($_POST, $_FILES);

        if ($errors) {
            render('FrontOffice/don/form', [
                'mode'       => 'create',
                'don'        => $d,
                'errors'     => $errors,
                'categories' => Categorie::all(),
            ], 'front');
            return;
        }

        $savedNames = $this->storeUploadedPhotos($newFiles, $errors);
        if ($errors) {
            foreach ($savedNames as $f) {
                $this->removePhoto($f);
            }
            render('FrontOffice/don/form', [
                'mode'       => 'create',
                'don'        => $d,
                'errors'     => $errors,
                'categories' => Categorie::all(),
            ], 'front');
            return;
        }

        $d['photo']   = $savedNames[0] ?? null;
        $d['id_user'] = $user['id'];
        $newId = Don::create($d);

        foreach ($savedNames as $idx => $file) {
            DonPhoto::add($newId, $file, $idx);
        }

        flash(t('flash_created'));
        redirect(url('front', 'don'));
    }

    /** Formulaire de modification (GET), ou enregistrement des modifications (POST). */
    public function update(?int $id = null): void
    {
        require_login(t('login_required_manage'));

        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $old = Don::find($id);

        if (!$old) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }
        // Seul le compte qui a publié le don (ou un administrateur) peut le modifier
        if (!can_manage_don($old)) {
            flash(t('flash_forbidden'), 'error');
            redirect(url('front', 'don'));
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            render('FrontOffice/don/form', [
                'mode'       => 'edit',
                'don'        => $old,
                'errors'     => [],
                'categories' => Categorie::all(),
            ], 'front');
            return;
        }

        $deleteIds = array_map('intval', (array)($_POST['delete_photos'] ?? []));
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

        [$d, $newFiles, $errors] = $this->validate($_POST, $_FILES, $old['photo'], $remainingCount);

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
            ], 'front');
            return;
        }

        $savedNames = $this->storeUploadedPhotos($newFiles, $errors);
        if ($errors) {
            foreach ($savedNames as $f) {
                $this->removePhoto($f);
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
            ], 'front');
            return;
        }

        // Si le don avait une photo historique sans entrée don_photos, la migrer sauf si supprimée
        if (!$existingGallery && !empty($old['photo'])) {
            if ($deleteLegacy) {
                $this->removePhoto($old['photo']);
                $d['photo'] = null;
            } else {
                DonPhoto::add($id, $old['photo'], 0);
            }
        }

        // Supprimer les photos cochées de la galerie
        foreach ($existingGallery as $gp) {
            if (in_array((int)$gp['id_photo'], $deleteIds, true)) {
                DonPhoto::delete((int)$gp['id_photo']);
                $this->removePhoto($gp['fichier']);
            }
        }

        // Ajouter les nouvelles photos uploadées
        $maxOrder = 0;
        foreach (DonPhoto::byDon($id) as $gp) {
            $maxOrder = max($maxOrder, (int)$gp['ordre'] + 1);
        }
        foreach ($savedNames as $offset => $file) {
            DonPhoto::add($id, $file, $maxOrder + $offset);
        }

        Don::update($id, $d);
        DonPhoto::syncCover($id);

        flash(t('flash_updated'));
        redirect(url('front', 'don'));
    }

    public function delete(?int $id = null): void
    {
        $this->mustPost();

        require_login(t('login_required_manage'));

        $id  = (int)($id ?? ($_POST['id_dons'] ?? 0));
        $don = Don::find($id);

        if (!$don) {
            flash(t('flash_not_found'), 'error');
            redirect(url('front', 'don'));
        }
        // Seul le compte qui a publié le don (ou un administrateur) peut le supprimer
        if (!can_manage_don($don)) {
            flash(t('flash_forbidden'), 'error');
            redirect(url('front', 'don'));
        }

        Don::delete($id);

        if ($don) {
            foreach ($don['photos'] ?? [] as $p) {
                $this->removePhoto($p['fichier'] ?? null);
            }
            if (!empty($don['photo'])) {
                $this->removePhoto($don['photo']);
            }
        }

        flash(t('flash_deleted'));
        redirect(url('front', 'don'));
    }

    private function mustPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(url('front', 'don'));
        }
    }

    /** Validation des champs saisis par l'utilisateur + contrôle des photos multiples. */
    private function validate(array $in, array $files, ?string $oldPhoto = null, int $existingCount = 0): array
    {
        $d = [
            'titre'          => trim((string)($in['titre'] ?? '')),
            'description'    => trim((string)($in['description'] ?? '')),
            'quantite'       => $in['quantite'] ?? '',
            'etat_produit'   => trim((string)($in['etat_produit'] ?? 'bon_etat')),
            'urgent'         => !empty($in['urgent']) ? 1 : 0,
            'localisation'   => trim((string)($in['localisation'] ?? '')),
            'email_donateur' => trim((string)($in['email_donateur'] ?? '')),
            'id_cat'         => (int)($in['id_cat'] ?? 0),
            'photo'          => $oldPhoto,
        ];
        $errors = [];

        if ($d['titre'] === '') {
            $errors[] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($d['titre']) > 150) {
            $errors[] = 'Le titre ne doit pas dépasser 150 caractères.';
        }

        if ($d['description'] === '') {
            $errors[] = 'La description est obligatoire.';
        }

        if (filter_var($d['quantite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $errors[] = 'La quantité doit être un entier supérieur ou égal à 1.';
        } else {
            $d['quantite'] = (int)$d['quantite'];
        }

        if (!array_key_exists($d['etat_produit'], Don::ETATS)) {
            $errors[] = "Veuillez choisir un état du produit valide.";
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

        if (!$d['id_cat'] || !Categorie::find($d['id_cat'])) {
            $errors[] = 'Veuillez choisir une catégorie valide.';
        }

        // Collecte des photos (photos[] multiple ou photo simple)
        $validFiles = $this->collectUploadFiles($files, $errors);
        if (($existingCount + count($validFiles)) > self::MAX_PHOTOS) {
            $errors[] = 'Vous ne pouvez pas associer plus de ' . self::MAX_PHOTOS . ' photos par don.';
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
            $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
            if ($f['error'] !== UPLOAD_ERR_OK) {
                $errors[] = "Erreur lors de l'envoi de la photo « " . $f['name'] . " ».";
            } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || @getimagesize($f['tmp_name']) === false) {
                $errors[] = 'Chaque photo doit être une image (jpg, png, gif, webp).';
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $errors[] = "La photo « " . $f['name'] . " » dépasse la limite de 2 Mo.";
            } else {
                $f['ext'] = $ext;
                $valid[] = $f;
            }
        }

        return $valid;
    }

    private function storeUploadedPhotos(array $validFiles, array &$errors): array
    {
        if (!is_dir(UPLOAD_DIR)) {
            @mkdir(UPLOAD_DIR, 0775, true);
        }

        $saved = [];
        foreach ($validFiles as $f) {
            $name = bin2hex(random_bytes(12)) . '.' . $f['ext'];
            if (move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name)) {
                $saved[] = $name;
            } else {
                $errors[] = "Impossible d'enregistrer la photo « " . $f['name'] . " ».";
                break;
            }
        }
        return $saved;
    }

    private function removePhoto(?string $file): void
    {
        if ($file && is_file(UPLOAD_DIR . $file)) {
            @unlink(UPLOAD_DIR . $file);
        }
    }
}
