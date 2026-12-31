<?php

/**
 * Ernest Gateway Education Services - Admin Authentication Model
 * 
 * Handles administrative authentication, password security, session control,
 * and CSRF token protection.
 */

class Auth
{
    private string $usersFile;

    public function __construct(?string $usersFile = null)
    {
        if ($usersFile === null) {
            $this->usersFile = dirname(__DIR__, 2) . '/data/admin_users.json';
        } else {
            $this->usersFile = $usersFile;
        }

        $this->ensureSession();
        $this->ensureUsersFile();
    }

    /**
     * Initializes PHP session securely if not already active.
     */
    public static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (!headers_sent()) {
                @ini_set('session.use_strict_mode', '1');
                @ini_set('session.cookie_httponly', '1');
                @ini_set('session.cookie_samesite', 'Lax');
            }
            @session_start();
        }
    }

    /**
     * Ensures admin users file exists with a default superadmin if missing.
     */
    private function ensureUsersFile(): void
    {
        if (!file_exists($this->usersFile)) {
            $defaultAdmin = [
                [
                    'id'            => 1,
                    'username'      => 'admin',
                    'name'          => 'Gateway Administrator',
                    'email'         => 'info@gatewayeducationservices.sc.ug',
                    'password_hash' => password_hash('GatewayAdmin2026!', PASSWORD_BCRYPT),
                    'role'          => 'Super Administrator',
                    'created_at'    => date('c'),
                    'last_login'    => null
                ]
            ];
            $dir = dirname($this->usersFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents($this->usersFile, json_encode($defaultAdmin, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }

    /**
     * Authenticates an admin user with credentials.
     */
    public function login(string $username, string $password): bool
    {
        $users = $this->getUsers();
        $username = trim($username);

        foreach ($users as &$user) {
            if (
                strcasecmp($user['username'] ?? '', $username) === 0 ||
                strcasecmp($user['email'] ?? '', $username) === 0
            ) {
                if (password_verify($password, $user['password_hash'] ?? '')) {
                    // Prevent session fixation
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        @session_regenerate_id(true);
                    }

                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_user_id']   = $user['id'];
                    $_SESSION['admin_username']  = $user['username'];
                    $_SESSION['admin_name']      = $user['name'] ?? $user['username'];
                    $_SESSION['admin_email']     = $user['email'] ?? '';
                    $_SESSION['admin_role']      = $user['role'] ?? 'Administrator';
                    $_SESSION['admin_login_at']  = time();

                    // Update last login
                    $user['last_login'] = date('c');
                    $this->saveUsers($users);

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Terminates the current admin session.
     */
    public function logout(): void
    {
        $this->ensureSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    /**
     * Checks if an admin is currently logged in.
     */
    public function check(): bool
    {
        $this->ensureSession();
        return !empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }

    /**
     * Enforces authentication; redirects to login page if unauthenticated.
     */
    public function requireAuth(): void
    {
        if (!$this->check()) {
            $loginUrl = 'login.php';
            header("Location: $loginUrl");
            exit();
        }
    }

    /**
     * Returns current user array or null.
     */
    public function user(): ?array
    {
        if (!$this->check()) {
            return null;
        }

        $userId = $_SESSION['admin_user_id'] ?? null;
        if ($userId === null) {
            return null;
        }

        $users = $this->getUsers();
        foreach ($users as $user) {
            if ($user['id'] === $userId) {
                return $user;
            }
        }

        return [
            'id'       => $userId,
            'username' => $_SESSION['admin_username'] ?? 'admin',
            'name'     => $_SESSION['admin_name'] ?? 'Admin',
            'email'    => $_SESSION['admin_email'] ?? '',
            'role'     => $_SESSION['admin_role'] ?? 'Administrator'
        ];
    }

    /**
     * Changes password for a user after verifying current password.
     */
    public function changePassword(int $userId, string $oldPassword, string $newPassword): array
    {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'error' => 'New password must be at least 8 characters long.'];
        }

        $users = $this->getUsers();
        $targetIndex = null;

        foreach ($users as $idx => $user) {
            if ((int)$user['id'] === $userId) {
                $targetIndex = $idx;
                break;
            }
        }

        if ($targetIndex === null) {
            return ['success' => false, 'error' => 'User not found.'];
        }

        if (!password_verify($oldPassword, $users[$targetIndex]['password_hash'])) {
            return ['success' => false, 'error' => 'The current password you entered is incorrect.'];
        }

        $users[$targetIndex]['password_hash'] = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->saveUsers($users);

        return ['success' => true, 'message' => 'Password changed successfully!'];
    }

    /**
     * Updates an admin user's name, email, or username.
     */
    public function updateProfile(int $userId, string $name, string $email, string $username): array
    {
        $name = trim($name);
        $email = trim($email);
        $username = trim($username);

        if (empty($name) || empty($email) || empty($username)) {
            return ['success' => false, 'error' => 'All profile fields are required.'];
        }

        $users = $this->getUsers();
        $targetIndex = null;

        foreach ($users as $idx => $user) {
            if ((int)$user['id'] === $userId) {
                $targetIndex = $idx;
            } elseif (strcasecmp($user['username'], $username) === 0 && (int)$user['id'] !== $userId) {
                return ['success' => false, 'error' => 'Username is already taken by another account.'];
            }
        }

        if ($targetIndex === null) {
            return ['success' => false, 'error' => 'User not found.'];
        }

        $users[$targetIndex]['name'] = $name;
        $users[$targetIndex]['email'] = $email;
        $users[$targetIndex]['username'] = $username;

        $_SESSION['admin_name'] = $name;
        $_SESSION['admin_email'] = $email;
        $_SESSION['admin_username'] = $username;

        $this->saveUsers($users);
        return ['success' => true, 'message' => 'Profile updated successfully!'];
    }

    /**
     * Returns CSRF token for forms.
     */
    public function getCsrfToken(): string
    {
        $this->ensureSession();
        if (empty($_SESSION['admin_csrf_token'])) {
            $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['admin_csrf_token'];
    }

    /**
     * Validates a submitted CSRF token.
     */
    public function validateCsrfToken(?string $token): bool
    {
        $this->ensureSession();
        if (empty($token) || empty($_SESSION['admin_csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['admin_csrf_token'], $token);
    }

    /**
     * Retrieves all users from data file.
     */
    public function getUsers(): array
    {
        if (file_exists($this->usersFile)) {
            $raw = @file_get_contents($this->usersFile);
            if (!empty($raw)) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }
        return [];
    }

    /**
     * Saves user array to storage.
     */
    private function saveUsers(array $users): bool
    {
        return @file_put_contents(
            $this->usersFile,
            json_encode(array_values($users), JSON_PRETTY_PRINT),
            LOCK_EX
        ) !== false;
    }
}
