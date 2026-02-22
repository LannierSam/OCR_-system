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

// Check if settings table exists, if not create it
try {
    $stmt = $pdo->prepare("SHOW TABLES LIKE 'settings'");
    $stmt->execute();
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        // Create settings table
        $pdo->exec("
            CREATE TABLE `settings` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `academic_year` varchar(10) DEFAULT NULL,
              `semester` enum('1','2') DEFAULT NULL,
              `registration_start` date DEFAULT NULL,
              `registration_end` date DEFAULT NULL,
              `registration_enabled` tinyint(1) DEFAULT 0,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        
        // Insert initial record
        $pdo->exec("INSERT INTO `settings` (`id`, `academic_year`, `semester`, `registration_enabled`) VALUES (1, '2023/2024', '1', 0)");
    }
    
    // Fetch current settings
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
    $stmt->execute();
    $settings = $stmt->fetch();
    
    // If no settings record exists, create one
    if (!$settings) {
        $pdo->exec("INSERT INTO `settings` (`id`, `academic_year`, `semester`, `registration_enabled`) VALUES (1, '2023/2024', '1', 0)");
        $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
        $stmt->execute();
        $settings = $stmt->fetch();
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle form submission
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_academic_year'])) {
        $academicYear = $_POST['academic_year'];
        $semester = $_POST['semester'];
        
        $stmt = $pdo->prepare("UPDATE settings SET academic_year = ?, semester = ? WHERE id = 1");
        if ($stmt->execute([$academicYear, $semester])) {
            $message = "Academic year and semester updated successfully!";
            $messageType = "success";
            
            // Refresh settings
            $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
            $stmt->execute();
            $settings = $stmt->fetch();
        } else {
            $message = "Failed to update academic year and semester.";
            $messageType = "error";
        }
    } elseif (isset($_POST['update_registration_period'])) {
        $registrationStart = $_POST['registration_start'];
        $registrationEnd = $_POST['registration_end'];
        $registrationEnabled = isset($_POST['registration_enabled']) ? 1 : 0;
        
        $stmt = $pdo->prepare("UPDATE settings SET registration_start = ?, registration_end = ?, registration_enabled = ? WHERE id = 1");
        if ($stmt->execute([$registrationStart, $registrationEnd, $registrationEnabled])) {
            $message = "Registration period updated successfully!";
            $messageType = "success";
            
            // Refresh settings
            $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
            $stmt->execute();
            $settings = $stmt->fetch();
        } else {
            $message = "Failed to update registration period.";
            $messageType = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - Admin Portal</title>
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
                <h1 class="text-2xl font-bold text-center">System Settings</h1>
                <p class="text-center text-blue-100 mt-2">Manage academic year and registration periods</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="mb-6 p-4 rounded-md bg-red-100 text-red-700">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-md <?php echo $messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <div class="max-w-4xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Academic Year Settings -->
                    <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">
                            <i class="fas fa-calendar-alt text-blue-500 mr-2"></i>
                            Academic Year Settings
                        </h2>
                        
                        <form method="POST" action="">
                            <div class="mb-4">
                                <label for="academic_year" class="block text-sm font-medium text-gray-700 mb-1">Current Academic Year</label>
                                <input type="text" id="academic_year" name="academic_year" 
                                    value="<?php echo htmlspecialchars($settings['academic_year'] ?? ''); ?>" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                                    placeholder="e.g. 2023/2024">
                                <p class="text-xs text-gray-500 mt-1">Format: YYYY/YYYY (e.g. 2023/2024)</p>
                            </div>
                            
                            <div class="mb-4">
                                <label for="semester" class="block text-sm font-medium text-gray-700 mb-1">Current Semester</label>
                                <select id="semester" name="semester" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                                    <option value="1" <?php echo ($settings['semester'] ?? '') == '1' ? 'selected' : ''; ?>>First Semester</option>
                                    <option value="2" <?php echo ($settings['semester'] ?? '') == '2' ? 'selected' : ''; ?>>Second Semester</option>
                                </select>
                            </div>
                            
                            <div class="mt-6">
                                <button type="submit" name="update_academic_year" 
                                    class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <i class="fas fa-save mr-2"></i> Update Academic Year
                                </button>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Registration Period Settings -->
                    <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">
                            <i class="fas fa-clock text-green-500 mr-2"></i>
                            Registration Period
                        </h2>
                        
                        <form method="POST" action="">
                            <div class="mb-4">
                                <label for="registration_start" class="block text-sm font-medium text-gray-700 mb-1">Registration Start Date</label>
                                <input type="date" id="registration_start" name="registration_start" 
                                    value="<?php echo htmlspecialchars($settings['registration_start'] ?? ''); ?>" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div class="mb-4">
                                <label for="registration_end" class="block text-sm font-medium text-gray-700 mb-1">Registration End Date</label>
                                <input type="date" id="registration_end" name="registration_end" 
                                    value="<?php echo htmlspecialchars($settings['registration_end'] ?? ''); ?>" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div class="mb-4">
                                <div class="flex items-center">
                                    <input type="checkbox" id="registration_enabled" name="registration_enabled" 
                                        <?php echo ($settings['registration_enabled'] ?? 0) == 1 ? 'checked' : ''; ?> 
                                        class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                    <label for="registration_enabled" class="ml-2 block text-sm text-gray-700">
                                        Enable Registration Period
                                    </label>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">When enabled, students can apply for hostel allocation</p>
                            </div>
                            
                            <div class="mt-6">
                                <button type="submit" name="update_registration_period" 
                                    class="w-full px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                    <i class="fas fa-save mr-2"></i> Update Registration Period
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- System Status Card -->
                <div class="bg-white rounded-xl shadow-md p-6 mt-8 border border-gray-100">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">
                        <i class="fas fa-info-circle text-purple-500 mr-2"></i>
                        System Status
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="font-medium text-gray-700 mb-2">Academic Year Information</h3>
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm text-gray-600">Current Academic Year:</span>
                                    <span class="font-medium text-gray-800"><?php echo htmlspecialchars($settings['academic_year'] ?? 'Not set'); ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">Current Semester:</span>
                                    <span class="font-medium text-gray-800">
                                        <?php 
                                        $semester = $settings['semester'] ?? '';
                                        echo $semester == '1' ? 'First Semester' : ($semester == '2' ? 'Second Semester' : 'Not set'); 
                                        ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <h3 class="font-medium text-gray-700 mb-2">Registration Status</h3>
                            <div class="bg-gray-50 p-4 rounded-lg">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm text-gray-600">Registration Period:</span>
                                    <span class="font-medium <?php echo ($settings['registration_enabled'] ?? 0) == 1 ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo ($settings['registration_enabled'] ?? 0) == 1 ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm text-gray-600">Start Date:</span>
                                    <span class="font-medium text-gray-800">
                                        <?php echo !empty($settings['registration_start']) ? date('F j, Y', strtotime($settings['registration_start'])) : 'Not set'; ?>
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-sm text-gray-600">End Date:</span>
                                    <span class="font-medium text-gray-800">
                                        <?php echo !empty($settings['registration_end']) ? date('F j, Y', strtotime($settings['registration_end'])) : 'Not set'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>