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

    $dorm_id = $_GET['dorm_id'] ?? null;

    if ($dorm_id) {
        $stmt = $db->prepare("
            SELECT r.*, d.name as dorm_name, d.gender
            FROM rooms r
            JOIN dorms d ON r.dorm_id = d.id
            WHERE r.dorm_id = ? AND r.status = 'available'
            ORDER BY r.room_number
        ");
        $stmt->execute([$dorm_id]);
    } else {
        $stmt = $db->prepare("
            SELECT r.*, d.name as dorm_name, d.gender
            FROM rooms r
            JOIN dorms d ON r.dorm_id = d.id
            ORDER BY d.name, r.room_number
        ");
        $stmt->execute();
    }

    $rooms = $stmt->fetchAll();
    echo json_encode(['success' => true, 'rooms' => $rooms]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
