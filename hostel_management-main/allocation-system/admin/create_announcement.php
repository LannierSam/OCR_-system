<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Ensure user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
    $content = filter_input(INPUT_POST, 'content', FILTER_SANITIZE_STRING);
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $is_pinned = isset($_POST['is_pinned']) ? 1 : 0;
    
    // Handle file upload
    $attachment = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
        $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $filename = $_FILES['attachment']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . "." . $ext;
            $upload_path = getUploadPath('announcements');
            
            if (move_uploaded_file($_FILES['attachment']['tmp_name'], $upload_path . $new_filename)) {
                $attachment = $new_filename;
            }
        }
    }
    
    // Insert announcement
    $stmt = $pdo->prepare("
        INSERT INTO announcements (title, content, category, is_pinned, attachment, created_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$title, $content, $category, $is_pinned, $attachment, $_SESSION['user_id']])) {
        $announcement_id = $pdo->lastInsertId();
        
        // Get the full announcement details for email
        $stmt = $pdo->prepare("
            SELECT a.*, u.full_name as admin_name 
            FROM announcements a 
            JOIN users u ON a.created_by = u.id 
            WHERE a.id = ?
        ");
        $stmt->execute([$announcement_id]);
        $announcement = $stmt->fetch();
        
        // Send emails to all students
        sendAnnouncementEmails($pdo, $announcement);
        
        $_SESSION['success'] = "Announcement created and emails sent successfully!";
        header("Location: announcements.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Announcement - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include '../components/header.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-3xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Create New Announcement</h2>
                    <a href="announcements.php" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600">
                        <i class="fas fa-arrow-left mr-2"></i> Back
                    </a>
                </div>

                <form method="POST" enctype="multipart/form-data" class="bg-white rounded-lg shadow-sm p-6">
                    <div class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Title</label>
                            <input type="text" name="title" required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Category</label>
                            <select name="category" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="general">General</option>
                                <option value="important">Important</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="event">Event</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Content</label>
                            <textarea name="content" rows="6" required
                                      class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Attachment</label>
                            <input type="file" name="attachment"
                                   class="mt-1 block w-full text-sm text-gray-500
                                          file:mr-4 file:py-2 file:px-4
                                          file:rounded-md file:border-0
                                          file:text-sm file:font-semibold
                                          file:bg-blue-50 file:text-blue-700
                                          hover:file:bg-blue-100">
                            <p class="mt-1 text-sm text-gray-500">
                                Allowed formats: PDF, DOC, DOCX, JPG, JPEG, PNG
                            </p>
                        </div>

                        <div class="flex items-center">
                            <input type="checkbox" name="is_pinned" id="is_pinned"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="is_pinned" class="ml-2 block text-sm text-gray-700">
                                Pin this announcement to the top
                            </label>
                        </div>

                        <div class="flex justify-end">
                            <button type="submit" 
                                    class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-paper-plane mr-2"></i>
                                Publish Announcement
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>