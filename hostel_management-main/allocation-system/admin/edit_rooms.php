<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Add this at the very top of the file
ob_start();

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: /allocation-system/auth/login.php");
    exit();
}

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if room ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "No room ID provided.";
    header("Location: rooms.php");
    exit();
}

$roomId = intval($_GET['id']);

// Process form submission for updating a room
if (isset($_POST['update_room'])) {
    // Validate input
    $room_number = trim($_POST['room_number']);
    $floor_number = intval($_POST['floor_number']);
    $status = trim($_POST['status']);
    $price = floatval($_POST['price']);
    
    $errors = [];
    
    if (empty($room_number)) {
        $errors[] = "Room number is required";
    }
    
    if ($floor_number <= 0) {
        $errors[] = "Valid floor number is required";
    }
    
    if (empty($status) || !in_array($status, ['available', 'occupied', 'maintenance'])) {
        $errors[] = "Valid status is required";
    }
    
    if ($price < 0) {
        $errors[] = "Price cannot be negative";
    }
    
    // Check if room number already exists in the hostel (excluding current room)
    $stmt = $pdo->prepare("
        SELECT r.id 
        FROM rooms r 
        JOIN hostels h ON r.hostel_id = h.id 
        WHERE r.room_number = ? AND r.id != ? AND r.hostel_id = (SELECT hostel_id FROM rooms WHERE id = ?)
    ");
    $stmt->execute([$room_number, $roomId, $roomId]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Room number already exists in this hostel";
    }
    
    // If no errors, update the room
    if (empty($errors)) {
        try {
            // Update room
            $stmt = $pdo->prepare("
                UPDATE rooms 
                SET room_number = ?, floor_number = ?, status = ?, price = ?
                WHERE id = ?
            ");
            $stmt->execute([$room_number, $floor_number, $status, $price, $roomId]);
            
            $_SESSION['success'] = "Room updated successfully.";
            header("Location: rooms.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Error updating room: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

// Fetch room details
$stmt = $pdo->prepare("
    SELECT r.*, h.name as hostel_name, h.gender as hostel_gender
    FROM rooms r
    JOIN hostels h ON r.hostel_id = h.id
    WHERE r.id = ?
");
$stmt->execute([$roomId]);
$room = $stmt->fetch();

// If room not found, redirect back to rooms page
if (!$room) {
    $_SESSION['error'] = "Room not found.";
    header("Location: rooms.php");
    exit();
}

// Fetch bed information for this room
$stmt = $pdo->prepare("
    SELECT b.*, 
           (SELECT COUNT(*) FROM allocations a WHERE a.bed_id = b.id AND a.academic_year = ? AND a.semester = ?) as is_allocated
    FROM beds b
    WHERE b.room_id = ?
    ORDER BY b.bed_number
");
$stmt->execute([$academicYear, $semester, $roomId]);
$beds = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Room - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Edit Room</h1>
                <p class="text-center text-blue-100 mt-2">Update room details for <?php echo htmlspecialchars($room['hostel_name']); ?>, Room <?php echo htmlspecialchars($room['room_number']); ?></p>
            </div>
            
            <!-- Display error message if any -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Display success message if any -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 bg-green-100 p-4 rounded-lg border border-green-200 text-green-700">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-semibold text-gray-800">Room Details</h2>
                    <a href="rooms.php" class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Rooms
                    </a>
                </div>
                
                <form method="POST" action="">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-gray-700 font-medium mb-2">Hostel</label>
                            <input type="text" value="<?php echo htmlspecialchars($room['hostel_name']); ?>" class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100" readonly>
                        </div>
                        
                        <div>
                            <label for="room_number" class="block text-gray-700 font-medium mb-2">Room Number</label>
                            <input type="text" id="room_number" name="room_number" value="<?php echo htmlspecialchars($room['room_number']); ?>" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        </div>
                        
                        <div>
                            <label for="floor_number" class="block text-gray-700 font-medium mb-2">Floor Number</label>
                            <input type="number" id="floor_number" name="floor_number" min="1" value="<?php echo $room['floor_number']; ?>" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        </div>

                        <div>
                            <label for="price" class="block text-gray-700 font-medium mb-2">Price</label>
                            <input type="number" id="price" name="price" min="1" value="<?php echo $room['floor_number']; ?>" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        </div>
                        
                        
                        <div>
                            <label for="status" class="block text-gray-700 font-medium mb-2">Status</label>
                            <select id="status" name="status" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                <option value="available" <?php echo $room['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                <option value="occupied" <?php echo $room['status'] == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                <option value="maintenance" <?php echo $room['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="price" class="block text-gray-700 font-medium mb-2">Price (GH₵)</label>
                            <input type="number" id="price" name="price" min="0" step="0.01" value="<?php echo isset($room['price']) ? $room['price'] : 0; ?>" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        </div>
                    </div>
                    
                    <div class="flex justify-end">
                        <button type="submit" name="update_room" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i> Update Room
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Beds Information -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-semibold text-gray-800 mb-6">Bed Information</h2>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bed Number</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Allocation</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($beds as $bed): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">Bed <?php echo $bed['bed_number']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php 
                                            if ($bed['status'] == 'available') echo 'bg-green-100 text-green-800';
                                            elseif ($bed['status'] == 'occupied') echo 'bg-yellow-100 text-yellow-800';
                                            else echo 'bg-red-100 text-red-800';
                                            ?>">
                                            <?php echo ucfirst($bed['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($bed['is_allocated'] > 0): ?>
                                            <span class="text-sm text-gray-700">Allocated</span>
                                        <?php else: ?>
                                            <span class="text-sm text-gray-400">Not allocated</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add jQuery and DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
</body>
</html>