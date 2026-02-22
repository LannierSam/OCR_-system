<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Check if student has an allocated room
$stmt = $pdo->prepare("
    SELECT r.id, r.room_number, h.name as hostel_name 
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE a.user_id = ? AND a.academic_year = ? AND a.semester = ?
    AND a.status = 'approved'
");
$stmt->execute([$_SESSION['user_id'], getCurrentAcademicYear(), getCurrentSemester()]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = "You need an approved room allocation to submit maintenance requests.";
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $issue_type = $_POST['issue_type'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("
        INSERT INTO maintenance_requests (user_id, room_id, issue_type, description)
        VALUES (?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$_SESSION['user_id'], $description, $room_id])) {
        // Notify student
        createNotification($pdo, $_SESSION['user_id'], 'maintenance_submitted', 'Your maintenance request has been submitted.');
        
        // Notify admins
        notifyAdmins($pdo, 'maintenance_request', "New maintenance request from " . $_SESSION['full_name']);
        
        $_SESSION['success'] = "Maintenance request submitted successfully.";
        header('Location: dashboard.php');
        exit();
    }
}

// Fetch existing requests
$stmt = $pdo->prepare("
    SELECT * FROM maintenance_requests 
    WHERE user_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Maintenance Issue</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>

<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64">
            <div class="max-w-4xl mx-auto">
                <h2 class="text-2xl font-bold mb-6">Report Maintenance Issue</h2>

                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h3 class="text-lg font-bold mb-4">Room Details</h3>
                    <p><strong>Hostel:</strong> <?php echo htmlspecialchars($room['hostel_name']); ?></p>
                    <p><strong>Room Number:</strong> <?php echo htmlspecialchars($room['room_number']); ?></p>
                </div>

                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Issue Type</label>
                            <select name="issue_type" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                                <option value="">Select Issue Type</option>
                                <option value="Electrical">Electrical Issue</option>
                                <option value="Plumbing">Plumbing Issue</option>
                                <option value="Furniture">Furniture Issue</option>
                                <option value="Security">Security Issue</option>
                                <option value="Cleaning">Cleaning Issue</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Description</label>
                            <textarea name="description" required rows="4" 
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                                    placeholder="Please describe the issue in detail..."></textarea>
                        </div>

                        <button type="submit" 
                                class="w-full bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600 focus:outline-none">
                            Submit Request
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Previous Requests</h3>
                    <?php if ($requests): ?>
                        <div class="space-y-4">
                            <?php foreach ($requests as $request): ?>
                                <div class="border-b pb-4">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h4 class="font-semibold"><?php echo htmlspecialchars($request['issue_type']); ?></h4>
                                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($request['description']); ?></p>
                                        </div>
                                        <span class="px-3 py-1 rounded-full text-sm 
                                            <?php echo $request['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                                ($request['status'] === 'in_progress' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800'); ?>">
                                            <?php echo ucfirst($request['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-500 mt-2">
                                        Submitted: <?php echo date('M j, Y, g:i a', strtotime($request['created_at'])); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-600">No maintenance requests found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>