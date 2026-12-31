<?php
declare(strict_types=1);

final class BackUserController
{
    private User $users;

    public function __construct(User $users)
    {
        $this->users = $users;
    }

    public function index(): void
    {
        Security::requireAdmin();
        $usersList = $this->users->all();
        require __DIR__ . '/../../Views/BackOffice/user/index.php';
    }

    public function create(): void
    {
        Security::requireAdmin();
        $error = '';
        $editUser = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $email = trim((string)($_POST['email'] ?? ''));
            $pass = (string)($_POST['password'] ?? '');
            if (trim((string)($_POST['first_name'] ?? '')) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                $error = 'Veuillez remplir tous les champs (mot de passe 6 caractères minimum).';
            } elseif ($this->users->findByEmail($email)) {
                $error = 'Cet e-mail est déjà utilisé.';
            } else {
                $this->users->create($_POST, true);
                $_SESSION['apple_admin_flash_success'] = 'Utilisateur créé avec succès.';
                header('Location: index.php?space=back&page=admin.users');
                exit;
            }
        }
        require __DIR__ . '/../../Views/BackOffice/user/form.php';
    }

    public function edit(int $id): void
    {
        Security::requireAdmin();
        $editUser = $this->users->find($id);
        if (!$editUser) {
            http_response_code(404);
            exit('Utilisateur introuvable.');
        }
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $email = trim((string)($_POST['email'] ?? ''));
            if (trim((string)($_POST['first_name'] ?? '')) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Prénom, nom et e-mail valide requis.';
            } else {
                $this->users->updateAdmin($id, $_POST);
                $_SESSION['apple_admin_flash_success'] = 'Utilisateur mis à jour.';
                header('Location: index.php?space=back&page=admin.users');
                exit;
            }
        }
        require __DIR__ . '/../../Views/BackOffice/user/form.php';
    }

    public function delete(): void
    {
        Security::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0 && $id !== Security::currentPatientId()) {
                $this->users->delete($id);
                $_SESSION['apple_admin_flash_success'] = 'Utilisateur supprimé.';
            }
        }
        header('Location: index.php?space=back&page=admin.users');
        exit;
    }
}
