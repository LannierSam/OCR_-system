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

// Check if student ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Student ID is required.";
    header("Location: students.php");
    exit();
}

$studentId = intval($_GET['id']);

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Fetch student data
$stmt = $pdo->prepare("
    SELECT u.*
    FROM users u
    WHERE u.id = ? AND u.role = 'student'
");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    $_SESSION['error'] = "Student not found.";
    header("Location: students.php");
    exit();
}

// Fetch current allocation
$stmt = $pdo->prepare("
    SELECT a.*, 
           r.room_number, 
           h.name as hostel_name,
           b.bed_number,
           h.price_per_semester
    FROM allocations a
    JOIN beds b ON a.bed_id = b.id
    JOIN rooms r ON b.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE a.user_id = ? AND a.academic_year = ? AND a.semester = ?
    ORDER BY a.created_at DESC
    LIMIT 1
");
$stmt->execute([$studentId, $academicYear, $semester]);
$allocation = $stmt->fetch();

// Fetch payment receipts
$stmt = $pdo->prepare("
    SELECT * FROM receipts
    WHERE user_id = ? AND academic_year = ? AND semester = ?
    ORDER BY created_at DESC
");
$stmt->execute([$studentId, $academicYear, $semester]);
$receipts = $stmt->fetchAll();

// Fetch maintenance requests
$stmt = $pdo->prepare("
    SELECT mr.*, r.room_number, h.name as hostel_name
    FROM maintenance_requests mr
    JOIN rooms r ON mr.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE mr.user_id = ?
    ORDER BY mr.created_at DESC
");
$stmt->execute([$studentId]);
$maintenanceRequests = $stmt->fetchAll();

// Fetch allocation history
$stmt = $pdo->prepare("
    SELECT a.*, 
           r.room_number, 
           h.name as hostel_name,
           b.bed_number,
           a.academic_year,
           a.semester
    FROM allocations a
    JOIN beds b ON a.bed_id = b.id
    JOIN rooms r ON b.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE a.user_id = ?
    ORDER BY a.academic_year DESC, a.semester DESC, a.created_at DESC
");
$stmt->execute([$studentId]);
$allocationHistory = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Details - Admin Dashboard</title>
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
                <h1 class="text-2xl font-bold text-center">Student Profile</h1>
                <p class="text-center text-blue-100 mt-2">Viewing details for <?php echo htmlspecialchars($student['full_name']); ?></p>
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
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Student Profile Card -->
                <div class="md:col-span-1">
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="bg-blue-50 p-6 flex flex-col items-center border-b border-gray-200">
                            <div class="w-32 h-32 rounded-full overflow-hidden mb-4 border-4 border-white shadow-md">
                                <img src="<?php echo !empty($student['profile_picture']) && $student['profile_picture'] != 'default.png' ? '../uploads/profile_pictures/' . $student['profile_picture'] : '../assets/images/default-avatar.png'; ?>" 
                                     alt="Profile Picture" class="w-full h-full object-cover">
                            </div>
                            <h2 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($student['full_name']); ?></h2>
                            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($student['index_number']); ?></p>
                            <div class="mt-2">
                                <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                                    Level <?php echo $student['level']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Personal Information</h3>
                            
                            <div class="space-y-3">
                                <div>
                                    <p class="text-sm text-gray-600">Email Address</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['email']); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Program</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['program']); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Level</p>
                                    <p class="font-medium"><?php echo $student['level']; ?></p>
                                </div>
                                
                                <!-- Parent Information -->
                                <div>
                                    <p class="text-sm text-gray-600">Parent/Guardian Name</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['parent_name'] ?? 'Not provided'); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Parent Contact</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['parent_contact'] ?? 'Not provided'); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Mobile Number</p>
                                    <p class="font-medium"><?php echo htmlspecialchars($student['mobile_number'] ?? 'Not provided'); ?></p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Account Status</p>
                                    <p class="font-medium">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php echo $student['is_verified'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $student['is_verified'] ? 'Verified' : 'Not Verified'; ?>
                                        </span>
                                    </p>
                                </div>
                                
                                <div>
                                    <p class="text-sm text-gray-600">Registered On</p>
                                    <p class="font-medium"><?php echo date('F j, Y', strtotime($student['created_at'])); ?></p>
                                </div>
                            </div>
                            
                            <div class="mt-6">
                                <button id="editStudentBtn" class="w-full bg-gray-100 text-gray-700 py-2 px-4 rounded text-center hover:bg-gray-200">
                                    <i class="fas fa-edit mr-2"></i> Edit
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Current Allocation and Details -->
                <div class="md:col-span-2">
                    <!-- Current Allocation -->
                    <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Current Allocation (<?php echo $academicYear; ?>, Semester <?php echo $semester; ?>)</h3>
                        
                        <?php if ($allocation): ?>
                            <div class="bg-blue-50 rounded-lg p-4 mb-4 border border-blue-100">
                                <div class="flex flex-col md:flex-row justify-between">
                                    <div>
                                        <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($allocation['hostel_name']); ?></h4>
                                        <p class="text-gray-600">Room <?php echo htmlspecialchars($allocation['room_number']); ?>, Bed <?php echo $allocation['bed_number']; ?></p>
                                    </div>
                                    <div class="mt-2 md:mt-0">
                                        <span class="px-3 py-1 rounded-full text-sm font-semibold
                                            <?php echo $allocation['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                                ($allocation['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                            <?php echo ucfirst($allocation['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600">Allocation Date</p>
                                        <p class="font-medium"><?php echo date('F j, Y', strtotime($allocation['created_at'])); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Semester Fee</p>
                                        <p class="font-medium">GH₵ <?php echo number_format($allocation['price_per_semester'], 2); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600">Payment Status</p>
                                        <p class="font-medium">
                                            <?php 
                                            $paymentStatus = 'Unpaid';
                                            $statusClass = 'bg-red-100 text-red-800';
                                            
                                            foreach ($receipts as $receipt) {
                                                if ($receipt['status'] == 'approved') {
                                                    $paymentStatus = 'Paid';
                                                    $statusClass = 'bg-green-100 text-green-800';
                                                    break;
                                                } else if ($receipt['status'] == 'pending') {
                                                    $paymentStatus = 'Pending Verification';
                                                    $statusClass = 'bg-yellow-100 text-yellow-800';
                                                    break;
                                                }
                                            }
                                            ?>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $statusClass; ?>">
                                                <?php echo $paymentStatus; ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <div class="mt-4 flex justify-end space-x-2">
                                    <a href="room_details.php?id=<?php echo $allocation['room_id']; ?>" class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-door-open mr-1"></i> View Room
                                    </a>
                                    <a href="allocations.php?student_id=<?php echo $studentId; ?>" class="text-indigo-600 hover:text-indigo-800">
                                        <i class="fas fa-exchange-alt mr-1"></i> Manage Allocation
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="bg-gray-50 rounded-lg p-6 text-center border border-gray-200">
                                <i class="fas fa-home text-gray-400 text-4xl mb-3"></i>
                                <p class="text-gray-600">No active allocation for the current semester.</p>
                                <a href="allocations.php?action=new&student_id=<?php echo $studentId; ?>" class="mt-3 inline-block px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                    <i class="fas fa-plus mr-2"></i> Create Allocation
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Tabs for different sections -->
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="border-b border-gray-200">
                            <nav class="flex -mb-px">
                                <button onclick="showTab('history')" id="history-tab" class="tab-button text-blue-600 border-blue-500 px-6 py-4 text-sm font-medium border-b-2">
                                    <i class="fas fa-history mr-2"></i> Allocation History
                                </button>
                                <button onclick="showTab('payments')" id="payments-tab" class="tab-button text-gray-500 hover:text-gray-700 px-6 py-4 text-sm font-medium border-b-2 border-transparent">
                                    <i class="fas fa-receipt mr-2"></i> Payments
                                </button>
                                <button onclick="showTab('maintenance')" id="maintenance-tab" class="tab-button text-gray-500 hover:text-gray-700 px-6 py-4 text-sm font-medium border-b-2 border-transparent">
                                    <i class="fas fa-tools mr-2"></i> Maintenance Requests
                                </button>
                            </nav>
                        </div>
                        
                        <!-- Allocation History Tab -->
                        <div id="history-content" class="tab-content p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Allocation History</h3>
                            
                            <?php if (!empty($allocationHistory)): ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Year</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Semester</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hostel</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Room/Bed</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($allocationHistory as $history): ?>
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                        <?php echo htmlspecialchars($history['academic_year']); ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        Semester <?php echo $history['semester']; ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        <?php echo htmlspecialchars($history['hostel_name']); ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        Room <?php echo htmlspecialchars($history['room_number']); ?>, Bed <?php echo $history['bed_number']; ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                            <?php echo $history['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                                                ($history['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                                            <?php echo ucfirst($history['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        <?php echo date('M j, Y', strtotime($history['created_at'])); ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="bg-gray-50 rounded-lg p-6 text-center border border-gray-200">
                                    <p class="text-gray-600">No allocation history found for this student.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Payments Tab -->
                        <div id="payments-content" class="tab-content p-6 hidden">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Payment Receipts</h3>
                            
                            <?php if (!empty($receipts)): ?>
                                <div class="space-y-4">
                                    <?php foreach ($receipts as $receipt): ?>
                                        <div class="border rounded-lg overflow-hidden">
                                            <div class="flex justify-between items-center p-4 bg-gray-50 border-b">
                                                <div>
                                                    <span class="text-sm font-medium text-gray-900">Receipt #<?php echo $receipt['id']; ?></span>
                                                    <span class="ml-2 text-sm text-gray-500"><?php echo date('F j, Y', strtotime($receipt['created_at'])); ?></span>
                                                </div>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php echo $receipt['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                                        ($receipt['status'] == 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'); ?>">
                                                    <?php echo ucfirst($receipt['status']); ?>
                                                </span>
                                            </div>
                                            <div class="p-4">
                                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                                    <div>
                                                        <p class="text-sm text-gray-600">Amount Paid</p>
                                                        <p class="font-medium">GH₵ <?php echo number_format($receipt['amount'], 2); ?></p>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-gray-600">Academic Year</p>
                                                        <p class="font-medium"><?php echo htmlspecialchars($receipt['academic_year']); ?></p>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm text-gray-600">Semester</p>
                                                        <p class="font-medium">Semester <?php echo $receipt['semester']; ?></p>
                                                    </div>
                                                </div>
                                                
                                                <div class="flex justify-between items-center">
                                                    <a href="../uploads/receipts/<?php echo $receipt['file_path']; ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                                        <i class="fas fa-file-alt mr-1"></i> View Receipt
                                                    </a>
                                                    
                                                    <?php if ($receipt['status'] == 'pending'): ?>
                                                        <div class="flex space-x-2">
                                                            <a href="receipts.php?approve=<?php echo $receipt['id']; ?>&student_id=<?php echo $studentId; ?>" class="px-3 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                                                <i class="fas fa-check mr-1"></i> Approve
                                                            </a>
                                                            <a href="receipts.php?reject=<?php echo $receipt['id']; ?>&student_id=<?php echo $studentId; ?>" class="px-3 py-1 bg-red-100 text-red-800 rounded hover:bg-red-200">
                                                                <i class="fas fa-times mr-1"></i> Reject
                                                            </a>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="bg-gray-50 rounded-lg p-6 text-center border border-gray-200">
                                    <p class="text-gray-600">No payment receipts found for this student.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Maintenance Requests Tab -->
                        <div id="maintenance-content" class="tab-content p-6 hidden">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Maintenance Requests</h3>
                            
                            <?php if (!empty($maintenanceRequests)): ?>
                                <div class="space-y-4">
                                    <?php foreach ($maintenanceRequests as $request): ?>
                                        <div class="border rounded-lg overflow-hidden">
                                            <div class="flex justify-between items-center p-4 bg-gray-50 border-b">
                                                <div>
                                                    <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($request['issue_type']); ?></span>
                                                    <span class="ml-2 text-sm text-gray-500"><?php echo date('F j, Y', strtotime($request['created_at'])); ?></span>
                                                </div>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                    <?php echo $request['status'] == 'completed' ? 'bg-green-100 text-green-800' : 
                                                        ($request['status'] == 'in_progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                                </span>
                                            </div>
                                            <div class="p-4">
                                                <div class="mb-4">
                                                    <p class="text-sm text-gray-600 mb-1">Location</p>
                                                    <p class="font-medium"><?php echo htmlspecialchars($request['hostel_name']); ?>, Room <?php echo htmlspecialchars($request['room_number']); ?></p>
                                                </div>
                                                
                                                <div class="mb-4">
                                                    <p class="text-sm text-gray-600 mb-1">Description</p>
                                                    <p class="text-gray-800"><?php echo nl2br(htmlspecialchars($request['description'])); ?></p>
                                                </div>
                                                
                                                <div class="flex justify-end space-x-2">
                                                    <?php if ($request['status'] == 'pending'): ?>
                                                        <a href="maintenance.php?progress=<?php echo $request['id']; ?>&student_id=<?php echo $studentId; ?>" class="px-3 py-1 bg-blue-100 text-blue-800 rounded hover:bg-blue-200">
                                                            <i class="fas fa-tools mr-1"></i> Mark In Progress
                                                        </a>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($request['status'] != 'completed'): ?>
                                                        <a href="maintenance.php?complete=<?php echo $request['id']; ?>&student_id=<?php echo $studentId; ?>" class="px-3 py-1 bg-green-100 text-green-800 rounded hover:bg-green-200">
                                                            <i class="fas fa-check mr-1"></i> Mark Completed
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="bg-gray-50 rounded-lg p-6 text-center border border-gray-200">
                                    <p class="text-gray-600">No maintenance requests found for this student.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.add('hidden');
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('text-blue-600', 'border-blue-500');
                button.classList.add('text-gray-500', 'border-transparent');
            });
            
            // Show the selected tab content
            document.getElementById(tabName + '-content').classList.remove('hidden');
            
            // Add active class to the selected tab button
            document.getElementById(tabName + '-tab').classList.remove('text-gray-500', 'border-transparent');
            document.getElementById(tabName + '-tab').classList.add('text-blue-600', 'border-blue-500');
        }

        // Edit Student Modal Functionality
        document.getElementById('editStudentBtn').addEventListener('click', function() {
            document.getElementById('editStudentModal').classList.remove('hidden');
        });

        function closeEditModal() {
            document.getElementById('editStudentModal').classList.add('hidden');
        }

        // Close modal when clicking outside
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('editStudentModal');
            if (event.target === modal) {
                closeEditModal();
            }
        });
    </script>

    <!-- Edit Student Modal -->
    <div id="editStudentModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-2/3 lg:w-1/2 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center border-b pb-4 mb-4">
                <h3 class="text-xl font-semibold text-gray-800">Edit Student Details</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form action="update_student.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="full_name" class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="index_number" class="block text-sm font-medium text-gray-700 mb-1">Index Number</label>
                        <input type="text" id="index_number" name="index_number" value="<?php echo htmlspecialchars($student['index_number']); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="program" class="block text-sm font-medium text-gray-700 mb-1">Program</label>
                        <input type="text" id="program" name="program" value="<?php echo htmlspecialchars($student['program']); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="level" class="block text-sm font-medium text-gray-700 mb-1">Level</label>
                        <select id="level" name="level" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <?php for ($i = 100; $i <= 400; $i += 100): ?>
                                <option value="<?php echo $i; ?>" <?php echo $student['level'] == $i ? 'selected' : ''; ?>><?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="mobile_number" class="block text-sm font-medium text-gray-700 mb-1">Mobile Number</label>
                        <input type="text" id="mobile_number" name="mobile_number" value="<?php echo htmlspecialchars($student['mobile_number'] ?? ''); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="parent_name" class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name</label>
                        <input type="text" id="parent_name" name="parent_name" value="<?php echo htmlspecialchars($student['parent_name'] ?? ''); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="parent_contact" class="block text-sm font-medium text-gray-700 mb-1">Parent Contact</label>
                        <input type="text" id="parent_contact" name="parent_contact" value="<?php echo htmlspecialchars($student['parent_contact'] ?? ''); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <div>
                        <label for="profile_picture" class="block text-sm font-medium text-gray-700 mb-1">Profile Picture</label>
                        <input type="file" id="profile_picture" name="profile_picture" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                        <p class="text-xs text-gray-500 mt-1">Leave empty to keep current picture</p>
                    </div>
                    
                    <div>
                        <label for="is_verified" class="block text-sm font-medium text-gray-700 mb-1">Account Status</label>
                        <select id="is_verified" name="is_verified" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            <option value="1" <?php echo $student['is_verified'] ? 'selected' : ''; ?>>Verified</option>
                            <option value="0" <?php echo !$student['is_verified'] ? 'selected' : ''; ?>>Not Verified</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

