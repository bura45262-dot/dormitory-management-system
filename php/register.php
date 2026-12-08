<?php
header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../php/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// Sanitize inputs
$full_name      = trim($_POST['full_name'] ?? '');
$username       = trim($_POST['username'] ?? '');
$email          = trim($_POST['email'] ?? '');
$phone          = trim($_POST['phone'] ?? '');
$password       = $_POST['password'] ?? '';
$confirm_pass   = $_POST['confirm_password'] ?? '';
$role           = $_POST['role'] ?? 'student';
$student_id     = trim($_POST['student_id'] ?? '');
$department     = trim($_POST['department'] ?? '');
$year_of_study  = intval($_POST['year_of_study'] ?? 0);

// Validate required fields
if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

// Validate password length
if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
    exit;
}

// Validate password match
if ($password !== $confirm_pass) {
    echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
    exit;
}

// Only students can self-register; staff are created by admin
$allowed_roles = ['student'];
if (!in_array($role, $allowed_roles)) {
    echo json_encode(['success' => false, 'message' => 'Staff accounts must be created by an administrator.']);
    exit;
}

try {
    $db = getDB();

    // Ensure status column exists
    $db->exec("
        ALTER TABLE users
        ADD COLUMN IF NOT EXISTS status ENUM('pending','active','rejected') NOT NULL DEFAULT 'active'
    ");

    // Check if username already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Username already taken. Please choose another.']);
        exit;
    }

    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already registered. Please login instead.']);
        exit;
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Insert user with pending status — admin must approve
    $stmt = $db->prepare("
        INSERT INTO users (username, email, password, role, full_name, phone, student_id, department, year_of_study, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $username,
        $email,
        $hashed_password,
        $role,
        $full_name,
        $phone,
        $student_id,
        $department,
        $year_of_study > 0 ? $year_of_study : null
    ]);

    echo json_encode(['success' => true, 'message' => 'Registration submitted! Your account is pending admin approval. You will be notified once approved.']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
