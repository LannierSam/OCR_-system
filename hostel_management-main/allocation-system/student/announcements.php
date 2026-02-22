<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Ensure user is student
if ($_SESSION['role'] !== 'student') {
    header('Location: ../index.php');
    exit();
}

// Get all active announcements with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count
$stmt = $pdo->query("SELECT COUNT(*) FROM announcements");
$total_records = $stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Get announcements with admin info and category
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name as admin_name,
           DATEDIFF(CURRENT_DATE, a.created_at) as days_old 
    FROM announcements a
    JOIN users u ON a.created_by = u.id
    ORDER BY a.is_pinned DESC, a.created_at DESC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$announcements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include '../includes/header.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8">
            <div class="max-w-4xl mx-auto">
                <h2 class="text-2xl font-bold mb-6">Announcements</h2>

                <?php if (empty($announcements)): ?>
                    <div class="bg-white rounded-lg shadow p-6 text-center text-gray-500">
                        <i class="fas fa-bullhorn text-4xl mb-2"></i>
                        <p>No announcements available at this time.</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-6">
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="bg-white rounded-lg shadow-sm overflow-hidden transition hover:shadow-md">
                                <?php if ($announcement['is_pinned']): ?>
                                    <div class="bg-yellow-50 px-4 py-1 text-sm text-yellow-800">
                                        <i class="fas fa-thumbtack"></i> Pinned Announcement
                                    </div>
                                <?php endif; ?>
                                
                                <div class="p-6">
                                    <div class="flex justify-between items-start mb-4">
                                        <h3 class="text-xl font-semibold text-gray-900">
                                            <?php echo htmlspecialchars($announcement['title']); ?>
                                            <?php if ($announcement['days_old'] < 7): ?>
                                                <span class="ml-2 px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">New</span>
                                            <?php endif; ?>
                                        </h3>
                                        <span class="text-sm text-gray-500">
                                            <?php echo time_elapsed_string($announcement['created_at']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="prose max-w-none text-gray-700 mb-4">
                                        <?php 
                                        $content = htmlspecialchars($announcement['content']);
                                        $content = nl2br($content);
                                        // Convert URLs to clickable links
                                        $content = preg_replace('/(https?:\/\/[^\s]+)/', '<a href="$1" class="text-blue-600 hover:text-blue-800" target="_blank">$1</a>', $content);
                                        echo $content;
                                        ?>
                                    </div>
                                    
                                    <div class="flex items-center justify-between mt-4 pt-4 border-t border-gray-100">
                                        <div class="text-sm text-gray-500 flex items-center">
                                            <i class="fas fa-user-circle mr-2"></i>
                                            Posted by: <?php echo htmlspecialchars($announcement['admin_name']); ?>
                                        </div>
                                        
                                        <?php if (!empty($announcement['category'])): ?>
                                            <span class="px-3 py-1 text-sm font-medium bg-gray-100 text-gray-800 rounded-full">
                                                <?php echo htmlspecialchars($announcement['category']); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php if (isset($announcement['attachment']) && $announcement['attachment']): ?>
                                    <div class="px-6 py-3 bg-gray-50 border-t">
                                        <a href="../uploads/announcements/<?php echo htmlspecialchars($announcement['attachment']); ?>" 
                                           class="text-blue-600 hover:text-blue-800 flex items-center gap-2"
                                           target="_blank">
                                            <i class="fas fa-paperclip"></i>
                                            <span>Download Attachment</span>
                                            <span class="text-xs text-gray-500">
                                                (<?php echo strtoupper(pathinfo($announcement['attachment'], PATHINFO_EXTENSION)); ?>)
                                            </span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($total_pages > 1): ?>
                        <div class="mt-8 flex justify-center">
                            <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>" 
                                       class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?php echo $i; ?>" 
                                       class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $i === $page ? 'text-blue-600 bg-blue-50' : 'text-gray-700 hover:bg-gray-50'; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>" 
                                       class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php endif; ?>
                            </nav>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>