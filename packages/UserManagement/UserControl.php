<?php
require_once __DIR__ . '/User.php';

/**
 * Control Class: UserControl (Package: UserManagement)
 * Handles administrative account creation, updates, and suspension rules.
 */
class UserControl
{
    private User $userEntity;
    private string $lastError = '';

    public function __construct(?User $userEntity = null)
    {
        $this->userEntity = $userEntity ?? new User();
    }

    /**
     * Validates input and registers a new library user account.
     */
    public function createUserAccount(array $userData): bool
    {
        $name     = trim($userData['full_name'] ?? '');
        $email    = trim(strtolower($userData['email'] ?? ''));
        $password = (string) ($userData['password'] ?? '');
        $role     = $userData['role'] ?? 'Student';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->lastError = 'Please provide a valid full name and institutional email address.';
            return false;
        }

        if (strlen($password) < 6) {
            $this->lastError = 'Initial password must be at least 6 characters long.';
            return false;
        }

        if (!in_array($role, ['Admin', 'Librarian', 'Student'], true)) {
            $this->lastError = 'Invalid user role selected.';
            return false;
        }

        if ($this->userEntity->checkEmailExists($email)) {
            $this->lastError = 'Email is already registered in the system.';
            return false;
        }

        return $this->userEntity->saveUser([
            'full_name'     => $name,
            'email'         => $email,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'role'          => $role,
            'status'        => 'Active',
        ]);
    }

    /**
     * Updates an existing user's profile and role.
     */
    public function updateUserAccount(int $userID, array $userData): bool
    {
        $email = trim(strtolower($userData['email'] ?? ''));
        if ($this->userEntity->checkEmailExists($email, $userID)) {
            $this->lastError = 'Another account already uses this email address.';
            return false;
        }

        $userData['user_id'] = $userID;
        return $this->userEntity->saveUser($userData);
    }

    /**
     * Toggles a user's status between Active and Suspended.
     */
    public function suspendUser(int $userID, string $newStatus = 'Suspended'): bool
    {
        if (!in_array($newStatus, ['Active', 'Suspended'], true)) {
            $this->lastError = 'Invalid status value.';
            return false;
        }
        return $this->userEntity->updateStatus($userID, $newStatus);
    }

    public function listAllUsers(): array
    {
        return $this->userEntity->getAllUsers();
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
