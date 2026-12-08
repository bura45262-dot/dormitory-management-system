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

        // Get all dorms
        case 'get_dorms':
            $stmt = $db->query("SELECT * FROM dorms ORDER BY name");
            echo json_encode(['success' => true, 'dorms' => $stmt->fetchAll()]);
            break;

        // Add new dorm
        case 'add_dorm':
            $name        = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $total_rooms = intval($_POST['total_rooms'] ?? 0);
            $gender      = $_POST['gender'] ?? 'mixed';
            $location    = trim($_POST['location'] ?? '');

            if (!$name) {
                echo json_encode(['success' => false, 'message' => 'Dorm name is required.']);
                exit;
            }

            $stmt = $db->prepare("INSERT INTO dorms (name, description, total_rooms, gender, location) VALUES (?,?,?,?,?)");
            $stmt->execute([$name, $description, $total_rooms, $gender, $location]);
            echo json_encode(['success' => true, 'message' => 'Dorm added successfully.', 'id' => $db->lastInsertId()]);
            break;

        // Add new room
        case 'add_room':
            $dorm_id     = intval($_POST['dorm_id'] ?? 0);
            $room_number = trim($_POST['room_number'] ?? '');
            $capacity    = intval($_POST['capacity'] ?? 2);
            $floor       = intval($_POST['floor'] ?? 1);
            $type        = $_POST['type'] ?? 'double';
            $monthly_fee = floatval($_POST['monthly_fee'] ?? 0);

            if (!$dorm_id || !$room_number) {
                echo json_encode(['success' => false, 'message' => 'Dorm and room number are required.']);
                exit;
            }

            if ($capacity < 1) {
                echo json_encode(['success' => false, 'message' => 'Capacity must be at least 1.']);
                exit;
            }

            $chk = $db->prepare("SELECT id FROM rooms WHERE dorm_id = ? AND room_number = ?");
            $chk->execute([$dorm_id, $room_number]);
            if ($chk->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Room number already exists in this dormitory.']);
                exit;
            }

            $stmt = $db->prepare("INSERT INTO rooms (dorm_id, room_number, capacity, floor, type, monthly_fee) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$dorm_id, $room_number, $capacity, $floor, $type, $monthly_fee]);
            echo json_encode(['success' => true, 'message' => 'Room added successfully.']);
            break;

        // Update room status
        case 'update_room_status':
            $room_id = intval($_POST['room_id'] ?? 0);
            $status  = $_POST['status'] ?? '';
            $allowed = ['available', 'full', 'maintenance'];

            if (!$room_id || !in_array($status, $allowed)) {
                echo json_encode(['success' => false, 'message' => 'Invalid data.']);
                exit;
            }

            $stmt = $db->prepare("UPDATE rooms SET status=? WHERE id=?");
            $stmt->execute([$status, $room_id]);
            echo json_encode(['success' => true, 'message' => 'Room status updated.']);
            break;

        // Delete room
        case 'delete_room':
            $room_id = intval($_POST['room_id'] ?? 0);
            if (!$room_id) {
                echo json_encode(['success' => false, 'message' => 'Invalid room ID.']);
                exit;
            }
            $chk = $db->prepare("SELECT COUNT(*) as cnt FROM room_assignments WHERE room_id = ? AND status = 'active'");
            $chk->execute([$room_id]);
            if ((int)$chk->fetch()['cnt'] > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete room with active student assignments. Unassign students first.']);
                exit;
            }
            $stmt = $db->prepare("DELETE FROM rooms WHERE id=?");
            $stmt->execute([$room_id]);
            echo json_encode(['success' => true, 'message' => 'Room deleted successfully.']);
            break;

        // Get room assignments
        case 'get_assignments':
            $stmt = $db->prepare("
                SELECT ra.*, u.full_name, u.student_id as student_code,
                       r.room_number, d.name as dorm_name
                FROM room_assignments ra
                JOIN users u ON ra.student_id = u.id
                JOIN rooms r ON ra.room_id = r.id
                JOIN dorms d ON r.dorm_id = d.id
                WHERE ra.status = 'active'
                ORDER BY ra.assigned_date DESC
            ");
            $stmt->execute();
            echo json_encode(['success' => true, 'assignments' => $stmt->fetchAll()]);
            break;

        // Remove assignment
        case 'remove_assignment':
            $student_id = intval($_POST['student_id'] ?? 0);
            if (!$student_id) {
                echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
                exit;
            }

            // Get room_id first to update occupied count
            $stmt = $db->prepare("SELECT room_id FROM room_assignments WHERE student_id=? AND status='active'");
            $stmt->execute([$student_id]);
            $assignment = $stmt->fetch();

            if ($assignment) {
                $stmt = $db->prepare("UPDATE room_assignments SET status='inactive' WHERE student_id=? AND status='active'");
                $stmt->execute([$student_id]);

                $stmt = $db->prepare("UPDATE rooms SET occupied = GREATEST(occupied - 1, 0), status = 'available' WHERE id=?");
                $stmt->execute([$assignment['room_id']]);
            }

            echo json_encode(['success' => true, 'message' => 'Assignment removed successfully.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
