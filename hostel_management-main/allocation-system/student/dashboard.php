<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Check if user is student
if ($_SESSION['role'] !== 'student') {
    header("Location: /allocation-system/auth/login.php");
    exit();
}

// Get registration status and academic info
$registrationPeriod = getRegistrationPeriod();
$isRegistrationOpen = $registrationPeriod['is_open'];
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Fetch student details
$stmt = $pdo->prepare("
    SELECT u.*, 
           h.name as hostel_name, 
           r.room_number,
           b.bed_number,
           a.status as allocation_status,
           a.academic_year,
           a.semester
    FROM users u
    LEFT JOIN allocations a ON u.id = a.user_id AND a.academic_year = ? AND a.semester = ?
    LEFT JOIN rooms r ON a.room_id = r.id
    LEFT JOIN hostels h ON r.hostel_id = h.id
    LEFT JOIN beds b ON a.bed_id = b.id
    WHERE u.id = ?
");
$stmt->execute([$academicYear, $semester, $_SESSION['user_id']]);
$student = $stmt->fetch();

// Fetch announcements
$stmt = $pdo->prepare("
    SELECT * FROM announcements 
    WHERE is_active = 1
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute();
$announcements = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .gradient-header {
            background: linear-gradient(90deg, #3b82f6 0%, #2563eb 100%);
        }
    </style>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            
            <!-- Announcements Section at top removed -->
            
            <div class="max-w-6xl mx-auto">
                <!-- Two-column layout for main content -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left column - Student info and allocation -->
                    <div class="lg:col-span-2">
                        <!-- Student Profile Summary remains unchanged -->
                        
                        <!-- Registration Status Card -->
                        <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">
                                <i class="fas fa-calendar-check text-blue-500 mr-2"></i>
                                Registration Status
                            </h2>
                            
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm text-gray-600">Current Academic Year:</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($academicYear); ?></span>
                                </div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm text-gray-600">Current Semester:</span>
                                    <span class="font-medium text-gray-800">
                                        <?php echo $semester == '1' ? 'First Semester' : 'Second Semester'; ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">Registration Status:</span>
                                    <span class="font-medium <?php echo $isRegistrationOpen ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo $isRegistrationOpen ? 'Open' : 'Closed'; ?>
                                    </span>
                                </div>
                                
                                <?php if ($isRegistrationOpen): ?>
                                    <div class="mt-4">
                                        <a href="select_hostel.php" class="inline-block w-full px-4 py-2 bg-blue-600 text-white text-center rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                            <i class="fas fa-edit mr-2"></i> Apply for Accommodation
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-4 p-3 bg-yellow-50 text-yellow-800 rounded-md text-sm">
                                        <i class="fas fa-exclamation-circle mr-2"></i>
                                        Registration is currently closed. Please check back later or contact the administration for more information.
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($registrationPeriod['start_date']) && !empty($registrationPeriod['end_date'])): ?>
                                    <div class="mt-3 text-xs text-gray-500">
                                        Registration period: <?php echo date('F j, Y', strtotime($registrationPeriod['start_date'])); ?> to 
                                        <?php echo date('F j, Y', strtotime($registrationPeriod['end_date'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Hostel Allocation Card - Only show if student has an allocation -->
                        <?php if (!empty($student['hostel_name']) && !empty($student['room_number'])): ?>
                        <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
                            <h2 class="text-xl font-bold text-gray-800 mb-4">
                                <i class="fas fa-home text-green-500 mr-2"></i>
                                Your Accommodation
                            </h2>
                            
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <p class="text-sm text-gray-600 mb-1">Hostel</p>
                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($student['hostel_name']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600 mb-1">Room Number</p>
                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($student['room_number']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600 mb-1">Bed Number</p>
                                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($student['bed_number']); ?></p>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-600 mb-1">Status</p>
                                        <p class="font-medium 
                                            <?php 
                                            $statusColor = 'text-gray-800';
                                            if ($student['allocation_status'] == 'pending') $statusColor = 'text-yellow-600';
                                            if ($student['allocation_status'] == 'approved') $statusColor = 'text-green-600';
                                            if ($student['allocation_status'] == 'rejected') $statusColor = 'text-red-600';
                                            echo $statusColor;
                                            ?>">
                                            <?php echo ucfirst(htmlspecialchars($student['allocation_status'] ?? 'Unknown')); ?>
                                        </p>
                                    </div>
                                </div>
                                
                                <!-- Roommates Section -->
                                <?php
                                // Fetch roommates
                                $roommates_stmt = $pdo->prepare("
                                    SELECT u.full_name, u.index_number, b.bed_number
                                    FROM allocations a
                                    JOIN users u ON a.user_id = u.id
                                    JOIN beds b ON a.bed_id = b.id
                                    JOIN rooms r ON a.room_id = r.id
                                    WHERE r.room_number = ? 
                                    AND r.hostel_id = (SELECT hostel_id FROM rooms WHERE id = ?)
                                    AND a.academic_year = ?
                                    AND a.semester = ?
                                    AND u.id != ?
                                    AND a.status = 'approved'
                                    ORDER BY b.bed_number
                                ");
                                $roommates_stmt->execute([
                                    $student['room_number'], 
                                    $student['room_id'] ?? 0, 
                                    $academicYear, 
                                    $semester,
                                    $_SESSION['user_id']
                                ]);
                                $roommates = $roommates_stmt->fetchAll();
                                
                                if (!empty($roommates)):
                                ?>
                                <div class="mt-6 border-t border-gray-200 pt-4">
                                    <h3 class="font-semibold text-gray-800 mb-3">
                                        <i class="fas fa-users text-blue-500 mr-2"></i>
                                        Your Roommates
                                    </h3>
                                    <div class="bg-white rounded-md border border-gray-200">
                                        <ul class="divide-y divide-gray-200">
                                            <?php foreach ($roommates as $roommate): ?>
                                            <li class="p-3 flex justify-between items-center">
                                                <div>
                                                    <p class="font-medium text-gray-800"><?php echo htmlspecialchars($roommate['full_name']); ?></p>
                                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($roommate['index_number']); ?></p>
                                                </div>
                                                <div class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full">
                                                    Bed <?php echo htmlspecialchars($roommate['bed_number']); ?>
                                                </div>
                                            </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                                <?php elseif ($student['allocation_status'] == 'approved'): ?>
                                <div class="mt-6 border-t border-gray-200 pt-4">
                                    <p class="text-gray-600 text-sm italic">
                                        <i class="fas fa-info-circle text-blue-500 mr-2"></i>
                                        You don't have any roommates yet.
                                    </p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-4 p-3 bg-blue-50 text-blue-800 rounded-md text-sm">
                            <i class="fas fa-info-circle mr-2"></i>
                            This allocation is for the <?php echo htmlspecialchars($student['academic_year']); ?> academic year, 
                            <?php echo $student['semester'] == '1' ? 'First' : 'Second'; ?> Semester.
                        </div>
                        
                        <?php if ($student['allocation_status'] == 'approved'): ?>
                        <div class="mt-4">
                            <a href="print_allocation.php" class="inline-block w-full px-4 py-2 bg-green-600 text-white text-center rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                <i class="fas fa-print mr-2"></i> Print Allocation Letter
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Right column - Announcements and other info -->
                    <div class="lg:col-span-1">
                        <!-- Announcements Section -->
                        <?php if (!empty($announcements)): ?>
                        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100 mb-8">
                            <div class="gradient-header px-6 py-4 text-white">
                                <h2 class="text-lg font-bold">
                                    <i class="fas fa-bullhorn mr-2"></i>Announcements
                                </h2>
                            </div>
                            <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                                <?php foreach ($announcements as $announcement): ?>
                                <div class="p-4 hover:bg-gray-50 transition-colors">
                                    <h3 class="font-semibold text-gray-800 text-sm"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                    <p class="text-gray-600 mt-1 text-sm"><?php echo $announcement['content']; ?></p>
                                    <div class="mt-2 text-xs text-gray-500">
                                        <span><i class="far fa-clock mr-1"></i><?php echo date('F j, Y', strtotime($announcement['created_at'])); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Payment Receipt Status -->
                        <?php
                        // Check if student has any pending payment receipts
                        $receipt_stmt = $pdo->prepare("
                            SELECT COUNT(*) as pending_count 
                            FROM payment_receipts 
                            WHERE student_id = ? AND status = 'pending'
                        ");
                        $receipt_stmt->execute([$_SESSION['user_id']]);
                        $receipt_data = $receipt_stmt->fetch();
                        $pending_receipts = $receipt_data['pending_count'];
                        ?>
                        
                        <?php if ($pending_receipts > 0): ?>
                        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-yellow-200 mb-8">
                            <div class="bg-yellow-50 px-6 py-4 border-b border-yellow-200">
                                <h2 class="text-lg font-bold text-yellow-800">
                                    <i class="fas fa-receipt mr-2"></i>Payment Status
                                </h2>
                            </div>
                            <div class="p-4">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0">
                                        <i class="fas fa-clock text-yellow-500 text-xl"></i>
                                    </div>
                                    <div class="ml-3">
                                        <p class="text-sm text-gray-700">
                                            You have <span class="font-semibold"><?php echo $pending_receipts; ?></span> payment receipt(s) pending approval.
                                        </p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            The hostel manager has been notified and will review your payment soon.
                                        </p>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <a href="payment_history.php" class="text-sm text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-arrow-right mr-1"></i> View payment history
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Other right column content can go here -->
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!$isRegistrationOpen): ?>
    <script>
        // Disable registration-related links when registration is closed
        document.addEventListener('DOMContentLoaded', function() {
            const disabledLinks = document.querySelectorAll('.cursor-not-allowed');
            disabledLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('Registration is currently closed. Please check back during the registration period.');
                });
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>