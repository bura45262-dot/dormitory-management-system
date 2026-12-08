<?php
header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../php/db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

try {
    $db = getDB();

    // If student requesting their own info
    if (isset($_GET['self']) && $_SESSION['role'] === 'student') {
        $stmt = $db->prepare("
            SELECT u.id, u.username, u.email, u.role, u.full_name, u.phone,
                   u.student_id, u.department, u.year_of_study, u.profile_picture, u.created_at,
                   r.id as room_id, r.room_number, r.capacity, r.occupied, r.floor, r.type as room_type, r.monthly_fee,
                   d.name as dorm_name, d.location as dorm_location, d.gender as dorm_gender
            FROM users u
            LEFT JOIN room_assignments ra ON u.id = ra.student_id AND ra.status = 'active'
            LEFT JOIN rooms r ON ra.room_id = r.id
            LEFT JOIN dorms d ON r.dorm_id = d.id
            WHERE u.id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $student = $stmt->fetch();
        echo json_encode(['success' => true, 'student' => $student]);
        exit;
    }

    // Only admin or staff may list all students
    if (!in_array($_SESSION['role'], ['admin', 'staff'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    // Admin/staff: fetch all ACTIVE students only
    $stmt = $db->prepare("
        SELECT u.id, u.full_name, u.username, u.email, u.phone, u.student_id,
               u.department, u.year_of_study, u.created_at,
               r.id as room_id, r.room_number, d.name as dorm_name
        FROM users u
        LEFT JOIN room_assignments ra ON u.id = ra.student_id AND ra.status = 'active'
        LEFT JOIN rooms r ON ra.room_id = r.id
        LEFT JOIN dorms d ON r.dorm_id = d.id
        WHERE u.role = 'student' AND (u.status = 'active' OR u.status IS NULL)
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $students = $stmt->fetchAll();

    echo json_encode(['success' => true, 'students' => $students]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
