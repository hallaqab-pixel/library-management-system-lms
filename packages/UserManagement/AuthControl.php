<?php
require_once __DIR__ . '/User.php';

/**
 * Control Class: AuthControl (Package: UserManagement)
 * Coordinates credential verification, password hashing, and PHP session lifecycle.
 */
class AuthControl
{
    private User $userEntity;
    private string $lastError = '';

    public function __construct(?User $userEntity = null)
    {
        $this->userEntity = $userEntity ?? new User();
    }

    /**
     * Authenticates a user using email and plaintext password.
     */
    public function authenticate(string $email, string $password): bool
    {
        $email = trim($email);
        if ($email === '' || $password === '') {
            $this->lastError = 'Please enter both email and password.';
            return false;
        }

        $userRecord = $this->userEntity->findUserByEmail($email);
        if (!$userRecord) {
            $this->lastError = 'Invalid email or password.';
            return false;
        }

        if ($userRecord['status'] !== 'Active') {
            $this->lastError = 'Your account is currently suspended. Please contact the Library Administrator.';
            return false;
        }

        if (!$this->verifyPasswordHash($password, $userRecord['password_hash'])) {
            $this->lastError = 'Invalid email or password.';
            return false;
        }

        $this->startSession(
            (int) $userRecord['user_id'],
            $userRecord['role'],
            $userRecord['full_name'],
            $userRecord['email']
        );

        return true;
    }

    /**
     * Verifies a plaintext password against a stored bcrypt/Argon2 hash.
     */
    public function verifyPasswordHash(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Starts a secure PHP session and stores essential identity claims.
     */
    public function startSession(int $userID, string $role, string $fullName = '', string $email = ''): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_regenerate_id(true);
        $_SESSION['user_id']   = $userID;
        $_SESSION['role']      = $role;
        $_SESSION['full_name'] = $fullName;
        $_SESSION['email']     = $email;
    }

    /**
     * Destroys the active session and logs the user out.
     */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        session_destroy();
    }

    /**
     * Ensures the visitor is authenticated; otherwise redirects to login.php.
     */
    public static function requireLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
    }

    /**
     * Enforces role-based authorization on protected pages.
     */
    public static function requireRole(array $allowedRoles): void
    {
        self::requireLogin();
        if (!in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
            http_response_code(403);
            die('Access Denied: You do not have permission to view this page.');
        }
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
