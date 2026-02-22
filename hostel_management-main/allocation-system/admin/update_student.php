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

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = intval($_POST['student_id']);
    
    // Validate student ID
    if (empty($studentId)) {
        $_SESSION['error'] = "Invalid student ID.";
        header("Location: students.php");
        exit();
    }
    
    // Collect form data
    $fullName = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $indexNumber = trim($_POST['index_number']);
    $program = trim($_POST['program']);
    $level = intval($_POST['level']);
    $mobileNumber = trim($_POST['mobile_number']);
    $parentName = trim($_POST['parent_name']);
    $parentContact = trim($_POST['parent_contact']);
    $isVerified = intval($_POST['is_verified']);
    
    // Basic validation
    if (empty($fullName) || empty($email) || empty($indexNumber)) {
        $_SESSION['error'] = "Full name, email, and index number are required.";
        header("Location: student_details.php?id=$studentId");
        exit();
    }
    
    // Handle profile picture upload
    $profilePicture = null;
    if (!empty($_FILES['profile_picture']['name'])) {
        $uploadDir = '../uploads/profile_pictures/';
        
        // Create directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = time() . '_' . basename($_FILES['profile_picture']['name']);
        $targetFile = $uploadDir . $fileName;
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        
        // Check if image file is a valid image
        $validExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($fileType, $validExtensions)) {
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFile)) {
                $profilePicture = $fileName;
            } else {
                $_SESSION['error'] = "Failed to upload profile picture.";
                header("Location: student_details.php?id=$studentId");
                exit();
            }
        } else {
            $_SESSION['error'] = "Only JPG, JPEG, PNG & GIF files are allowed.";
            header("Location: student_details.php?id=$studentId");
            exit();
        }
    }
    
    // Update student data in database
    try {
        $sql = "UPDATE users SET 
                full_name = ?, 
                email = ?, 
                index_number = ?, 
                program = ?, 
                level = ?, 
                mobile_number = ?, 
                parent_name = ?, 
                parent_contact = ?, 
                is_verified = ?";
        
        $params = [
            $fullName, 
            $email, 
            $indexNumber, 
            $program, 
            $level, 
            $mobileNumber, 
            $parentName, 
            $parentContact, 
            $isVerified
        ];
        
        // Add profile picture to update if provided
        if ($profilePicture) {
            $sql .= ", profile_picture = ?";
            $params[] = $profilePicture;
        }
        
        $sql .= " WHERE id = ? AND role = 'student'";
        $params[] = $studentId;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['success'] = "Student details updated successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Database error: " . $e->getMessage();
    }
    
    // Redirect back to student details page
    header("Location: student_details.php?id=$studentId");
    exit();
} else {
    // If not a POST request, redirect to students page
    header("Location: students.php");
    exit();
}
?>