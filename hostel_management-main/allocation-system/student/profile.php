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

// Fetch student details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Handle profile picture update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    $file_name = $_FILES['profile_picture']['name'];
    $file_size = $_FILES['profile_picture']['size'];
    $file_tmp = $_FILES['profile_picture']['tmp_name'];
    
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    
    // Validate file extension
    if (in_array($file_ext, $allowed_ext)) {
        // Validate file size (max 2MB)
        if ($file_size <= 2097152) {
            $profile_picture = uniqid() . '.' . $file_ext;
            move_uploaded_file($file_tmp, "../uploads/profile_pictures/" . $profile_picture);
            
            // Update profile picture in database
            $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
            if ($stmt->execute([$profile_picture, $_SESSION['user_id']])) {
                // Delete old profile picture if it's not the default
                if ($student['profile_picture'] !== 'default-avatar.png') {
                    @unlink("../uploads/profile_pictures/" . $student['profile_picture']);
                }
                
                $_SESSION['success'] = "Profile picture updated successfully!";
                header("Location: profile.php");
                exit();
            } else {
                $error = "Failed to update profile picture. Please try again.";
            }
        } else {
            $error = "File size must be less than 2MB";
        }
    } else {
        $error = "Only JPG, JPEG and PNG files are allowed";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <h1 class="text-2xl font-bold mb-6">My Profile</h1>
            
            <?php if(isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php 
                    echo htmlspecialchars($_SESSION['success']); 
                    unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Profile Picture Card -->
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex flex-col items-center">
                        <img src="../uploads/profile_pictures/<?php echo htmlspecialchars($student['profile_picture']); ?>" 
                             alt="Profile" class="w-32 h-32 rounded-full object-cover mb-4">
                        <h2 class="text-xl font-bold"><?php echo htmlspecialchars($student['full_name']); ?></h2>
                        <p class="text-gray-600"><?php echo htmlspecialchars($student['index_number']); ?></p>
                        
                        <form method="POST" enctype="multipart/form-data" class="mt-4 w-full">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Update Profile Picture</label>
                                <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png" required
                                       class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                                <p class="mt-1 text-xs text-gray-500">Max file size: 2MB. Formats: JPG, JPEG, PNG</p>
                            </div>
                            <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-upload mr-2"></i> Upload New Picture
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Personal Information Card -->
                <div class="bg-white rounded-lg shadow p-6 md:col-span-2">
                    <h2 class="text-xl font-bold mb-4">Personal Information</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500">Full Name</p>
                            <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($student['full_name']); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500">Index Number</p>
                            <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($student['index_number']); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500">Email Address</p>
                            <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($student['email']); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500">Program</p>
                            <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($student['program']); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500">Level</p>
                            <p class="text-gray-700 font-medium"><?php echo $student['level']; ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500">Gender</p>
                            <p class="text-gray-700 font-medium"><?php echo htmlspecialchars($student['gender']); ?></p>
                        </div>
                    </div>
                    
                    <!-- Contact Information Section -->
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-medium">Contact Information</h3>
                            <a href="update_contact.php" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </a>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Mobile Number</p>
                                <p class="text-gray-700 font-medium">
                                    <?php echo htmlspecialchars($student['mobile_number'] ?? 'Not provided'); ?>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-500">Parent/Guardian Name</p>
                                <p class="text-gray-700 font-medium">
                                    <?php echo htmlspecialchars($student['parent_name'] ?? 'Not provided'); ?>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-500">Parent/Guardian Contact</p>
                                <p class="text-gray-700 font-medium">
                                    <?php echo htmlspecialchars($student['parent_contact'] ?? 'Not provided'); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-medium">Account Security</h3>
                            <a href="change_password.php" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-key mr-1"></i> Change Password
                            </a>
                        </div>
                        
                        <p class="text-sm text-gray-500">
                            For security reasons, we recommend changing your password regularly.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>