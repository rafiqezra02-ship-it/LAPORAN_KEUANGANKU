<?php
require_once __DIR__ . '/db.php';

/**
 * Cek apakah user sudah login
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['username']) && isset($_SESSION['role']);
}

/**
 * Require login, redirect ke login.php jika belum login
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Login user dengan username dan password
 * Return: array dengan keys 'success' dan 'message'
 */
function login($username, $password)
{
    global $mysqli;
    
    // Validate input
    if (empty($username) || empty($password)) {
        return [
            'success' => false,
            'message' => 'Username dan password harus diisi.'
        ];
    }

    // Use prepared statement untuk keamanan
    $stmt = $mysqli->prepare('SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1');
    if ($stmt === false) {
        return [
            'success' => false,
            'message' => 'Database error: ' . $mysqli->error
        ];
    }

    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Verify user exists dan password correct
    if (!$user || !password_verify($password, $user['password'])) {
        return [
            'success' => false,
            'message' => 'Username atau password salah.'
        ];
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    return [
        'success' => true,
        'message' => 'Login berhasil.'
    ];
}

/**
 * Logout user
 */
function logout()
{
    session_destroy();
    header('Location: login.php');
    exit;
}

/**
 * Cek apakah user adalah admin
 */
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Get user ID dari session
 */
function getUserId()
{
    return isset($_SESSION['user_id']) ? intval($_SESSION['user_id']) : null;
}

/**
 * Get username dari session
 */
function getUsername()
{
    return isset($_SESSION['username']) ? $_SESSION['username'] : null;
}

/**
 * Get role dari session
 */
function getRole()
{
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}
