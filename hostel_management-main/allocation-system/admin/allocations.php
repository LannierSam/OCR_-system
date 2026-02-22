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

// Handle allocation deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $allocationId = $_GET['delete'];
    
    try {
        // Get bed information before deleting
        $stmt = $pdo->prepare("
            SELECT b.id as bed_id, b.room_id, r.hostel_id 
            FROM allocations a
            JOIN beds b ON a.bed_id = b.id
            JOIN rooms r ON b.room_id = r.id
            WHERE a.id = ?
        ");
        $stmt->execute([$allocationId]);
        $bedInfo = $stmt->fetch();
        
        if ($bedInfo) {
            // Begin transaction
            $pdo->beginTransaction();
            
            // Delete the allocation
            $stmt = $pdo->prepare("DELETE FROM allocations WHERE id = ?");
            $result = $stmt->execute([$allocationId]);
            
            // Update bed status to available
            $stmt = $pdo->prepare("UPDATE beds SET status = 'available' WHERE id = ?");
            $stmt->execute([$bedInfo['bed_id']]);
            
            // Check if room needs status update
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as occupied_beds 
                FROM beds b
                JOIN allocations a ON b.id = a.bed_id
                WHERE b.room_id = ?
            ");
            $stmt->execute([$bedInfo['room_id']]);
            $occupiedBeds = $stmt->fetchColumn();
            
            if ($occupiedBeds == 0) {
                // No more occupied beds, update room status
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                $stmt->execute([$bedInfo['room_id']]);
            }
            
            $pdo->commit();
            $_SESSION['success'] = "Allocation deleted successfully.";
        } else {
            $_SESSION['error'] = "Allocation not found.";
        }
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error deleting allocation: " . $e->getMessage();
    }
    
    header("Location: allocations.php");
    exit();
}

// Process reallocation if form is submitted
if (isset($_POST['reallocate'])) {
    $allocationId = intval($_POST['allocation_id']);
    $newBedId = intval($_POST['new_bed_id']);
    $userId = intval($_POST['user_id']);
    
    if ($allocationId > 0 && $newBedId > 0) {
        try {
            // Get current bed information
            $stmt = $pdo->prepare("
                SELECT b.id as bed_id, b.room_id 
                FROM allocations a
                JOIN beds b ON a.bed_id = b.id
                WHERE a.id = ?
            ");
            $stmt->execute([$allocationId]);
            $currentBed = $stmt->fetch();
            
            // Check if new bed is available
            $stmt = $pdo->prepare("SELECT status, room_id FROM beds WHERE id = ?");
            $stmt->execute([$newBedId]);
            $newBed = $stmt->fetch();
            
            if ($newBed && $newBed['status'] === 'available') {
                // Begin transaction
                $pdo->beginTransaction();
                
                // Update the allocation
                $stmt = $pdo->prepare("UPDATE allocations SET bed_id = ? WHERE id = ?");
                $stmt->execute([$newBedId, $allocationId]);
                
                // Update old bed status
                $stmt = $pdo->prepare("UPDATE beds SET status = 'available' WHERE id = ?");
                $stmt->execute([$currentBed['bed_id']]);
                
                // Update new bed status
                $stmt = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = ?");
                $stmt->execute([$newBedId]);
                
                // Check if old room needs status update
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as occupied_beds 
                    FROM beds b
                    JOIN allocations a ON b.id = a.bed_id
                    WHERE b.room_id = ?
                ");
                $stmt->execute([$currentBed['room_id']]);
                $occupiedBeds = $stmt->fetchColumn();
                
                if ($occupiedBeds == 0) {
                    // No more occupied beds, update room status
                    $stmt = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
                    $stmt->execute([$currentBed['room_id']]);
                }
                
                // Update new room status
                $stmt = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
                $stmt->execute([$newBed['room_id']]);
                
                $pdo->commit();
                $_SESSION['success'] = "Student reallocated successfully.";
            } else {
                $_SESSION['error'] = "Selected bed is not available.";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error reallocating student: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Invalid allocation or bed ID.";
    }
    
    header("Location: allocations.php");
    exit();
}

// Get filter parameters
$hostelFilter = isset($_GET['hostel']) ? $_GET['hostel'] : '';
$studentFilter = isset($_GET['student']) ? $_GET['student'] : '';

// Build the query with filters
$query = "
    SELECT a.*, 
           u.id as user_id, u.full_name as student_name, u.email, u.index_number as matric_number,
           b.id as bed_id, b.bed_number, b.status as bed_status,
           r.id as room_id, r.room_number, r.floor_number, r.status as room_status,
           h.id as hostel_id, h.name as hostel_name, h.gender as hostel_gender
    FROM allocations a
    JOIN users u ON a.user_id = u.id
    JOIN beds b ON a.bed_id = b.id
    JOIN rooms r ON b.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE a.academic_year = ? AND a.semester = ?
";
$params = [$academicYear, $semester];

if (!empty($hostelFilter)) {
    $query .= " AND h.id = ?";
    $params[] = $hostelFilter;
}

if (!empty($studentFilter)) {
    $query .= " AND (u.full_name LIKE ? OR u.index_number LIKE ?)";
    $params[] = "%$studentFilter%";
    $params[] = "%$studentFilter%";
}

$query .= " ORDER BY h.name, r.room_number, b.bed_number";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$allocations = $stmt->fetchAll();

// Get all hostels for filter dropdown
$stmt = $pdo->prepare("SELECT id, name FROM hostels ORDER BY name");
$stmt->execute();
$hostels = $stmt->fetchAll();

// Calculate statistics
$totalAllocations = count($allocations);
$maleAllocations = 0;
$femaleAllocations = 0;

foreach ($allocations as $allocation) {
    if ($allocation['hostel_gender'] == 'male') $maleAllocations++;
    if ($allocation['hostel_gender'] == 'female') $femaleAllocations++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Allocations - Admin Dashboard</title>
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
                <h1 class="text-2xl font-bold text-center">Manage Student Allocations</h1>
                <p class="text-center text-blue-100 mt-2">View and manage all student allocations for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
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
            
            <!-- Allocation Statistics -->
            <div class="mb-8 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Total Allocations</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $totalAllocations; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-users text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Male Students</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $maleAllocations; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-male text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-pink-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Female Students</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $femaleAllocations; ?></p>
                        </div>
                        <div class="bg-pink-100 p-3 rounded-full">
                            <i class="fas fa-female text-pink-500 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Filter Allocations</h2>
                <form action="allocations.php" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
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
                        <label for="student" class="block text-sm font-medium text-gray-700 mb-1">Student Name/Index Numbers</label>
                        <input type="text" id="student" name="student" value="<?php echo htmlspecialchars($studentFilter); ?>" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50" placeholder="Search by name or index number">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-filter mr-2"></i> Apply Filters
                        </button>
                        <a href="allocations.php" class="ml-2 px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                            <i class="fas fa-times mr-2"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Allocations Table -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Student Allocations</h2>
                </div>
                
                <div class="overflow-x-auto">
                    <table id="allocationsTable" class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hostel</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Room</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bed</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Allocation Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($allocations as $allocation): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($allocation['student_name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($allocation['matric_number']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo htmlspecialchars($allocation['hostel_name']); ?></div>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $allocation['hostel_gender'] == 'male' ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800'; ?>">
                                            <?php echo ucfirst(htmlspecialchars($allocation['hostel_gender'])); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Room <?php echo htmlspecialchars($allocation['room_number']); ?></div>
                                        <div class="text-sm text-gray-500">Floor <?php echo htmlspecialchars($allocation['floor_number']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">Bed <?php echo htmlspecialchars($allocation['bed_number']); ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('M d, Y', strtotime($allocation['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="openReallocateModal(<?php echo $allocation['id']; ?>, <?php echo $allocation['user_id']; ?>, '<?php echo htmlspecialchars($allocation['student_name']); ?>', '<?php echo htmlspecialchars($allocation['hostel_name']); ?>', '<?php echo htmlspecialchars($allocation['room_number']); ?>', <?php echo $allocation['bed_number']; ?>)" class="text-indigo-600 hover:text-indigo-900 mr-3">
                                            <i class="fas fa-exchange-alt"></i> Change Room
                                        </button>
                                        <a href="allocations.php?delete=<?php echo $allocation['id']; ?>" onclick="return confirm('Are you sure you want to delete this allocation? The student will lose their room.')" class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Reallocate Modal -->
            <div id="reallocateModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
                <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 shadow-lg rounded-md bg-white">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Change Student Room</h3>
                        <button type="button" onclick="closeReallocateModal()" class="text-gray-400 hover:text-gray-500">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div id="studentInfo" class="mb-4 p-4 bg-blue-50 rounded-lg">
                        <h4 class="font-medium text-blue-800 mb-2">Current Allocation</h4>
                        <p class="text-blue-700">
                            <span id="currentStudentName" class="font-semibold"></span> is currently in 
                            <span id="currentHostelName"></span>, Room <span id="currentRoomNumber"></span>, 
                            Bed <span id="currentBedNumber"></span>
                        </p>
                    </div>
                    
                    <form method="POST" action="">
                        <input type="hidden" id="allocation_id" name="allocation_id">
                        <input type="hidden" id="user_id" name="user_id">
                        
                        <div class="mb-4">
                            <label for="new_hostel_id" class="block text-gray-700 font-medium mb-2">Select New Hostel</label>
                            <select id="new_hostel_id" class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" onchange="loadRooms()">
                                <option value="">Select Hostel</option>
                                <?php foreach ($hostels as $hostel): ?>
                                    <option value="<?php echo $hostel['id']; ?>"><?php echo htmlspecialchars($hostel['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="new_room_id" class="block text-gray-700 font-medium mb-2">Select New Room</label>
                            <select id="new_room_id" class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" onchange="loadBeds()" disabled>
                                <option value="">Select Room</option>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="new_bed_id" class="block text-gray-700 font-medium mb-2">Select New Bed</label>
                            <select id="new_bed_id" name="new_bed_id" class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required disabled>
                                <option value="">Select Bed</option>
                            </select>
                        </div>
                        
                        <div class="flex justify-end">
                            <button type="button" onclick="closeReallocateModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300 mr-2">
                                Cancel
                            </button>
                            <button type="submit" name="reallocate" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                Change Room
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add jQuery and DataTables JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#allocationsTable').DataTable({
                "pageLength": 25,
                "order": [[1, 'asc'], [2, 'asc'], [3, 'asc']]
            });
        });
        
        function openReallocateModal(allocationId, userId, studentName, hostelName, roomNumber, bedNumber) {
            document.getElementById('allocation_id').value = allocationId;
            document.getElementById('user_id').value = userId;
            document.getElementById('currentStudentName').textContent = studentName;
            document.getElementById('currentHostelName').textContent = hostelName;
            document.getElementById('currentRoomNumber').textContent = roomNumber;
            document.getElementById('currentBedNumber').textContent = bedNumber;
            
            document.getElementById('reallocateModal').classList.remove('hidden');
        }
        
        function closeReallocateModal() {
            document.getElementById('reallocateModal').classList.add('hidden');
        }
        
        function loadRooms() {
            const hostelId = document.getElementById('new_hostel_id').value;
            const roomSelect = document.getElementById('new_room_id');
            const bedSelect = document.getElementById('new_bed_id');
            
            // Reset room and bed selects
            roomSelect.innerHTML = '<option value="">Select Room</option>';
            bedSelect.innerHTML = '<option value="">Select Bed</option>';
            
            if (hostelId) {
                roomSelect.disabled = true;
                bedSelect.disabled = true;
                
                // Fetch available rooms for the selected hostel
                fetch(`../api/get_available_rooms.php?hostel_id=${hostelId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.rooms && data.rooms.length > 0) {
                            data.rooms.forEach(room => {
                                const option = document.createElement('option');
                                option.value = room.id;
                                option.textContent = `Room ${room.room_number} (Floor ${room.floor_number})`;
                                roomSelect.appendChild(option);
                            });
                            roomSelect.disabled = false;
                        } else {
                            roomSelect.innerHTML = '<option value="">No available rooms</option>';
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching rooms:', error);
                        roomSelect.innerHTML = '<option value="">Error loading rooms</option>';
                    });
            } else {
                roomSelect.disabled = true;
                bedSelect.disabled = true;
            }
        }
        
        function loadBeds() {
            const roomId = document.getElementById('new_room_id').value;
            const bedSelect = document.getElementById('new_bed_id');
            
            // Reset bed select
            bedSelect.innerHTML = '<option value="">Select Bed</option>';
            
            if (roomId) {
                bedSelect.disabled = true;
                
                // Fetch available beds for the selected room
                fetch(`../api/get_available_beds.php?room_id=${roomId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.beds && data.beds.length > 0) {
                            data.beds.forEach(bed => {
                                const option = document.createElement('option');
                                option.value = bed.id;
                                option.textContent = `Bed ${bed.bed_number}`;
                                bedSelect.appendChild(option);
                            });
                            bedSelect.disabled = false;
                        } else {
                            bedSelect.innerHTML = '<option value="">No available beds</option>';
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching beds:', error);
                        bedSelect.innerHTML = '<option value="">Error loading beds</option>';
                    });
            } else {
                bedSelect.disabled = true;
            }
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>
