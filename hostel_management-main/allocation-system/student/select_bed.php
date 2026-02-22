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

// Check if room_id is provided
if (!isset($_GET['room_id']) || empty($_GET['room_id'])) {
    $_SESSION['error'] = "No room selected. Please select a room first.";
    header("Location: select_hostel.php");
    exit();
}

$roomId = $_GET['room_id'];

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

// Fetch room details
$stmt = $pdo->prepare("
    SELECT r.*, h.name as hostel_name, h.gender as hostel_gender 
    FROM rooms r 
    JOIN hostels h ON r.hostel_id = h.id 
    WHERE r.id = ?
");
$stmt->execute([$roomId]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = "Invalid room selected.";
    header("Location: select_hostel.php");
    exit();
}

// After fetching room details and before fetching beds

// Get the student's gender
$userStmt = $pdo->prepare("SELECT gender FROM users WHERE id = ?");
$userStmt->execute([$_SESSION['user_id']]);
$userGender = $userStmt->fetch()['gender'];

// For mixed-gender hostels, check if room already has allocations and if they match student's gender
if ($room['hostel_gender'] === 'mixed') {
    // Check if there are any existing allocations for this room in the current academic year and semester
    $genderCheckStmt = $pdo->prepare("
        SELECT u.gender 
        FROM allocations a
        JOIN users u ON a.user_id = u.id
        WHERE a.room_id = ? AND a.academic_year = ? AND a.semester = ?
        LIMIT 1
    ");
    $genderCheckStmt->execute([$roomId, $academicYear, $semester]);
    $existingAllocation = $genderCheckStmt->fetch();
    
    // If there's an existing allocation and the gender doesn't match
    if ($existingAllocation && $existingAllocation['gender'] !== $userGender) {
        $_SESSION['error'] = "This room is already allocated to students of a different gender. Please select another room.";
        header("Location: select_hostel.php");
        exit();
    }
}

// Continue with fetching beds in the room with availability information
$stmt = $pdo->prepare("
    SELECT b.*, 
           (SELECT COUNT(*) FROM allocations a 
            WHERE a.bed_id = b.id AND a.academic_year = ? AND a.semester = ?) as is_allocated
    FROM beds b
    WHERE b.room_id = ?
    ORDER BY b.bed_number
");
$stmt->execute([$academicYear, $semester, $roomId]);
$beds = $stmt->fetchAll();

// Get registration period details for display
$registrationPeriod = getRegistrationPeriod();

// Handle bed selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_bed'])) {
    $bedId = $_POST['bed_id'];
    
    // Check if bed exists and is available
    $stmt = $pdo->prepare("
        SELECT b.*, 
               (SELECT COUNT(*) FROM allocations a 
                WHERE a.bed_id = b.id AND a.academic_year = ? AND a.semester = ?) as is_allocated
        FROM beds b
        WHERE b.id = ? AND b.room_id = ?
    ");
    $stmt->execute([$academicYear, $semester, $bedId, $roomId]);
    $bed = $stmt->fetch();
    
    if (!$bed) {
        $_SESSION['error'] = "Invalid bed selected.";
        header("Location: select_bed.php?room_id=" . $roomId);
        exit();
    }
    
    if ($bed['is_allocated'] > 0) {
        $_SESSION['error'] = "This bed is already allocated to another student.";
        header("Location: select_bed.php?room_id=" . $roomId);
        exit();
    }
    
    // Create allocation
    $stmt = $pdo->prepare("
        INSERT INTO allocations (user_id, room_id, bed_id, academic_year, semester, created_at, status)
        VALUES (?, ?, ?, ?, ?, NOW(), 'pending')
    ");
    $result = $stmt->execute([$_SESSION['user_id'], $roomId, $bedId, $academicYear, $semester]);
    
    if ($result) {
        // Get the allocation ID
        $allocationId = $pdo->lastInsertId();
        
        // Get student email
        $userStmt = $pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $userStmt->execute([$_SESSION['user_id']]);
        $user = $userStmt->fetch();
        
        // Get room and hostel details
        $detailsStmt = $pdo->prepare("
            SELECT r.room_number, h.name as hostel_name, b.bed_number
            FROM rooms r 
            JOIN hostels h ON r.hostel_id = h.id
            JOIN beds b ON b.id = ?
            WHERE r.id = ?
        ");
        $detailsStmt->execute([$bedId, $roomId]);
        $details = $detailsStmt->fetch();
        
        // Send email notification
        if ($user && $details) {
            $to = $user['email'];
            $subject = "Hostel Allocation Confirmation - " . $academicYear . ", Semester " . $semester;
            
            $message = "
            <html>
            <head>
                <title>Hostel Allocation Confirmation</title>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background-color: #4a86e8; color: white; padding: 10px 20px; text-align: center; }
                    .content { padding: 20px; border: 1px solid #ddd; }
                    .info-group { margin-bottom: 15px; }
                    .info-label { font-weight: bold; }
                    .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #777; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>Hostel Allocation Confirmation</h2>
                    </div>
                    <div class='content'>
                        <p>Dear " . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . ",</p>
                        <p>Your hostel allocation request for the " . htmlspecialchars($academicYear) . " academic year, " . 
                        ($semester == '1' ? 'First' : 'Second') . " Semester has been submitted successfully.</p>
                        
                        <div class='info-group'>
                            <p><span class='info-label'>Hostel:</span> " . htmlspecialchars($details['hostel_name']) . "</p>
                            <p><span class='info-label'>Room Number:</span> " . htmlspecialchars($details['room_number']) . "</p>
                            <p><span class='info-label'>Bed Number:</span> " . htmlspecialchars($details['bed_number']) . "</p>
                            <p><span class='info-label'>Status:</span> Pending</p>
                        </div>
                        
                        <p>Your allocation is currently pending approval from the administration. You will be notified once it is approved.</p>
                        
                        <p>You can view and print your allocation details from your student portal.</p>
                        
                        <p>Best regards,<br>Hostel Management Team</p>
                    </div>
                    <div class='footer'>
                        <p>This is an automated email. Please do not reply to this message.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            // Set email headers
            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= 'From: Hostel Management System <noreply@example.com>' . "\r\n";
            
            // Send email
            mail($to, $subject, $message, $headers);
        }
        
        $_SESSION['success'] = "Bed selected successfully. Your allocation is pending approval. A confirmation has been sent to your email.";
        header("Location: print_allocation.php?id=" . $allocationId);
        exit();
    } else {
        $_SESSION['error'] = "Failed to allocate bed. Please try again.";
        header("Location: select_bed.php?room_id=" . $roomId);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Bed - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Select Bed</h1>
                <p class="text-center text-blue-100 mt-2">Choose a bed in Room <?php echo htmlspecialchars($room['room_number']); ?>, <?php echo htmlspecialchars($room['hostel_name']); ?> for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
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
            
            <!-- Back to Rooms Button -->
            <div class="max-w-4xl mx-auto mb-6">
                <a href="select_room.php?hostel_id=<?php echo $room['hostel_id']; ?>" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Rooms
                </a>
            </div>
            
            <!-- Room Information -->
            <div class="max-w-4xl mx-auto mb-6 bg-white rounded-lg shadow-sm p-6 border border-gray-100">
                <h2 class="text-lg font-bold text-gray-800 mb-3">Room Information</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-blue-50 p-3 rounded">
                        <span class="text-sm text-gray-600">Hostel:</span>
                        <span class="font-medium text-gray-800 block"><?php echo htmlspecialchars($room['hostel_name']); ?></span>
                    </div>
                    <div class="bg-blue-50 p-3 rounded">
                        <span class="text-sm text-gray-600">Room Number:</span>
                        <span class="font-medium text-gray-800 block"><?php echo htmlspecialchars($room['room_number']); ?></span>
                    </div>
                    <div class="bg-blue-50 p-3 rounded">
                        <span class="text-sm text-gray-600">Gender:</span>
                        <span class="font-medium text-gray-800 block"><?php echo ucfirst(htmlspecialchars($room['hostel_gender'])); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Available Beds -->
            <div class="max-w-4xl mx-auto">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-bed text-blue-500 mr-2"></i>
                    Available Beds
                </h2>
                
                <?php if (count($beds) > 0): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
                        <?php foreach ($beds as $bed): ?>
                            <?php $isAvailable = $bed['is_allocated'] == 0; ?>
                            <div class="bg-white rounded-lg shadow-sm border <?php echo $isAvailable ? 'border-green-200' : 'border-red-200'; ?> overflow-hidden">
                                <div class="p-4">
                                    <div class="flex justify-between items-center mb-3">
                                        <h3 class="text-lg font-semibold text-gray-800">Bed <?php echo htmlspecialchars($bed['bed_number']); ?></h3>
                                        <span class="px-2 py-1 rounded text-xs font-medium <?php echo $isAvailable ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo $isAvailable ? 'Available' : 'Occupied'; ?>
                                        </span>
                                    </div>
                                    
                                    <form method="POST" action="">
                                        <input type="hidden" name="bed_id" value="<?php echo $bed['id']; ?>">
                                        <?php if ($isAvailable): ?>
                                            <button type="submit" name="select_bed" class="w-full px-4 py-2 bg-blue-600 text-white text-sm rounded hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                                <i class="fas fa-check-circle mr-1"></i> Select This Bed
                                            </button>
                                        <?php else: ?>
                                            <button type="button" disabled class="w-full px-4 py-2 bg-gray-300 text-gray-600 text-sm rounded cursor-not-allowed">
                                                <i class="fas fa-ban mr-1"></i> Already Occupied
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
                        No beds are available in this room. Please select another room.
                    </div>
                <?php endif; ?>
                
                <div class="bg-blue-50 p-4 rounded-lg border border-blue-100 text-blue-800 mb-8">
                    <i class="fas fa-info-circle mr-2"></i>
                    Once you select a bed, your allocation will be pending until approved by the administration.
                </div>
            </div>
        </div>
    </div>
</body>
</html>