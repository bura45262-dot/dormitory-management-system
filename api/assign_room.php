<?php
header('Content-Type: application/json');
session_start();

require_once '../config/database.php';
require_once '../php/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$student_id    = intval($_POST['student_id'] ?? 0);
$room_id       = intval($_POST['room_id'] ?? 0);
$assigned_date = $_POST['assigned_date'] ?? date('Y-m-d');

if (!$student_id || !$room_id) {
    echo json_encode(['success' => false, 'message' => 'Student and room are required.']);
    exit;
}

try {
    $db = getDB();
    $db->beginTransaction();

    // Check room capacity
    $stmt = $db->prepare("SELECT * FROM rooms WHERE id = ? FOR UPDATE");
    $stmt->execute([$room_id]);
    $room = $stmt->fetch();

    if (!$room) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Room not found.']);
        exit;
    }

    if ($room['status'] === 'maintenance') {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Room is currently under maintenance.']);
        exit;
    }

    // Check if student already has active assignment
    $stmt = $db->prepare("SELECT id, room_id FROM room_assignments WHERE student_id = ? AND status = 'active'");
    $stmt->execute([$student_id]);
    $existing = $stmt->fetch();

    if ($existing && intval($existing['room_id']) === $room_id) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Student is already assigned to this room.']);
        exit;
    }

    if ($room['occupied'] >= $room['capacity']) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Room is already full.']);
        exit;
    }

    if ($existing) {
        // Deactivate old assignment and free one bed in the old room
        $stmt = $db->prepare("UPDATE room_assignments SET status = 'inactive', end_date = CURDATE() WHERE id = ?");
        $stmt->execute([$existing['id']]);

        $stmt = $db->prepare("
            UPDATE rooms
            SET occupied = GREATEST(occupied - 1, 0),
                status = CASE WHEN status = 'maintenance' THEN 'maintenance' ELSE 'available' END
            WHERE id = ?
        ");
        $stmt->execute([$existing['room_id']]);
    }

    // Create new assignment
    $stmt = $db->prepare("
        INSERT INTO room_assignments (student_id, room_id, assigned_date, status, assigned_by)
        VALUES (?, ?, ?, 'active', ?)
    ");
    $stmt->execute([$student_id, $room_id, $assigned_date, $_SESSION['user_id']]);

    // Update new room occupied count
    $stmt = $db->prepare("
        UPDATE rooms
        SET occupied = occupied + 1,
            status = CASE WHEN occupied + 1 >= capacity THEN 'full' ELSE 'available' END
        WHERE id = ?
    ");
    $stmt->execute([$room_id]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Room assigned successfully.']);

} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
