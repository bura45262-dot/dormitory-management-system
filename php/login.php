<?php
header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Server-side field checks
if (empty($username)) {
    echo json_encode(['success' => false, 'field' => 'username', 'message' => 'Username or email is required.']);
    exit;
}

if (empty($password)) {
    echo json_encode(['success' => false, 'field' => 'password', 'message' => 'Password is required.']);
    exit;
}

try {
    $db = getDB();

    // Ensure status column exists
    $db->exec("
        ALTER TABLE users
        ADD COLUMN IF NOT EXISTS status ENUM('pending','active','rejected') NOT NULL DEFAULT 'active'
    ");

    // Find user by username or email
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch();

    // Username/email not found
    if (!$user) {
        echo json_encode(['success' => false, 'field' => 'username', 'message' => 'Username or email not found.']);
        exit;
    }

    // Password wrong
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'field' => 'password', 'message' => 'Incorrect password.']);
        exit;
    }

    // Block pending accounts
    if (($user['status'] ?? 'active') === 'pending') {
        echo json_encode(['success' => false, 'field' => '', 'message' => 'Your account is pending admin approval. Please wait for confirmation.']);
        exit;
    }

    // Block rejected accounts
    if (($user['status'] ?? 'active') === 'rejected') {
        echo json_encode(['success' => false, 'field' => '', 'message' => 'Your registration was not approved. Please contact the admin office.']);
        exit;
    }

    // Set session
    $_SESSION['user_id']         = $user['id'];
    $_SESSION['username']        = $user['username'];
    $_SESSION['role']            = $user['role'];
    $_SESSION['full_name']       = $user['full_name'];
    $_SESSION['email']           = $user['email'];
    $_SESSION['profile_picture'] = $user['profile_picture'] ?? null;

    // Redirect based on role
    $redirects = [
        'admin'   => '../html/admin/admin_dashboard.html',
        'staff'   => '../html/staff/staff_dashboard.html',
        'student' => '../html/student/student_dashboard.html',
    ];

    $redirect = $redirects[$user['role']] ?? '../html/login.html';

    echo json_encode([
        'success'  => true,
        'redirect' => $redirect,
        'role'     => $user['role'],
        'name'     => $user['full_name'],
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'field' => '', 'message' => 'Database error: ' . $e->getMessage()]);
}
