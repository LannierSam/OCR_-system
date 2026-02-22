<?php
// Add at the top of the file with other requires
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
require '../vendor/autoload.php';

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Get the current academic year from settings
 * @return string The current academic year
 */
function getCurrentAcademicYear() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT academic_year FROM settings WHERE id = 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['academic_year'] ?? '2023/2024'; // Default fallback
    } catch (PDOException $e) {
        // If there's an error, return a default value
        return '2023/2024';
    }
}

/**
 * Get the current semester from settings
 * @return string The current semester (1 or 2)
 */
function getCurrentSemester() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT semester FROM settings WHERE id = 1");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['semester'] ?? '1'; // Default fallback
    } catch (PDOException $e) {
        // If there's an error, return a default value
        return '1';
    }
}

/**
 * Check if registration is currently open
 * @return bool True if registration is open, false otherwise
 */
function isRegistrationOpen() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT registration_enabled, registration_start, registration_end FROM settings WHERE id = 1");
        $stmt->execute();
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // If registration is not enabled, return false
        if (!$settings || $settings['registration_enabled'] != 1) {
            return false;
        }
        
        // Check if current date is within registration period
        $today = date('Y-m-d');
        $startDate = $settings['registration_start'];
        $endDate = $settings['registration_end'];
        
        // If dates are not set, only check if enabled
        if (empty($startDate) || empty($endDate)) {
            return true;
        }
        
        return ($today >= $startDate && $today <= $endDate);
    } catch (PDOException $e) {
        // If there's an error, return false to be safe
        return false;
    }
}

/**
 * Get registration period details
 * @return array Registration period details
 */
function getRegistrationPeriod() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT registration_enabled, registration_start, registration_end FROM settings WHERE id = 1");
        $stmt->execute();
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'enabled' => $settings['registration_enabled'] ?? 0,
            'start_date' => $settings['registration_start'] ?? null,
            'end_date' => $settings['registration_end'] ?? null,
            'is_open' => isRegistrationOpen()
        ];
    } catch (PDOException $e) {
        // If there's an error, return default values
        return [
            'enabled' => 0,
            'start_date' => null,
            'end_date' => null,
            'is_open' => false
        ];
    }
}

function formatAmount($amount) {
    return 'GH₵' . number_format($amount, 2);
}

function getUploadPath($type) {
    $base_path = dirname(__DIR__) . '/uploads/';
    $path = '';
    
    switch ($type) {
        case 'profile':
            $path = $base_path . 'profile_pictures/';
            break;
        case 'receipt':
            $path = $base_path . 'receipts/';
            break;
        default:
            $path = $base_path;
    }
    
    // Create directory if it doesn't exist
    if (!file_exists($path)) {
        mkdir($path, 0777, true);
    }
    
    return $path;
}

function createNotification($pdo, $user_id, $type, $message) {
    try {
        // Store notification in database
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, message)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $type, $message]);
        
        // Send email notification
        sendNotificationEmail($pdo, $user_id, [
            'message' => $message,
            'type' => $type
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

function getUnreadNotificationsCount($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function time_elapsed_string($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    if ($diff->d > 7) {
        return $ago->format('M j, Y');
    }
    
    if ($diff->d > 0) {
        return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    }
    
    if ($diff->h > 0) {
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    }
    
    if ($diff->i > 0) {
        return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    }
    
    return 'Just now';
}



function sendNotificationEmail($pdo, $user_id, $notification) {
    try {
        // Get user email
        $stmt = $pdo->prepare("SELECT email, full_name FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return false;
        }

        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'aeo023a@hcuc.edu.gh'; 
        $mail->Password   = 'kbxj szfm qktk vcjx'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('aeo023a@hcuc.edu.gh', 'HCU Hostel ');
        $mail->addAddress($user['email'], $user['full_name']);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'New Notification from HCU Hostel Portal';
        $mail->Body    = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <div style="background-color: #1a56db; color: white; padding: 20px; text-align: center;">
                    <h2>HCU Hostel Portal</h2>
                </div>
                <div style="padding: 20px; border: 1px solid #e5e7eb;">
                    <p>' . htmlspecialchars($notification['message']) . '</p>
                </div>
                <div style="text-align: center; padding: 20px; color: #6b7280; font-size: 14px;">
                    This is an automated message, please do not reply.
                </div>
            </div>';

        return $mail->send();
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}

function sendAnnouncementEmails($pdo, $announcement) {
    try {
        // Update the query to use is_active instead of status
        $stmt = $pdo->query("SELECT email, full_name FROM users WHERE role = 'student' AND is_active = 1");
        $students = $stmt->fetchAll();

        $mail = new PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'aeo023a@hcuc.edu.gh'; 
        $mail->Password   = 'kbxj szfm qktk vcjx'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Sender
        $mail->setFrom('aeo023a@hcuc.edu.gh', 'HCU Hostel');

        // Content
        $mail->isHTML(true);
        $mail->Subject = "New Announcement: " . $announcement['title'];
        $mail->Body    = '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <div style="background-color: #1a56db; color: white; padding: 20px; text-align: center;">
                    <h2>HCU Hostel Portal - New Announcement</h2>
                </div>
                <div style="padding: 20px; border: 1px solid #e5e7eb;">
                    <h3>' . htmlspecialchars($announcement['title']) . '</h3>
                    <div style="margin: 20px 0;">' . nl2br(htmlspecialchars($announcement['content'])) . '</div>
                    <p style="color: #6b7280; margin-top: 20px;">
                        Posted by: ' . htmlspecialchars($announcement['admin_name']) . '<br>
                        Date: ' . date('F j, Y', strtotime($announcement['created_at'])) . '
                    </p>
                </div>
                <div style="text-align: center; padding: 20px; color: #6b7280; font-size: 14px;">
                    This is an automated message, please do not reply.
                </div>
            </div>';

        // Send to each student
        foreach ($students as $student) {
            $mail->clearAddresses();
            $mail->addAddress($student['email'], $student['full_name']);
            $mail->send();
        }

        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $e->getMessage());
        return false;
    }
}


function notifyAdmins($pdo, $type, $message) {
    // Get all admin IDs
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admin_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Create notifications for all admins
    foreach ($admin_ids as $admin_id) {
        createNotification($pdo, $admin_id, $type, $message);
    }
}


/**
 * Log an action in the audit log
 * 
 * @param int|null $userId The ID of the user performing the action (null for system actions)
 * @param string $action The action being performed (e.g., 'login', 'create_allocation')
 * @param string $details Additional details about the action
 * @return bool Whether the log was successfully created
 */
function logActivity($userId, $action, $details) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, details, ip_address, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        
        return $stmt->execute([
            $userId,
            $action,
            $details,
            $ipAddress
        ]);
    } catch (PDOException $e) {
        // Silently fail - we don't want logging errors to disrupt the application
        return false;
    }
}