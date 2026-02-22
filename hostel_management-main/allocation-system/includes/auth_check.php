<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: /allocation-system/auth/login.php");
    exit();
}

// Check if user exists and is active
$stmt = $pdo->prepare("SELECT role, is_verified FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user || !$user['is_verified']) {
    session_destroy();
    header("Location: /allocation-system/auth/login.php");
    exit();
}

// Redirect if accessing wrong area
$current_path = $_SERVER['PHP_SELF'];
if (strpos($current_path, '/admin/') !== false && $user['role'] !== 'admin') {
    header("Location: /allocation-system/student/dashboard.php");
    exit();
} elseif (strpos($current_path, '/student/') !== false && $user['role'] !== 'student') {
    header("Location: /allocation-system/admin/dashboard.php");
    exit();
}