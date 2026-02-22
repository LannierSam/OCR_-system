<?php
session_start();
require_once '../config/db_connect.php';

if(isset($_SESSION['user_id'])) {
    $redirect = $_SESSION['role'] === 'admin' ? '/allocation-system/admin/dashboard.php' : '/allocation-system/student/dashboard.php';
    header("Location: $redirect");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            if ($user['is_verified'] == 0) {
                $error = "Please verify your email before logging in";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                if ($remember) {
                    try {
                        $token = bin2hex(random_bytes(32));
                        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
                        
                        $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
                        $stmt->execute([$user['id'], $token, $expires]);
                        
                        setcookie('remember_token', $token, strtotime('+30 days'), '/', '', false, true);
                    } catch (PDOException $e) {
                        // If the table doesn't exist, log the error but continue with login
                        error_log("Remember token error: " . $e->getMessage());
                        // Don't set the cookie if we couldn't save the token
                    }
                }
                
                // Set success message before redirecting
                $_SESSION['login_success'] = "Login successful! Redirecting to dashboard...";
                
                $redirect = $user['role'] === 'admin' ? '/allocation-system/admin/dashboard.php' : '/allocation-system/student/dashboard.php';
                
                
                $success = true;
                $redirect_url = $redirect;
            }
        } else {
            $error = "Invalid email or password";
        }
    }
}

// Check for success message from registration
if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HCU Hostel Management</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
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
            max-width: 600px; /* Increased from 450px */
            padding: 0 20px;
        }
        
        .login-card {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border-top: 5px solid var(--secondary-color);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 30px 20px; /* Increased from 25px */
            text-align: center;
        }
        
        .card-header img {
            height: 100px; /* Increased from 80px */
            margin-bottom: 20px; /* Increased from 15px */
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 2rem; /* Increased from 1.8rem */
            color: white;
        }
        
        .card-header p {
            margin: 15px 0 0; /* Increased from 10px */
            opacity: 0.9;
            font-size: 1.1rem; /* Increased from 1rem */
        }
        
        .card-body {
            padding: 40px; /* Increased from 30px */
        }
        
        .form-group {
            margin-bottom: 30px; /* Increased from 25px */
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px; /* Increased from 8px */
            color: var(--dark-color);
            font-weight: 500;
            font-size: 1.05rem; /* Slightly larger font */
        }
        
        .input-group {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 15px; /* Increased from 12px */
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
            font-size: 1.1rem; /* Increased from default */
        }
        
        .form-control {
            width: 100%;
            padding: 16px 15px 16px 45px; /* Increased height and left padding */
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1.05rem; /* Slightly larger font */
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 100, 0, 0.1);
            outline: none;
        }
        
        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px; /* Increased from 25px */
            font-size: 1.05rem; /* Slightly larger font */
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 10px; /* Increased from 8px */
        }
        
        .remember-me input {
            width: 18px; /* Increased from 16px */
            height: 18px; /* Increased from 16px */
            accent-color: var(--primary-color);
        }
        
        .forgot-password {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .forgot-password:hover {
            color: var(--accent-color);
            text-decoration: underline;
        }
        
        .login-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 16px 20px; /* Increased from 14px */
            border-radius: 30px;
            font-size: 1.2rem; /* Increased from 1.1rem */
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
            gap: 12px; /* Increased from 10px */
        }
        
        .login-btn::before {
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
        
        .login-btn:hover::before {
            left: 100%;
        }
        
        .login-btn:hover {
            background-color: var(--accent-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0, 100, 0, 0.4);
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.03); }
            100% { transform: scale(1); }
        }
        
        .login-btn {
            animation: pulse 2s infinite;
        }
        
        .login-btn:hover {
            animation: none;
        }
        
        .register-link {
            text-align: center;
            margin-top: 30px; /* Increased from 25px */
            padding: 20px; /* Increased from 15px */
            background-color: rgba(0, 100, 0, 0.05);
            border-radius: 5px;
            font-size: 1.05rem; /* Slightly larger font */
        }
        
        .register-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .register-link a:hover {
            color: var(--accent-color);
            text-decoration: underline;
        }
        
        .alert {
            padding: 18px; /* Increased from 15px */
            margin-bottom: 25px; /* Increased from 20px */
            border-radius: 5px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px; /* Increased from 10px */
            font-size: 1.05rem; /* Slightly larger font */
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
        
        .divider {
            display: flex;
            align-items: center;
            margin: 30px 0; /* Increased from 25px */
            color: #777;
        }
        
        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background-color: #ddd;
        }
        
        .divider span {
            padding: 0 20px; /* Increased from 15px */
            font-size: 1rem; /* Increased from 0.9rem */
        }
        
        .social-login {
            display: flex;
            gap: 20px; /* Increased from 15px */
            margin-bottom: 30px; /* Increased from 25px */
        }
        
        .social-btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px; /* Increased from 10px */
            padding: 15px; /* Increased from 12px */
            border-radius: 5px;
            border: 1px solid #ddd;
            background-color: white;
            color: #555;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1.05rem; /* Slightly larger font */
        }
        
        .social-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .google-btn {
            color: #DB4437;
        }
        
        .microsoft-btn {
            color: #0078D4;
        }
        
        .back-to-home {
            display: inline-flex;
            align-items: center;
            gap: 10px; /* Increased from 8px */
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            margin-bottom: 25px; /* Increased from 20px */
            transition: all 0.3s ease;
            font-size: 1.05rem; /* Slightly larger font */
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
        
        @keyframes checkAnim {
            0% { height: 0; }
            100% { height: 47px; }
        }
        
        @keyframes checkAnim2 {
            0% { height: 0; }
            100% { height: 25px; }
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
        
        <div class="login-card">
            <div class="card-header">
                <img src="../assets/images/logo.png" alt="HCU Logo">
                <h2>Welcome Back</h2>
                <p>Login to access your hostel dashboard</p>
            </div>
            
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="loginForm">
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-group">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" id="email" name="email" class="form-control" placeholder="your.email@hcu.edu.gh" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="remember-forgot">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="login-btn" id="loginBtn">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div class="divider">
                    <span>OR</span>
                </div>
                
                <div class="social-login">
                    <button type="button" class="social-btn google-btn">
                        <i class="fab fa-google"></i> Google
                    </button>
                    <button type="button" class="social-btn microsoft-btn">
                        <i class="fab fa-microsoft"></i> Microsoft
                    </button>
                </div>
                
                <div class="register-link">
                    Don't have an account? <a href="register.php">Register here</a>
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
            <div class="spinner-message" id="spinnerMessage">Logging in...</div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const spinnerOverlay = document.getElementById('spinnerOverlay');
            const spinnerMessage = document.getElementById('spinnerMessage');
            const spinner = document.querySelector('.spinner');
            const successCheckmark = document.getElementById('successCheckmark');
            const errorXmark = document.getElementById('errorXmark');
            
            <?php if (isset($success) && $success): ?>
                // Show success message and redirect
                spinnerOverlay.classList.add('active');
                
                // Delay the transition to success state for better visual effect
                setTimeout(function() {
                    spinner.style.display = 'none';
                    successCheckmark.style.display = 'block';
                    spinnerMessage.textContent = "✓ Login successful! Redirecting to dashboard...";
                    spinnerMessage.style.color = 'var(--primary-color)';
                    
                    // Add a subtle animation to the message
                    spinnerMessage.style.animation = 'fadeIn 0.5s ease forwards';
                }, 800);
                
                setTimeout(function() {
                    window.location.href = "<?php echo $redirect_url; ?>";
                }, 2500);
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
                        spinnerMessage.textContent = "Logging in...";
                        spinnerMessage.style.color = 'var(--primary-color)';
                    }, 500);
                }, 3000);
            <?php endif; ?>
            
            loginForm.addEventListener('submit', function(e) {
                // Don't show spinner for invalid form
                if (!loginForm.checkValidity()) {
                    return;
                }
                
                e.preventDefault();
                
                // Show spinner with loading messages
                spinnerOverlay.classList.add('active');
                
                // Create an array of loading messages
                const loadingMessages = [
                    "Logging in...",
                    "Verifying credentials...",
                    "Preparing your dashboard..."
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
                    loginForm.submit();
                }, 2500);
            });
        });
    </script>
</body>
</html>

