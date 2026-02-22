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

$studentId = $_SESSION['user_id'];
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if student has an approved receipt
$stmt = $pdo->prepare("
    SELECT * FROM receipts 
    WHERE user_id = ? AND academic_year = ? AND semester = ? AND status = 'approved'
");
$stmt->execute([$studentId, $academicYear, $semester]);
$approvedReceipt = $stmt->fetch();

// If no approved receipt, redirect to upload receipt page
if (!$approvedReceipt) {
    $_SESSION['error'] = "You need to upload a payment receipt and get it approved before selecting a room.";
    header("Location: upload_receipt.php");
    exit();
}

// Continue with the existing room selection logic
// Check if registration is open
if (!isRegistrationOpen()) {
    $_SESSION['error'] = "Registration is currently closed. Please try again during the registration period.";
    header("Location: dashboard.php");
    exit();
}

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if hostel_id is provided
if (!isset($_GET['hostel_id']) || empty($_GET['hostel_id'])) {
    $_SESSION['error'] = "No hostel selected. Please select a hostel first.";
    header("Location: select_hostel.php");
    exit();
}

$hostelId = $_GET['hostel_id'];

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

// Get student gender from their profile
$studentId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT gender FROM users WHERE id = ?");
$stmt->execute([$studentId]);
$studentData = $stmt->fetch();
$studentGender = $studentData['gender'] ?? 'male';

// Fetch hostel details
$stmt = $pdo->prepare("SELECT * FROM hostels WHERE id = ?");
$stmt->execute([$hostelId]);
$hostel = $stmt->fetch();

if (!$hostel) {
    $_SESSION['error'] = "Invalid hostel selected.";
    header("Location: select_hostel.php");
    exit();
}

// Get student's approved receipt amount
$stmt = $pdo->prepare("
    SELECT amount FROM receipts 
    WHERE user_id = ? AND academic_year = ? AND semester = ? AND status = 'approved'
");
$stmt->execute([$studentId, $academicYear, $semester]);
$receipt = $stmt->fetch();
$paidAmount = $receipt ? $receipt['amount'] : 0;

// Fetch rooms in the hostel with availability information
// For mixed hostels, filter rooms by gender assignment
// Also filter by payment amount
$query = "
    SELECT r.*, 
           (SELECT COUNT(*) FROM beds b WHERE b.room_id = r.id) as total_beds,
           (SELECT COUNT(*) FROM allocations a JOIN beds b ON a.bed_id = b.id 
            WHERE b.room_id = r.id AND a.academic_year = ? AND a.semester = ?) as allocated_beds
    FROM rooms r
    WHERE r.hostel_id = ?
    AND r.price <= ?";

// Add gender filter for mixed hostels
if ($hostel['gender'] === 'mixed') {
    $query .= " AND (r.gender = ? OR r.gender = 'any')";
}

$query .= " ORDER BY r.price ASC, r.room_number";

$stmt = $pdo->prepare($query);

// Execute with or without gender parameter based on hostel type
if ($hostel['gender'] === 'mixed') {
    $stmt->execute([$academicYear, $semester, $hostelId, $paidAmount, $studentGender]);
} else {
    $stmt->execute([$academicYear, $semester, $hostelId, $paidAmount]);
}

$rooms = $stmt->fetchAll();

// Get registration period details for display
$registrationPeriod = getRegistrationPeriod();

// Handle room selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_room'])) {
    $roomId = $_POST['room_id'];
    
    // Redirect to bed selection page
    header("Location: select_bed.php?room_id=" . $roomId);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Room - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Select Room</h1>
                <p class="text-center text-blue-100 mt-2">Choose a room in <?php echo htmlspecialchars($hostel['name']); ?> for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
                
                <?php if ($hostel['gender'] === 'mixed'): ?>
                <p class="text-center text-blue-100 mt-1">
                    <small>Note: Only showing rooms available for <?php echo ucfirst($studentGender); ?> students</small>
                </p>
                <?php endif; ?>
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
            
            <!-- Payment Information -->
            <div class="max-w-4xl mx-auto mb-6 bg-blue-50 p-4 rounded-lg border border-blue-100">
                <div class="flex items-center">
                    <div class="flex-shrink-0 bg-blue-100 rounded-full p-2 mr-3">
                        <i class="fas fa-money-bill-wave text-blue-500"></i>
                    </div>
                    <div>
                        <h3 class="font-medium text-blue-800">Your Payment</h3>
                        <p class="text-sm text-blue-600">
                            You have paid: <span class="font-semibold">GHC<?php echo number_format($paidAmount, 2); ?></span>
                            <span class="ml-2 text-xs">(Showing rooms within your budget)</span>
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
            
            <!-- Back to Hostels Button -->
            <div class="max-w-4xl mx-auto mb-6">
                <a href="select_hostel.php" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Hostels
                </a>
            </div>
            
            <!-- Available Rooms -->
            <div class="max-w-4xl mx-auto">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-door-open text-blue-500 mr-2"></i>
                    Available Rooms in <?php echo htmlspecialchars($hostel['name']); ?>
                </h2>
                
                <?php if (count($rooms) > 0): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
                        <?php foreach ($rooms as $room): ?>
                            <?php 
                                $availableBeds = $room['total_beds'] - $room['allocated_beds'];
                                $occupancyPercentage = $room['total_beds'] > 0 ? 
                                    round(($room['allocated_beds'] / $room['total_beds']) * 100) : 0;
                                
                                // Determine color based on occupancy
                                $progressColor = 'bg-green-500';
                                if ($occupancyPercentage >= 90) {
                                    $progressColor = 'bg-red-500';
                                } elseif ($occupancyPercentage >= 70) {
                                    $progressColor = 'bg-yellow-500';
                                }
                                
                                // Display gender badge for rooms in mixed hostels
                                $genderBadge = '';
                                if ($hostel['gender'] === 'mixed' && $room['gender'] !== 'any') {
                                    $genderClass = $room['gender'] === 'male' ? 'bg-blue-100 text-blue-800' : 'bg-pink-100 text-pink-800';
                                    $genderBadge = '<span class="ml-2 px-2 py-0.5 text-xs rounded-full ' . $genderClass . '">' . ucfirst($room['gender']) . '</span>';
                                }
                            ?>
                            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                                <div class="p-4">
                                    <h3 class="text-lg font-semibold text-gray-800 mb-2">
                                        Room <?php echo htmlspecialchars($room['room_number']); ?>
                                        <?php echo $genderBadge; ?>
                                    </h3>
                                    
                                    <div class="mb-3">
                                        <span class="text-sm font-medium text-gray-800">
                                            Price: <span class="text-blue-600">GHC<?php echo number_format($room['price'], 2); ?></span>
                                        </span>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="flex justify-between text-sm mb-1">
                                            <span class="text-gray-600">Occupancy</span>
                                            <span class="font-medium"><?php echo $occupancyPercentage; ?>%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div class="<?php echo $progressColor; ?> h-2 rounded-full" style="width: <?php echo $occupancyPercentage; ?>%"></div>
                                        </div>
                                    </div>
                                    
                                    <div class="grid grid-cols-2 gap-2 text-sm mb-3">
                                        <div>
                                            <span class="text-gray-600">Total Beds:</span>
                                            <span class="font-medium text-gray-800 ml-1"><?php echo $room['total_beds']; ?></span>
                                        </div>
                                        <div>
                                            <span class="text-gray-600">Available:</span>
                                            <span class="font-medium text-gray-800 ml-1"><?php echo $availableBeds; ?></span>
                                        </div>
                                    </div>
                                    
                                    <form method="POST" action="">
                                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                                        <?php if ($availableBeds > 0): ?>
                                            <button type="submit" name="select_room" class="w-full px-4 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                                <i class="fas fa-check-circle mr-1"></i> Select Room
                                            </button>
                                        <?php else: ?>
                                            <button type="button" disabled class="w-full px-4 py-2 bg-gray-300 text-gray-600 text-sm rounded cursor-not-allowed">
                                                <i class="fas fa-ban mr-1"></i> Room Full
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-yellow-50 p-4 rounded-lg border border-yellow-100 text-yellow-800">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <?php if ($hostel['gender'] === 'mixed'): ?>
                            No rooms are available for <?php echo ucfirst($studentGender); ?> students within your budget. Please select another hostel or contact administration.
                        <?php else: ?>
                            No rooms are available within your budget. Please select another hostel or contact administration.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
