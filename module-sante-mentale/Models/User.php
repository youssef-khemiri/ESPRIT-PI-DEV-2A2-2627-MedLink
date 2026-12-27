<?php
declare(strict_types=1);

/**
 * Modèle User — Gestion des utilisateurs MEDLINK (PDO + password_hash/password_verify).
 */
final class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, first_name, last_name, email, age, phone, type, photo, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->db->query('SELECT id, first_name, last_name, email, age, phone, type, photo, created_at FROM users ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function verifyCredentials(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }
        $stored = (string)($user['password'] ?? '');
        if ($stored !== '' && password_verify($password, $stored)) {
            return $user;
        }
        return null;
    }

    public function create(array $data, bool $allowAdminRole = false): int
    {
        $role = ($allowAdminRole && ($data['type'] ?? '') === 'admin') ? 'admin' : 'normal';
        $stmt = $this->db->prepare(
            'INSERT INTO users (first_name, last_name, email, age, phone, password, type) VALUES (:first_name, :last_name, :email, :age, :phone, :password, :type)'
        );
        $stmt->execute([
            'first_name' => mb_substr(trim((string)($data['first_name'] ?? '')), 0, 100),
            'last_name'  => mb_substr(trim((string)($data['last_name'] ?? '')), 0, 100),
            'email'      => mb_strtolower(trim((string)($data['email'] ?? ''))),
            'age'        => max(1, min(120, (int)($data['age'] ?? 18))),
            'phone'      => ($data['phone'] ?? '') !== '' ? mb_substr(trim((string)$data['phone']), 0, 20) : null,
            'password'   => password_hash((string)($data['password'] ?? ''), PASSWORD_DEFAULT),
            'type'       => $role,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET first_name = :first_name, last_name = :last_name, age = :age, phone = :phone WHERE id = :id'
        );
        $stmt->execute([
            'id'         => $id,
            'first_name' => mb_substr(trim((string)($data['first_name'] ?? '')), 0, 100),
            'last_name'  => mb_substr(trim((string)($data['last_name'] ?? '')), 0, 100),
            'age'        => max(1, min(120, (int)($data['age'] ?? 18))),
            'phone'      => ($data['phone'] ?? '') !== '' ? mb_substr(trim((string)$data['phone']), 0, 20) : null,
        ]);
    }

    public function updateAdmin(int $id, array $data): void
    {
        $role = ($data['type'] ?? '') === 'admin' ? 'admin' : 'normal';
        $stmt = $this->db->prepare(
            'UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, age = :age, phone = :phone, type = :type WHERE id = :id'
        );
        $stmt->execute([
            'id'         => $id,
            'first_name' => mb_substr(trim((string)($data['first_name'] ?? '')), 0, 100),
            'last_name'  => mb_substr(trim((string)($data['last_name'] ?? '')), 0, 100),
            'email'      => mb_strtolower(trim((string)($data['email'] ?? ''))),
            'age'        => max(1, min(120, (int)($data['age'] ?? 18))),
            'phone'      => ($data['phone'] ?? '') !== '' ? mb_substr(trim((string)$data['phone']), 0, 20) : null,
            'type'       => $role,
        ]);
        if (!empty($data['password'])) {
            $pStmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
            $pStmt->execute([
                'id'       => $id,
                'password' => password_hash((string)$data['password'], PASSWORD_DEFAULT),
            ]);
        }
    }

    public function updatePhoto(int $id, string $filename): void
    {
        $stmt = $this->db->prepare('UPDATE users SET photo = :photo WHERE id = :id');
        $stmt->execute(['id' => $id, 'photo' => $filename]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
