<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';

if ($_SESSION['role'] !== 'admin' || !isset($_GET['student_id'])) {
    exit(json_encode(['error' => 'Unauthorized']));
}

$student_id = (int)$_GET['student_id'];

// Get chat messages
$stmt = $pdo->prepare("
    SELECT cm.*, u.full_name as sender_name
    FROM chat_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE (sender_id = ? AND receiver_id = ?) 
       OR (sender_id = ? AND receiver_id = ?)
    ORDER BY created_at ASC
");
$stmt->execute([$student_id, $_SESSION['user_id'], $_SESSION['user_id'], $student_id]);
$messages = $stmt->fetchAll();

// Build HTML for messages
$html = '';
foreach ($messages as $msg) {
    $isAdmin = $msg['sender_id'] == $_SESSION['user_id'];
    $html .= '<div class="mb-4 ' . ($isAdmin ? 'text-right' : '') . '">';
    $html .= '<div class="inline-block max-w-xs md:max-w-md rounded-lg px-4 py-2 message-bubble ' . 
            ($isAdmin ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700') . '">';
    $html .= '<div class="text-sm">' . nl2br(htmlspecialchars($msg['message'])) . '</div>';
    $html .= '</div>';
    $html .= '<div class="text-xs text-gray-500 mt-1">';
    $html .= date('M j, g:i a', strtotime($msg['created_at']));
    $html .= '</div></div>';
}

echo json_encode(['messages' => $html]);