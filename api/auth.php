<?php
/**
 * Authentication API
 * Endpoints: /api/auth.php?action={register|login|logout|me}
 */

require_once __DIR__ . '/../config/app.php';

// Start session
session_start();

// Get action
$action = $_GET['action'] ?? '';

// Handle request
try {
    switch ($action) {
        case 'register':
            handleRegister();
            break;

        case 'login':
            handleLogin();
            break;

        case 'logout':
            handleLogout();
            break;

        case 'me':
            handleMe();
            break;

        default:
            errorResponse('Invalid action', 400);
    }
} catch (Exception $e) {
    errorResponse($e->getMessage());
}

/**
 * Register new user
 * POST: email, password, name
 */
function handleRegister() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $email = sanitizeInput($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $name = sanitizeInput($data['name'] ?? '');

    if (empty($email) || empty($password) || empty($name)) {
        errorResponse('All fields are required');
    }

    $user = new User();
    $userId = $user->register($email, $password, $name);

    // Auto login
    $userData = $user->login($email, $password);

    successResponse($userData, 'Registration successful');
}

/**
 * Login user
 * POST: email, password
 */
function handleLogin() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $email = sanitizeInput($data['email'] ?? '');
    $password = $data['password'] ?? '';

    if (empty($email) || empty($password)) {
        errorResponse('Email and password are required');
    }

    $user = new User();
    $userData = $user->login($email, $password);

    successResponse($userData, 'Login successful');
}

/**
 * Logout user
 * POST
 */
function handleLogout() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $user = new User();
    $user->logout();

    successResponse([], 'Logout successful');
}

/**
 * Get current user
 * GET
 */
function handleMe() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    User::requireAuth();

    $userId = User::getCurrentUserId();
    $user = new User();
    $userData = $user->getById($userId);

    // Remove sensitive data
    unset($userData['password_hash']);

    successResponse($userData);
}
