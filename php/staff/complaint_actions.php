<?php
header('Content-Type: application/json');
session_start();

require_once '../../config/database.php';
require_once '../../php/db.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'staff', 'student'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    $db = getDB();

    switch ($action) {

        // Get all complaints
        case 'get_all':
            $status = $_GET['status'] ?? '';
            $mine   = $_GET['mine'] ?? '';

            // Student can only see their own complaints
            if ($_SESSION['role'] === 'student' || $mine === '1') {
                $stmt = $db->prepare("
                    SELECT c.*, u.full_name as student_name, r.room_number
                    FROM complaints c
                    JOIN users u ON c.student_id = u.id
                    LEFT JOIN rooms r ON c.room_id = r.id
                    WHERE c.student_id = ?
                    ORDER BY c.created_at DESC
                ");
                $stmt->execute([$_SESSION['user_id']]);
            } elseif ($status) {
                $stmt = $db->prepare("
                    SELECT c.*, u.full_name as student_name, u.student_id as student_code,
                           r.room_number
                    FROM complaints c
                    JOIN users u ON c.student_id = u.id
                    LEFT JOIN rooms r ON c.room_id = r.id
                    WHERE c.status = ?
                    ORDER BY c.created_at DESC
                ");
                $stmt->execute([$status]);
            } else {
                $stmt = $db->prepare("
                    SELECT c.*, u.full_name as student_name, u.student_id as student_code,
                           r.room_number
                    FROM complaints c
                    JOIN users u ON c.student_id = u.id
                    LEFT JOIN rooms r ON c.room_id = r.id
                    ORDER BY c.created_at DESC
                ");
                $stmt->execute();
            }
            echo json_encode(['success' => true, 'complaints' => $stmt->fetchAll()]);
            break;

        // Update complaint status (admin or staff only)
        case 'update_status':
            if (!in_array($_SESSION['role'], ['admin', 'staff'])) {
                echo json_encode(['success' => false, 'message' => 'Only staff or admin can update complaint status.']);
                exit;
            }
            $complaint_id = intval($_POST['complaint_id'] ?? 0);
            $status       = $_POST['status'] ?? '';
            $allowed      = ['open', 'in_progress', 'resolved', 'closed'];

            if (!$complaint_id || !in_array($status, $allowed)) {
                echo json_encode(['success' => false, 'message' => 'Invalid data.']);
                exit;
            }

            $resolved_at = in_array($status, ['resolved', 'closed']) ? date('Y-m-d H:i:s') : null;
            $resolved_by = in_array($status, ['resolved', 'closed']) ? $_SESSION['user_id'] : null;

            $stmt = $db->prepare("
                UPDATE complaints SET status=?, resolved_by=?, resolved_at=? WHERE id=?
            ");
            $stmt->execute([$status, $resolved_by, $resolved_at, $complaint_id]);
            echo json_encode(['success' => true, 'message' => 'Complaint status updated.']);
            break;

        // Submit complaint (student)
        case 'submit':
            if ($_SESSION['role'] !== 'student') {
                echo json_encode(['success' => false, 'message' => 'Only students can submit complaints.']);
                exit;
            }

            $title       = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $category    = $_POST['category'] ?? 'other';
            $priority    = $_POST['priority'] ?? 'medium';

            if (!$title || !$description) {
                echo json_encode(['success' => false, 'message' => 'Title and description are required.']);
                exit;
            }

            // Get student's room
            $stmt = $db->prepare("SELECT room_id FROM room_assignments WHERE student_id=? AND status='active' LIMIT 1");
            $stmt->execute([$_SESSION['user_id']]);
            $assignment = $stmt->fetch();
            $room_id = $assignment ? $assignment['room_id'] : null;

            $stmt = $db->prepare("
                INSERT INTO complaints (student_id, room_id, title, description, category, priority)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $room_id, $title, $description, $category, $priority]);
            echo json_encode(['success' => true, 'message' => 'Complaint submitted successfully.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
