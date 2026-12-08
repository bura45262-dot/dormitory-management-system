<?php
// Suppress PHP warnings/notices from breaking JSON output
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json');
session_start();

require_once '../../config/database.php';
require_once '../../php/db.php';

$action = $_GET['action'] ?? 'summary';

// If not logged in as admin, return zeros
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please login first.']);
    exit;
}

try {
    $db = getDB();

    switch ($action) {

        case 'summary':
            $stats = [];

            $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role='student'");
            $stats['total_students'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role='staff'");
            $stats['total_staff'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM dorms");
            $stats['total_dorms'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM rooms");
            $stats['total_rooms'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM rooms WHERE status='available'");
            $stats['available_rooms'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM rooms WHERE status='full'");
            $stats['full_rooms'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM room_assignments WHERE status='active'");
            $stats['assigned_students'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM complaints WHERE status='open'");
            $stats['open_complaints'] = (int)$stmt->fetch()['total'];

            $stmt = $db->query("SELECT COUNT(*) as total FROM room_requests WHERE status='pending'");
            $stats['pending_requests'] = (int)$stmt->fetch()['total'];

            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'occupancy':
            $stmt = $db->query("
                SELECT d.name as dorm_name, d.gender,
                       COUNT(r.id) as total_rooms,
                       COALESCE(SUM(r.capacity), 0) as total_capacity,
                       COALESCE(SUM(r.occupied), 0) as total_occupied,
                       COALESCE(SUM(r.capacity - r.occupied), 0) as available_beds
                FROM dorms d
                LEFT JOIN rooms r ON d.id = r.dorm_id
                GROUP BY d.id, d.name, d.gender
                ORDER BY d.name
            ");
            echo json_encode(['success' => true, 'report' => $stmt->fetchAll()]);
            break;

        case 'unassigned':
            $stmt = $db->query("
                SELECT u.id, u.full_name, u.student_id, u.department, u.year_of_study, u.email
                FROM users u
                LEFT JOIN room_assignments ra ON u.id = ra.student_id AND ra.status = 'active'
                WHERE u.role = 'student' AND ra.id IS NULL
                ORDER BY u.full_name
            ");
            echo json_encode(['success' => true, 'students' => $stmt->fetchAll()]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
