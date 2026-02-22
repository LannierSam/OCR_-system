<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Get current allocation
$stmt = $pdo->prepare("
    SELECT a.*, r.room_number, h.name as hostel_name, h.id as hostel_id
    FROM allocations a
    JOIN rooms r ON a.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE a.user_id = ? AND a.academic_year = ? AND a.semester = ?
    AND a.status = 'approved'
");
$stmt->execute([$_SESSION['user_id'], getCurrentAcademicYear(), getCurrentSemester()]);
$current_allocation = $stmt->fetch();

if (!$current_allocation) {
    $_SESSION['error'] = "You need an approved room allocation to request a room change.";
    header("Location: dashboard.php");
    exit();
}

// Get available rooms in the same hostel
$stmt = $pdo->prepare("
    SELECT r.*, 
           COUNT(b.id) as total_beds,
           SUM(CASE WHEN b.status = 'available' THEN 1 ELSE 0 END) as available_beds
    FROM rooms r
    LEFT JOIN beds b ON r.id = b.room_id
    WHERE r.hostel_id = ? AND r.id != ? AND r.status = 'available'
    GROUP BY r.id
    HAVING available_beds > 0
");
$stmt->execute([$current_allocation['hostel_id'], $current_allocation['room_id']]);
$available_rooms = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requested_room_id = $_POST['requested_room'];
    $reason = $_POST['reason'];
    
    // Fix the parameter mismatch in the room change request insertion
    // Change this:
    $stmt = $pdo->prepare("
        INSERT INTO room_changes (user_id, current_room_id, requested_room_id, reason)
        VALUES (?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$_SESSION['user_id'], $new_room_id, $reason])) {
    
    // To this:
    $stmt = $pdo->prepare("
        INSERT INTO room_changes (user_id, current_room_id, requested_room_id, reason)
        VALUES (?, ?, ?, ?)
    ");}
    
    if ($stmt->execute([$_SESSION['user_id'], $current_allocation['room_id'], $requested_room_id, $reason])) {
        // Notify student
        createNotification($pdo, $_SESSION['user_id'], 'change_submitted', 'Your room change request has been submitted.');
        
        // Notify admins
        notifyAdmins($pdo, 'room_change', "New room change request from " . $_SESSION['full_name']);
        
        $_SESSION['success'] = "Room change request submitted successfully.";
        header('Location: dashboard.php');
        exit();
    }
}

// Fetch existing room change requests
$stmt = $pdo->prepare("
    SELECT rc.*, 
           r1.room_number as current_room,
           r2.room_number as requested_room
    FROM room_changes rc
    JOIN rooms r1 ON rc.current_room_id = r1.id
    JOIN rooms r2 ON rc.requested_room_id = r2.id
    WHERE rc.user_id = ?
    ORDER BY rc.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$change_requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Room Change</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>

<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64">
            <div class="max-w-4xl mx-auto">
                <h2 class="text-2xl font-bold mb-6">Request Room Change</h2>

                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h3 class="text-lg font-bold mb-4">Current Room</h3>
                    <p><strong>Hostel:</strong> <?php echo htmlspecialchars($current_allocation['hostel_name']); ?></p>
                    <p><strong>Room Number:</strong> <?php echo htmlspecialchars($current_allocation['room_number']); ?></p>
                </div>

                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <form method="POST" class="space-y-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Select New Room</label>
                            <select name="requested_room" required 
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500">
                                <option value="">Select Room</option>
                                <?php foreach ($available_rooms as $room): ?>
                                    <option value="<?php echo $room['id']; ?>">
                                        Room <?php echo htmlspecialchars($room['room_number']); ?> 
                                        (<?php echo $room['available_beds']; ?> beds available)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">Reason for Change</label>
                            <textarea name="reason" required rows="4" 
                                    class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-blue-500"
                                    placeholder="Please explain why you want to change rooms..."></textarea>
                        </div>

                        <button type="submit" 
                                class="w-full bg-blue-500 text-white py-2 px-4 rounded-lg hover:bg-blue-600 focus:outline-none">
                            Submit Request
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Previous Requests</h3>
                    <?php if ($change_requests): ?>
                        <div class="space-y-4">
                            <?php foreach ($change_requests as $request): ?>
                                <div class="border-b pb-4">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="font-semibold">
                                                Room <?php echo htmlspecialchars($request['current_room']); ?> → 
                                                Room <?php echo htmlspecialchars($request['requested_room']); ?>
                                            </p>
                                            <p class="text-gray-600 text-sm mt-1"><?php echo htmlspecialchars($request['reason']); ?></p>
                                        </div>
                                        <span class="px-3 py-1 rounded-full text-sm 
                                            <?php echo $request['status'] === 'approved' ? 'bg-green-100 text-green-800' : 
                                                ($request['status'] === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                            <?php echo ucfirst($request['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-500 mt-2">
                                        Requested: <?php echo date('M j, Y, g:i a', strtotime($request['created_at'])); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-600">No room change requests found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>

