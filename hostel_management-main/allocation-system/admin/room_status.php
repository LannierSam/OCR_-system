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

$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get room details
$stmt = $pdo->prepare("
    SELECT r.*, h.name as hostel_name
    FROM rooms r
    JOIN hostels h ON r.hostel_id = h.id
    WHERE r.id = ?
");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = "Room not found.";
    header('Location: rooms.php');
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $new_status = $_POST['status'];
        $reason = $_POST['reason'] ?? '';

        // Begin transaction
        $pdo->beginTransaction();

        // Update room status
        $stmt = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $room_id]);

        // If setting to maintenance, create maintenance request
        if ($new_status === 'maintenance' && !empty($reason)) {
            $stmt = $pdo->prepare("
                INSERT INTO maintenance_requests (room_id, user_id, issue_type, description, status)
                VALUES (?, ?, 'Room Maintenance', ?, 'pending')
            ");
            $stmt->execute([$room_id, $_SESSION['user_id'], $reason]);
        }

        // If setting to available, update all bed statuses
        if ($new_status === 'available') {
            $stmt = $pdo->prepare("UPDATE beds SET status = 'available' WHERE room_id = ? AND status = 'maintenance'");
            $stmt->execute([$room_id]);
        }

        $pdo->commit();
        $_SESSION['success'] = "Room status updated successfully.";
        header("Location: room_details.php?id=" . $room_id);
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error updating room status: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Room Status</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include '../components/header.php';?>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64">
            <div class="max-w-2xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Change Room Status</h2>
                    <a href="room_details.php?id=<?php echo $room_id; ?>" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i> Back to Room Details
                    </a>
                </div>

                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <div class="p-6">
                        <div class="mb-6">
                            <h3 class="font-medium mb-2">Current Room Information</h3>
                            <p><strong>Room:</strong> <?php echo htmlspecialchars($room['room_number']); ?></p>
                            <p><strong>Hostel:</strong> <?php echo htmlspecialchars($room['hostel_name']); ?></p>
                            <p><strong>Current Status:</strong> <?php echo ucfirst($room['status']); ?></p>
                        </div>

                        <form method="POST" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">New Status</label>
                                <select name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="available" <?php echo $room['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="occupied" <?php echo $room['status'] === 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                    <option value="maintenance" <?php echo $room['status'] === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                </select>
                            </div>

                            <div id="reasonContainer" class="hidden">
                                <label class="block text-sm font-medium text-gray-700">Maintenance Reason</label>
                                <textarea name="reason" rows="3" 
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Describe the maintenance reason..."></textarea>
                            </div>

                            <div class="flex justify-end space-x-3">
                                <a href="room_details.php?id=<?php echo $room_id; ?>" 
                                   class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                                    Cancel
                                </a>
                                <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                                    Update Status
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const statusSelect = document.querySelector('select[name="status"]');
        const reasonContainer = document.getElementById('reasonContainer');

        statusSelect.addEventListener('change', function() {
            reasonContainer.classList.toggle('hidden', this.value !== 'maintenance');
        });

        // Show reason field if maintenance is selected initially
        if (statusSelect.value === 'maintenance') {
            reasonContainer.classList.remove('hidden');
        }
    </script>
</body>
</html>