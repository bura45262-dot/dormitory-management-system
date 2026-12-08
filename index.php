<?php
session_start();

if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'];
    if ($role === 'admin') {
        header('Location: html/admin/admin_dashboard.html');
    } elseif ($role === 'staff') {
        header('Location: html/staff/staff_dashboard.html');
    } else {
        header('Location: html/student/student_dashboard.html');
    }
    exit;
}

// Not logged in — show home page
header('Location: html/home.html');
exit;
