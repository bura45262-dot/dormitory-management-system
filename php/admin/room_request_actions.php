<?php
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../php/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    $db = getDB();

    switch ($action) {

        // Get all room change requests
        case 'get_all':
            $stmt = $db->prepare("
                SELECT
                    rr.id,
                    rr.reason,
                    rr.status,
                    rr.created_at,
                    rr.reviewed_at,
                    u.full_name   AS student_name,
                    u.student_id  AS student_code,
                    cr.room_number AS current_room,
                    rq.room_number AS requested_room,
                    d.name         AS dorm_name
                FROM room_requests rr
                JOIN users u  ON rr.student_id       = u.id
                LEFT JOIN rooms cr ON rr.current_room_id   = cr.id
                JOIN rooms rq ON rr.requested_room_id = rq.id
                JOIN dorms d  ON rq.dorm_id           = d.id
                ORDER BY
                    FIELD(rr.status, 'pending', 'approved', 'rejected'),
                    rr.created_at DESC
            ");
            $stmt->execute();
            echo json_encode(['success' => true, 'requests' => $stmt->fetchAll()]);
            break;

        // Approve or reject a request
        case 'review':
            $request_id = intval($_POST['request_id'] ?? 0);
            $status     = $_POST['status'] ?? '';

            if (!$request_id || !in_array($status, ['approved', 'rejected'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid data.']);
                exit;
            }

            // Fetch the request
            $stmt = $db->prepare("SELECT * FROM room_requests WHERE id = ? AND status = 'pending'");
            $stmt->execute([$request_id]);
            $request = $stmt->fetch();

            if (!$request) {
                echo json_encode(['success' => false, 'message' => 'Request not found or already reviewed.']);
                exit;
            }

            // Update request status
            $stmt = $db->prepare("
                UPDATE room_requests
                SET status = ?, reviewed_by = ?, reviewed_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$status, $_SESSION['user_id'], $request_id]);

            // If approved: move the student to the new room
            if ($status === 'approved') {
                $student_id       = $request['student_id'];
                $new_room_id      = $request['requested_room_id'];
                $old_room_id      = $request['current_room_id'];

                // Deactivate old assignment
                if ($old_room_id) {
                    $stmt = $db->prepare("
                        UPDATE room_assignments SET status = 'inactive'
                        WHERE student_id = ? AND status = 'active'
                    ");
                    $stmt->execute([$student_id]);

                    // Decrease old room occupancy
                    $stmt = $db->prepare("
                        UPDATE rooms
                        SET occupied = GREATEST(occupied - 1, 0),
                            status   = 'available'
                        WHERE id = ?
                    ");
                    $stmt->execute([$old_room_id]);
                }

                // Create new assignment
                $stmt = $db->prepare("
                    INSERT INTO room_assignments (student_id, room_id, assigned_date, status, assigned_by)
                    VALUES (?, ?, CURDATE(), 'active', ?)
                ");
                $stmt->execute([$student_id, $new_room_id, $_SESSION['user_id']]);

                // Increase new room occupancy and update status if full
                $stmt = $db->prepare("
                    UPDATE rooms
                    SET occupied = occupied + 1,
                        status   = IF(occupied + 1 >= capacity, 'full', 'available')
                    WHERE id = ?
                ");
                $stmt->execute([$new_room_id]);

                echo json_encode(['success' => true, 'message' => 'Request approved. Student has been moved to the new room.']);
            } else {
                echo json_encode(['success' => true, 'message' => 'Request rejected.']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
