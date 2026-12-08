<?php
session_start();

define('BASE_URL', 'http://localhost/dormitory-management-system/');
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('PROFILE_UPLOAD_PATH', __DIR__ . '/../uploads/profile_pictures/');
define('COMPLAINT_UPLOAD_PATH', __DIR__ . '/../uploads/complaints/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

