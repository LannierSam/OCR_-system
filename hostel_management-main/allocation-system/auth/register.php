<?php
session_start();
require_once '../config/db_connect.php';
require_once '../phpmailer/send_email.php';

if(isset($_SESSION['user_id'])) {
    $redirect = $_SESSION['role'] === 'admin' ? '/allocation-system/admin/dashboard.php' : '/allocation-system/student/dashboard.php';
    header("Location: $redirect");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING);
    $index_number = filter_input(INPUT_POST, 'index_number', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $program = filter_input(INPUT_POST, 'program', FILTER_SANITIZE_STRING);
    $level = filter_input(INPUT_POST, 'level', FILTER_SANITIZE_NUMBER_INT);
    $mobile_number = filter_input(INPUT_POST, 'mobile_number', FILTER_SANITIZE_STRING);
    $parent_name = filter_input(INPUT_POST, 'parent_name', FILTER_SANITIZE_STRING);
    $parent_contact = filter_input(INPUT_POST, 'parent_contact', FILTER_SANITIZE_STRING);
    $gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate email - allow both school email and gmail
    if (!preg_match('/@(hcuc\.edu\.gh|hcu\.edu\.gh|gmail\.com)$/', $email)) {
        $error = "Please use your school email address or a Gmail account";
    }
    // Check if passwords match
    elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    }
    else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "Email already registered";
        } else {
            // Handle profile picture upload
            $profile_picture = 'default.png';
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png'];
                $filename = $_FILES['profile_picture']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    $profile_picture = uniqid() . "." . $ext;
                    move_uploaded_file(
                        $_FILES['profile_picture']['tmp_name'],
                        "../uploads/profile_pictures/" . $profile_picture
                    );
                }
            }

            // Generate verification token
            $verification_token = bin2hex(random_bytes(32));
            
            // Insert new user
            $stmt = $pdo->prepare("INSERT INTO users (full_name, index_number, email, password, program, level, profile_picture, role, verification_token, mobile_number, parent_name, parent_contact, gender) VALUES (?, ?, ?, ?, ?, ?, ?, 'student', ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([
                $full_name,
                $index_number,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                $program,
                $level,
                $profile_picture,
                $verification_token,
                $mobile_number,
                $parent_name,
                $parent_contact,
                $gender
            ])) {
                // Send verification email
                $verification_link = "http://localhost/allocation-system/auth/verify_email.php?token=" . $verification_token;
                sendVerificationEmail($email, $full_name, $verification_link);
                
                $_SESSION['success'] = "Registration successful! Please check your email to verify your account.";
                header("Location: login.php");
                exit();
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - HCU Hostel</title>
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
        }
        
        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .register-card {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border-top: 5px solid var(--secondary-color);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .card-header img {
            height: 80px;
            margin-bottom: 15px;
        }
        
        .card-header h2 {
            margin: 0;
            font-size: 1.8rem;
            color: white;
        }
        
        .card-header p {
            margin: 10px 0 0;
            opacity: 0.9;
            font-size: 1rem;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .profile-upload {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .profile-image {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--secondary-color);
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .upload-btn {
            background-color: var(--light-color);
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .upload-btn:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark-color);
            font-weight: 500;
        }
        
        .input-group {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #aaa;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px 12px 40px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(0, 100, 0, 0.1);
            outline: none;
        }
        
        .form-span-2 {
            grid-column: span 2;
        }
        
        @media (max-width: 768px) {
            .form-span-2 {
                grid-column: span 1;
            }
        }
        
        .submit-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 14px 20px;
            border-radius: 30px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: all 0.5s ease;
            box-shadow: 0 4px 15px rgba(0, 100, 0, 0.3);
            position: relative;
            overflow: hidden;
            z-index: 1;
            margin-top: 20px;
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
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.03); }
            100% { transform: scale(1); }
        }
        
        .submit-btn {
            animation: pulse 2s infinite;
        }
        
        .submit-btn:hover {
            animation: none;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background-color: rgba(0, 100, 0, 0.05);
            border-radius: 5px;
        }
        
        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .login-link a:hover {
            color: var(--accent-color);
            text-decoration: underline;
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: 500;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #f5c6cb;
        }
        
        .password-requirements {
            margin-top: 10px;
            font-size: 0.85rem;
            color: #666;
        }
        
        .password-requirements ul {
            padding-left: 20px;
            margin-top: 5px;
        }
        
        .password-requirements li {
            margin-bottom: 3px;
        }
        
        .email-note {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-card">
            <div class="card-header">
                <img src="../assets/images/logo.png" alt="HCU Logo">
                <h2>Create Your Account</h2>
                <p>Join the HCU Hostel Community</p>
            </div>
            
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="profile-upload">
                        <img id="preview" src="../uploads/profile_pictures/default-avatar.png" class="profile-image">
                        <div>
                            <input type="file" name="profile_picture" id="profile_picture" 
                                   accept="image/png,image/jpeg,image/jpg"
                                   class="hidden" onchange="previewImage(this)" style="display: none;">
                            <label for="profile_picture" class="upload-btn">
                                <i class="fas fa-camera"></i> Upload Official Photo
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <div class="input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" id="full_name" name="full_name" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="index_number">Index Number/ Admission Number</label>
                            <div class="input-group">
                                <i class="fas fa-id-card input-icon"></i>
                                <input type="text" id="index_number" name="index_number" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="mobile_number">Mobile Number</label>
                            <div class="input-group">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" id="mobile_number" name="mobile_number" class="form-control" placeholder="0244123456" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <div class="input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" id="email" name="email" class="form-control" placeholder="your.email@hcu.edu.gh" required>
                            </div>
                            <div class="email-note">
                                You can use your school email (@hcu.edu.gh) or a Gmail account (@gmail.com)
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="parent_name">Parent/Guardian Name</label>
                            <div class="input-group">
                                <i class="fas fa-user-friends input-icon"></i>
                                <input type="text" id="parent_name" name="parent_name" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="parent_contact">Parent/Guardian Contact</label>
                            <div class="input-group">
                                <i class="fas fa-phone-alt input-icon"></i>
                                <input type="tel" id="parent_contact" name="parent_contact" class="form-control" placeholder="0244123456" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <div class="input-group">
                                <i class="fas fa-venus-mars input-icon"></i>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="program">Program</label>
                            <div class="input-group">
                                <i class="fas fa-graduation-cap input-icon"></i>
                                <input type="text" id="program" name="program" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="level">Level</label>
                            <div class="input-group">
                                <i class="fas fa-layer-group input-icon"></i>
                                <select id="level" name="level" class="form-control" required>
                                    <option value="">Select Level</option>
                                    <option value="100">100</option>
                                    <option value="200">200</option>
                                    <option value="300">300</option>
                                    <option value="400">400</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group form-span-2">
                            <label for="password">Password</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="password" name="password" class="form-control" required>
                            </div>
                            <div class="password-requirements">
                                Password should:
                                <ul>
                                    <li>Be at least 8 characters long</li>
                                    <li>Include at least one uppercase letter</li>
                                    <li>Include at least one number</li>
                                </ul>
                            </div>
                        </div>
                        
                        <div class="form-group form-span-2">
                            <label for="confirm_password">Confirm Password</label>
                            <div class="input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Login here</a>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('preview').src = e.target.result;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const registerForm = document.getElementById('registerForm');
            const spinnerOverlay = document.getElementById('spinnerOverlay');
            const spinnerMessage = document.getElementById('spinnerMessage');
            const spinner = document.querySelector('.spinner');
            const successCheckmark = document.getElementById('successCheckmark');
            const errorXmark = document.getElementById('errorXmark');
            
            <?php if (isset($success) && $success): ?>
                // Show success message
                spinnerOverlay.classList.add('active');
                
                // Delay the transition to success state for better visual effect
                setTimeout(function() {
                    spinner.style.display = 'none';
                    successCheckmark.style.display = 'block';
                    spinnerMessage.textContent = "✓ Registration successful! Verification email sent.";
                    spinnerMessage.style.color = 'var(--primary-color)';
                    
                    // Add a subtle animation to the message
                    spinnerMessage.style.animation = 'fadeIn 0.5s ease forwards';
                }, 800);
                
                setTimeout(function() {
                    window.location.href = "login.php";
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
                        spinnerMessage.textContent = "Processing registration...";
                        spinnerMessage.style.color = 'var(--primary-color)';
                    }, 500);
                }, 3000);
            <?php endif; ?>
            
            registerForm.addEventListener('submit', function(e) {
                // Don't show spinner for invalid form
                if (!registerForm.checkValidity()) {
                    return;
                }
                
                e.preventDefault();
                
                // Show spinner with loading messages
                spinnerOverlay.classList.add('active');
                
                // Create an array of loading messages
                const loadingMessages = [
                    "Processing registration...",
                    "Validating information...",
                    "Creating your account..."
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
                    registerForm.submit();
                }, 2500);
            });
        });
    </script>
</body>
</html>