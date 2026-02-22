<?php
session_start();
require_once '../config/db_connect.php';

if (empty($_GET['token'])) {
    header("Location: login.php");
    exit();
}

$token = $_GET['token'];
$stmt = $pdo->prepare("SELECT id FROM users WHERE verification_token = ? AND is_verified = 0");
$stmt->execute([$token]);

if ($user = $stmt->fetch()) {
    // Update user verification status
    $updateStmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
    if ($updateStmt->execute([$user['id']])) {
        $_SESSION['success'] = "Email verified successfully! You can now login.";
    } else {
        $_SESSION['error'] = "Verification failed. Please try again.";
    }
} else {
    $_SESSION['error'] = "Invalid verification token or account already verified.";
}

header("Location: login.php");
exit();