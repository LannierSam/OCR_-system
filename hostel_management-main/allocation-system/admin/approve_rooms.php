<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

// Ensure user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit();
}

// Pagination settings
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Items per page
$offset = ($page - 1) * $limit;

// Filtering options
$filter_hostel = isset($_GET['hostel']) ? $_GET['hostel'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'pending';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

// Build the query with filters
$query = "
    SELECT a.*, 
           u.full_name, u.index_number, u.program, u.level, u.email,
           r.room_number, h.name as hostel_name, h.id as hostel_id,
           rc.amount as payment_amount, rc.status as payment_status,
           b.bed_number
    FROM allocations a
    JOIN users u ON a.user_id = u.id
    JOIN rooms r ON a.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    JOIN beds b ON a.bed_id = b.id
    LEFT JOIN receipts rc ON a.user_id = rc.user_id
        AND a.academic_year = rc.academic_year 
        AND a.semester = rc.semester
    WHERE a.status = ?
";

$params = [$filter_status];

if (!empty($filter_hostel)) {
    $query .= " AND h.id = ?";
    $params[] = $filter_hostel;
}

if (!empty($filter_date)) {
    $query .= " AND DATE(a.created_at) = ?";
    $params[] = $filter_date;
}

$query .= " ORDER BY a.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

// Get filtered requests
$stmt = $pdo->prepare($query);

// Bind all parameters with their types
$paramIndex = 1;
foreach ($params as $param) {
    $stmt->bindValue($paramIndex, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $paramIndex++;
}

$stmt->execute();
$requests = $stmt->fetchAll();

// Get total count for pagination
$countQuery = str_replace("a.*, u.full_name, u.index_number, u.program, u.level, u.email, r.room_number, h.name as hostel_name, h.id as hostel_id, rc.amount as payment_amount, rc.status as payment_status, b.bed_number", "COUNT(*) as total", 
    substr($query, 0, strpos($query, "ORDER BY")));
$countStmt = $pdo->prepare($countQuery);
array_pop($params); // Remove limit
array_pop($params); // Remove offset
$countStmt->execute($params);
$totalCount = $countStmt->fetchColumn();
$totalPages = ceil($totalCount / $limit);

// Get all hostels for filter dropdown
$hostelStmt = $pdo->query("SELECT id, name FROM hostels ORDER BY name");
$hostels = $hostelStmt->fetchAll();

// Handle batch actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['batch_action'])) {
    try {
        $pdo->beginTransaction();
        $action = $_POST['batch_action'];
        $selected_ids = isset($_POST['selected']) ? $_POST['selected'] : [];
        $reason = $_POST['batch_reason'] ?? '';
        
        if (empty($selected_ids)) {
            throw new Exception("No allocations selected.");
        }
        
        foreach ($selected_ids as $allocation_id) {
            // Get allocation details
            $stmt = $pdo->prepare("
                SELECT a.*, b.status as bed_status, b.id as bed_id, u.email, u.full_name
                FROM allocations a
                JOIN beds b ON a.bed_id = b.id
                JOIN users u ON a.user_id = u.id
                WHERE a.id = ?
            ");
            $stmt->execute([$allocation_id]);
            $allocation = $stmt->fetch();
            
            if ($action === 'approve') {
                // Check if bed is still available
                if ($allocation['bed_status'] === 'occupied' && $allocation['status'] !== 'approved') {
                    continue; // Skip this one
                }
                
                // Update bed status
                $stmt = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = ?");
                $stmt->execute([$allocation['bed_id']]);
                
                // Update allocation status
                $stmt = $pdo->prepare("UPDATE allocations SET status = 'approved', updated_at = NOW() WHERE id = ?");
                $stmt->execute([$allocation_id]);
                
                // Create notification
                createNotification(
                    $pdo,
                    $allocation['user_id'],
                    'allocation_approved',
                    "Your room allocation has been approved."
                );
                
                // Send email notification
                $subject = "Room Allocation Approved";
                $message = "Dear " . $allocation['full_name'] . ",\n\nYour room allocation request has been approved. You can now check your student portal for details.\n\nRegards,\nHostel Management";
                mail($allocation['email'], $subject, $message);
                
            } else if ($action === 'reject') {
                // Reject allocation
                $stmt = $pdo->prepare("
                    UPDATE allocations 
                    SET status = 'rejected', rejection_reason = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$reason, $allocation_id]);
                
                // Create notification
                createNotification(
                    $pdo,
                    $allocation['user_id'],
                    'allocation_rejected',
                    "Your room request has been rejected. Reason: $reason"
                );
                
                // Send email notification
                $subject = "Room Allocation Rejected";
                $message = "Dear " . $allocation['full_name'] . ",\n\nYour room allocation request has been rejected for the following reason: " . $reason . "\n\nPlease contact the hostel administration for more information.\n\nRegards,\nHostel Management";
                mail($allocation['email'], $subject, $message);
            }
        }
        
        $pdo->commit();
        $_SESSION['success'] = count($selected_ids) . " allocations " . ($action === 'approve' ? 'approved' : 'rejected') . " successfully.";
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }
    
    header('Location: approve_rooms.php');
    exit();
}

// Handle individual approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && !isset($_POST['batch_action'])) {
    try {
        $allocation_id = (int)$_POST['allocation_id'];
        $action = $_POST['action'];
        $reason = $_POST['reason'] ?? '';

        $pdo->beginTransaction();

        // Get allocation details first
        $stmt = $pdo->prepare("
            SELECT a.*, b.status as bed_status, b.id as bed_id, u.email, u.full_name
            FROM allocations a
            JOIN beds b ON a.bed_id = b.id
            JOIN users u ON a.user_id = u.id
            WHERE a.id = ?
        ");
        $stmt->execute([$allocation_id]);
        $allocation = $stmt->fetch();

        if ($action === 'approve') {
            // Check if bed is still available
            if ($allocation['bed_status'] === 'occupied' && $allocation['status'] !== 'approved') {
                throw new Exception("Selected bed is no longer available.");
            }

            // Update bed status
            $stmt = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = ?");
            $stmt->execute([$allocation['bed_id']]);

            // Update allocation status
            $stmt = $pdo->prepare("UPDATE allocations SET status = 'approved', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$allocation_id]);

            // Create notification
            createNotification(
                $pdo,
                $allocation['user_id'],
                'allocation_approved',
                "Your room allocation has been approved."
            );
            
            // Send email notification
            $subject = "Room Allocation Approved";
            $message = "Dear " . $allocation['full_name'] . ",\n\nYour room allocation request has been approved. You can now check your student portal for details.\n\nRegards,\nHostel Management";
            mail($allocation['email'], $subject, $message);
            
        } else {
            // Reject allocation
            $stmt = $pdo->prepare("
                UPDATE allocations 
                SET status = 'rejected', rejection_reason = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$reason, $allocation_id]);

            // Create notification
            createNotification(
                $pdo,
                $allocation['user_id'],
                'allocation_rejected',
                "Your room request has been rejected. Reason: $reason"
            );
            
            // Send email notification
            $subject = "Room Allocation Rejected";
            $message = "Dear " . $allocation['full_name'] . ",\n\nYour room allocation request has been rejected for the following reason: " . $reason . "\n\nPlease contact the hostel administration for more information.\n\nRegards,\nHostel Management";
            mail($allocation['email'], $subject, $message);
        }

        $pdo->commit();
        $_SESSION['success'] = "Allocation " . ($action === 'approve' ? 'approved' : 'rejected') . " successfully.";

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }

    header('Location: approve_rooms.php?' . http_build_query($_GET));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Room Requests</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include '../components/header.php';?>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64">
            <div class="max-w-7xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Approve Room Requests</h2>
                    <div class="flex space-x-2">
                        <button id="batchApproveBtn" class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 disabled:opacity-50 disabled:cursor-not-allowed hidden">
                            <i class="fas fa-check mr-2"></i> Approve Selected
                        </button>
                        <button id="batchRejectBtn" class="px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600 disabled:opacity-50 disabled:cursor-not-allowed hidden">
                            <i class="fas fa-times mr-2"></i> Reject Selected
                        </button>
                    </div>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Filter Form -->
                <div class="bg-white rounded-lg shadow p-4 mb-6">
                    <form method="GET" class="flex flex-wrap items-end space-x-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" class="rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $filter_status === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $filter_status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Hostel</label>
                            <select name="hostel" class="rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                                <option value="">All Hostels</option>
                                <?php foreach ($hostels as $hostel): ?>
                                    <option value="<?php echo $hostel['id']; ?>" <?php echo $filter_hostel == $hostel['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($hostel['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                            <input type="date" name="date" value="<?php echo $filter_date; ?>" class="rounded-md border-gray-300 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50">
                        </div>
                        <div>
                            <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                        </div>
                        <?php if (!empty($filter_hostel) || !empty($filter_date) || $filter_status !== 'pending'): ?>
                            <div>
                                <a href="approve_rooms.php" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 inline-block">
                                    <i class="fas fa-times mr-2"></i> Clear Filters
                                </a>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <form id="batchForm" method="POST">
                        <input type="hidden" name="batch_action" id="batchAction" value="">
                        <input type="hidden" name="batch_reason" id="batchReason" value="">
                        
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">
                                        <input type="checkbox" id="selectAll" class="rounded text-blue-600">
                                    </th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Room Details</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payment Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Request Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php if (count($requests) > 0): ?>
                                    <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td class="px-6 py-4">
                                                <?php if ($filter_status === 'pending'): ?>
                                                    <input type="checkbox" name="selected[]" value="<?php echo $request['id']; ?>" class="allocation-checkbox rounded text-blue-600">
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    <?php echo htmlspecialchars($request['full_name']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    <?php echo htmlspecialchars($request['index_number']); ?>
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    <?php echo htmlspecialchars($request['program']); ?> (Level <?php echo $request['level']; ?>)
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="text-sm text-gray-900">
                                                    <?php echo htmlspecialchars($request['hostel_name']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">
                                                    Room <?php echo htmlspecialchars($request['room_number']); ?>
                                                    (Bed <?php echo $request['bed_number']; ?>)
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                    <?php echo $request['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                    <?php echo ucfirst($request['payment_status'] ?? 'pending'); ?>
                                                </span>
                                                <?php if ($request['payment_amount']): ?>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        Amount: <?php echo formatAmount($request['payment_amount']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-500">
                                                <?php echo date('M j, Y', strtotime($request['created_at'])); ?>
                                                <div class="text-xs text-gray-400">
                                                    <?php echo date('h:i A', strtotime($request['created_at'])); ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-sm font-medium">
                                                <?php if ($filter_status === 'pending'): ?>
                                                    <button type="button" onclick="approveRequest(<?php echo $request['id']; ?>)"
                                                            class="text-green-600 hover:text-green-900 mr-3">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                    <button type="button" onclick="rejectRequest(<?php echo $request['id']; ?>)"
                                                            class="text-red-600 hover:text-red-900">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                <?php elseif ($filter_status === 'approved'): ?>
                                                    <span class="text-green-600">
                                                        <i class="fas fa-check-circle"></i> Approved
                                                    </span>
                                                <?php elseif ($filter_status === 'rejected'): ?>
                                                    <span class="text-red-600">
                                                        <i class="fas fa-times-circle"></i> Rejected
                                                    </span>
                                                    <?php if (!empty($request['rejection_reason'])): ?>
                                                        <div class="text-xs text-gray-500 mt-1">
                                                            Reason: <?php echo htmlspecialchars($request['rejection_reason']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                            No allocation requests found.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </form>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="flex justify-between items-center mt-6">
                        <div class="text-sm text-gray-700">
                            Showing <span class="font-medium"><?php echo min(($page - 1) * $limit + 1, $totalCount); ?></span> to 
                            <span class="font-medium"><?php echo min($page * $limit, $totalCount); ?></span> of 
                            <span class="font-medium"><?php echo $totalCount; ?></span> results
                        </div>
                        <div class="flex space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&status=<?php echo $filter_status; ?>&hostel=<?php echo $filter_hostel; ?>&date=<?php echo $filter_date; ?>" 
                                   class="px-3 py-1 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Previous
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <a href="?page=<?php echo $i; ?>&status=<?php echo $filter_status; ?>&hostel=<?php echo $filter_hostel; ?>&date=<?php echo $filter_date; ?>" 
                                   class="px-3 py-1 <?php echo $i === $page ? 'bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'; ?> border rounded-md text-sm font-medium">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&status=<?php echo $filter_status; ?>&hostel=<?php echo $filter_hostel; ?>&date=<?php echo $filter_date; ?>" 
                                   class="px-3 py-1 bg-white border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Next
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Rejection Modal -->
    <div id="rejectionModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-2">Rejection Reason</h3>
                <form id="rejectionForm" method="POST">
                    <input type="hidden" name="allocation_id" id="rejection_allocation_id">
                    <input type="hidden" name="action" value="reject">
                    <textarea name="reason" 
                            class="w-full px-3 py-2 text-gray-700 border rounded-lg focus:outline-none" 
                            rows="4" 
                            required
                            placeholder="Please provide a reason for rejection"></textarea>
                    <div class="mt-4 flex justify-end">
                        <button type="button" 
                                onclick="closeRejectionModal()"
                                class="mr-2 px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600">
                            Reject
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Batch Rejection Modal -->
    <div id="batchRejectionModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-2">Batch Rejection Reason</h3>
                <p class="text-sm text-gray-500 mb-4">This reason will be applied to all selected allocations.</p>
                <textarea id="batchReasonText" 
                        class="w-full px-3 py-2 text-gray-700 border rounded-lg focus:outline-none" 
                        rows="4" 
                        required
                        placeholder="Please provide a reason for rejection"></textarea>
                <div class="mt-4 flex justify-end">
                    <button type="button" 
                            onclick="closeBatchRejectionModal()"
                            class="mr-2 px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600">
                        Cancel
                    </button>
                    <button type="button" 
                            onclick="submitBatchReject()"
                            class="px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600">
                        Reject All Selected
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Individual approval/rejection
        function approveRequest(allocationId) {
            if (confirm('Are you sure you want to approve this request?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="allocation_id" value="${allocationId}">
                    <input type="hidden" name="action" value="approve">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function rejectRequest(allocationId) {
            document.getElementById('rejection_allocation_id').value = allocationId;
            document.getElementById('rejectionModal').classList.remove('hidden');
        }

        function closeRejectionModal() {
            document.getElementById('rejectionModal').classList.add('hidden');
        }
        
        // Batch operations
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('.allocation-checkbox');
            const selectAll = document.getElementById('selectAll');
            const batchApproveBtn = document.getElementById('batchApproveBtn');
            const batchRejectBtn = document.getElementById('batchRejectBtn');
            
            // Show/hide batch buttons based on checkbox selection
            function updateBatchButtons() {
                let checkedCount = document.querySelectorAll('.allocation-checkbox:checked').length;
                if (checkedCount > 0) {
                    batchApproveBtn.classList.remove('hidden');
                    batchRejectBtn.classList.remove('hidden');
                } else {
                    batchApproveBtn.classList.add('hidden');
                    batchRejectBtn.classList.add('hidden');
                }
            }
            
            // Select all checkbox
            if (selectAll) {
                selectAll.addEventListener('change', function() {
                    checkboxes.forEach(checkbox => {
                        checkbox.checked = selectAll.checked;
                    });
                    updateBatchButtons();
                });
            }
            
            // Individual checkboxes
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateBatchButtons);
            });
            
            // Batch approve button
            if (batchApproveBtn) {
                batchApproveBtn.addEventListener('click', function() {
                    if (confirm('Are you sure you want to approve all selected allocations?')) {
                        document.getElementById('batchAction').value = 'approve';
                        document.getElementById('batchForm').submit();
                    }
                });
            }
            
            // Batch reject button
            if (batchRejectBtn) {
                batchRejectBtn.addEventListener('click', function() {
                    document.getElementById('batchRejectionModal').classList.remove('hidden');
                });
            }
        });
        
        function closeBatchRejectionModal() {
            document.getElementById('batchRejectionModal').classList.add('hidden');
        }
        
        function submitBatchReject() {
            const reason = document.getElementById('batchReasonText').value;
            if (!reason.trim()) {
                alert('Please provide a rejection reason');
                return;
            }
            
            document.getElementById('batchAction').value = 'reject';
            document.getElementById('batchReason').value = reason;
            document.getElementById('batchForm').submit();
        }
    </script>
</body>
</html>

