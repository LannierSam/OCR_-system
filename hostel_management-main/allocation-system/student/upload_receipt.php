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

$studentId = $_SESSION['user_id'];
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Check if student already has an approved receipt
// Using receipts table consistently
$stmt = $pdo->prepare("
    SELECT * FROM receipts 
    WHERE user_id = ? AND academic_year = ? AND semester = ?
");
$stmt->execute([$studentId, $academicYear, $semester]);
$receipt = $stmt->fetch();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate receipt number
    $receiptNumber = trim($_POST['receipt_number']);
    if (empty($receiptNumber)) {
        $errors[] = "Receipt number is required";
    }
    
    // Validate amount
    $amount = floatval($_POST['amount']);
    if ($amount <= 0) {
        $errors[] = "Amount must be greater than zero";
    }
    
    // Validate payment date
    $paymentDate = $_POST['payment_date'];
    if (empty($paymentDate)) {
        $errors[] = "Payment date is required";
    }
    
    // Validate receipt file
    if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] == 0) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['receipt_file']['type'], $allowedTypes)) {
            $errors[] = "Only JPG, PNG and PDF files are allowed";
        }
        
        if ($_FILES['receipt_file']['size'] > $maxSize) {
            $errors[] = "File size must be less than 5MB";
        }
    } else {
        $errors[] = "Receipt file is required";
    }
    
    if (empty($errors)) {
        // Generate unique filename
        $fileExtension = pathinfo($_FILES['receipt_file']['name'], PATHINFO_EXTENSION);
        $newFilename = uniqid('receipt_') . '.' . $fileExtension;
        $uploadPath = '../uploads/receipts/' . $newFilename;
        
        // Create directory if it doesn't exist
        if (!file_exists('../uploads/receipts/')) {
            mkdir('../uploads/receipts/', 0777, true);
        }
        
        // Move uploaded file
        if (move_uploaded_file($_FILES['receipt_file']['tmp_name'], $uploadPath)) {
            // Insert or update receipt record
            if ($receipt) {
                // Update existing receipt - changed to use receipts table
                $stmt = $pdo->prepare("
                    UPDATE receipts 
                    SET receipt_number = ?, amount = ?, payment_date = ?, file_path = ?, status = 'pending'
                    WHERE id = ?
                ");
                $result = $stmt->execute([$receiptNumber, $amount, $paymentDate, $newFilename, $receipt['id']]);
                
                // Delete old file if it exists and is different
                if ($result && $receipt['file_path'] != $newFilename && file_exists('../uploads/receipts/' . $receipt['file_path'])) {
                    unlink('../uploads/receipts/' . $receipt['file_path']);
                }
            } else {
                // Insert new receipt - changed to use receipts table
                $stmt = $pdo->prepare("
                    INSERT INTO receipts (user_id, receipt_number, amount, payment_date, file_path, academic_year, semester, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $result = $stmt->execute([$studentId, $receiptNumber, $amount, $paymentDate, $newFilename, $academicYear, $semester]);
            }
            
            if ($result) {
                $_SESSION['success'] = "Receipt uploaded successfully. Please wait for admin approval.";
                header("Location: dashboard.php");
                exit();
            } else {
                $errors[] = "Failed to save receipt information. Please try again.";
                // Delete uploaded file if database operation failed
                if (file_exists($uploadPath)) {
                    unlink($uploadPath);
                }
            }
        } else {
            $errors[] = "Failed to upload file. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Payment Receipt - Student Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Upload Payment Receipt</h1>
                <p class="text-center text-blue-100 mt-2">Upload your hostel payment receipt for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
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
            
            <!-- Receipt Status Card -->
            <?php if ($receipt): ?>
                <div class="mb-6 bg-white rounded-lg shadow-md p-6 border-l-4 
                    <?php echo $receipt['status'] == 'approved' ? 'border-green-500' : 
                        ($receipt['status'] == 'rejected' ? 'border-red-500' : 'border-yellow-500'); ?>">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold">Receipt Status: 
                                <span class="<?php echo $receipt['status'] == 'approved' ? 'text-green-600' : 
                                    ($receipt['status'] == 'rejected' ? 'text-red-600' : 'text-yellow-600'); ?>">
                                    <?php echo ucfirst($receipt['status']); ?>
                                </span>
                            </h3>
                            <p class="text-gray-600 mt-1">Receipt #: <?php echo isset($receipt['receipt_number']) ? htmlspecialchars($receipt['receipt_number']) : 'N/A'; ?></p>
                            <p class="text-gray-600">Amount: GH₵ <?php echo number_format($receipt['amount'], 2); ?></p>
                            <p class="text-gray-600">Submitted: <?php echo date('F j, Y', strtotime($receipt['created_at'])); ?></p>
                        </div>
                        <div>
                            <a href="../uploads/receipts/<?php echo $receipt['file_path']; ?>" target="_blank" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                <i class="fas fa-eye mr-2"></i> View Receipt
                            </a>
                        </div>
                    </div>
                    
                    <?php if ($receipt['status'] == 'rejected' && !empty($receipt['admin_notes'])): ?>
                        <div class="mt-4 p-3 bg-red-50 rounded-lg">
                            <p class="text-sm font-medium text-red-800">Rejection Reason:</p>
                            <p class="text-sm text-red-700"><?php echo htmlspecialchars($receipt['admin_notes']); ?></p>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($receipt['status'] == 'approved'): ?>
                        <div class="mt-4 p-3 bg-green-50 rounded-lg">
                            <p class="text-sm text-green-700">
                                <i class="fas fa-check-circle mr-2"></i> Your receipt has been approved. You can now proceed to select your room.
                            </p>
                            <a href="select_room.php" class="mt-2 inline-flex items-center px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                                <i class="fas fa-door-open mr-2"></i> Select Room
                            </a>
                        </div>
                    <?php elseif ($receipt['status'] == 'pending'): ?>
                        <div class="mt-4 p-3 bg-yellow-50 rounded-lg">
                            <p class="text-sm text-yellow-700">
                                <i class="fas fa-clock mr-2"></i> Your receipt is pending approval. You will be able to select a room once it's approved.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Only show form if receipt is not approved -->
            <?php if (!$receipt || $receipt['status'] != 'approved'): ?>
                <!-- Receipt Upload Form -->
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4 pb-2 border-b">Upload Receipt Information</h2>
                    
                    <form action="upload_receipt.php" method="POST" enctype="multipart/form-data">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="receipt_number" class="block text-sm font-medium text-gray-700 mb-1">Receipt Number</label>
                                <input type="text" id="receipt_number" name="receipt_number" value="<?php echo isset($receipt['receipt_number']) ? htmlspecialchars($receipt['receipt_number']) : ''; ?>" required
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                                <p class="text-sm text-gray-500 mt-1">Enter the receipt number from your payment</p>
                            </div>
                            
                            <div>
                                <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">Amount Paid (GH₵)</label>
                                <input type="number" id="amount" name="amount" value="<?php echo isset($receipt['amount']) ? $receipt['amount'] : ''; ?>" min="0.01" step="0.01" required
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            </div>
                            
                            <div>
                                <label for="payment_date" class="block text-sm font-medium text-gray-700 mb-1">Payment Date</label>
                                <input type="date" id="payment_date" name="payment_date" value="<?php echo isset($receipt['payment_date']) ? $receipt['payment_date'] : date('Y-m-d'); ?>" required
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            </div>
                            
                            <div>
                                <label for="receipt_file" class="block text-sm font-medium text-gray-700 mb-1">Receipt File</label>
                                <input type="file" id="receipt_file" name="receipt_file" accept=".jpg,.jpeg,.png,.pdf" required
                                       class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                                <p class="text-sm text-gray-500 mt-1">Upload a scanned copy or clear photo of your receipt (JPG, PNG, or PDF, max 5MB)</p>
                            </div>
                        </div>
                        
                        <div class="mt-8 flex justify-between">
                            <a href="dashboard.php" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                                <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                            </a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                                <i class="fas fa-upload mr-2"></i> Upload Receipt
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Instructions -->
                <div class="mt-8 bg-blue-50 rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-blue-800 mb-2">Instructions</h3>
                    <ul class="list-disc pl-5 text-blue-700 space-y-2">
                        <li>Make your hostel fee payment at the Account office.</li>
                        <li>Upload a clear scan or photo of your payment receipt.</li>
                        <li>Ensure all details on the receipt are clearly visible.</li>
                        <li>Your receipt will be verified by the administration within 24-48 hours.</li>
                        <li>Once approved, you will be able to proceed with room selection.</li>
                        <li>If your receipt is rejected, you will need to upload a new one with the correct information.</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>