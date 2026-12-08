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

// ── Email helper ──────────────────────────────────────────────────────────────
function sendConfirmationEmail(string $to, string $name, string $type): bool {
    $from    = 'noreply@bdu.edu.et';
    $subject = $type === 'approve'
        ? 'BDU Dormitory – Registration Approved ✅'
        : 'BDU Dormitory – Registration Not Approved ❌';

    if ($type === 'approve') {
        $body = "Dear {$name},\n\n"
              . "Congratulations! Your registration for the BDU Dormitory Management System has been approved.\n\n"
              . "You can now log in at: http://localhost/dormitory-management-system/html/login.html\n\n"
              . "After logging in, please wait for a room to be assigned to you by the admin.\n\n"
              . "Best regards,\n"
              . "BDU Dormitory Administration\n"
              . "Bahir Dar University";
    } else {
        $body = "Dear {$name},\n\n"
              . "We regret to inform you that your registration for the BDU Dormitory Management System "
              . "has not been approved at this time.\n\n"
              . "If you believe this is an error or need further information, please contact the admin office.\n\n"
              . "Best regards,\n"
              . "BDU Dormitory Administration\n"
              . "Bahir Dar University";
    }

    $headers  = "From: BDU Dormitory <{$from}>\r\n";
    $headers .= "Reply-To: {$from}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    return mail($to, $subject, $body, $headers);
}
// ─────────────────────────────────────────────────────────────────────────────

try {
    $db = getDB();

    // Ensure status column exists (safe to run multiple times)
    $db->exec("
        ALTER TABLE users
        ADD COLUMN IF NOT EXISTS status ENUM('pending','active','rejected') NOT NULL DEFAULT 'active'
    ");

    switch ($action) {

        // Get all students
        case 'get_all':
            $stmt = $db->prepare("
                SELECT u.id, u.full_name, u.username, u.email, u.phone,
                       u.student_id, u.department, u.year_of_study, u.created_at,
                       r.room_number, d.name as dorm_name
                FROM users u
                LEFT JOIN room_assignments ra ON u.id = ra.student_id AND ra.status = 'active'
                LEFT JOIN rooms r ON ra.room_id = r.id
                LEFT JOIN dorms d ON r.dorm_id = d.id
                WHERE u.role = 'student'
                ORDER BY u.created_at DESC
            ");
            $stmt->execute();
            echo json_encode(['success' => true, 'students' => $stmt->fetchAll()]);
            break;

        // Get single student
        case 'get_one':
            $id = intval($_GET['id'] ?? 0);
            $stmt = $db->prepare("
                SELECT u.*, r.room_number, r.id as room_id, d.name as dorm_name
                FROM users u
                LEFT JOIN room_assignments ra ON u.id = ra.student_id AND ra.status = 'active'
                LEFT JOIN rooms r ON ra.room_id = r.id
                LEFT JOIN dorms d ON r.dorm_id = d.id
                WHERE u.id = ? AND u.role = 'student'
            ");
            $stmt->execute([$id]);
            $student = $stmt->fetch();
            if ($student) {
                echo json_encode(['success' => true, 'student' => $student]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Student not found.']);
            }
            break;

        // Get pending students awaiting approval
        case 'get_pending':
            $stmt = $db->prepare("
                SELECT id, full_name, username, email, phone, student_id, department, year_of_study, created_at
                FROM users
                WHERE role = 'student' AND status = 'pending'
                ORDER BY created_at DESC
            ");
            $stmt->execute();
            echo json_encode(['success' => true, 'students' => $stmt->fetchAll()]);
            break;

        // Approve student
        case 'approve':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }

            // Fetch student details
            $stmt = $db->prepare("SELECT full_name, email FROM users WHERE id = ? AND role = 'student'");
            $stmt->execute([$id]);
            $student = $stmt->fetch();

            if (!$student) { echo json_encode(['success' => false, 'message' => 'Student not found.']); exit; }

            // Update status first — this must always succeed
            $stmt = $db->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role = 'student'");
            $stmt->execute([$id]);

            // Try to send email — silently ignore if mail server not configured
            $emailNote = '';
            try {
                $sent = @sendConfirmationEmail($student['email'], $student['full_name'], 'approve');
                $emailNote = $sent ? ' Confirmation email sent.' : '';
            } catch (Exception $e) {
                $emailNote = '';
            }

            echo json_encode(['success' => true, 'message' => 'Student approved successfully.' . $emailNote]);
            break;

        // Reject student
        case 'reject':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) { echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit; }

            // Fetch student details
            $stmt = $db->prepare("SELECT full_name, email FROM users WHERE id = ? AND role = 'student'");
            $stmt->execute([$id]);
            $student = $stmt->fetch();

            if (!$student) { echo json_encode(['success' => false, 'message' => 'Student not found.']); exit; }

            // Update status first — this must always succeed
            $stmt = $db->prepare("UPDATE users SET status = 'rejected' WHERE id = ? AND role = 'student'");
            $stmt->execute([$id]);

            // Try to send email — silently ignore if mail server not configured
            $emailNote = '';
            try {
                $sent = @sendConfirmationEmail($student['email'], $student['full_name'], 'reject');
                $emailNote = $sent ? ' Notification email sent.' : '';
            } catch (Exception $e) {
                $emailNote = '';
            }

            echo json_encode(['success' => true, 'message' => 'Student registration rejected.' . $emailNote]);
            break;

        // Delete student
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Invalid student ID.']);
                exit;
            }
            // Free active room assignment bed before deleting student
            $stmt = $db->prepare("SELECT room_id FROM room_assignments WHERE student_id = ? AND status = 'active'");
            $stmt->execute([$id]);
            $activeRooms = $stmt->fetchAll();
            foreach ($activeRooms as $ar) {
                $upd = $db->prepare("UPDATE rooms SET occupied = GREATEST(occupied - 1, 0), status = CASE WHEN status = 'maintenance' THEN 'maintenance' ELSE 'available' END WHERE id = ?");
                $upd->execute([$ar['room_id']]);
            }
            $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Student deleted successfully.']);
            break;

        // Update student
        case 'update':
            $id         = intval($_POST['id'] ?? 0);
            $full_name  = trim($_POST['full_name'] ?? '');
            $email      = trim($_POST['email'] ?? '');
            $phone      = trim($_POST['phone'] ?? '');
            $student_id = trim($_POST['student_id'] ?? '');
            $department = trim($_POST['department'] ?? '');
            $year       = intval($_POST['year_of_study'] ?? 0);

            if (!$id || !$full_name || !$email) {
                echo json_encode(['success' => false, 'message' => 'Required fields missing.']);
                exit;
            }

            $stmt = $db->prepare("
                UPDATE users SET full_name=?, email=?, phone=?, student_id=?, department=?, year_of_study=?
                WHERE id=? AND role='student'
            ");
            $stmt->execute([$full_name, $email, $phone, $student_id, $department, $year ?: null, $id]);
            echo json_encode(['success' => true, 'message' => 'Student updated successfully.']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
