<?php
error_reporting(0);
ini_set('display_errors', 0);
header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    $db = getDB();

    switch ($action) {

        // Step 1: Verify user exists
        case 'verify':
            $username = trim($_POST['username'] ?? '');
            if (empty($username)) {
                echo json_encode(['success' => false, 'message' => 'Please enter your username or email.']);
                exit;
            }

            $stmt = $db->prepare("SELECT id, full_name, role FROM users WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();

            if (!$user) {
                echo json_encode(['success' => false, 'message' => 'No account found with that username or email.']);
                exit;
            }

            echo json_encode([
                'success'   => true,
                'user_id'   => $user['id'],
                'full_name' => $user['full_name'],
                'role'      => $user['role']
            ]);
            break;

        // Step 2: Reset password
        case 'reset':
            $user_id      = intval($_POST['user_id'] ?? 0);
            $new_password = $_POST['new_password'] ?? '';

            if (!$user_id || empty($new_password)) {
                echo json_encode(['success' => false, 'message' => 'Invalid request.']);
                exit;
            }

            if (strlen($new_password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters.']);
                exit;
            }

            // Verify user exists
            $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'User not found.']);
                exit;
            }

            // Hash and update password
            $hashed = password_hash($new_password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $user_id]);

            echo json_encode(['success' => true, 'message' => 'Password reset successfully!']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
