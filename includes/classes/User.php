<?php
/**
 * User Model
 * Handles user authentication and management
 */

class User {
    private $db;
    private $id;
    private $email;
    private $name;
    private $role;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Register a new user
     */
    public function register($email, $password, $name, $role = 'user') {
        // Validate input
        if (!validateEmail($email)) {
            throw new Exception("Invalid email address");
        }

        if (strlen($password) < 8) {
            throw new Exception("Password must be at least 8 characters");
        }

        // Check if user exists
        $existing = $this->db->fetchOne(
            "SELECT id FROM users WHERE email = ?",
            [$email]
        );

        if ($existing) {
            throw new Exception("Email already registered");
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // Insert user
        $userId = $this->db->insert(
            "INSERT INTO users (email, password_hash, name, role) VALUES (?, ?, ?, ?)",
            [$email, $passwordHash, $name, $role]
        );

        // Log activity
        logActivity($userId, 'user_registered', 'users', $userId);

        return $userId;
    }

    /**
     * Login user
     */
    public function login($email, $password) {
        $user = $this->db->fetchOne(
            "SELECT id, email, password_hash, name, role FROM users WHERE email = ?",
            [$email]
        );

        if (!$user) {
            throw new Exception("Invalid email or password");
        }

        if (!password_verify($password, $user['password_hash'])) {
            throw new Exception("Invalid email or password");
        }

        // Set session
        $this->id = $user['id'];
        $this->email = $user['email'];
        $this->name = $user['name'];
        $this->role = $user['role'];

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];

        // Log activity
        logActivity($user['id'], 'user_login', 'users', $user['id']);

        return [
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'role' => $user['role']
        ];
    }

    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            logActivity($_SESSION['user_id'], 'user_logout');
        }

        session_destroy();
        return true;
    }

    /**
     * Get user by ID
     */
    public function getById($id) {
        $user = $this->db->fetchOne(
            "SELECT id, email, name, role, created_at FROM users WHERE id = ?",
            [$id]
        );

        if (!$user) {
            throw new Exception("User not found");
        }

        return $user;
    }

    /**
     * Get user by email
     */
    public function getByEmail($email) {
        return $this->db->fetchOne(
            "SELECT id, email, name, role, created_at FROM users WHERE email = ?",
            [$email]
        );
    }

    /**
     * Update user
     */
    public function update($id, $data) {
        $allowedFields = ['name', 'email'];
        $updates = [];
        $params = [];

        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $updates[] = "$field = ?";
                $params[] = $value;
            }
        }

        if (empty($updates)) {
            throw new Exception("No valid fields to update");
        }

        $params[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE id = ?";

        $this->db->execute($sql, $params);

        logActivity($id, 'user_updated', 'users', $id);

        return true;
    }

    /**
     * Change password
     */
    public function changePassword($userId, $oldPassword, $newPassword) {
        $user = $this->db->fetchOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [$userId]
        );

        if (!$user) {
            throw new Exception("User not found");
        }

        if (!password_verify($oldPassword, $user['password_hash'])) {
            throw new Exception("Current password is incorrect");
        }

        if (strlen($newPassword) < 8) {
            throw new Exception("New password must be at least 8 characters");
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);

        $this->db->execute(
            "UPDATE users SET password_hash = ? WHERE id = ?",
            [$newHash, $userId]
        );

        logActivity($userId, 'password_changed', 'users', $userId);

        return true;
    }

    /**
     * Check if user is authenticated
     */
    public static function isAuthenticated() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    /**
     * Get current user ID
     */
    public static function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Check if user has role
     */
    public static function hasRole($role) {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
    }

    /**
     * Require authentication
     */
    public static function requireAuth() {
        if (!self::isAuthenticated()) {
            http_response_code(401);
            jsonResponse(['success' => false, 'error' => 'Authentication required'], 401);
        }
    }

    /**
     * Require admin role
     */
    public static function requireAdmin() {
        self::requireAuth();
        if (!self::hasRole('admin')) {
            http_response_code(403);
            jsonResponse(['success' => false, 'error' => 'Admin access required'], 403);
        }
    }
}
