<?php
session_start();

// Remove any login success messages that might be displayed on this page
if (isset($_SESSION['success']) && strpos($_SESSION['success'], 'Login successful') !== false) {
    unset($_SESSION['success']);
}

use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
require '../vendor/autoload.php';

require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Check if user is student
if ($_SESSION['role'] !== 'student') {
    header("Location: /allocation-system/auth/login.php");
    exit();
}

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if allocation_id is provided
$allocationId = isset($_GET['id']) ? $_GET['id'] : null;

// If no allocation ID is provided, get the latest allocation for the student
if (!$allocationId) {
    $stmt = $pdo->prepare("
        SELECT a.id FROM allocations a
        WHERE a.user_id = ? AND a.academic_year = ? AND a.semester = ?
        ORDER BY a.created_at DESC LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id'], $academicYear, $semester]);
    $result = $stmt->fetch();
    
    if ($result) {
        $allocationId = $result['id'];
    } else {
        $_SESSION['error'] = "No allocation found for the current academic year and semester.";
        header("Location: dashboard.php");
        exit();
    }
}

// Fetch allocation details
$stmt = $pdo->prepare("
    SELECT a.*, 
           u.full_name as student_name, u.email, u.index_number as student_id, 
           r.room_number, 
           b.bed_number,
           h.name as hostel_name, h.gender as hostel_gender
    FROM allocations a
    JOIN users u ON a.user_id = u.id
    JOIN rooms r ON a.room_id = r.id
    JOIN beds b ON a.bed_id = b.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE a.id = ? AND a.user_id = ?
");
$stmt->execute([$allocationId, $_SESSION['user_id']]);
$allocation = $stmt->fetch();

if (!$allocation) {
    $_SESSION['error'] = "Allocation not found or you don't have permission to view it.";
    header("Location: dashboard.php");
    exit();
}

// Send allocation details to student's email if requested
if (isset($_GET['send_email']) && $_GET['send_email'] == 'true') {
    // Use PHPMailer instead of mail()
    require '../vendor/autoload.php'; // Make sure you have Composer autoload
    
    // Create a new PHPMailer instance
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'aeo023a@hcuc.edu.gh'; 
        $mail->Password   = 'kbxj szfm qktk vcjx'; 
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('aeo023a@hcuc.edu.gh', 'Hostel Management System');
        $mail->addAddress($allocation['email'], $allocation['student_name']);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = "Hostel Allocation Details - " . $academicYear . ", Semester " . $semester;
        
        // Email body remains the same
        $mail->Body = "
        <html>
        <head>
            <title>Hostel Allocation Details</title>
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
                    <p>Dear " . htmlspecialchars($allocation['student_name']) . "</p>
                    <p>Your hostel allocation for the " . htmlspecialchars($academicYear) . " academic year, " . 
                    ($allocation['semester'] == '1' ? 'First' : 'Second') . " Semester has been confirmed.</p>
                    
                    <div class='info-group'>
                        <p><span class='info-label'>Student ID:</span> " . htmlspecialchars($allocation['student_id']) . "</p>
                        <p><span class='info-label'>Hostel:</span> " . htmlspecialchars($allocation['hostel_name']) . "</p>
                        <p><span class='info-label'>Room Number:</span> " . htmlspecialchars($allocation['room_number']) . "</p>
                        <p><span class='info-label'>Bed Number:</span> " . htmlspecialchars($allocation['bed_number']) . "</p>
                        <p><span class='info-label'>Status:</span> " . ucfirst(htmlspecialchars($allocation['status'])) . "</p>
                    </div>
                    
                    <p>Please keep this email for your records. You can also print your allocation details from your student portal.</p>
                    
                    <p>Best regards,<br>Hostel Management Team</p>
                </div>
                <div class='footer'>
                    <p>This is an automated email. Please do not reply to this message.</p>
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->send();
        $_SESSION['success'] = "Allocation details have been sent to your email.";
    } catch (Exception $e) {
        $_SESSION['error'] = "Failed to send allocation details to your email: " . $mail->ErrorInfo;
    }
    
    header("Location: print_allocation.php?id=" . $allocationId);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Allocation Details - Student Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }
            body {
                font-size: 12pt;
                color: #000;
                background-color: #fff;
            }
            .print-container {
                max-width: 100%;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white no-print">
                <h1 class="text-2xl font-bold text-center">Allocation Details</h1>
                <p class="text-center text-blue-100 mt-2">Your hostel allocation for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $allocation['semester'] == '1' ? 'First' : 'Second'; ?> Semester</p>
            </div>
            
            <!-- Display error message if any -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="max-w-4xl mx-auto mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700 no-print">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Display success message if any -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="max-w-4xl mx-auto mb-6 bg-green-100 p-4 rounded-lg border border-green-200 text-green-700 no-print">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Action Buttons -->
            <div class="max-w-4xl mx-auto mb-6 flex space-x-4 no-print">
                <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                </a>
                <a href="print_allocation.php?id=<?php echo $allocationId; ?>&send_email=true" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    <i class="fas fa-envelope mr-2"></i> Send to Email
                </a>
                <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-print mr-2"></i> Print
                </button>
                <button onclick="generatePDF()" class="inline-flex items-center px-4 py-2 bg-purple-600 text-white rounded hover:bg-purple-700">
                    <i class="fas fa-download mr-2"></i> Download PDF
                </button>
            </div>
            
            <!-- Allocation Details -->
            <div class="max-w-4xl mx-auto print-container">
                <div class="bg-white rounded-lg shadow-md p-8 border border-gray-200">
                    <!-- Header with Logo -->
                    <div class="flex justify-between items-center border-b border-gray-200 pb-6 mb-6">
                        <div>
                            <h2 class="text-2xl font-bold text-gray-800">Hostel Allocation Certificate</h2>
                            <p class="text-gray-600">Academic Year: <?php echo htmlspecialchars($academicYear); ?>, <?php echo $allocation['semester'] == '1' ? 'First' : 'Second'; ?> Semester</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-600">Allocation ID: <?php echo htmlspecialchars($allocation['id']); ?></p>
                            <p class="text-sm text-gray-600">Date: <?php echo date('F j, Y', strtotime($allocation['created_at'])); ?></p>
                        </div>
                    </div>
                    
                    <!-- Student Information -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-200 pb-2">Student Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-gray-600">Name:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['student_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Student ID:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['student_id']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Email:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['email']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Gender:</p>
                                <p class="font-medium text-gray-800"><?php echo ucfirst(htmlspecialchars($allocation['hostel_gender'])); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Allocation Information -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-200 pb-2">Allocation Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-gray-600">Hostel:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['hostel_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Location:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['hostel_location'] ?? 'Campus'); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Room Number:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['room_number']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Bed Number:</p>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($allocation['bed_number']); ?></p>
                            </div>
                            <div>
                                <p class="text-gray-600">Status:</p>
                                <p class="font-medium <?php echo $allocation['status'] == 'approved' ? 'text-green-600' : ($allocation['status'] == 'pending' ? 'text-yellow-600' : 'text-red-600'); ?>">
                                    <?php echo ucfirst(htmlspecialchars($allocation['status'])); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="mb-8">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-200 pb-2">Terms and Conditions</h3>
                        <ul class="list-disc pl-5 text-gray-700 space-y-2">
                            <li>This allocation is valid only for the specified academic year and semester.</li>
                            <li>Students must comply with all hostel rules and regulations.</li>
                            <li>Any damage to hostel property will be charged to the student.</li>
                            <li>The institution reserves the right to relocate students if necessary.</li>
                            <li>Students must vacate the hostel at the end of the semester.</li>
                        </ul>
                    </div>
                    
                    <!-- Signature Section -->
                    <div class="mt-12 pt-8 border-t border-gray-200">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="text-center">
                                <div class="border-b border-gray-400 pb-2 mb-2 mx-auto w-48"></div>
                                <p class="text-gray-700">Student Signature</p>
                            </div>
                            <div class="text-center">
                                <div class="border-b border-gray-400 pb-2 mb-2 mx-auto w-48"></div>
                                <p class="text-gray-700">Hostel Administrator</p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Footer -->
                    <div class="mt-12 pt-6 border-t border-gray-200 text-center text-gray-600 text-sm">
                        <p>This is an official document of the Hostel Management System.</p>
                        <p>For any inquiries, please contact the Hostel Administration Office.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
        <script>
            function generatePDF() {
                // Get the print container element
                const element = document.querySelector('.print-container');
                
                // Set options for PDF generation
                const options = {
                    margin: [10, 10, 10, 10],
                    filename: 'hostel_allocation_<?php echo $allocation['id']; ?>.pdf',
                    image: { type: 'jpeg', quality: 0.98 },
                    html2canvas: { scale: 2, useCORS: true },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
                };
                
                // Generate PDF
                html2pdf().set(options).from(element).save().then(() => {
                    console.log('PDF generated successfully');
                }).catch(error => {
                    console.error('Error generating PDF:', error);
                });
            }
        </script>
    </body>
    </html>