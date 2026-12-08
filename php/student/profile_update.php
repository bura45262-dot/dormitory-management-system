<?php
header('Content-Type: application/json');
session_start();

require_once '../../config/database.php';
require_once '../../php/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$full_name  = trim($_POST['full_name'] ?? '');
$email      = trim($_POST['email'] ?? '');
$phone      = trim($_POST['phone'] ?? '');
$department = trim($_POST['department'] ?? '');
$year       = intval($_POST['year_of_study'] ?? 0);

if (!$full_name || !$email) {
    echo json_encode(['success' => false, 'message' => 'Name and email are required.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

try {
    $db = getDB();

    // Check email not taken by another user
    $stmt = $db->prepare("SELECT id FROM users WHERE email=? AND id != ?");
    $stmt->execute([$email, $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already in use by another account.']);
        exit;
    }

    // Handle profile picture upload
    $profile_picture = null;
    if (!empty($_FILES['profile_picture']['name'])) {
        $file     = $_FILES['profile_picture'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'message' => 'Invalid image format.']);
            exit;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Image too large. Max 5MB.']);
            exit;
        }

        $filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
        $dest     = __DIR__ . '/../../uploads/profile_pictures/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $profile_picture = $filename;
        }
    }

    if ($profile_picture) {
        $stmt = $db->prepare("UPDATE users SET full_name=?, email=?, phone=?, department=?, year_of_study=?, profile_picture=? WHERE id=?");
        $stmt->execute([$full_name, $email, $phone, $department, $year ?: null, $profile_picture, $_SESSION['user_id']]);
    } else {
        $stmt = $db->prepare("UPDATE users SET full_name=?, email=?, phone=?, department=?, year_of_study=? WHERE id=?");
        $stmt->execute([$full_name, $email, $phone, $department, $year ?: null, $_SESSION['user_id']]);
    }

    // Update session name & picture
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email']     = $email;
    if ($profile_picture) {
        $_SESSION['profile_picture'] = $profile_picture;
    }

    echo json_encode([
        'success'         => true,
        'message'         => 'Profile updated successfully.',
        'profile_picture' => $profile_picture
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
