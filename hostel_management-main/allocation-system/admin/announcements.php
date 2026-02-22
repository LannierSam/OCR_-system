<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: /allocation-system/auth/login.php");
    exit();
}

// Handle announcement deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $announcement_id = $_GET['delete'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->execute([$announcement_id]);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'delete_announcement', "Deleted announcement ID: $announcement_id");
        
        $_SESSION['success'] = "Announcement deleted successfully!";
        header("Location: announcements.php");
        exit();
    } catch (PDOException $e) {
        $error = "Error deleting announcement: " . $e->getMessage();
    }
}

// Handle announcement creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_announcement'])) {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $announcement_id = isset($_POST['announcement_id']) ? $_POST['announcement_id'] : null;
    
    if (empty($title) || empty($content)) {
        $error = "Title and content are required!";
    } else {
        try {
            if ($announcement_id) {
                // Update existing announcement
                $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ? WHERE id = ?");
                $stmt->execute([$title, $content, $announcement_id]);
                
                // Log activity
                logActivity($_SESSION['user_id'], 'update_announcement', "Updated announcement ID: $announcement_id");
                
                $_SESSION['success'] = "Announcement updated successfully!";
            } else {
                // Create new announcement
                $stmt = $pdo->prepare("INSERT INTO announcements (title, content, created_by, created_at) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$title, $content, $_SESSION['user_id']]);
                
                // Create notification for all students
                $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'student' AND is_active = 1");
                $stmt->execute();
                $students = $stmt->fetchAll();
                
                foreach ($students as $student) {
                    createNotification($pdo, $student['id'], 'announcement', "New announcement: $title");
                }
                
                // Log activity
                logActivity($_SESSION['user_id'], 'create_announcement', "Created new announcement: $title");
                
                $_SESSION['success'] = "Announcement created successfully!";
            }
            
            header("Location: announcements.php");
            exit();
        } catch (PDOException $e) {
            $error = "Error saving announcement: " . $e->getMessage();
        }
    }
}

// Get announcement for editing
$edit_announcement = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $announcement_id = $_GET['edit'];
    
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([$announcement_id]);
    $edit_announcement = $stmt->fetch();
    
    if (!$edit_announcement) {
        $_SESSION['error'] = "Announcement not found!";
        header("Location: announcements.php");
        exit();
    }
}

// Get all announcements
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as created_by_name 
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    ORDER BY a.created_at DESC
");
$stmt->execute();
$announcements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements - Hostel</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-6 text-white">
                <h1 class="text-2xl font-bold text-center">Manage Announcements</h1>
                <p class="text-center text-blue-100 mt-2">Create and manage announcements for students</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                    <p><?php echo $_SESSION['success']; ?></p>
                </div>
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p><?php echo $_SESSION['error']; ?></p>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Announcement Form -->
                <div class="md:col-span-1">
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold mb-4"><?php echo $edit_announcement ? 'Edit Announcement' : 'Create Announcement'; ?></h2>
                        
                        <form method="POST" action="">
                            <?php if ($edit_announcement): ?>
                                <input type="hidden" name="announcement_id" value="<?php echo $edit_announcement['id']; ?>">
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <label for="title" class="block text-gray-700 font-medium mb-2">Title</label>
                                <input type="text" id="title" name="title" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" value="<?php echo $edit_announcement ? htmlspecialchars($edit_announcement['title']) : ''; ?>" required>
                            </div>
                            
                            <div class="mb-4">
                                <label for="content" class="block text-gray-700 font-medium mb-2">Content</label>
                                <textarea id="content" name="content" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" rows="6" required><?php echo $edit_announcement ? htmlspecialchars($edit_announcement['content']) : ''; ?></textarea>
                            </div>
                            
                            <div class="flex justify-between">
                                <button type="submit" name="submit_announcement" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <?php echo $edit_announcement ? 'Update Announcement' : 'Create Announcement'; ?>
                                </button>
                                
                                <?php if ($edit_announcement): ?>
                                    <a href="announcements.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-500">
                                        Cancel
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Announcements List -->
                <div class="md:col-span-2">
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="p-4 bg-gray-50 border-b border-gray-200">
                            <h3 class="font-semibold text-gray-700">All Announcements</h3>
                        </div>
                        
                        <?php if (count($announcements) > 0): ?>
                            <div class="divide-y divide-gray-200">
                                <?php foreach ($announcements as $announcement): ?>
                                    <div class="p-4 hover:bg-gray-50 transition duration-150">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                                <div class="text-sm text-gray-500 mt-1">
                                                    <span>By: <?php echo htmlspecialchars($announcement['created_by_name']); ?></span>
                                                    <span class="mx-2">•</span>
                                                    <span><?php echo date('F j, Y, g:i a', strtotime($announcement['created_at'])); ?></span>
                                                </div>
                                            </div>
                                            <div class="flex space-x-2">
                                                <a href="?edit=<?php echo $announcement['id']; ?>" class="text-blue-500 hover:text-blue-700">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?delete=<?php echo $announcement['id']; ?>" class="text-red-500 hover:text-red-700" onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </div>
                                        <div class="mt-3 text-gray-700">
                                            <?php echo $announcement['content']; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="p-4 text-center text-gray-500">
                                <p>No announcements found</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        $(document).ready(function() {
            // Initialize Summernote editor
            $('#content').summernote({
                placeholder: 'Write your announcement here...',
                tabsize: 2,
                height: 200,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['insert', ['link']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });
        });
    </script>
</body>
</html>