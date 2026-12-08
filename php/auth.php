<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../../html/login.html');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: ../../html/login.html');
        exit;
    }
}

function getCurrentUser() {
    return [
        'id'              => $_SESSION['user_id'] ?? null,
        'username'        => $_SESSION['username'] ?? null,
        'role'            => $_SESSION['role'] ?? null,
        'name'            => $_SESSION['full_name'] ?? null,
        'email'           => $_SESSION['email'] ?? null,
        'profile_picture' => $_SESSION['profile_picture'] ?? null,
    ];
}

// JSON session inspection endpoint for frontend portals
if (isset($_GET['action']) && $_GET['action'] === 'me') {
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'authenticated' => false, 'message' => 'Not authenticated.']);
        exit;
    }
    echo json_encode([
        'success'       => true,
        'authenticated' => true,
        'user'          => getCurrentUser(),
    ]);
    exit;
}
