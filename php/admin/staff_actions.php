<?php
header('Content-Type: application/json');
session_start();

require_once '../../config/database.php';
require_once '../../php/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    $db = getDB();

    switch ($action) {

        // List all staff
        case 'get_all':
            $stmt = $db->prepare("
                SELECT id, full_name, username, email, phone, created_at
                FROM users
                WHERE role = 'staff'
                ORDER BY created_at DESC
            ");
            $stmt->execute();
            echo json_encode(['success' => true, 'staff' => $stmt->fetchAll()]);
            break;

        // Create new staff account
        case 'create':
            $full_name = trim($_POST['full_name'] ?? '');
            $username  = trim($_POST['username']  ?? '');
            $email     = trim($_POST['email']     ?? '');
            $phone     = trim($_POST['phone']     ?? '');
            $password  = $_POST['password']       ?? '';

            if (!$full_name || !$username || !$email || !$password) {
                echo json_encode(['success' => false, 'message' => 'Full name, username, email and password are required.']);
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
                exit;
            }

            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
                exit;
            }

            // Check username uniqueness
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Username already taken.']);
                exit;
            }

            // Check email uniqueness
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Email already registered.']);
                exit;
            }

            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("
                INSERT INTO users (username, email, password, role, full_name, phone)
                VALUES (?, ?, ?, 'staff', ?, ?)
            ");
            $stmt->execute([$username, $email, $hashed, $full_name, $phone ?: null]);
            echo json_encode(['success' => true, 'message' => 'Staff account created successfully.']);
            break;

        // Delete staff
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Invalid staff ID.']);
                exit;
            }
            $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'staff'");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Staff account deleted.']);
            break;

        // Reset password
        case 'reset_password':
            $id       = intval($_POST['id'] ?? 0);
            $password = $_POST['password'] ?? '';

            if (!$id || strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Invalid ID or password too short (min 6 chars).']);
                exit;
            }

            $hashed = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'staff'");
            $stmt->execute([$hashed, $id]);
            echo json_encode(['success' => true, 'message' => 'Password reset successfully.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
