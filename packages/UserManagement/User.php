<?php
require_once __DIR__ . '/../../config/Database.php';

/**
 * Entity Class: User (Package: UserManagement)
 * Maps directly to the `users` table in MySQL.
 */
class User
{
    private ?int $userID = null;
    private string $fullName = '';
    private string $email = '';
    private string $passwordHash = '';
    private string $role = 'Student';
    private string $status = 'Active';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Retrieves a user record by institutional email using a prepared statement.
     *
     * @param string $email
     * @return array|null
     */
    public function findUserByEmail(string $email): ?array
    {
        $sql = 'SELECT user_id, full_name, email, password_hash, role, status
                FROM users
                WHERE email = :email
                LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim(strtolower($email))]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Checks whether a given email address already exists in the users table.
     */
    public function checkEmailExists(string $email, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $sql = 'SELECT COUNT(*) FROM users WHERE email = :email AND user_id != :id';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':email' => trim(strtolower($email)),
                ':id'    => $excludeUserId,
            ]);
        } else {
            $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => trim(strtolower($email))]);
        }

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Inserts a new user account or updates an existing profile.
     */
    public function saveUser(array $userData): bool
    {
        if (!empty($userData['user_id'])) {
            $sql = 'UPDATE users
                    SET full_name = :full_name, email = :email, role = :role, status = :status
                    WHERE user_id = :user_id';
            $stmt = $this->db->prepare($sql);
            return $stmt->execute([
                ':full_name' => trim($userData['full_name']),
                ':email'     => trim(strtolower($userData['email'])),
                ':role'      => $userData['role'],
                ':status'    => $userData['status'] ?? 'Active',
                ':user_id'   => (int) $userData['user_id'],
            ]);
        }

        $sql = 'INSERT INTO users (full_name, email, password_hash, role, status)
                VALUES (:full_name, :email, :password_hash, :role, :status)';
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':full_name'     => trim($userData['full_name']),
            ':email'         => trim(strtolower($userData['email'])),
            ':password_hash' => $userData['password_hash'],
            ':role'          => $userData['role'],
            ':status'        => $userData['status'] ?? 'Active',
        ]);
    }

    /**
     * Updates a user's account status (Active or Suspended).
     */
    public function updateStatus(int $userID, string $status): bool
    {
        $sql = 'UPDATE users SET status = :status WHERE user_id = :user_id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':status'  => $status,
            ':user_id' => $userID,
        ]);
    }

    /**
     * Returns all registered users ordered by role and name.
     */
    public function getAllUsers(): array
    {
        $sql = 'SELECT user_id, full_name, email, role, status, created_at
                FROM users
                ORDER BY user_id ASC';
        return $this->db->query($sql)->fetchAll();
    }
}
