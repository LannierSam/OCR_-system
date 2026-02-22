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

// Get current academic year and semester
$academicYear = getCurrentAcademicYear();
$semester = getCurrentSemester();

// Handle receipt approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiptId = $_POST['receipt_id'];
    $action = $_POST['action'];
    $adminNotes = isset($_POST['admin_notes']) ? trim($_POST['admin_notes']) : '';
    
    if ($action === 'approve' || $action === 'reject') {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        
        $stmt = $pdo->prepare("
            UPDATE receipts 
            SET status = ?, admin_id = ?, admin_notes = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $result = $stmt->execute([$status, $_SESSION['user_id'], $adminNotes, $receiptId]);
        
        if ($result) {
            // Get student ID for notification
            $stmt = $pdo->prepare("SELECT user_id FROM receipts WHERE id = ?");
            $stmt->execute([$receiptId]);
            $receipt = $stmt->fetch();
            
            if ($receipt) {
                // Notify student about receipt status
                if ($status === 'approved') {
                    createNotification($pdo, $receipt['user_id'], 'receipt_approved', 'Your payment receipt has been approved. You can now proceed with room selection.');
                } else {
                    createNotification($pdo, $receipt['user_id'], 'receipt_rejected', 'Your payment receipt has been rejected. Please check admin notes and resubmit.');
                }
            }
            
            $_SESSION['success'] = "Receipt has been " . $status . " successfully.";
        } else {
            $_SESSION['error'] = "Failed to update receipt status.";
        }
    }
    
    header("Location: manage_receipts.php");
    exit();
}

// Get filter parameters
$statusFilter = isset($_GET['status']) ? $_GET['status'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';

// Build the query with filters
$query = "
    SELECT r.*, 
           u.name as student_name, 
           u.email as student_email,
           u.student_id as student_number,
           a.name as admin_name
    FROM receipts r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users a ON r.admin_id = a.id
    WHERE r.academic_year = ? AND r.semester = ?
";
$params = [$academicYear, $semester];

if (!empty($statusFilter)) {
    $query .= " AND r.status = ?";
    $params[] = $statusFilter;
}

if (!empty($searchQuery)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.student_id LIKE ?)";
    $searchParam = "%$searchQuery%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$receipts = $stmt->fetchAll();

// Count receipts by status
$stmt = $pdo->prepare("
    SELECT status, COUNT(*) as count
    FROM receipts
    WHERE academic_year = ? AND semester = ?
    GROUP BY status
");
$stmt->execute([$academicYear, $semester]);
$statusCounts = [];
while ($row = $stmt->fetch()) {
    $statusCounts[$row['status']] = $row['count'];
}

$pendingCount = $statusCounts['pending'] ?? 0;
$approvedCount = $statusCounts['approved'] ?? 0;
$rejectedCount = $statusCounts['rejected'] ?? 0;
$totalCount = $pendingCount + $approvedCount + $rejectedCount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payment Receipts - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Add DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Manage Payment Receipts</h1>
                <p class="text-center text-blue-100 mt-2">Review and approve student payment receipts for the <?php echo htmlspecialchars($academicYear); ?> academic year, <?php echo $semester == '1' ? 'First' : 'Second'; ?> Semester</p>
            </div>
            
            <!-- Display error message if any -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="mb-6 bg-red-100 p-4 rounded-lg border border-red-200 text-red-700">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Display success message if any -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="mb-6 bg-green-100 p-4 rounded-lg border border-green-200 text-green-700">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>
            
            <!-- Receipt Statistics -->
            <div class="mb-8 grid grid-cols-1 md:grid-cols-4 gap-6">
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Total Receipts</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $totalCount; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-receipt text-blue-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Pending</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $pendingCount; ?></p>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-clock text-yellow-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Approved</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $approvedCount; ?></p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-check-circle text-green-500 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-600">Rejected</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $rejectedCount; ?></p>
                        </div>
                        <div class="bg-red-100 p-3 rounded-full">
                            <i class="fas fa-times-circle text-red-500 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Filter Receipts</h2>
                <form action="manage_receipts.php" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select id="status" name="status" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $statusFilter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $statusFilter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="rejected" <?php echo $statusFilter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Student name, email, or ID"
                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                            <i class="fas fa-filter mr-2"></i> Apply Filters
                        </button>
                        <a href="manage_receipts.php" class="ml-2 px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                            <i class="fas fa-times mr-2"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Receipts Table -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-6 border-b border-gray-200">
                    <h2 class="text-xl font-semibold text-gray-800">Payment Receipts</h2>
                </div>
                
                <div class="p-6 overflow-x-auto">
                    <table id="receiptsTable" class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Receipt Number</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Academic Year</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Semester</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($receipts)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-gray-500">No receipts found</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($receipts as $receipt): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($receipt['student_name']); ?></div>
                                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($receipt['student_email']); ?></div>
                                            <div class="text-sm text-gray-500">ID: <?php echo htmlspecialchars($receipt['student_number']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <a href="../uploads/receipts/<?php echo $receipt['file_path']; ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-file-alt mr-1"></i> View Receipt
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            ₦<?php echo number_format($receipt['amount'], 2); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                <?php echo $receipt['status'] == 'approved' ? 'bg-green-100 text-green-800' : 
                                                    ($receipt['status'] == 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800'); ?>">
                                                <?php echo ucfirst(htmlspecialchars($receipt['status'])); ?>
                                            </span>
                                            <?php if ($receipt['status'] != 'pending' && !empty($receipt['admin_name'])): ?>
                                                <div class="text-xs text-gray-500 mt-1">By: <?php echo htmlspecialchars($receipt['admin_name']); ?></div>
                                            <?php endif; ?>
                                            
                                            <?php if (!empty($receipt['admin_notes'])): ?>
                                                <div class="text-xs text-gray-500 mt-1">
                                                    <span class="cursor-pointer text-blue-600 hover:text-blue-800" 
                                                          onclick="alert('<?php echo addslashes(htmlspecialchars($receipt['admin_notes'])); ?>')">
                                                        <i class="fas fa-comment-alt mr-1"></i> View Notes
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo date('M j, Y g:i A', strtotime($receipt['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                            <?php if ($receipt['status'] == 'pending'): ?>
                                                <button onclick="showApprovalModal(<?php echo $receipt['id']; ?>, 'approve')" class="text-green-600 hover:text-green-900 mr-3">
                                                    <i class="fas fa-check-circle mr-1"></i> Approve
                                                </button>
                                                <button onclick="showApprovalModal(<?php echo $receipt['id']; ?>, 'reject')" class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-times-circle mr-1"></i> Reject
                                                </button>
                                            <?php else: ?>
                                                <span class="text-gray-400">
                                                    <i class="fas fa-check-circle mr-1"></i> Processed
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Approval Modal -->
    <div id="approvalModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 id="modalTitle" class="text-lg font-medium text-gray-900"></h3>
                <button onclick="hideApprovalModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="approvalForm" method="POST" action="manage_receipts.php">
                <input type="hidden" id="receipt_id" name="receipt_id" value="">
                <input type="hidden" id="action" name="action" value="">
                
                <div class="mb-4">
                    <label for="admin_notes" class="block text-sm font-medium text-gray-700 mb-1">Notes (optional)</label>
                    <textarea id="admin_notes" name="admin_notes" rows="3" 
                              class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-500 focus:ring-opacity-50"
                              placeholder="Add any notes or comments about this receipt"></textarea>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="hideApprovalModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" id="confirmButton" class="px-4 py-2 rounded text-white">
                        Confirm
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- DataTables and other scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script>
        $(document).ready(function() {
            $('#receiptsTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]],
                "order": [[4, "desc"]], // Sort by submission date by default
                "columnDefs": [
                    { "orderable": false, "targets": 5 } // Disable sorting on actions column
                ]
            });
        });
        
        function showApprovalModal(receiptId, action) {
            document.getElementById('receipt_id').value = receiptId;
            document.getElementById('action').value = action;
            
            const modalTitle = document.getElementById('modalTitle');
            const confirmButton = document.getElementById('confirmButton');
            
            if (action === 'approve') {
                modalTitle.textContent = 'Approve Receipt';
                confirmButton.textContent = 'Approve';
                confirmButton.className = 'px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700';
            } else {
                modalTitle.textContent = 'Reject Receipt';
                confirmButton.textContent = 'Reject';
                confirmButton.className = 'px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700';
            }
            
            document.getElementById('approvalModal').classList.remove('hidden');
        }
        
        function hideApprovalModal() {
            document.getElementById('approvalModal').classList.add('hidden');
        }
    </script>
</body>
</html>