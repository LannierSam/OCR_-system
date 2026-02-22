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

// Get room ID from URL
$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get room details with hostel information
$stmt = $pdo->prepare("
    SELECT r.*, h.name as hostel_name, h.gender as hostel_gender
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

// Get beds and their allocations
$stmt = $pdo->prepare("
    SELECT b.*, 
           a.id as allocation_id,
           a.status as allocation_status,
           u.full_name as student_name,
           u.index_number,
           u.program,
           u.level
    FROM beds b
    LEFT JOIN allocations a ON b.id = a.bed_id AND a.status != 'rejected'
    LEFT JOIN users u ON a.user_id = u.id
    WHERE b.room_id = ?
    ORDER BY b.bed_number
");
$stmt->execute([$room_id]);
$beds = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Details</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include '../components/header.php';?>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64">
            <div class="max-w-7xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Room Details</h2>
                    <a href="rooms.php" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i> Back to Rooms
                    </a>
                </div>

                <div class="bg-white rounded-lg shadow-lg overflow-hidden mb-6">
                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <h3 class="text-lg font-semibold mb-4">Room Information</h3>
                                <p><strong>Hostel:</strong> <?php echo htmlspecialchars($room['hostel_name']); ?></p>
                                <p><strong>Room Number:</strong> <?php echo htmlspecialchars($room['room_number']); ?></p>
                                <p><strong>Floor:</strong> <?php echo htmlspecialchars($room['floor_number']); ?></p>
                                <p><strong>Status:</strong> 
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $room['status'] === 'available' ? 'bg-green-100 text-green-800' : 
                                                ($room['status'] === 'maintenance' ? 'bg-red-100 text-red-800' : 
                                                'bg-yellow-100 text-yellow-800'); ?>">
                                        <?php echo ucfirst($room['status']); ?>
                                    </span>
                                </p>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
                                <div class="space-x-2">
                                    <button onclick="changeStatus('<?php echo $room['status']; ?>')" 
                                            class="bg-yellow-500 text-white px-4 py-2 rounded hover:bg-yellow-600">
                                        Change Status
                                    </button>
                                    <button onclick="manageBeds()" 
                                            class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
                                        Manage Beds
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">Bed Allocations</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <?php foreach ($beds as $bed): ?>
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-center mb-2">
                                        <h4 class="font-medium">Bed <?php echo $bed['bed_number']; ?></h4>
                                        <span class="px-2 text-xs font-semibold rounded-full 
                                            <?php echo $bed['status'] === 'available' ? 'bg-green-100 text-green-800' : 
                                                    ($bed['status'] === 'maintenance' ? 'bg-red-100 text-red-800' : 
                                                    'bg-yellow-100 text-yellow-800'); ?>">
                                            <?php echo ucfirst($bed['status']); ?>
                                        </span>
                                    </div>
                                    <?php if ($bed['student_name']): ?>
                                        <div class="text-sm">
                                            <p><strong>Student:</strong> <?php echo htmlspecialchars($bed['student_name']); ?></p>
                                            <p><strong>Index:</strong> <?php echo htmlspecialchars($bed['index_number']); ?></p>
                                            <p><strong>Program:</strong> <?php echo htmlspecialchars($bed['program']); ?></p>
                                            <p><strong>Level:</strong> <?php echo htmlspecialchars($bed['level']); ?></p>
                                            <p><strong>Status:</strong> <?php echo ucfirst($bed['allocation_status']); ?></p>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-sm text-gray-500">No current allocation</p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function changeStatus(currentStatus) {
            window.location.href = `room_status.php?id=<?php echo $room_id; ?>&current=${currentStatus}`;
        }

        function manageBeds() {
            window.location.href = `beds.php?room_id=<?php echo $room_id; ?>`;
        }
    </script>
</body>
</html>