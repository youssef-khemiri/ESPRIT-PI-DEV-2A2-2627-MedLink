<?php
declare(strict_types=1);

final class FrontUserController
{
    private User $users;

    public function __construct(User $users)
    {
        $this->users = $users;
    }

    public function login(): void
    {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $user = $this->users->verifyCredentials($email, $password);
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                $_SESSION['user_type'] = $user['type'] ?? 'normal';
                header('Location: index.php?space=' . (($user['type'] ?? '') === 'admin' ? 'back' : 'front'));
                exit;
            }
            $error = 'Adresse e-mail ou mot de passe incorrect.';
        }
        $activeTab = 'login';
        require __DIR__ . '/../../Views/FrontOffice/user/login.php';
    }

    public function register(): void
    {
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $first = trim((string)($_POST['first_name'] ?? ''));
            $last = trim((string)($_POST['last_name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $pass = (string)($_POST['password'] ?? '');
            $age = (int)($_POST['age'] ?? 18);
            $phone = trim((string)($_POST['phone'] ?? ''));

            if ($first === '' || $last === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
                $error = 'Veuillez remplir tous les champs (mot de passe de 6 caractères minimum).';
            } elseif ($this->users->findByEmail($email)) {
                $error = 'Un compte existe déjà avec cette adresse e-mail.';
            } else {
                $id = $this->users->create([
                    'first_name' => $first,
                    'last_name'  => $last,
                    'email'      => $email,
                    'age'        => $age,
                    'phone'      => $phone,
                    'password'   => $pass,
                ], false);
                session_regenerate_id(true);
                $_SESSION['user_id'] = $id;
                $_SESSION['user_name'] = $first . ' ' . $last;
                $_SESSION['user_type'] = 'normal';
                $_SESSION['apple_patient_flash_success'] = 'Compte créé avec succès. Bienvenue sur MEDLINK !';
                header('Location: index.php?space=front&page=front.home');
                exit;
            }
        }
        $activeTab = 'register';
        require __DIR__ . '/../../Views/FrontOffice/user/login.php';
    }

    public function profile(): void
    {
        $userId = Security::currentPatientId();
        if ($userId === null) {
            header('Location: index.php?space=front&page=front.login');
            exit;
        }
        $user = $this->users->find($userId);
        if (!$user) {
            header('Location: index.php?space=front&page=front.login');
            exit;
        }
        $error = '';
        $success = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Security::verifyCsrf();
            $first = trim((string)($_POST['first_name'] ?? ''));
            $last = trim((string)($_POST['last_name'] ?? ''));
            $age = (int)($_POST['age'] ?? 18);
            $phone = trim((string)($_POST['phone'] ?? ''));

            if ($first === '' || $last === '') {
                $error = 'Le prénom et le nom sont obligatoires.';
            } else {
                $this->users->updateProfile($userId, [
                    'first_name' => $first,
                    'last_name'  => $last,
                    'age'        => $age,
                    'phone'      => $phone,
                ]);
                $_SESSION['user_name'] = $first . ' ' . $last;

                if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
                    $size = (int)($_FILES['photo']['size'] ?? 0);
                    $mime = mime_content_type($_FILES['photo']['tmp_name']) ?: '';
                    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                    if ($size > 0 && $size <= 2097152 && isset($extMap[$mime])) {
                        $uploadDir = __DIR__ . '/../../Views/assets/uploads';
                        if (!is_dir($uploadDir)) {
                            @mkdir($uploadDir, 0750, true);
                        }
                        $filename = 'u' . $userId . '_' . bin2hex(random_bytes(6)) . '.' . $extMap[$mime];
                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . '/' . $filename)) {
                            $this->users->updatePhoto($userId, $filename);
                        }
                    }
                }
                $user = $this->users->find($userId);
                $success = 'Votre profil a été mis à jour.';
            }
        }

        require __DIR__ . '/../../Views/FrontOffice/user/profile.php';
    }
}
