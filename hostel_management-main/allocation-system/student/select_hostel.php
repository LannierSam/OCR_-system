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

// Check if registration is open
if (!isRegistrationOpen()) {
    $_SESSION['error'] = "Registration is currently closed. Please try again during the registration period.";
    header("Location: dashboard.php");
    exit();
}

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if student already has an allocation for this academic year and semester
$stmt = $pdo->prepare("
    SELECT a.* FROM allocations a
    WHERE a.user_id = ? AND a.academic_year = ? AND a.semester = ?
");
$stmt->execute([$_SESSION['user_id'], $academicYear, $semester]);
$existingAllocation = $stmt->fetch();

if ($existingAllocation) {
    $_SESSION['error'] = "You already have a hostel allocation for this academic year and semester.";
    header("Location: dashboard.php");
    exit();
}

// Fetch available hostels
$stmt = $pdo->prepare("
    SELECT h.*, 
           (SELECT COUNT(*) FROM rooms r WHERE r.hostel_id = h.id) as total_rooms,
           (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id WHERE r.hostel_id = h.id) as total_beds,
           (SELECT COUNT(*) FROM allocations a JOIN rooms r ON a.room_id = r.id WHERE r.hostel_id = h.id AND a.academic_year = ? AND a.semester = ?) as allocated_beds
    FROM hostels h
    WHERE h.gender = ? OR h.gender = 'mixed'
    ORDER BY h.name
");

// Get student gender from the database
$studentStmt = $pdo->prepare("SELECT gender FROM users WHERE id = ?");
$studentStmt->execute([$_SESSION['user_id']]);
$studentData = $studentStmt->fetch();
$studentGender = $studentData['gender'] ?? 'male'; // Default to male if not set

$stmt->execute([$academicYear, $semester, $studentGender]);
$hostels = $stmt->fetchAll();

// Get registration period details for display
$registrationPeriod = getRegistrationPeriod();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Hostel - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Select Hostel</h1>
                <p class="text-center text-blue-100 mt-2">Choose a hostel for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
            </div>
            
            <!-- Registration Period Info -->
            <div class="max-w-4xl mx-auto mb-6 bg-blue-50 p-4 rounded-lg border border-blue-100">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-blue-100 rounded-full p-2 mr-3">
                        <i class="fas fa-calendar-alt text-blue-500"></i>
                    </div>
                    <div>
                        <h3 class="font-medium text-blue-800">Registration Period</h3>
                        <p class="text-sm text-blue-600">
                            <?php if (!empty($registrationPeriod['start_date']) && !empty($registrationPeriod['end_date'])): ?>
                                From <?php echo date('F j, Y', strtotime($registrationPeriod['start_date'])); ?> to 
                                <?php echo date('F j, Y', strtotime($registrationPeriod['end_date'])); ?>
                            <?php else: ?>
                                Registration is currently open
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Display error message if any -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="max-w-4xl mx-auto mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Display success message if any -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="max-w-4xl mx-auto mb-6 bg-green-100 p-4 rounded-lg border border-green-200 text-green-700">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Available Hostels -->
            <div class="max-w-4xl mx-auto">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-building text-blue-500 mr-2"></i>
                    Available Hostels
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <?php if (count($hostels) > 0): ?>
                        <?php foreach ($hostels as $hostel): ?>
                            <?php 
                                $availableBeds = $hostel['total_beds'] - $hostel['allocated_beds'];
                                $occupancyPercentage = $hostel['total_beds'] > 0 ? 
                                    round(($hostel['allocated_beds'] / $hostel['total_beds']) * 100) : 0;
                                
                                // Determine color based on occupancy
                                $progressColor = 'bg-green-500';
                                if ($occupancyPercentage >= 90) {
                                    $progressColor = 'bg-red-500';
                                } elseif ($occupancyPercentage >= 70) {
                                    $progressColor = 'bg-yellow-500';
                                }
                            ?>
                            <div class="bg-white rounded-xl shadow-md overflow-hidden transition-all duration-300 hover:shadow-lg border border-gray-100">
                                <div class="p-5">
                                    <h3 class="text-lg font-bold text-gray-800 mb-2"><?php echo htmlspecialchars($hostel['name']); ?></h3>
                                    
                                    <div class="flex justify-between text-sm text-gray-600 mb-3">
                                        <span>Gender: <span class="font-medium"><?php echo ucfirst(htmlspecialchars($hostel['gender'])); ?></span></span>
                                        <span>Type: <span class="font-medium"><?php echo ucfirst(htmlspecialchars($hostel['type'] ?? 'Standard')); ?></span></span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-600">Occupancy</span>
                                            <span class="font-medium"><?php echo $occupancyPercentage; ?>%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2.5">
                                            <div class="<?php echo $progressColor; ?> h-2.5 rounded-full" style="width: <?php echo $occupancyPercentage; ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-2 text-sm mb-4">
                                        <div class="bg-blue-50 p-2 rounded">
                                            <span class="text-gray-600">Total Rooms:</span>
                                            <span class="font-medium text-gray-800 block"><?php echo $hostel['total_rooms']; ?></span>
                                        </div>
                                        <div class="bg-blue-50 p-2 rounded">
                                            <span class="text-gray-600">Available Beds:</span>
                                            <span class="font-medium text-gray-800 block"><?php echo $availableBeds; ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm text-gray-500">
                                            <i class="fas fa-map-marker-alt text-red-500 mr-1"></i>
                                            <?php echo htmlspecialchars($hostel['location'] ?? 'Campus'); ?>
                                        </span>
                                        
                                        <?php if ($availableBeds > 0): ?>
                                            <a href="select_room.php?hostel_id=<?php echo $hostel['id']; ?>" class="px-4 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                                Select Rooms
                                            </a>
                                        <?php else: ?>
                                            <span class="px-4 py-2 bg-gray-300 text-gray-600 text-sm rounded cursor-not-allowed">
                                                Full
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-span-2 bg-yellow-50 p-4 rounded-lg border border-yellow-100 text-yellow-800">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            No hostels are available at the moment. Please check back later or contact the administration.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
