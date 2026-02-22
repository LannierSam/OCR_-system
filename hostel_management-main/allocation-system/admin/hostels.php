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

// Process hostel edit if form is submitted
if (isset($_POST['edit_hostel'])) {
    // Validate input
    $hostelId = (int)$_POST['hostel_id'];
    $name = trim($_POST['name']);
    $gender = $_POST['gender'];
    $totalRooms = (int)$_POST['total_rooms'];
    $bedsPerRoom = (int)$_POST['beds_per_room'];
    $pricePerSemester = (float)$_POST['price_per_semester'];
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Hostel name is required.";
    }
    
    if (!in_array($gender, ['male', 'female', 'mixed'])) {
        $errors[] = "Invalid gender selection.";
    }
    
    if ($totalRooms <= 0) {
        $errors[] = "Total rooms must be greater than zero.";
    }
    
    if ($bedsPerRoom <= 0) {
        $errors[] = "Beds per room must be greater than zero.";
    }
    
    if ($pricePerSemester <= 0) {
        $errors[] = "Price per semester must be greater than zero.";
    }
    
    // Check if name already exists for another hostel
    $stmt = $pdo->prepare("SELECT id FROM hostels WHERE name = ? AND id != ?");
    $stmt->execute([$name, $hostelId]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "A hostel with this name already exists.";
    }
    
    if (empty($errors)) {
        // Update hostel
        $stmt = $pdo->prepare("
            UPDATE hostels 
            SET name = ?, gender = ?, total_rooms = ?, beds_per_room = ?, 
                price_per_semester = ?
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $name, $gender, $totalRooms, $bedsPerRoom, 
            $pricePerSemester, $hostelId
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Hostel updated successfully.";
            header("Location: hostels.php");
            exit();
        } else {
            $_SESSION['error'] = "Failed to update hostel. Please try again.";
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

// Handle hostel deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $hostelId = $_GET['delete'];
    
    // Check if hostel has rooms with allocations
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count FROM rooms r
        JOIN allocations a ON r.id = a.room_id
        WHERE r.hostel_id = ?
    ");
    $stmt->execute([$hostelId]);
    $result = $stmt->fetch();
    
    if ($result['count'] > 0) {
        $_SESSION['error'] = "Cannot delete hostel. There are active allocations associated with this hostel.";
    } else {
        // Delete beds associated with rooms in this hostel
        $stmt = $pdo->prepare("
            DELETE b FROM beds b
            JOIN rooms r ON b.room_id = r.id
            WHERE r.hostel_id = ?
        ");
        $stmt->execute([$hostelId]);
        
        // Delete rooms associated with this hostel
        $stmt = $pdo->prepare("DELETE FROM rooms WHERE hostel_id = ?");
        $stmt->execute([$hostelId]);
        
        // Delete the hostel
        $stmt = $pdo->prepare("DELETE FROM hostels WHERE id = ?");
        $result = $stmt->execute([$hostelId]);
        
        if ($result) {
            $_SESSION['success'] = "Hostel deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete hostel.";
        }
    }
    
    header("Location: hostels.php");
    exit();
}

// Fetch all hostels with room and bed counts
$stmt = $pdo->prepare("
    SELECT h.*, 
           (SELECT COUNT(*) FROM rooms WHERE hostel_id = h.id) as room_count,
           (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id WHERE r.hostel_id = h.id) as bed_count,
           (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id JOIN allocations a ON b.id = a.bed_id 
            WHERE r.hostel_id = h.id AND a.academic_year = ? AND a.semester = ?) as allocated_beds
    FROM hostels h
    ORDER BY h.name
");
$stmt->execute([getCurrentAcademicYear(), getCurrentSemester()]);
$hostels = $stmt->fetchAll();

// Get current academic year and semester for display
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Process hostel addition if form is submitted
if (isset($_POST['add_hostel'])) {
    // Validate input
    $hostel_name = trim($_POST['hostel_name']);
    $gender = trim($_POST['gender']);
    $total_rooms = (int)$_POST['total_rooms'];
    $beds_per_room = (int)$_POST['beds_per_room'];
    $price_per_semester = (float)$_POST['price_per_semester'];
    
    $errors = [];
    
    if (empty($hostel_name)) {
        $errors[] = "Hostel name is required";
    }
    
    // In the PHP validation section, update the gender validation
    if (empty($gender) || !in_array($gender, ['male', 'female', 'mixed'])) {
        $errors[] = "Valid gender type is required";
    }
    
    if ($total_rooms <= 0) {
        $errors[] = "Total rooms must be a positive number";
    }
    
    if ($beds_per_room <= 0) {
        $errors[] = "Beds per room must be a positive number";
    }
    
    if ($price_per_semester <= 0) {
        $errors[] = "Price per semester must be a positive number";
    }
    
    // If no errors, insert the hostel
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO hostels (name, gender, total_rooms, beds_per_room, price_per_semester) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$hostel_name, $gender, $total_rooms, $beds_per_room, $price_per_semester]);
            
            $_SESSION['success'] = "Hostel added successfully!";
            header("Location: hostels.php");
            exit();
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Hostels - Admin Dashboard</title>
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
                <h1 class="text-2xl font-bold text-center">Manage Hostels</h1>
                <p class="text-center text-blue-100 mt-2">Add, edit, and manage hostels for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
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
            
            <!-- Action Buttons -->
            <div class="mb-6 flex justify-between items-center">
                <h2 class="text-xl font-semibold text-gray-700">Hostel List</h2>
                <button onclick="openAddHostelModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-plus mr-2"></i> Add New Hostel
                </button>
            </div>
            
            <!-- Hostels Table -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <table id="hostelsTable" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gender</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rooms</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beds</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Occupancy</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($hostels as $hostel): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($hostel['name']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $hostel['gender'] == 'male' ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800'; ?>">
                                        <?php echo ucfirst(htmlspecialchars($hostel['gender'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $hostel['room_count']; ?> / <?php echo $hostel['total_rooms']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $hostel['bed_count']; ?> (<?php echo $hostel['beds_per_room']; ?> per room)
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php 
                                        $occupancyRate = $hostel['bed_count'] > 0 ? ($hostel['allocated_beds'] / $hostel['bed_count']) * 100 : 0;
                                        $colorClass = $occupancyRate < 50 ? 'text-green-600' : ($occupancyRate < 80 ? 'text-yellow-600' : 'text-red-600');
                                    ?>
                                    <div class="text-sm <?php echo $colorClass; ?>">
                                        <?php echo $hostel['allocated_beds']; ?> / <?php echo $hostel['bed_count']; ?> 
                                        (<?php echo number_format($occupancyRate, 1); ?>%)
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                        <div class="<?php echo $colorClass == 'text-green-600' ? 'bg-green-500' : ($colorClass == 'text-yellow-600' ? 'bg-yellow-500' : 'bg-red-500'); ?> h-2 rounded-full" style="width: <?php echo min($occupancyRate, 100); ?>%"></div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    GH₵ <?php echo number_format($hostel['price_per_semester'], 2); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <a href="view_hostel.php?id=<?php echo $hostel['id']; ?>" class="text-blue-600 hover:text-blue-900" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_hostel.php?id=<?php echo $hostel['id']; ?>" class="text-indigo-600 hover:text-indigo-900" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="rooms.php?hostel_id=<?php echo $hostel['id']; ?>" class="text-green-600 hover:text-green-900" title="Manage Rooms">
                                            <i class="fas fa-door-open"></i>
                                        </a>
                                        <a href="#" onclick="confirmDelete(<?php echo $hostel['id']; ?>, '<?php echo htmlspecialchars($hostel['name']); ?>')" class="text-red-600 hover:text-red-900" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($hostels)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">No hostels found. Click "Add New Hostel" to create one.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Hostel Statistics -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Total Hostels</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo count($hostels); ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-building text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Total Beds</p>
                            <p class="text-2xl font-bold text-gray-800">
                                <?php 
                                    $totalBeds = array_reduce($hostels, function($carry, $hostel) {
                                        return $carry + $hostel['bed_count'];
                                    }, 0);
                                    echo $totalBeds;
                                ?>
                            </p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-bed text-green-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Overall Occupancy</p>
                            <p class="text-2xl font-bold text-gray-800">
                                <?php 
                                    $totalAllocated = array_reduce($hostels, function($carry, $hostel) {
                                        return $carry + $hostel['allocated_beds'];
                                    }, 0);
                                    $overallOccupancy = $totalBeds > 0 ? ($totalAllocated / $totalBeds) * 100 : 0;
                                    echo number_format($overallOccupancy, 1) . '%';
                                ?>
                            </p>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-chart-pie text-purple-500 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 max-w-md mx-auto">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Confirm Deletion</h3>
            <p class="text-gray-700 mb-6">Are you sure you want to delete the hostel "<span id="hostelName"></span>"? This action cannot be undone.</p>
            <div class="flex justify-end space-x-4">
                <button onclick="closeModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">Cancel</button>
                <a id="confirmDeleteBtn" href="#" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Delete</a>
            </div>
        </div>
    </div>
    
    <!-- Add Hostel Modal -->
    <div id="addHostelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 max-w-md mx-auto w-full">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900">Add New Hostel</h3>
                <button onclick="closeAddHostelModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label for="hostel_name" class="block text-gray-700 font-medium mb-2">Hostel Name</label>
                    <input type="text" id="hostel_name" name="hostel_name" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label for="gender" class="block text-gray-700 font-medium mb-2">Gender</label>
                    <select id="gender" name="gender" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <option value="">Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="mixed">Mixed</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="total_rooms" class="block text-gray-700 font-medium mb-2">Total Rooms</label>
                    <input type="number" id="total_rooms" name="total_rooms" min="1" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label for="beds_per_room" class="block text-gray-700 font-medium mb-2">Beds Per Room</label>
                    <input type="number" id="beds_per_room" name="beds_per_room" min="1" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-6">
                    <label for="price_per_semester" class="block text-gray-700 font-medium mb-2">Price Per Semester (GH₵)</label>
                    <input type="number" step="0.01" id="price_per_semester" name="price_per_semester" min="0.01" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="flex justify-end space-x-4">
                    <button type="button" onclick="closeAddHostelModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" name="add_hostel" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Add Hostel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Hostel Modal -->
    <div id="editHostelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 max-w-md mx-auto w-full">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900">Edit Hostel</h3>
                <button onclick="closeEditHostelModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST" action="" id="editHostelForm">
                <input type="hidden" id="edit_hostel_id" name="hostel_id">
                
                <div class="mb-4">
                    <label for="name" class="block text-gray-700 font-medium mb-2">Hostel Name</label>
                    <input type="text" id="edit_name" name="name" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="mb-4">
                    <label for="gender" class="block text-gray-700 font-medium mb-2">Gender</label>
                    <select id="edit_gender" name="gender" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="mixed">Mixed</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="total_rooms" class="block text-gray-700 font-medium mb-2">Total Rooms</label>
                    <input type="number" id="edit_total_rooms" name="total_rooms" min="1" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <p class="text-sm text-gray-500 mt-1">Maximum number of rooms in this hostel</p>
                </div>
                
                <div class="mb-4">
                    <label for="beds_per_room" class="block text-gray-700 font-medium mb-2">Beds Per Room</label>
                    <input type="number" id="edit_beds_per_room" name="beds_per_room" min="1" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <p class="text-sm text-gray-500 mt-1">Standard number of beds in each room</p>
                </div>
                
                <div class="mb-6">
                    <label for="price_per_semester" class="block text-gray-700 font-medium mb-2">Price Per Semester (GH₵)</label>
                    <input type="number" step="0.01" id="edit_price_per_semester" name="price_per_semester" min="0.01" required
                        class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                </div>
                
                <div class="flex justify-end space-x-4">
                    <button type="button" onclick="closeEditHostelModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" name="edit_hostel" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Update Hostel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Hostel Modal -->
    <div id="viewHostelModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center hidden z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 max-w-2xl mx-auto w-full">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold text-gray-900" id="view_hostel_title">Hostel Details</h3>
                <button onclick="closeViewHostelModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <p class="text-sm text-gray-500">Hostel Name</p>
                    <p class="text-lg font-medium" id="view_name"></p>
                </div>
                
                <div>
                    <p class="text-sm text-gray-500">Gender</p>
                    <p class="text-lg font-medium" id="view_gender"></p>
                </div>
                
                <div>
                    <p class="text-sm text-gray-500">Total Rooms</p>
                    <p class="text-lg font-medium" id="view_total_rooms"></p>
                </div>
                
                <div>
                    <p class="text-sm text-gray-500">Beds Per Room</p>
                    <p class="text-lg font-medium" id="view_beds_per_room"></p>
                </div>
                
                <div>
                    <p class="text-sm text-gray-500">Price Per Semester</p>
                    <p class="text-lg font-medium" id="view_price_per_semester"></p>
                </div>
                
                <div>
                    <p class="text-sm text-gray-500">Occupancy Rate</p>
                    <p class="text-lg font-medium" id="view_occupancy_rate"></p>
                    <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                        <div class="bg-green-500 h-2 rounded-full" style="width: 0%"></div>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-between">
                <a href="#" id="view_manage_rooms_link" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-door-open mr-2"></i> Manage Rooms
                </a>
                <button onclick="openEditFromView()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-edit mr-2"></i> Edit Hostel
                </button>
            </div>
        </div>
    </div>
    
    <!-- jQuery and DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script>
        $(document).ready(function() {
            $('#hostelsTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "language": {
                    "search": "Search hostels:",
                    "lengthMenu": "Show _MENU_ hostels per page",
                    "info": "Showing _START_ to _END_ of _TOTAL_ hostels",
                    "infoEmpty": "Showing 0 to 0 of 0 hostels",
                    "infoFiltered": "(filtered from _MAX_ total hostels)"
                }
            });
        });
        
        function confirmDelete(id, name) {
            document.getElementById('hostelName').textContent = name;
            document.getElementById('confirmDeleteBtn').href = 'hostels.php?delete=' + id;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        
        // New functions for add hostel modal
        function openAddHostelModal() {
            document.getElementById('addHostelModal').classList.remove('hidden');
        }
        
        function closeAddHostelModal() {
            document.getElementById('addHostelModal').classList.add('hidden');
        }
        
        // Edit hostel modal functions
        function openEditHostelModal(id) {
            // Fetch hostel data
            const hostelRow = document.querySelector(`tr[data-hostel-id="${id}"]`);
            if (!hostelRow) return;
            
            // Set form values
            document.getElementById('edit_hostel_id').value = id;
            document.getElementById('edit_name').value = hostelRow.getAttribute('data-name');
            document.getElementById('edit_gender').value = hostelRow.getAttribute('data-gender');
            document.getElementById('edit_total_rooms').value = hostelRow.getAttribute('data-total-rooms');
            document.getElementById('edit_beds_per_room').value = hostelRow.getAttribute('data-beds-per-room');
            document.getElementById('edit_price_per_semester').value = hostelRow.getAttribute('data-price');
            
            // Show modal
            document.getElementById('editHostelModal').classList.remove('hidden');
        }
        
        function closeEditHostelModal() {
            document.getElementById('editHostelModal').classList.add('hidden');
        }
        
        // View hostel modal functions
        function openViewHostelModal(id) {
            // Fetch hostel data
            const hostelRow = document.querySelector(`tr[data-hostel-id="${id}"]`);
            if (!hostelRow) return;
            
            // Set view values
            const name = hostelRow.getAttribute('data-name');
            document.getElementById('view_hostel_title').textContent = `${name} Details`;
            document.getElementById('view_name').textContent = name;
            document.getElementById('view_gender').textContent = hostelRow.getAttribute('data-gender') === 'male' ? 'Male' : 
                (hostelRow.getAttribute('data-gender') === 'female' ? 'Female' : 'Mixed');
            document.getElementById('view_total_rooms').textContent = hostelRow.getAttribute('data-total-rooms');
            document.getElementById('view_beds_per_room').textContent = hostelRow.getAttribute('data-beds-per-room');
            document.getElementById('view_price_per_semester').textContent = `GH₵ ${parseFloat(hostelRow.getAttribute('data-price')).toFixed(2)}`;
            
            // Calculate occupancy
            const bedCount = parseInt(hostelRow.getAttribute('data-bed-count'));
            const allocatedBeds = parseInt(hostelRow.getAttribute('data-allocated-beds'));
            const occupancyRate = bedCount > 0 ? (allocatedBeds / bedCount) * 100 : 0;
            
            document.getElementById('view_occupancy_rate').textContent = `${allocatedBeds} / ${bedCount} (${occupancyRate.toFixed(1)}%)`;
            
            // Set occupancy bar
            const occupancyBar = document.getElementById('view_occupancy_bar');
            occupancyBar.style.width = `${Math.min(occupancyRate, 100)}%`;
            
            if (occupancyRate < 50) {
                occupancyBar.className = 'bg-green-500 h-2 rounded-full';
            } else if (occupancyRate < 80) {
                occupancyBar.className = 'bg-yellow-500 h-2 rounded-full';
            } else {
                occupancyBar.className = 'bg-red-500 h-2 rounded-full';
            }
            
            // Set manage rooms link
            document.getElementById('view_manage_rooms_link').href = `manage_rooms.php?hostel_id=${id}`;
            
            // Store current hostel ID for edit function
            document.getElementById('viewHostelModal').setAttribute('data-current-id', id);
            
            // Show modal
            document.getElementById('viewHostelModal').classList.remove('hidden');
        }
        
        function closeViewHostelModal() {
            document.getElementById('viewHostelModal').classList.add('hidden');
        }
        
        function openEditFromView() {
            const id = document.getElementById('viewHostelModal').getAttribute('data-current-id');
            closeViewHostelModal();
            openEditHostelModal(id);
        }
        
        // Update window.onclick to handle all modals
        window.onclick = function(event) {
            const deleteModal = document.getElementById('deleteModal');
            const addHostelModal = document.getElementById('addHostelModal');
            const editHostelModal = document.getElementById('editHostelModal');
            const viewHostelModal = document.getElementById('viewHostelModal');
            
            if (event.target == deleteModal) {
                closeModal();
            }
            
            if (event.target == addHostelModal) {
                closeAddHostelModal();
            }
            
            if (event.target == editHostelModal) {
                closeEditHostelModal();
            }
            
            if (event.target == viewHostelModal) {
                closeViewHostelModal();
            }
        }
    </script>
</body>
</html>