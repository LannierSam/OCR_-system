<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/functions.php';

// Mark all notifications as read when viewing
$stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);

// Fetch notifications
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC 
    LIMIT 50
");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle notification deletion
if (isset($_POST['delete_notification'])) {
    $notification_id = filter_input(INPUT_POST, 'notification_id', FILTER_SANITIZE_NUMBER_INT);
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $_SESSION['user_id']]);
    header("Location: notifications.php");
    exit();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include '../includes/header.php'; ?>
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>

        <div class="flex-1 p-8">
            <div class="max-w-3xl mx-auto">
                <h2 class="text-2xl font-bold mb-6">My Notifications</h2>

                <div class="space-y-4">
                    <?php if (empty($notifications)): ?>
                        <div class="bg-white p-6 rounded-lg shadow text-center text-gray-500">
                            <i class="fas fa-bell-slash text-4xl mb-2"></i>
                            <p>You have no notifications</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $notification): ?>
                            <div class="bg-white rounded-lg shadow-sm p-4 flex items-start justify-between transition hover:bg-gray-50 <?php echo !$notification['is_read'] ? 'border-l-4 border-blue-500' : ''; ?>">
                                <div class="flex items-start space-x-4">
                                    <div class="flex-shrink-0">
                                        <?php
                                        $icon_class = 'text-blue-500';
                                        switch ($notification['type']) {
                                            case 'allocation':
                                                echo '<i class="fas fa-home ' . $icon_class . ' text-xl"></i>';
                                                break;
                                            case 'payment':
                                                echo '<i class="fas fa-money-bill ' . $icon_class . ' text-xl"></i>';
                                                break;
                                            case 'maintenance':
                                                echo '<i class="fas fa-tools ' . $icon_class . ' text-xl"></i>';
                                                break;
                                            case 'complaint':
                                                echo '<i class="fas fa-exclamation-circle ' . $icon_class . ' text-xl"></i>';
                                                break;
                                            default:
                                                echo '<i class="fas fa-bell ' . $icon_class . ' text-xl"></i>';
                                        }
                                        ?>
                                    </div>
                                    <div>
                                        <p class="text-gray-800"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <p class="text-sm text-gray-500 mt-1">
                                            <?php echo time_elapsed_string($notification['created_at']); ?>
                                        </p>
                                    </div>
                                </div>
                                <form method="POST" class="flex-shrink-0">
                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                    <button type="submit" name="delete_notification" 
                                            class="text-gray-400 hover:text-red-500 transition"
                                            onclick="return confirm('Are you sure you want to delete this notification?')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>