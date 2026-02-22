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

// Check if room ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Room ID is required.";
    header("Location: rooms.php");
    exit();
}

$roomId = intval($_GET['id']);

// Process form submission
if (isset($_POST['update_room'])) {
    // Validate input
    $roomNumber = trim($_POST['room_number']);
    $floorNumber = intval($_POST['floor_number']);
    $capacity = intval($_POST['capacity']);
    $status = trim($_POST['status']);
    $price = trim($_POST['price']);
    $description = trim($_POST['description']);
    
    $errors = [];
    
    if (empty($roomNumber)) {
        $errors[] = "Room number is required";
    }
    
    if ($floorNumber <= 0) {
        $errors[] = "Valid floor number is required";
    }
    
    if ($capacity <= 0) {
        $errors[] = "Capacity must be greater than 0";
    }
    
    if (empty($status) || !in_array($status, ['available', 'occupied', 'maintenance'])) {
        $errors[] = "Valid status is required";
    }
    
    // Check if room number already exists in the same hostel (excluding current room)
    $stmt = $pdo->prepare("
        SELECT r1.id 
        FROM rooms r1 
        JOIN rooms r2 ON r1.hostel_id = r2.hostel_id 
        WHERE r1.room_number = ? AND r2.id = ? AND r1.id != ?
    ");
    $stmt->execute([$roomNumber, $roomId, $roomId]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Room number already exists in this hostel";
    }
    
    // Get current capacity
    $stmt = $pdo->prepare("SELECT capacity FROM rooms WHERE id = ?");
    $stmt->execute([$roomId]);
    $currentCapacity = $stmt->fetchColumn();
    
    // Check if beds are in use if reducing capacity
    if ($capacity < $currentCapacity) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM beds b
            JOIN allocations a ON b.id = a.bed_id
            WHERE b.room_id = ? AND b.bed_number > ?
        ");
        $stmt->execute([$roomId, $capacity]);
        $bedsInUse = $stmt->fetchColumn();
        
        if ($bedsInUse > 0) {
            $errors[] = "Cannot reduce capacity because some beds are currently allocated";
        }
    }
    
    // If no errors, update the room
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Update room
            $stmt = $pdo->prepare("
                UPDATE rooms 
                SET room_number = ?, floor_number = ?, capacity = ?, 
                    status = ?, description = ?
                WHERE id = ?
            ");
            
            $result = $stmt->execute([
                $roomNumber, $floorNumber, $capacity, 
                $status, $description, $roomId
            ]);
            
            // If increasing capacity, add new beds
            if ($capacity > $currentCapacity) {
                for ($i = $currentCapacity + 1; $i <= $capacity; $i++) {
                    $stmt = $pdo->prepare("
                        INSERT INTO beds (room_id, bed_number, status) 
                        VALUES (?, ?, 'available')
                    ");
                    $stmt->execute([$roomId, $i]);
                }
            } 
            // If decreasing capacity, remove excess beds (only if not in use)
            else if ($capacity < $currentCapacity) {
                $stmt = $pdo->prepare("
                    DELETE FROM beds 
                    WHERE room_id = ? AND bed_number > ? AND id NOT IN (
                        SELECT bed_id FROM allocations
                    )
                ");
                $stmt->execute([$roomId, $capacity]);
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Room updated successfully!";
            header("Location: rooms.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

// Fetch room data
$stmt = $pdo->prepare("
    SELECT r.*, h.name as hostel_name, h.id as hostel_id
    FROM rooms r
    JOIN hostels h ON r.hostel_id = h.id
    WHERE r.id = ?
");
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = "Room not found.";
    header("Location: rooms.php");
    exit();
}

// Get all hostels for dropdown
$stmt = $pdo->query("SELECT id, name FROM hostels ORDER BY name");
$hostels = $stmt->fetchAll();

// Get bed information for this room
$stmt = $pdo->prepare("
    SELECT b.*, 
           CASE WHEN a.id IS NOT NULL THEN 'allocated' ELSE b.status END as current_status,
           u.full_name as student_name, u.id as student_id
    FROM beds b
    LEFT JOIN allocations a ON b.id = a.bed_id AND a.academic_year = ? AND a.semester = ?
    LEFT JOIN users u ON a.user_id = u.id
    WHERE b.room_id = ?
    ORDER BY b.bed_number
");
$stmt->execute([getCurrentAcademicYear(), getCurrentSemester(), $roomId]);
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
                <p class="text-center text-blue-100 mt-2">Update room information for <?php echo htmlspecialchars($room['hostel_name']); ?>, Room <?php echo htmlspecialchars($room['room_number']); ?></p>
            </div>
            
            <!-- Display error message if any -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Room Edit Form -->
                <div class="md:col-span-2">
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <h2 class="text-xl font-semibold text-gray-800 mb-6">Room Details</h2>
                        
                        <form method="POST" action="">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                                <div>
                                    <label for="hostel_id" class="block text-gray-700 font-medium mb-2">Hostel</label>
                                    <select id="hostel_id" name="hostel_id" disabled class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline bg-gray-100">
                                        <?php foreach ($hostels as $hostel): ?>
                                            <option value="<?php echo $hostel['id']; ?>" <?php echo $room['hostel_id'] == $hostel['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($hostel['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1">Hostel cannot be changed. To move a room, delete it and create a new one.</p>
                                </div>
                                
                                <div>
                                    <label for="room_number" class="block text-gray-700 font-medium mb-2">Room Number</label>
                                    <input type="text" id="room_number" name="room_number" value="<?php echo htmlspecialchars($room['room_number']); ?>" required
                                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                </div>
                                
                                <div>
                                    <label for="floor_number" class="block text-gray-700 font-medium mb-2">Floor Number</label>
                                    <input type="number" id="floor_number" name="floor_number" value="<?php echo $room['floor_number']; ?>" required min="1"
                                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                </div>
                                
                                <div>
                                    <label for="capacity" class="block text-gray-700 font-medium mb-2">Capacity (Beds)</label>
                                    <input type="number" id="capacity" name="capacity" value="<?php echo $room['capacity']; ?>" required min="1"
                                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                    <p class="text-xs text-gray-500 mt-1">Reducing capacity may not be possible if beds are occupied</p>
                                </div>
                                
                                <div>
                                    <label for="status" class="block text-gray-700 font-medium mb-2">Status</label>
                                    <select id="status" name="status" required
                                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                        <option value="available" <?php echo $room['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                        <option value="occupied" <?php echo $room['status'] == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                        <option value="maintenance" <?php echo $room['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                    </select>
                                </div>
                                
                                <div class="md:col-span-2">
                                    <label for="description" class="block text-gray-700 font-medium mb-2">Description (Optional)</label>
                                    <textarea id="description" name="description" rows="3"
                                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"><?php echo htmlspecialchars($room['description'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="flex justify-end space-x-2">
                                <a href="rooms.php" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                                    Cancel
                                </a>
                                <button type="submit" name="update_room" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                    <i class="fas fa-save mr-2"></i> Update Room
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Room Information Sidebar -->
                <div class="md:col-span-1">
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Room Information</h3>
                        
                        <div class="space-y-3">
                            <div>
                                <p class="text-sm text-gray-600">Hostel</p>
                                <p class="font-medium"><?php echo htmlspecialchars($room['hostel_name']); ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-600">Room Number</p>
                                <p class="font-medium"><?php echo htmlspecialchars($room['room_number']); ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-600">Floor</p>
                                <p class="font-medium"><?php echo $room['floor_number']; ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-600">Current Status</p>
                                <p class="font-medium">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $room['status'] == 'available' ? 'bg-green-100 text-green-800' : 
                                            ($room['status'] == 'occupied' ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800'); ?>">
                                        <?php echo ucfirst(htmlspecialchars($room['status'])); ?>
                                    </span>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-600">Capacity</p>
                                <p class="font-medium"><?php echo $room['capacity']; ?> beds</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow-md p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800">Bed Status</h3>
                            <a href="beds.php?room_id=<?php echo $roomId; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-bed mr-1"></i> Manage Beds
                            </a>
                        </div>
                        
                        <div class="space-y-2">
                            <?php foreach ($beds as $bed): ?>
                                <div class="flex items-center justify-between p-2 border rounded <?php echo $bed['current_status'] == 'allocated' ? 'border-blue-200 bg-blue-50' : ($bed['status'] == 'available' ? 'border-green-200 bg-green-50' : 'border-red-200 bg-red-50'); ?>">
                                    <div>
                                        <span class="font-medium">Bed <?php echo $bed['bed_number']; ?></span>
                                        <?php if ($bed['current_status'] == 'allocated' && isset($bed['student_name'])): ?>
                                            <p class="text-xs text-gray-600">
                                                Allocated to: 
                                                <a href="student_details.php?id=<?php echo $bed['student_id']; ?>" class="text-blue-600 hover:underline">
                                                    <?php echo htmlspecialchars($bed['student_name']); ?>
                                                </a>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $bed['current_status'] == 'allocated' ? 'bg-blue-100 text-blue-800' : 
                                            ($bed['status'] == 'available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'); ?>">
                                        <?php echo ucfirst($bed['current_status'] == 'allocated' ? 'Allocated' : $bed['status']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($beds)): ?>
                                <p class="text-gray-500 text-center py-2">No beds found for this room.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>