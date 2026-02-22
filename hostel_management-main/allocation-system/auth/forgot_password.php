<?php
session_start();
require_once '../config/db_connect.php';

// Include PHPMailer classes
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load Composer's autoloader
require '../vendor/autoload.php';

$success = false;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    
    if (empty($email)) {
        $error = "Please enter your email address";
    } else {
        // Check if the email exists in the database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Generate a unique token
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            try {
                // First check if a reset token already exists for this user
                $checkStmt = $pdo->prepare("SELECT * FROM password_resets WHERE email = ?");
                $checkStmt->execute([$email]);
                
                if ($checkStmt->rowCount() > 0) {
                    // Update existing token
                    $updateStmt = $pdo->prepare("UPDATE password_resets SET token = ?, expires_at = ? WHERE email = ?");
                    $updateStmt->execute([$token, $expires, $email]);
                } else {
                    // Insert new token
                    $insertStmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
                    $insertStmt->execute([$email, $token, $expires]);
                }
                
                // Create reset link
                $resetLink = "http://" . $_SERVER['HTTP_HOST'] . "/allocation-system/auth/reset_password.php?token=" . $token;
                
                // Send email with PHPMailer
                $mail = new PHPMailer(true);
                
                try {
                    
                    // $mail->SMTPDebug = SMTP::DEBUG_SERVER;                
                    $mail->isSMTP();                                        
                    $mail->Host       = 'smtp.gmail.com';                   
                    $mail->SMTPAuth   = true;                               
                    $mail->Username   = 'aeo023a@hcuc.edu.gh';             
                    $mail->Password   = 'kbxj szfm qktk vcjx';              
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;     
                    $mail->Port       = 587;                                
                    
                    // Recipients
                    $mail->setFrom('noreply@hcu.edu.gh', 'HCU Hostel Management');
                    $mail->addAddress($email, $user['name'] ?? 'User');     
                    
                    // Content
                    $mail->isHTML(true);                                    
                    $mail->Subject = 'Reset Your Password - HCU Hostel Management';
                    
                    // Email body with HTML formatting
                    $mail->Body = '
                    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;">
                        <div style="text-align: center; margin-bottom: 20px;">
                            <img src="https://hcu.edu.gh/wp-content/uploads/2023/01/HCU-Logo.png" alt="HCU Logo" style="max-width: 150px;">
                        </div>
                        <h2 style="color: #006400; text-align: center;">Password Reset Request</h2>
                        <p>Hello ' . ($user['name'] ?? 'User') . ',</p>
                        <p>We received a request to reset your password for the HCU Hostel Management System. Click the button below to reset your password. This link will expire in 1 hour.</p>
                        <div style="text-align: center; margin: 30px 0;">
                            <a href="' . $resetLink . '" style="background-color: #006400; color: white; padding: 12px 25px; text-decoration: none; border-radius: 4px; font-weight: bold;">Reset Password</a>
                        </div>
                        <p>If you did not request a password reset, please ignore this email or contact support if you have concerns.</p>
                        <p>If the button above doesn\'t work, copy and paste the following link into your browser:</p>
                        <p style="word-break: break-all; background-color: #f5f5f5; padding: 10px; border-radius: 4px;">' . $resetLink . '</p>
                        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #777; font-size: 12px;">
                            <p>This is an automated email, please do not reply.</p>
                            <p>&copy; ' . date('Y') . ' Heritage Christian University College. All rights reserved.</p>
                        </div>
                    </div>';
                    
                    // Plain text version for non-HTML mail clients
                    $mail->AltBody = 'Hello ' . ($user['name'] ?? 'User') . ',
                    
We received a request to reset your password for the HCU Hostel Management System. Please click the link below to reset your password. This link will expire in 1 hour.

' . $resetLink . '

If you did not request a password reset, please ignore this email or contact support if you have concerns.

This is an automated email, please do not reply.
© ' . date('Y') . ' Heritage Christian University College. All rights reserved.';
                    
                    $mail->send();
                    $success = true;
                } catch (Exception $e) {
                    // Log the error but don't show it to the user
                    error_log("Email could not be sent. Mailer Error: {$mail->ErrorInfo}");
                    // Still set success to true for security reasons (don't reveal if email exists)
                    $success = true;
                }
            } catch (PDOException $e) {
                // Handle database errors
                $error = "An error occurred. Please try again later.";
                error_log("Password reset error: " . $e->getMessage());
            }
        } else {
            // Don't reveal that the email doesn't exist for security reasons
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - HCU Hostel</title>
    <link rel="icon" type="image/png" href=".../assets/images/logo.png">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #006400; /* HCU Green */
            --secondary-color: #FFD700; /* Gold */
            --accent-color: #008000; /* Lighter green */
            --text-color: #333;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
        }
        
        body {
            background-color: var(--light-color);
            color: var(--text-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-image: linear-gradient(to right, rgba(0, 100, 0, 0.05), rgba(255, 215, 0, 0.05));
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            width: 100%;
            max-width: 600px;
            padding: 0 20px;
        }
        
        .forgot-password-card {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border-top: 5px solid var(--secondary-color);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        
        .card-header img {
            height: 100px;
            margin-bottom: 20px;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 2rem;
            color: white;
        }
        
        .card-header p {
            margin: 15px 0 0;
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .card-body {
            padding: 40px;
        }
        
        .form-group {
            margin-bottom: 30px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            color: var(--dark-color);
            font-weight: 500;
            font-size: 1.05rem;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 1.1rem;
        }
        
        .form-control {
            width: 100%;
            padding: 16px 15px 16px 45px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1.05rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 100, 0, 0.1);
            outline: none;
        }
        
        .submit-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 16px 20px;
            border-radius: 30px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.5s ease;
            box-shadow: 0 4px 15px rgba(0, 100, 0, 0.3);
            position: relative;
            overflow: hidden;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        
        .submit-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: all 0.6s ease;
            z-index: -1;
        }
        
        .submit-btn:hover::before {
            left: 100%;
        }
        
        .submit-btn:hover {
            background-color: var(--accent-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 100, 0, 0.4);
        }
        
        .back-to-login {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background-color: rgba(0, 100, 0, 0.05);
            border-radius: 5px;
            font-size: 1.05rem;
        }
        
        .back-to-login a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-to-login a:hover {
            color: var(--accent-color);
            text-decoration: underline;
        }
        
        .alert {
            padding: 18px;
            margin-bottom: 25px;
            border-radius: 5px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.05rem;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #f5c6cb;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #c3e6cb;
        }
        
        .back-to-home {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 25px;
            transition: all 0.3s ease;
            font-size: 1.05rem;
        }
        
        .back-to-home:hover {
            color: var(--accent-color);
        }
        
        /* Spinner Styles */
        .spinner-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            visibility: hidden;
            opacity: 0;
            transition: all 0.4s ease;
            backdrop-filter: blur(5px);
        }
        
        .spinner-overlay.active {
            visibility: visible;
            opacity: 1;
        }
        
        .spinner-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border-top: 5px solid var(--secondary-color);
            min-width: 250px;
            position: relative;
            transform: translateY(20px);
            transition: transform 0.5s ease;
        }
        
        .spinner-overlay.active .spinner-container {
            transform: translateY(0);
        }
        
        .spinner {
            width: 70px;
            height: 70px;
            border: 5px solid rgba(0, 100, 0, 0.1);
            border-radius: 50%;
            border-top-color: var(--primary-color);
            animation: spin 1s ease-in-out infinite;
            margin-bottom: 30px;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .spinner-message {
            color: var(--primary-color);
            font-weight: 600;
            text-align: center;
            font-size: 1.1rem;
            margin-top: 15px;
        }
        
        .spinner-logo {
            width: 60px;
            height: 60px;
            position: absolute;
            top: -30px;
            border-radius: 50%;
            background-color: white;
            padding: 5px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .spinner-logo img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        /* Success Animation */
        .success-checkmark {
            width: 80px;
            height: 80px;
            margin: 0 auto;
            position: relative;
            display: none;
            margin-bottom: 30px;
        }
        
        .success-checkmark .check-icon {
            width: 80px;
            height: 80px;
            position: relative;
            border-radius: 50%;
            box-sizing: content-box;
            border: 4px solid var(--primary-color);
        }
        
        .success-checkmark .check-icon::before,
        .success-checkmark .check-icon::after {
            content: '';
            position: absolute;
            background-color: var(--primary-color);
        }
        
        .success-checkmark .check-icon::before {
            width: 5px;
            height: 0;
            left: 35px;
            top: 32px;
            transform: rotate(-45deg);
            transform-origin: 0 100%;
            animation: checkAnim 0.4s ease 0.2s forwards;
        }
        
        .success-checkmark .check-icon::after {
            width: 5px;
            height: 0;
            left: 14px;
            top: 46px;
            transform: rotate(45deg);
            transform-origin: 0 100%;
            animation: checkAnim2 0.4s ease 0.4s forwards;
        }
        
        /* Error Animation */
        .error-xmark {
            width: 80px;
            height: 80px;
            margin: 0 auto;
            position: relative;
            display: none;
            margin-bottom: 30px;
        }
        
        .error-xmark .x-icon {
            width: 80px;
            height: 80px;
            position: relative;
            border-radius: 50%;
            box-sizing: content-box;
            border: 4px solid #e74c3c;
        }
        
        .error-xmark .x-icon::before,
        .error-xmark .x-icon::after {
            content: '';
            position: absolute;
            width: 5px;
            height: 0;
            background-color: #e74c3c;
            top: 20px;
            left: 37px;
        }
        
        .error-xmark .x-icon::before {
            transform: rotate(45deg);
            animation: xAnim 0.4s ease 0.2s forwards;
        }
        
        .error-xmark .x-icon::after {
            transform: rotate(-45deg);
            animation: xAnim 0.4s ease 0.4s forwards;
        }
        
        @keyframes checkAnim {
            0% { height: 0; }
            100% { height: 47px; }
        }
        
        @keyframes checkAnim2 {
            0% { height: 0; }
            100% { height: 25px; }
        }
        
        @keyframes xAnim {
            0% { height: 0; }
            100% { height: 40px; }
        }
        
        @keyframes fadeIn {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="/allocation-system/index.php" class="back-to-home">
            <i class="fas fa-arrow-left"></i> Back to Home
        </a>
        
        <div class="forgot-password-card">
            <div class="card-header">
                <img src="/allocation-system/assets/images/logo.png" alt="HCU Logo">
                <h2>Forgot Password</h2>
                <p>Enter your email to receive a password reset link</p>
            </div>
            
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> If your email exists in our system, you will receive a password reset link shortly. Please check your inbox and spam folder.
                    </div>
                <?php else: ?>
                    <form method="POST" id="forgotPasswordForm">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <div class="input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" id="email" name="email" class="form-control" placeholder="your.email@hcu.edu.gh" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="submit-btn" id="submitBtn">
                            <i class="fas fa-paper-plane"></i> Send Reset Link
                        </button>
                    </form>
                <?php endif; ?>
                
                <div class="back-to-login">
                    Remember your password? <a href="login.php">Back to Login</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Spinner Overlay -->
    <div class="spinner-overlay" id="spinnerOverlay">
        <div class="spinner-container">
            <div class="spinner-logo">
                <img src="/allocation-system/assets/images/logo.png" alt="HCU Logo">
            </div>
            <div class="spinner"></div>
            <div class="success-checkmark" id="successCheckmark">
                <div class="check-icon"></div>
            </div>
            <div class="error-xmark" id="errorXmark">
                <div class="x-icon"></div>
            </div>
            <div class="spinner-message" id="spinnerMessage">Processing your request...</div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const forgotPasswordForm = document.getElementById('forgotPasswordForm');
            const spinnerOverlay = document.getElementById('spinnerOverlay');
            const spinnerMessage = document.getElementById('spinnerMessage');
            const spinner = document.querySelector('.spinner');
            const successCheckmark = document.getElementById('successCheckmark');
            const errorXmark = document.getElementById('errorXmark');
            
            <?php if ($success): ?>
                // Show success message
                spinnerOverlay.classList.add('active');
                
                // Delay the transition to success state for better visual effect
                setTimeout(function() {
                    spinner.style.display = 'none';
                    successCheckmark.style.display = 'block';
                    spinnerMessage.textContent = "✓ Reset link sent! Check your email.";
                    spinnerMessage.style.color = 'var(--primary-color)';
                    
                    // Add a subtle animation to the message
                    spinnerMessage.style.animation = 'fadeIn 0.5s ease forwards';
                }, 800);
                
                setTimeout(function() {
                    spinnerOverlay.classList.remove('active');
                    // Redirect to login page after showing success
                    setTimeout(function() {
                        window.location.href = "login.php";
                    }, 500);
                }, 3000);
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                // Show error message
                spinnerOverlay.classList.add('active');
                
                setTimeout(function() {
                    spinner.style.display = 'none';
                    errorXmark.style.display = 'block';
                    spinnerMessage.textContent = "✗ <?php echo $error; ?>";
                    spinnerMessage.style.color = '#e74c3c';
                    
                    // Add a subtle animation to the message
                    spinnerMessage.style.animation = 'fadeIn 0.5s ease forwards';
                }, 800);
                
                // Hide the overlay after showing the error
                setTimeout(function() {
                    spinnerOverlay.classList.remove('active');
                    // Reset the form state
                    setTimeout(function() {
                        spinner.style.display = 'block';
                        errorXmark.style.display = 'none';
                        spinnerMessage.textContent = "Processing your request...";
                        spinnerMessage.style.color = 'var(--primary-color)';
                    }, 500);
                }, 3000);
            <?php endif; ?>
            
            if (forgotPasswordForm) {
                forgotPasswordForm.addEventListener('submit', function(e) {
                    // Don't show spinner for invalid form
                    if (!forgotPasswordForm.checkValidity()) {
                        return;
                    }
                    
                    e.preventDefault();
                    
                    // Show spinner with loading messages
                    spinnerOverlay.classList.add('active');
                    
                    // Create an array of loading messages
                    const loadingMessages = [
                        "Processing your request...",
                        "Checking email address...",
                        "Preparing reset link..."
                    ];
                    
                    // Change the message every second
                    let messageIndex = 0;
                    const messageInterval = setInterval(function() {
                        messageIndex = (messageIndex + 1) % loadingMessages.length;
                        spinnerMessage.textContent = loadingMessages[messageIndex];
                    }, 1000);
                    
                    // Submit the form after a short delay to show the spinner
                    setTimeout(function() {
                        clearInterval(messageInterval);
                        forgotPasswordForm.submit();
                    }, 2500);
                });
            }
        });
    </script>
</body>
</html>