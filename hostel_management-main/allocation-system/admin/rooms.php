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

// Handle room deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $roomId = $_GET['delete'];
    
    // Check if room has allocations
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM beds b
        JOIN allocations a ON b.id = a.bed_id
        WHERE b.room_id = ?
    ");
    $stmt->execute([$roomId]);
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        $_SESSION['error'] = "Cannot delete room. There are active allocations associated with this room.";
    } else {
        // Delete beds associated with this room
        $stmt = $pdo->prepare("DELETE FROM beds WHERE room_id = ?");
        $stmt->execute([$roomId]);
        
        // Delete the room
        $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
        $result = $stmt->execute([$roomId]);
        
        if ($result) {
            $_SESSION['success'] = "Room deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete room.";
        }
    }
    
    header("Location: rooms.php");
    exit();
}

// Get filter parameters
$hostelFilter = isset($_GET['hostel']) ? $_GET['hostel'] : '';
$floorFilter = isset($_GET['floor']) ? $_GET['floor'] : '';
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';

// Build the query with filters
$query = "
    SELECT r.*, h.name as hostel_name, h.gender as hostel_gender,
           (SELECT COUNT(*) FROM beds WHERE room_id = r.id) as bed_count,
           (SELECT COUNT(*) FROM beds b JOIN allocations a ON b.id = a.bed_id 
            WHERE b.room_id = r.id AND a.academic_year = ? AND a.semester = ?) as allocated_beds
    FROM rooms r
    JOIN hostels h ON r.hostel_id = h.id
    WHERE 1=1
";
$params = [$academicYear, $semester];

if (!empty($hostelFilter)) {
    $query .= " AND r.hostel_id = ?";
    $params[] = $hostelFilter;
}

if (!empty($floorFilter)) {
    $query .= " AND r.floor_number = ?";
    $params[] = $floorFilter;
}

if (!empty($statusFilter)) {
    $query .= " AND r.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY h.name, r.room_number";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Get all hostels for filter dropdown
$stmt = $pdo->prepare("SELECT id, name FROM hostels ORDER BY name");
$stmt->execute();
$hostels = $stmt->fetchAll();

// Get all floor numbers for filter dropdown
$stmt = $pdo->prepare("SELECT DISTINCT floor_number FROM rooms ORDER BY floor_number");
$stmt->execute();
$floors = $stmt->fetchAll();

// Calculate statistics
$totalRooms = count($rooms);
$availableRooms = 0;
$occupiedRooms = 0;
$maintenanceRooms = 0;
$totalBeds = 0;
$allocatedBeds = 0;

foreach ($rooms as $room) {
    if ($room['status'] == 'available') $availableRooms++;
    if ($room['status'] == 'occupied') $occupiedRooms++;
    if ($room['status'] == 'maintenance') $maintenanceRooms++;
    
    $totalBeds += $room['bed_count'];
    $allocatedBeds += $room['allocated_beds'];
}

$occupancyRate = $totalBeds > 0 ? ($allocatedBeds / $totalBeds) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Rooms - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Add DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
    <style>
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter {
            margin-bottom: 20px;
        }
        .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate {
            margin-top: 20px;
        }
    </style>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Manage Rooms</h1>
                <p class="text-center text-blue-100 mt-2">View and manage all rooms for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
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
            
            <!-- Room Statistics -->
            <div class="mb-8 grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Total Rooms</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $totalRooms; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-door-open text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Available Rooms</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $availableRooms; ?></p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-check-circle text-green-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Occupied Rooms</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $occupiedRooms; ?></p>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-users text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Occupancy Rate</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($occupancyRate, 1); ?>%</p>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-chart-pie text-purple-500 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Filter Rooms</h2>
                <form action="rooms.php" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="hostel" class="block text-sm font-medium text-gray-700 mb-1">Hostel</label>
                        <select id="hostel" name="hostel" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <option value="">All Hostels</option>
                            <?php foreach ($hostels as $hostel): ?>
                                <option value="<?php echo $hostel['id']; ?>" <?php echo $hostelFilter == $hostel['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($hostel['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="floor" class="block text-sm font-medium text-gray-700 mb-1">Floor</label>
                        <select id="floor" name="floor" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <option value="">All Floors</option>
                            <?php foreach ($floors as $floor): ?>
                                <option value="<?php echo $floor['floor_number']; ?>" <?php echo $floorFilter == $floor['floor_number'] ? 'selected' : ''; ?>>
                                    Floor <?php echo $floor['floor_number']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select id="status" name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <option value="">All Statuses</option>
                            <option value="available" <?php echo $statusFilter == 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="occupied" <?php echo $statusFilter == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                            <option value="maintenance" <?php echo $statusFilter == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        </select>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-filter mr-2"></i> Apply Filters
                        </button>
                        <a href="rooms.php" class="ml-2 px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                            <i class="fas fa-times mr-2"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Rooms Table -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 flex justify-between items-center border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Room List</h2>
                    <!-- Add this near the top of your rooms.php file, after the database connection and authentication checks -->
                    
                    <?php
                    // Process form submission for adding a new room
                    if (isset($_POST['add_room'])) {
                        // Validate input
                        $hostel_id = intval($_POST['hostel_id']);
                        $room_number = trim($_POST['room_number']);
                        $floor_number = intval($_POST['floor_number']);
                        $status = trim($_POST['status']);
                        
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
                        
                        // Check if room number already exists in the hostel
                        $stmt = $pdo->prepare("SELECT id FROM rooms WHERE hostel_id = ? AND room_number = ?");
                        $stmt->execute([$hostel_id, $room_number]);
                        if ($stmt->rowCount() > 0) {
                            $errors[] = "Room number already exists in this hostel";
                        }
                        
                        // If no errors, add the room
                        if (empty($errors)) {
                            try {
                                // Get beds_per_room from the hostel
                                $stmt = $pdo->prepare("SELECT beds_per_room FROM hostels WHERE id = ?");
                                $stmt->execute([$hostel_id]);
                                $beds_per_room = $stmt->fetchColumn();
                                
                                $pdo->beginTransaction();
                                
                                // Insert room
                                $stmt = $pdo->prepare("
                                    INSERT INTO rooms (hostel_id, room_number, floor_number, status) 
                                    VALUES (?, ?, ?, ?)
                                ");
                                $stmt->execute([$hostel_id, $room_number, $floor_number, $status]);
                                $room_id = $pdo->lastInsertId();
                                
                                // Create beds for the room
                                for ($i = 1; $i <= $beds_per_room; $i++) {
                                    $stmt = $pdo->prepare("
                                        INSERT INTO beds (room_id, bed_number, status) 
                                        VALUES (?, ?, 'available')
                                    ");
                                    $stmt->execute([$room_id, $i]);
                                }
                                
                                $pdo->commit();
                                $_SESSION['success'] = "Room added successfully with $beds_per_room beds.";
                                header("Location: rooms.php");
                                exit();
                            } catch (PDOException $e) {
                                $pdo->rollBack();
                                $_SESSION['error'] = "Error adding room: " . $e->getMessage();
                            }
                        } else {
                            $_SESSION['error'] = implode("<br>", $errors);
                        }
                    }
                    ?>
                    
                    <!-- Modify your "Add New Room" button to open a modal instead of redirecting -->
                    <div class="flex justify-between items-center mb-6">
                        <h1 class="text-2xl font-bold">Manage Rooms</h1>
                        <button onclick="openAddModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg flex items-center">
                            <i class="fas fa-plus mr-2"></i> Add New Room
                        </button>
                    </div>
                    
                    <!-- Add this modal HTML at the end of your file, before the closing body tag -->
                    <!-- Add Room Modal -->
                    <div id="addRoomModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
                        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-1/2 shadow-lg rounded-md bg-white">
                            <div class="flex justify-between items-center mb-4">
                                <h3 class="text-lg font-medium text-gray-900">Add New Room</h3>
                                <button type="button" onclick="closeAddModal()" class="text-gray-400 hover:text-gray-500">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                            
                            <form method="POST" action="">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="hostel_id" class="block text-gray-700 font-medium mb-2">Hostel</label>
                                        <select id="hostel_id" name="hostel_id" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                            <option value="">Select Hostel</option>
                                            <?php 
                                            // Fetch all hostels for dropdown
                                            $stmt = $pdo->query("SELECT id, name FROM hostels ORDER BY name");
                                            $hostels = $stmt->fetchAll();
                                            foreach ($hostels as $hostel): 
                                            ?>
                                                <option value="<?php echo $hostel['id']; ?>"><?php echo htmlspecialchars($hostel['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div>
                                        <label for="room_number" class="block text-gray-700 font-medium mb-2">Room Number</label>
                                        <input type="text" id="room_number" name="room_number" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                    </div>
                                    
                                    <div>
                                        <label for="floor_number" class="block text-gray-700 font-medium mb-2">Floor Number</label>
                                        <input type="number" id="floor_number" name="floor_number" min="1" value="1" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                    </div>
                                    <div>
                                        <label for="price" class ="block text-gray-700 font-medium mb-2">Price</label>
                                        <input type="number" id="price" name="price" min="1" value="100" required class=" shadow-sm appearance-none border round w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow_outline">
                                    </div>
                                    <div>
                                        <label for="status" class="block text-gray-700 font-medium mb-2">Status</label>
                                        <select id="status" name="status" required class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                                            <option value="available" selected>Available</option>
                                            <option value="maintenance">Maintenance</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="flex justify-end space-x-2">
                                    <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                                        Cancel
                                    </button>
                                    <button type="submit" name="add_room" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                        <i class="fas fa-plus mr-2"></i> Add Room
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Add this JavaScript at the end of your file, before the closing body tag -->
                    <script>
                        function openAddModal() {
                            document.getElementById('addRoomModal').classList.remove('hidden');
                        }
                        
                        function closeAddModal() {
                            document.getElementById('addRoomModal').classList.add('hidden');
                        }
                    </script>
                </div>
                
                <table id="roomsTable" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hostel</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Room Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Floor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beds</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Occupancy</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($rooms as $room): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($room['hostel_name']); ?></div>
                                        <span class="ml-2 px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $room['hostel_gender'] == 'male' ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800'; ?>">
                                            <?php echo ucfirst(htmlspecialchars($room['hostel_gender'])); ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($room['room_number']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $room['floor_number']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $room['bed_count']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php 
                                        $roomOccupancy = $room['bed_count'] > 0 ? ($room['allocated_beds'] / $room['bed_count']) * 100 : 0;
                                        $colorClass = $roomOccupancy < 50 ? 'text-green-600' : ($roomOccupancy < 80 ? 'text-yellow-600' : 'text-red-600');
                                    ?>
                                    <div class="text-sm <?php echo $colorClass; ?>">
                                        <?php echo $room['allocated_beds']; ?> / <?php echo $room['bed_count']; ?> 
                                        (<?php echo number_format($roomOccupancy, 1); ?>%)
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                        <div class="<?php echo $colorClass == 'text-green-600' ? 'bg-green-500' : ($colorClass == 'text-yellow-600' ? 'bg-yellow-500' : 'bg-red-500'); ?> h-2 rounded-full" style="width: <?php echo min($roomOccupancy, 100); ?>%"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $room['status'] == 'available' ? 'bg-green-100 text-green-800' : 
                                            ($room['status'] == 'occupied' ? 'bg-blue-100 text-blue-800' : 'bg-red-100 text-red-800'); ?>">
                                        <?php echo ucfirst(htmlspecialchars($room['status'])); ?>
                                    </span>
                                </td>
                                <!-- In the rooms table, add an Edit button in the actions column -->
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="edit_rooms.php?id=<?php echo $room['id']; ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="rooms.php?delete=<?php echo $room['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this room?');">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    GHC<?php echo number_format($room['price'] ?? 0, 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 max-w-md mx-auto">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Confirm Deletion</h3>
            <p class="text-gray-700 mb-6">Are you sure you want to delete room "<span id="roomNumber"></span>"? This action cannot be undone.</p>
            <div class="flex justify-end space-x-4">
                <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                <a id="confirmDeleteBtn" href="#" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Delete</a>
            </div>
        </div>
    </div>
    
    <!-- jQuery and DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script>
        $(document).ready(function() {
            $('#roomsTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "language": {
                    "search": "Search rooms:",
                    "lengthMenu": "Show _MENU_ rooms per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ rooms",
                    "infoEmpty": "Showing 0 to 0 of 0 rooms",
                    "infoFiltered": "(filtered from _MAX_ total rooms)"
                }
            });
        });
        
        function confirmDelete(id, roomNumber) {
            document.getElementById('roomNumber').textContent = roomNumber;
            document.getElementById('confirmDeleteBtn').href = 'rooms.php?delete=' + id;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>

<!-- Add this price field to your room form -->
<div class="mb-4">
    <label for="price" class="block text-sm font-medium text-gray-700">Room Price (per semester)</label>
    <div class="mt-1 relative rounded-md shadow-sm">
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <span class="text-gray-500 sm:text-sm">₦</span>
        </div>
        <input type="number" name="price" id="price" class="focus:ring-blue-500 focus:border-blue-500 block w-full pl-7 pr-12 sm:text-sm border-gray-300 rounded-md" placeholder="0.00" step="0.01" min="0" value="<?php echo isset($room) ? $room['price'] : '0.00'; ?>">
    </div>
    <p class="mt-1 text-sm text-gray-500">Set the price for this room type per semester</p>
</div>

<!-- Add this gender field to your room form where you add new rooms -->
<?php if ($hostel['gender'] === 'mixed'): ?>
<div class="mb-4">
    <label for="gender" class="block text-sm font-medium text-gray-700">Room Gender Assignment</label>
    <select id="gender" name="gender" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <option value="any" <?php echo isset($room) && $room['gender'] == 'any' ? 'selected' : ''; ?>>Any (No Restriction)</option>
        <option value="male" <?php echo isset($room) && $room['gender'] == 'male' ? 'selected' : ''; ?>>Male Only</option>
        <option value="female" <?php echo isset($room) && $room['gender'] == 'female' ? 'selected' : ''; ?>>Female Only</option>
    </select>
    <p class="mt-1 text-sm text-gray-500">For mixed hostels, specify which gender can be allocated to this room.</p>
</div>
<?php endif; ?>

