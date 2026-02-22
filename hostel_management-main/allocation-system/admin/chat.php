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

// Get all students with active chats
$stmt = $pdo->prepare("
    SELECT DISTINCT u.id, u.full_name, u.email, u.profile_picture, u.index_number as student_id,
    (SELECT MAX(created_at) FROM chat_messages WHERE (sender_id = u.id AND receiver_id = ?) 
     OR (sender_id = ? AND receiver_id = u.id)) as last_message_time,
    (SELECT COUNT(*) FROM chat_messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count
    FROM users u
    JOIN chat_messages m ON u.id = m.sender_id OR u.id = m.receiver_id
    WHERE u.role = 'student' AND u.is_active = 1
    AND (m.sender_id = ? OR m.receiver_id = ?)
    ORDER BY last_message_time DESC
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$students = $stmt->fetchAll();

// Get selected student
$selected_student = null;
$messages = [];

if (isset($_GET['student_id']) && !empty($_GET['student_id'])) {
    $student_id = $_GET['student_id'];
    
    // Get student details
    $stmt = $pdo->prepare("SELECT id, full_name, email, profile_picture, index_number as student_id FROM users WHERE id = ? AND role = 'student'");
    $stmt->execute([$student_id]);
    $selected_student = $stmt->fetch();
    
    if ($selected_student) {
        // Get messages between admin and student
        $stmt = $pdo->prepare("
            SELECT m.*, u_sender.full_name as sender_name, u_receiver.full_name as receiver_name,
            u_sender.profile_picture as sender_picture, u_receiver.profile_picture as receiver_picture
            FROM chat_messages m
            JOIN users u_sender ON m.sender_id = u_sender.id
            JOIN users u_receiver ON m.receiver_id = u_receiver.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->execute([$_SESSION['user_id'], $student_id, $student_id, $_SESSION['user_id']]);
        $messages = $stmt->fetchAll();
        
        // Mark messages as read
        $stmt = $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmt->execute([$student_id, $_SESSION['user_id']]);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'view_chat', "Viewed chat with student ID: {$selected_student['student_id']}");
    }
}

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message']) && isset($_POST['student_id']) && isset($_POST['message'])) {
    $student_id = $_POST['student_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO chat_messages (sender_id, receiver_id, message, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$_SESSION['user_id'], $student_id, $message]);
            
            // Create notification for student
            createNotification($pdo, $student_id, 'message', "You have a new message from admin.");
            
            // Log activity
            logActivity($_SESSION['user_id'], 'send_message', "Sent message to student ID: " . $student_id);
            
            // Redirect to avoid form resubmission
            header("Location: chat.php?student_id=" . $student_id);
            exit();
        } catch (PDOException $e) {
            $error = "Error sending message: " . $e->getMessage();
        }
    } else {
        $error = "Message cannot be empty";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Chat - Hostel Management System</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .chat-container {
            height: calc(100vh - 240px);
        }
        .message-list {
            height: calc(100% - 80px);
            overflow-y: auto;
        }
        .user-list {
            height: calc(100vh - 240px);
            overflow-y: auto;
        }
        .message-bubble {
            max-width: 80%;
            word-wrap: break-word;
        }
        .message-time {
            font-size: 0.7rem;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-6 text-white">
                <h1 class="text-2xl font-bold text-center">Student Chat</h1>
                <p class="text-center text-blue-100 mt-2">Communicate with students</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="grid grid-cols-1 md:grid-cols-4">
                    <!-- Student List -->
                    <div class="md:col-span-1 border-r border-gray-200">
                        <div class="p-4 bg-gray-50 border-b border-gray-200">
                            <h3 class="font-semibold text-gray-700">Students</h3>
                            <div class="mt-2 relative">
                                <input type="text" id="searchStudents" placeholder="Search students..." class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                            </div>
                        </div>
                        <div class="user-list">
                            <?php if (count($students) > 0): ?>
                                <?php foreach ($students as $student): ?>
                                    <a href="?student_id=<?php echo $student['id']; ?>" class="block p-4 border-b border-gray-100 hover:bg-gray-50 transition duration-150 <?php echo (isset($_GET['student_id']) && $_GET['student_id'] == $student['id']) ? 'bg-blue-50' : ''; ?>">
                                        <div class="flex items-center">
                                            <div class="relative">
                                                <?php if (!empty($student['profile_picture']) && file_exists('../uploads/profile_pictures/' . $student['profile_picture'])): ?>
                                                    <img src="/allocation-system/uploads/profile_pictures/<?php echo $student['profile_picture']; ?>" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">
                                                        <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                                    </div>
                                                <?php endif; ?>
                                                
                                                <?php if ($student['unread_count'] > 0): ?>
                                                    <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full"><?php echo $student['unread_count']; ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ml-3 flex-1 overflow-hidden">
                                                <div class="flex justify-between items-center">
                                                    <h4 class="font-medium text-gray-900 truncate"><?php echo htmlspecialchars($student['full_name']); ?></h4>
                                                    <span class="text-xs text-gray-500"><?php echo time_elapsed_string($student['last_message_time']); ?></span>
                                                </div>
                                                <p class="text-sm text-gray-500 truncate"><?php echo htmlspecialchars($student['student_id']); ?></p>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="p-4 text-center text-gray-500">
                                    <p>No chat history found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Chat Area -->
                    <div class="md:col-span-3">
                        <?php if ($selected_student): ?>
                            <div class="chat-container flex flex-col">
                                <!-- Chat Header -->
                                <div class="p-4 bg-gray-50 border-b border-gray-200 flex items-center">
                                    <?php if (!empty($selected_student['profile_picture']) && file_exists('../uploads/profile_pictures/' . $selected_student['profile_picture'])): ?>
                                        <img src="/allocation-system/uploads/profile_pictures/<?php echo $selected_student['profile_picture']; ?>" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                                    <?php else: ?>
                                        <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">
                                            <?php echo strtoupper(substr($selected_student['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="ml-3">
                                        <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($selected_student['full_name']); ?></h4>
                                        <div class="flex items-center text-sm text-gray-500">
                                            <span class="mr-2"><?php echo htmlspecialchars($selected_student['student_id']); ?></span>
                                            <span class="w-1 h-1 bg-gray-500 rounded-full"></span>
                                            <span class="ml-2"><?php echo htmlspecialchars($selected_student['email']); ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="ml-auto">
                                        <a href="/allocation-system/admin/student_details.php?id=<?php echo $selected_student['id']; ?>" class="text-blue-500 hover:text-blue-700">
                                            <i class="fas fa-user-circle mr-1"></i> View Profile
                                        </a>
                                    </div>
                                </div>
                                
                                <!-- Messages -->
                                <div class="message-list p-4 flex-1 bg-gray-50" id="messageContainer">
                                    <?php if (count($messages) > 0): ?>
                                        <?php 
                                        $current_date = '';
                                        foreach ($messages as $message): 
                                            $message_date = date('Y-m-d', strtotime($message['created_at']));
                                            if ($message_date != $current_date):
                                                $current_date = $message_date;
                                                $date_display = ($message_date == date('Y-m-d')) ? 'Today' : date('F j, Y', strtotime($message['created_at']));
                                        ?>
                                            <div class="flex justify-center my-4">
                                                <span class="bg-gray-200 text-gray-600 text-xs px-3 py-1 rounded-full"><?php echo $date_display; ?></span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="mb-4 <?php echo ($message['sender_id'] == $_SESSION['user_id']) ? 'flex justify-end' : 'flex justify-start'; ?>">
                                            <div class="flex <?php echo ($message['sender_id'] == $_SESSION['user_id']) ? 'flex-row-reverse' : ''; ?>">
                                                <?php if ($message['sender_id'] != $_SESSION['user_id']): ?>
                                                    <?php if (!empty($message['sender_picture']) && file_exists('../uploads/profile_pictures/' . $message['sender_picture'])): ?>
                                                        <img src="/allocation-system/uploads/profile_pictures/<?php echo $message['sender_picture']; ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover mt-1">
                                                    <?php else: ?>
                                                        <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold text-xs mt-1">
                                                            <?php echo strtoupper(substr($message['sender_name'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                <div class="<?php echo ($message['sender_id'] == $_SESSION['user_id']) ? 'mr-2' : 'ml-2'; ?>">
                                                    <div class="message-bubble px-4 py-2 rounded-lg <?php echo ($message['sender_id'] == $_SESSION['user_id']) ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-800'; ?>">
                                                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                                                    </div>
                                                    <div class="message-time <?php echo ($message['sender_id'] == $_SESSION['user_id']) ? 'text-right' : 'text-left'; ?> text-gray-500 mt-1">
                                                        <?php echo date('g:i A', strtotime($message['created_at'])); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="flex items-center justify-center h-full">
                                            <div class="text-center text-gray-500">
                                                <i class="fas fa-comments text-4xl mb-2"></i>
                                                <p>No messages yet</p>
                                                <p class="text-sm">Start the conversation with this student</p>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Message Input -->
                                <div class="p-4 bg-white border-t border-gray-200">
                                    <form method="POST" action="" class="flex items-center">
                                        <input type="hidden" name="student_id" value="<?php echo $selected_student['id']; ?>">
                                        <textarea name="message" id="messageInput" placeholder="Type your message..." class="flex-1 border border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none" rows="2" required></textarea>
                                        <button type="submit" name="send_message" class="ml-2 bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <i class="fas fa-paper-plane mr-1"></i> Send
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="flex items-center justify-center h-full">
                                <div class="text-center text-gray-500 p-8">
                                    <i class="fas fa-comments text-6xl mb-4 text-gray-300"></i>
                                    <h3 class="text-xl font-semibold mb-2">No conversation selected</h3>
                                    <p>Select a student from the list to start chatting</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Scroll to bottom of message container
        function scrollToBottom() {
            const messageContainer = document.getElementById('messageContainer');
            if (messageContainer) {
                messageContainer.scrollTop = messageContainer.scrollHeight;
            }
        }
        
        // Search functionality
        document.getElementById('searchStudents').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const studentItems = document.querySelectorAll('.user-list a');
            
            studentItems.forEach(item => {
                const studentName = item.querySelector('h4').textContent.toLowerCase();
                const studentId = item.querySelector('p').textContent.toLowerCase();
                
                if (studentName.includes(searchTerm) || studentId.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
        
        // Auto resize textarea
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        }
        
        // Execute when DOM is fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            scrollToBottom();
        });
    </script>
</body>
</html>
