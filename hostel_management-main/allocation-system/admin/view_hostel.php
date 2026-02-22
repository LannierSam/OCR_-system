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

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if hostel ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Hostel ID is required.";
    header("Location: hostels.php");
    exit();
}

$hostelId = $_GET['id'];

// Fetch hostel details
$stmt = $pdo->prepare("
    SELECT h.*, 
           (SELECT COUNT(*) FROM rooms WHERE hostel_id = h.id) as room_count,
           (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id WHERE r.hostel_id = h.id) as bed_count,
           (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id JOIN allocations a ON b.id = a.bed_id 
            WHERE r.hostel_id = h.id AND a.academic_year = ? AND a.semester = ?) as allocated_beds
    FROM hostels h
    WHERE h.id = ?
");
$stmt->execute([$academicYear, $semester, $hostelId]);
$hostel = $stmt->fetch();

if (!$hostel) {
    $_SESSION['error'] = "Hostel not found.";
    header("Location: hostels.php");
    exit();
}

// Fetch rooms in this hostel with bed counts and occupancy
// Update the room query to include gender
$stmt = $pdo->prepare("
    SELECT r.*, r.gender as room_gender,
           (SELECT COUNT(*) FROM beds WHERE room_id = r.id) as bed_count,
           (SELECT COUNT(*) FROM beds b JOIN allocations a ON b.id = a.bed_id 
            WHERE b.room_id = r.id AND a.academic_year = ? AND a.semester = ?) as allocated_beds
    FROM rooms r
    WHERE r.hostel_id = ?
    ORDER BY r.room_number
");
$stmt->execute([$academicYear, $semester, $hostelId]);
$rooms = $stmt->fetchAll();

// Get floor statistics
$floorStats = [];
foreach ($rooms as $room) {
    $floor = $room['floor_number'];
    if (!isset($floorStats[$floor])) {
        $floorStats[$floor] = [
            'rooms' => 0,
            'beds' => 0,
            'allocated' => 0
        ];
    }
    $floorStats[$floor]['rooms']++;
    $floorStats[$floor]['beds'] += $room['bed_count'];
    $floorStats[$floor]['allocated'] += $room['allocated_beds'];
}
ksort($floorStats); // Sort by floor number
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Hostel - Admin Dashboard</title>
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
                <h1 class="text-2xl font-bold text-center">Hostel Details</h1>
                <p class="text-center text-blue-100 mt-2"><?php echo htmlspecialchars($hostel['name']); ?> - <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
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
                <a href="hostels.php" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Hostels
                </a>
                <div class="flex space-x-3">
                    <a href="edit_hostel.php?id=<?php echo $hostel['id']; ?>" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">
                        <i class="fas fa-edit mr-2"></i> Edit Hostel
                    </a>
                    <a href="manage_rooms.php?hostel_id=<?php echo $hostel['id']; ?>" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        <i class="fas fa-door-open mr-2"></i> Manage Rooms
                    </a>
                </div>
            </div>
            
            <!-- Hostel Overview -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Hostel Overview</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600">Name:</p>
                            <p class="text-lg font-medium"><?php echo htmlspecialchars($hostel['name']); ?></p>
                        </div>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600">Gender:</p>
                            <p class="inline-flex px-3 py-1 text-sm font-semibold rounded-full <?php echo $hostel['gender'] == 'male' ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800'; ?>">
                                <?php echo ucfirst(htmlspecialchars($hostel['gender'])); ?>
                            </p>
                        </div>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600">Price per Semester:</p>
                            <p class="text-lg font-medium">GH₵ <?php echo number_format($hostel['price_per_semester'], 2); ?></p>
                        </div>
                    </div>
                    <div>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600">Total Rooms:</p>
                            <p class="text-lg font-medium"><?php echo $hostel['room_count']; ?> / <?php echo $hostel['total_rooms']; ?></p>
                        </div>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600">Total Beds:</p>
                            <p class="text-lg font-medium"><?php echo $hostel['bed_count']; ?> (<?php echo $hostel['beds_per_room']; ?> per room)</p>
                        </div>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600">Occupancy Rate:</p>
                            <?php 
                                $occupancyRate = $hostel['bed_count'] > 0 ? ($hostel['allocated_beds'] / $hostel['bed_count']) * 100 : 0;
                                $colorClass = $occupancyRate < 50 ? 'text-green-600' : ($occupancyRate < 80 ? 'text-yellow-600' : 'text-red-600');
                            ?>
                            <p class="text-lg font-medium <?php echo $colorClass; ?>">
                                <?php echo $hostel['allocated_beds']; ?> / <?php echo $hostel['bed_count']; ?> 
                                (<?php echo number_format($occupancyRate, 1); ?>%)
                            </p>
                            <div class="w-full bg-gray-200 rounded-full h-2 mt-1">
                                <div class="<?php echo $colorClass == 'text-green-600' ? 'bg-green-500' : ($colorClass == 'text-yellow-600' ? 'bg-yellow-500' : 'bg-red-500'); ?> h-2 rounded-full" style="width: <?php echo min($occupancyRate, 100); ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Floor Statistics -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Floor Statistics</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <?php foreach ($floorStats as $floor => $stats): ?>
                        <?php 
                            $floorOccupancy = $stats['beds'] > 0 ? ($stats['allocated'] / $stats['beds']) * 100 : 0;
                            $colorClass = $floorOccupancy < 50 ? 'border-green-500' : ($floorOccupancy < 80 ? 'border-yellow-500' : 'border-red-500');
                        ?>
                        <div class="border rounded-lg p-4 <?php echo $colorClass; ?> border-l-4">
                            <h3 class="font-semibold text-gray-800">Floor <?php echo $floor; ?></h3>
                            <div class="mt-2 grid grid-cols-2 gap-2 text-sm">
                                <div>
                                    <p class="text-gray-600">Rooms:</p>
                                    <p class="font-medium"><?php echo $stats['rooms']; ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-600">Beds:</p>
                                    <p class="font-medium"><?php echo $stats['beds']; ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-600">Occupied:</p>
                                    <p class="font-medium"><?php echo $stats['allocated']; ?></p>
                                </div>
                                <div>
                                    <p class="text-gray-600">Occupancy:</p>
                                    <p class="font-medium"><?php echo number_format($floorOccupancy, 1); ?>%</p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <!-- Rooms Table -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-xl font-semibold text-gray-800 mb-4 pb-2 border-b">Rooms</h2>
                // In the rooms table display section, add a column for gender
                <table id="roomsTable" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Room Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Floor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gender</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Beds</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Occupancy</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($rooms as $room): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($room['room_number']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $room['floor_number']; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    ₦<?php echo number_format($room['price'], 2); ?>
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <a href="room_details.php?id=<?php echo $room['id']; ?>" class="text-blue-600 hover:text-blue-900" title="View Room Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit_room.php?id=<?php echo $room['id']; ?>" class="text-indigo-600 hover:text-indigo-900" title="Edit Room">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="manage_beds.php?room_id=<?php echo $room['id']; ?>" class="text-green-600 hover:text-green-900" title="Manage Beds">
                                            <i class="fas fa-bed"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($rooms)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-4 text-center text-gray-500">No rooms found in this hostel. Click "Manage Rooms" to add rooms.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
    </script>
</body>
</html>