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

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_reset'])) {
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // 1. Update all beds to be unoccupied
        $stmt = $pdo->prepare("UPDATE beds SET status = 'available'");
        $stmt->execute();
        
        // 2. Update room occupancy counts
        $stmt = $pdo->prepare("UPDATE rooms SET status = 'available'");
        $stmt->execute();
        
        // 3. Mark all allocations as 'archived'
        $stmt = $pdo->prepare("UPDATE allocations SET status = 'archived' WHERE status = 'approved' OR status = 'pending'");
        $stmt->execute();
        
        // Log the activity
        logActivity($_SESSION['user_id'], 'reset_allocations', 'Reset all allocations for new registration period');
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['success'] = "All allocations have been reset successfully. Beds and rooms are now available for new allocations.";
        header("Location: dashboard.php");
        exit();
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $_SESSION['error'] = "Error resetting allocations: " . $e->getMessage();
        header("Location: reset_allocations.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Allocations - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-red-500 to-red-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Reset All Allocations</h1>
                <p class="text-center text-red-100 mt-2">This will mark all current allocations as archived and free up all beds and rooms</p>
            </div>
            
            <!-- Display error message if any -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-red-500"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-medium text-red-800">Warning: This action cannot be undone!</h3>
                            <div class="mt-2 text-red-700">
                                <p>Resetting all allocations will:</p>
                                <ul class="list-disc ml-5 mt-1">
                                    <li>Mark all current allocations as archived</li>
                                    <li>Set all beds as unoccupied</li>
                                    <li>Reset room occupancy counts to zero</li>
                                </ul>
                                <p class="mt-2">Students will need to apply for new allocations after this reset.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="confirm_checkbox" required class="rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                            <span class="ml-2">I understand that this action will reset all current allocations and cannot be undone.</span>
                        </label>
                    </div>
                    
                    <div class="flex justify-between">
                        <a href="dashboard.php" class="px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">
                            Cancel
                        </a>
                        <button type="submit" name="confirm_reset" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">
                            Reset All Allocations
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>