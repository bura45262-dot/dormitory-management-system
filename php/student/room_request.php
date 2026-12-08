<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../php/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$student_id = $_SESSION['user_id'];

// GET: check for pending request or full request history
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'get_pending') {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT rr.*, r.room_number, d.name as dorm_name
                FROM room_requests rr
                JOIN rooms r ON rr.requested_room_id = r.id
                JOIN dorms d ON r.dorm_id = d.id
                WHERE rr.student_id = ? AND rr.status = 'pending'
                ORDER BY rr.created_at DESC
                LIMIT 1
            ");
            $stmt->execute([$student_id]);
            $pending = $stmt->fetch();
            echo json_encode(['success' => true, 'pending' => $pending ?: null]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'pending' => null]);
        }
    } elseif ($action === 'get_mine') {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT rr.*,
                       cr.room_number AS current_room_number,
                       rq.room_number AS room_number,
                       d.name AS dorm_name
                FROM room_requests rr
                LEFT JOIN rooms cr ON rr.current_room_id = cr.id
                JOIN rooms rq ON rr.requested_room_id = rq.id
                JOIN dorms d ON rq.dorm_id = d.id
                WHERE rr.student_id = ?
                ORDER BY rr.created_at DESC
            ");
            $stmt->execute([$student_id]);
            echo json_encode(['success' => true, 'requests' => $stmt->fetchAll()]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'requests' => []]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    }
    exit;
}

// POST: submit new request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$requested_room_id = intval($_POST['requested_room_id'] ?? 0);
$reason            = trim($_POST['reason'] ?? '');

if (!$requested_room_id || empty($reason)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit;
}

try {
    $db = getDB();

    // Get current room
    $stmt = $db->prepare("SELECT room_id FROM room_assignments WHERE student_id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$student_id]);
    $current = $stmt->fetch();
    $current_room_id = $current ? $current['room_id'] : null;

    // Check for existing pending request
    $stmt = $db->prepare("SELECT id FROM room_requests WHERE student_id = ? AND status = 'pending'");
    $stmt->execute([$student_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You already have a pending room request.']);
        exit;
    }

    $stmt = $db->prepare("
        INSERT INTO room_requests (student_id, current_room_id, requested_room_id, reason, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$student_id, $current_room_id, $requested_room_id, $reason]);

    echo json_encode(['success' => true, 'message' => 'Room change request submitted successfully!']);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
