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

// Check if hostel ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error'] = "Hostel ID is required.";
    header("Location: hostels.php");
    exit();
}

$hostelId = $_GET['id'];

// Fetch hostel details
$stmt = $pdo->prepare("SELECT * FROM hostels WHERE id = ?");
$stmt->execute([$hostelId]);
$hostel = $stmt->fetch();

if (!$hostel) {
    $_SESSION['error'] = "Hostel not found.";
    header("Location: hostels.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $name = trim($_POST['name']);
    $gender = $_POST['gender'];
    $totalRooms = (int)$_POST['total_rooms'];
    $bedsPerRoom = (int)$_POST['beds_per_room'];
    $pricePerSemester = (float)$_POST['price_per_semester'];
    $description = trim($_POST['description']);
    
    $errors = [];
    
    if (empty($name)) {
        $errors[] = "Hostel name is required.";
    }
    
    if (!in_array($gender, ['male', 'female'])) {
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
                price_per_semester = ?, description = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            $name, $gender, $totalRooms, $bedsPerRoom, 
            $pricePerSemester, $description, $hostelId
        ]);
        
        if ($result) {
            $_SESSION['success'] = "Hostel updated successfully.";
            header("Location: hostels.php");
            exit();
        } else {
            $errors[] = "Failed to update hostel. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Hostel - Admin Dashboard</title>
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
                <h1 class="text-2xl font-bold text-center">Edit Hostel</h1>
                <p class="text-center text-blue-100 mt-2">Update information for <?php echo htmlspecialchars($hostel['name']); ?></p>
            </div>
            
            <!-- Display errors if any -->
            <?php if (!empty($errors)): ?>
                <div class="mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <ul class="list-disc pl-5">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Hostel Edit Form -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <form action="edit_hostel.php?id=<?php echo $hostelId; ?>" method="POST">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Hostel Name</label>
                            <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($hostel['name']); ?>" required
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                        </div>
                        
                        <div>
                            <label for="gender" class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                            <select id="gender" name="gender" required
                                    class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                                <option value="male" <?php echo $hostel['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo $hostel['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="total_rooms" class="block text-sm font-medium text-gray-700 mb-1">Total Rooms</label>
                            <input type="number" id="total_rooms" name="total_rooms" value="<?php echo $hostel['total_rooms']; ?>" min="1" required
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <p class="text-sm text-gray-500 mt-1">Maximum number of rooms in this hostel</p>
                        </div>
                        
                        <div>
                            <label for="beds_per_room" class="block text-sm font-medium text-gray-700 mb-1">Beds Per Room</label>
                            <input type="number" id="beds_per_room" name="beds_per_room" value="<?php echo $hostel['beds_per_room']; ?>" min="1" required
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <p class="text-sm text-gray-500 mt-1">Standard number of beds in each room</p>
                        </div>
                        
                        <div>
                            <label for="price_per_semester" class="block text-sm font-medium text-gray-700 mb-1">Price Per Semester (GH₵)</label>
                            <input type="number" id="price_per_semester" name="price_per_semester" value="<?php echo $hostel['price_per_semester']; ?>" min="0.01" step="0.01" required
                                   class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                        </div>
                        
                        <div class="md:col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                            <textarea id="description" name="description" rows="4" 
                                class="shadow-sm appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"><?php echo (isset($hostel['description']) && $hostel['description'] !== null) ? htmlspecialchars($hostel['description']) : ''; ?></textarea>
                            <p class="text-sm text-gray-500 mt-1">Provide details about the hostel facilities, location, etc.</p>
                        </div>
                    </div>
                    
                    <div class="mt-8 flex justify-between">
                        <a href="hostels.php" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                            <i class="fas fa-arrow-left mr-2"></i> Back to Hostels
                        </a>
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-save mr-2"></i> Update Hostel
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Additional Information -->
            <div class="mt-8 bg-white rounded-lg shadow-md p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Hostel Statistics</h2>
                
                <?php
                // Get room and bed statistics
                $stmt = $pdo->prepare("
                    SELECT 
                        (SELECT COUNT(*) FROM rooms WHERE hostel_id = ?) as room_count,
                        (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id WHERE r.hostel_id = ?) as bed_count,
                        (SELECT COUNT(*) FROM rooms r JOIN beds b ON r.id = b.room_id JOIN allocations a ON b.id = a.bed_id 
                         WHERE r.hostel_id = ? AND a.academic_year = ? AND a.semester = ?) as allocated_beds
                ");
                $stmt->execute([$hostelId, $hostelId, $hostelId, getCurrentAcademicYear(), getCurrentSemester()]);
                $stats = $stmt->fetch();
                
                $occupancyRate = $stats['bed_count'] > 0 ? ($stats['allocated_beds'] / $stats['bed_count']) * 100 : 0;
                ?>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-600">Current Rooms</p>
                        <p class="text-xl font-semibold"><?php echo $stats['room_count']; ?> / <?php echo $hostel['total_rooms']; ?></p>
                        <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                            <div class="bg-blue-500 h-2 rounded-full" style="width: <?php echo min(($stats['room_count'] / $hostel['total_rooms']) * 100, 100); ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-600">Total Beds</p>
                        <p class="text-xl font-semibold"><?php echo $stats['bed_count']; ?></p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-600">Occupancy Rate</p>
                        <p class="text-xl font-semibold"><?php echo number_format($occupancyRate, 1); ?>%</p>
                        <?php 
                            $colorClass = $occupancyRate < 50 ? 'bg-green-500' : ($occupancyRate < 80 ? 'bg-yellow-500' : 'bg-red-500');
                        ?>
                        <div class="w-full bg-gray-200 rounded-full h-2 mt-2">
                            <div class="<?php echo $colorClass; ?> h-2 rounded-full" style="width: <?php echo min($occupancyRate, 100); ?>%"></div>
                        </div>
                    </div>
                </div>
                
                <div class="mt-6 text-sm text-gray-600">
                    <p><i class="fas fa-info-circle mr-2 text-blue-500"></i> Changing the total rooms or beds per room will not affect existing rooms and beds.</p>
                    <p class="mt-1"><i class="fas fa-exclamation-triangle mr-2 text-yellow-500"></i> To add or remove rooms, please use the <a href="manage_rooms.php?hostel_id=<?php echo $hostelId; ?>" class="text-blue-600 hover:underline">Manage Rooms</a> page.</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>