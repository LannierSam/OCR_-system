<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Fetch admin users
$stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE role = 'admin'");
$stmt->execute();
$admins = $stmt->fetchAll();

// Fetch chat history
$stmt = $pdo->prepare("
    SELECT m.*, 
           u.full_name as sender_name,
           u.role as sender_role
    FROM chat_messages m
    JOIN users u ON m.sender_id = u.id
    WHERE (m.sender_id = ? OR m.receiver_id = ?)
    ORDER BY m.created_at DESC
    LIMIT 50
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$messages = array_reverse($stmt->fetchAll());

// Handle new message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    $receiver_id = $_POST['receiver_id'];
    
    if (!empty($message)) {
        $stmt = $pdo->prepare("
            INSERT INTO chat_messages (sender_id, receiver_id, message)
            VALUES (?, ?, ?)
        ");
        
        if ($stmt->execute([$_SESSION['user_id'], $receiver_id, $message])) {
            // Notify admin about new message
            notifyAdmins($pdo, 'new_chat', "New chat message from " . $_SESSION['full_name']);
            
            header("Location: chat.php?admin=" . $receiver_id);
            exit();
        }
    }
}

$selected_admin = isset($_GET['admin']) ? $_GET['admin'] : ($admins[0]['id'] ?? null);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .chat-container {
            height: calc(100vh - 300px);
            overflow-y: auto;
        }
        .message-bubble {
            max-width: 70%;
        }
        @media (max-width: 768px) {
            .chat-layout {
                flex-direction: column;
            }
            .chat-sidebar {
                width: 100% !important;
                border-right: none !important;
                border-bottom: 1px solid #e5e7eb;
            }
            .chat-main {
                width: 100% !important;
            }
            .pl-64 {
                padding-left: 0 !important;
            }
            .pl-57 {
                padding-left: 1rem !important;
            }
            .h-80vh {
                height: calc(100vh - 200px) !important;
            }
        };
    </style>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-100 pl-64 md:pl-64 sm:pl-0">
    <div class="flex flex-col md:flex-row">
        <?php include '../includes/sidebar.php'; ?>
    
        <div class="flex-1 p-4 md:p-8 pl-4 md:pl-57">
            <div class="max-w-7xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Chat with Administrator</h2>
                    <div class="text-sm text-gray-500">
                        <i class="fas fa-circle text-green-500 mr-1"></i> Online
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-lg overflow-hidden h-[80vh]">
                    <div class="flex flex-col md:flex-row h-full chat-layout">
                        <!-- Admin List -->
                        <div class="w-full md:w-1/3 border-r flex flex-col chat-sidebar">
                            <div class="p-4 border-b bg-gray-50">
                                <select id="admin-select" 
                                        class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                                        onchange="window.location.href='chat.php?admin=' + this.value">
                                    <?php foreach ($admins as $admin): ?>
                                        <option value="<?php echo $admin['id']; ?>" 
                                                <?php echo $selected_admin == $admin['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($admin['full_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="flex-1 p-4 bg-gray-50">
                                <div class="text-sm text-gray-600">
                                    <p class="mb-2"><i class="fas fa-info-circle mr-2"></i>Select an administrator to chat with</p>
                                    <p><i class="fas fa-clock mr-2"></i>Response time: Usually within 24 hours</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Chat Area -->
                        <div class="w-full md:w-2/3 flex flex-col bg-gray-50 chat-main">
                            <?php if ($selected_admin): ?>
                                <div class="p-4 border-b bg-white shadow-sm">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                            <span class="text-blue-600 font-semibold">
                                                <i class="fas fa-user-tie"></i>
                                            </span>
                                        </div>
                                        <div>
                                            <div class="font-medium">Administrator</div>
                                            <div class="text-sm text-gray-500">
                                                <?php 
                                                $admin_name = '';
                                                foreach ($admins as $admin) {
                                                    if ($admin['id'] == $selected_admin) {
                                                        $admin_name = $admin['full_name'];
                                                        break;
                                                    }
                                                }
                                                echo htmlspecialchars($admin_name);
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="flex-1 overflow-y-auto p-6" id="chatMessages">
                                    <?php foreach ($messages as $msg): ?>
                                        <?php if (($msg['sender_id'] == $_SESSION['user_id'] && $msg['receiver_id'] == $selected_admin) ||
                                                ($msg['sender_id'] == $selected_admin && $msg['receiver_id'] == $_SESSION['user_id'])): ?>
                                            <div class="mb-4 <?php echo $msg['sender_id'] == $_SESSION['user_id'] ? 'text-right' : ''; ?>">
                                                <div class="inline-block max-w-xs md:max-w-md rounded-lg px-4 py-2 shadow-sm
                                                    <?php echo $msg['sender_id'] == $_SESSION['user_id'] 
                                                        ? 'bg-blue-500 text-white' 
                                                        : 'bg-white text-gray-700'; ?>">
                                                    <div class="text-sm"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></div>
                                                    <div class="text-xs <?php echo $msg['sender_id'] == $_SESSION['user_id'] ? 'text-blue-100' : 'text-gray-400'; ?> mt-1">
                                                        <?php echo date('M j, g:i a', strtotime($msg['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                                
                                <form method="POST" class="p-2 md:p-4 bg-white border-t">
                                    <input type="hidden" name="receiver_id" value="<?php echo $selected_admin; ?>">
                                    <div class="flex gap-2 md:gap-3">
                                        <textarea name="message" 
                                                class="flex-1 px-2 md:px-4 py-2 border rounded-lg resize-none focus:outline-none focus:border-blue-500"
                                                rows="2"
                                                placeholder="Type your message..."
                                                required></textarea>
                                        <button type="submit" 
                                                class="px-4 md:px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 focus:outline-none flex items-center">
                                            <i class="fas fa-paper-plane mr-2"></i>
                                            <span class="hidden md:inline">Send</span>
                                        </button>
                                    </div>
                                </form>
                            <?php else: ?>
                                <div class="flex-1 flex items-center justify-center text-gray-500">
                                    <div class="text-center">
                                        <i class="fas fa-comments text-6xl mb-4"></i>
                                        <p>Select an administrator to start chatting</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-scroll to bottom on page load
        window.onload = function() {
            const chatContainer = document.querySelector('.chat-container');
            chatContainer.scrollTop = chatContainer.scrollHeight;
        };

        // Add responsive menu toggle
        function toggleMenu() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('active');
        }

        // Adjust chat container height on mobile
        function adjustHeight() {
            if (window.innerWidth < 768) {
                const chatMessages = document.getElementById('chatMessages');
                if (chatMessages) {
                    chatMessages.style.height = `${window.innerHeight - 300}px`;
                }
            }
        }

        window.addEventListener('resize', adjustHeight);
        window.addEventListener('load', adjustHeight);
    </script>
</body>
</html>