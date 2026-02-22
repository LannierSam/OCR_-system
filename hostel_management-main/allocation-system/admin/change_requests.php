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

// Get all room change requests with additional details
$stmt = $pdo->prepare("
    SELECT rc.*,
           u.full_name, u.index_number, u.program, u.level,
           r1.room_number as current_room, h1.name as current_hostel,
           r2.room_number as requested_room, h2.name as requested_hostel,
           b1.bed_number as current_bed,
           b2.bed_number as requested_bed,
           b2.status as requested_bed_status
    FROM room_changes rc
    JOIN users u ON rc.user_id = u.id
    JOIN rooms r1 ON rc.current_room_id = r1.id
    JOIN hostels h1 ON r1.hostel_id = h1.id
    JOIN rooms r2 ON rc.requested_room_id = r2.id
    JOIN hostels h2 ON r2.hostel_id = h2.id
    JOIN allocations a ON rc.user_id = a.user_id AND a.status = 'approved'
    JOIN beds b1 ON a.bed_id = b1.id
    LEFT JOIN beds b2 ON b2.room_id = rc.requested_room_id AND b2.status = 'available'
    ORDER BY rc.status = 'pending' DESC, rc.created_at DESC
");
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle request processing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $request_id = (int)$_POST['request_id'];
        $action = $_POST['action'];
        $reason = $_POST['reason'] ?? '';

        $pdo->beginTransaction();

        // Get request details with bed information
        $stmt = $pdo->prepare("
            SELECT rc.*, 
                   a.bed_id as current_bed_id,
                   b2.id as requested_bed_id,
                   b2.status as requested_bed_status
            FROM room_changes rc
            JOIN allocations a ON rc.user_id = a.user_id AND a.status = 'approved'
            LEFT JOIN beds b2 ON b2.room_id = rc.requested_room_id AND b2.status = 'available'
            WHERE rc.id = ?
            LIMIT 1
        ");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();

        if (!$request) {
            throw new Exception("Request not found.");
        }

        if ($action === 'approve') {
            // Check if there's an available bed
            if (!$request['requested_bed_id'] || $request['requested_bed_status'] !== 'available') {
                throw new Exception("No available beds in the requested room.");
            }

            // Update current bed to available
            $stmt = $pdo->prepare("UPDATE beds SET status = 'available' WHERE id = ?");
            $stmt->execute([$request['current_bed_id']]);

            // Update new bed to occupied
            $stmt = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = ?");
            $stmt->execute([$request['requested_bed_id']]);

            // Update allocation
            $stmt = $pdo->prepare("
                UPDATE allocations 
                SET bed_id = ?, room_id = ?
                WHERE user_id = ? AND status = 'approved'
            ");
            $stmt->execute([$request['requested_bed_id'], $request['requested_room_id'], $request['user_id']]);

            // Update request status
            $stmt = $pdo->prepare("UPDATE room_changes SET status = 'approved', updated_at = NOW() WHERE id = ?");
            $stmt->execute([$request_id]);

            createNotification(
                $pdo,
                $request['user_id'],
                'change_request_approved',
                "Your room change request has been approved. Your new room is ready."
            );
            
            // Log activity
            logActivity($_SESSION['user_id'], 'approve_room_change', "Approved room change request ID: $request_id");
        } else {
            // Reject request
            $stmt = $pdo->prepare("
                UPDATE room_changes 
                SET status = 'rejected', rejection_reason = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$reason, $request_id]);

            createNotification(
                $pdo,
                $request['user_id'],
                'change_request_rejected',
                "Your room change request has been rejected. Reason: $reason"
            );
            
            // Log activity
            logActivity($_SESSION['user_id'], 'reject_room_change', "Rejected room change request ID: $request_id");
        }

        $pdo->commit();
        $_SESSION['success'] = "Room change request " . ($action === 'approve' ? 'approved' : 'rejected') . " successfully.";

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = $e->getMessage();
    }

    header('Location: change_requests.php');
    exit();
}

// Get counts for dashboard
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM room_changes GROUP BY status");
$stmt->execute();
$status_counts = [];
while ($row = $stmt->fetch()) {
    $status_counts[$row['status']] = $row['count'];
}
$total_requests = array_sum($status_counts);
$pending_count = isset($status_counts['pending']) ? $status_counts['pending'] : 0;
$approved_count = isset($status_counts['approved']) ? $status_counts['approved'] : 0;
$rejected_count = isset($status_counts['rejected']) ? $status_counts['rejected'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Change Requests</title>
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
                <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-6 text-white">
                    <h1 class="text-2xl font-bold text-center">Room Change Requests</h1>
                    <p class="text-center text-blue-100 mt-2">Manage student room change requests</p>
                </div>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border-l-4 border-green-500 text-green-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Dashboard Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm text-gray-500">Total Requests</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_requests; ?></h3>
                            </div>
                            <div class="bg-blue-100 p-3 rounded-full">
                                <i class="fas fa-exchange-alt text-blue-500"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm text-gray-500">Pending</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $pending_count; ?></h3>
                            </div>
                            <div class="bg-yellow-100 p-3 rounded-full">
                                <i class="fas fa-clock text-yellow-500"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm text-gray-500">Approved</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $approved_count; ?></h3>
                            </div>
                            <div class="bg-green-100 p-3 rounded-full">
                                <i class="fas fa-check text-green-500"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-red-500">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-sm text-gray-500">Rejected</p>
                                <h3 class="text-2xl font-bold text-gray-800"><?php echo $rejected_count; ?></h3>
                            </div>
                            <div class="bg-red-100 p-3 rounded-full">
                                <i class="fas fa-times text-red-500"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="p-4 bg-gray-50 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-700">Room Change Requests</h3>
                    </div>
                    
                    <?php if (count($requests) > 0): ?>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Current Room</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Requested Room</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Request Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($requests as $request): ?>
                                    <tr class="hover:bg-gray-50">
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
                                                <?php echo htmlspecialchars($request['current_hostel']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                Room <?php echo htmlspecialchars($request['current_room']); ?>
                                                (Bed <?php echo $request['current_bed']; ?>)
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-900">
                                                <?php echo htmlspecialchars($request['requested_hostel']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                Room <?php echo htmlspecialchars($request['requested_room']); ?>
                                                <?php if (!empty($request['requested_bed'])): ?>
                                                    (Bed <?php echo $request['requested_bed']; ?>)
                                                <?php else: ?>
                                                    <span class="text-red-500">(No beds available)</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm text-gray-500 max-w-xs truncate" title="<?php echo htmlspecialchars($request['reason']); ?>">
                                                <?php echo htmlspecialchars(substr($request['reason'], 0, 50) . (strlen($request['reason']) > 50 ? '...' : '')); ?>
                                                <button onclick="viewReason('<?php echo htmlspecialchars(addslashes($request['reason'])); ?>')" class="text-blue-500 hover:text-blue-700 text-xs ml-1">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                <?php echo match($request['status']) {
                                                    'pending' => 'bg-yellow-100 text-yellow-800',
                                                    'approved' => 'bg-green-100 text-green-800',
                                                    'rejected' => 'bg-red-100 text-red-800',
                                                    default => 'bg-gray-100 text-gray-800'
                                                }; ?>">
                                                <?php echo ucfirst($request['status']); ?>
                                            </span>
                                            <?php if ($request['status'] === 'rejected' && !empty($request['rejection_reason'])): ?>
                                                <button onclick="viewRejectionReason('<?php echo htmlspecialchars(addslashes($request['rejection_reason'])); ?>')" class="text-blue-500 hover:text-blue-700 text-xs ml-1">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <?php echo date('M j, Y', strtotime($request['created_at'])); ?>
                                            <div class="text-xs text-gray-400">
                                                <?php echo date('h:i A', strtotime($request['created_at'])); ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium">
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <?php if (!empty($request['requested_bed'])): ?>
                                                    <button onclick="approveRequest(<?php echo $request['id']; ?>)"
                                                            class="text-green-600 hover:text-green-900 mr-3">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                <?php else: ?>
                                                    <button disabled
                                                            class="text-gray-400 mr-3 cursor-not-allowed" 
                                                            title="No available beds in requested room">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                <?php endif; ?>
                                                <button onclick="rejectRequest(<?php echo $request['id']; ?>)"
                                                        class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            <?php else: ?>
                                                <button onclick="viewDetails(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars(addslashes($request['full_name'])); ?>', '<?php echo htmlspecialchars(addslashes($request['current_hostel'])); ?>', '<?php echo htmlspecialchars(addslashes($request['current_room'])); ?>', '<?php echo htmlspecialchars(addslashes($request['requested_hostel'])); ?>', '<?php echo htmlspecialchars(addslashes($request['requested_room'])); ?>', '<?php echo htmlspecialchars(addslashes($request['reason'])); ?>', '<?php echo $request['status']; ?>', '<?php echo htmlspecialchars(addslashes($request['rejection_reason'] ?? '')); ?>')" 
                                                        class="text-blue-600 hover:text-blue-900">
                                                    <i class="fas fa-eye"></i> View Details
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="p-6 text-center text-gray-500">
                            <p>No room change requests found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Rejection Modal -->
    <div id="rejectionModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <h3 class="text-lg font-medium leading-6 text-gray-900 mb-2">Rejection Reason</h3>
                <form id="rejectionForm" method="POST">
                    <input type="hidden" name="request_id" id="rejection_request_id">
                    <input type="hidden" name="action" value="reject">
                    <textarea name="reason" 
                            class="w-full px-3 py-2 text-gray-700 border rounded-lg focus:outline-none" 
                            rows="4" 
                            required
                            placeholder="Please provide a reason for rejecting this request..."></textarea>
                    <div class="mt-4 flex justify-end">
                        <button type="button" 
                                onclick="closeRejectionModal()"
                                class="mr-2 px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-gray-500">
                            Cancel
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-red-500 text-white rounded-md hover:bg-red-600 focus:outline-none focus:ring-2 focus:ring-red-500">
                            Reject
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="viewModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Request Details</h3>
                <button type="button" onclick="closeModal('viewModal')" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4">
                <div class="text-sm text-gray-500 mb-1">Student</div>
                <div id="view_student" class="text-base font-medium text-gray-900"></div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <div class="text-sm text-gray-500 mb-1">Current Room</div>
                    <div id="view_current" class="text-base font-medium text-gray-900"></div>
                </div>
                <div>
                    <div class="text-sm text-gray-500 mb-1">Requested Room</div>
                    <div id="view_requested" class="text-base font-medium text-gray-900"></div>
                </div>
            </div>
            
            <div class="mb-4">
                <div class="text-sm text-gray-500 mb-1">Reason for Change</div>
                <div id="view_reason" class="text-sm text-gray-700 p-3 bg-gray-50 rounded-md"></div>
            </div>
            
            <div class="mb-4">
                <div class="text-sm text-gray-500 mb-1">Status</div>
                <div id="view_status" class="text-base font-medium"></div>
            </div>
            
            <div id="rejection_reason_container" class="mb-4 hidden">
                <div class="text-sm text-gray-500 mb-1">Rejection Reason</div>
                <div id="view_rejection_reason" class="text-sm text-gray-700 p-3 bg-gray-50 rounded-md"></div>
            </div>
            
            <div class="flex justify-end">
                <button type="button" onclick="closeModal('viewModal')" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500">
                    Close
                </button>
            </div>
        </div>
    </div>
    
    <!-- View Reason Modal -->
    <div id="reasonModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Request Reason</h3>
                <button type="button" onclick="closeModal('reasonModal')" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="mb-4">
                <div id="full_reason" class="text-sm text-gray-700 p-3 bg-gray-50 rounded-md"></div>
            </div>
            
            <div class="flex justify-end">
                <button type="button" onclick="closeModal('reasonModal')" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500">
                    Close
                </button>
            </div>
        </div>
    </div>
    
    <script>
        function approveRequest(requestId) {
            if (confirm('Are you sure you want to approve this room change request?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="request_id" value="${requestId}">
                    <input type="hidden" name="action" value="approve">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function rejectRequest(requestId) {
            document.getElementById('rejection_request_id').value = requestId;
            document.getElementById('rejectionModal').classList.remove('hidden');
        }

        function closeRejectionModal() {
            document.getElementById('rejectionModal').classList.add('hidden');
        }
        
        function viewDetails(id, student, currentHostel, currentRoom, requestedHostel, requestedRoom, reason, status, rejectionReason) {
            document.getElementById('view_student').textContent = student;
            document.getElementById('view_current').textContent = currentHostel + ' - Room ' + currentRoom;
            document.getElementById('view_requested').textContent = requestedHostel + ' - Room ' + requestedRoom;
            document.getElementById('view_reason').textContent = reason;
            
            // Format status display
            let statusText = '';
            let statusClass = '';
            if (status === 'pending') {
                statusText = 'Pending';
                statusClass = 'text-yellow-600';
            } else if (status === 'approved') {
                statusText = 'Approved';
                statusClass = 'text-green-600';
            } else if (status === 'rejected') {
                statusText = 'Rejected';
                statusClass = 'text-red-600';
            }
            
            document.getElementById('view_status').textContent = statusText;
            document.getElementById('view_status').className = 'text-base font-medium ' + statusClass;
            
            // Show/hide rejection reason
            if (status === 'rejected' && rejectionReason) {
                document.getElementById('rejection_reason_container').classList.remove('hidden');
                document.getElementById('view_rejection_reason').textContent = rejectionReason;
            } else {
                document.getElementById('rejection_reason_container').classList.add('hidden');
            }
            
            document.getElementById('viewModal').classList.remove('hidden');
        }
        
        function viewReason(reason) {
            document.getElementById('full_reason').textContent = reason;
            document.getElementById('reasonModal').classList.remove('hidden');
        }
        
        function viewRejectionReason(reason) {
            document.getElementById('full_reason').textContent = reason;
            document.getElementById('reasonModal').classList.remove('hidden');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const modals = ['rejectionModal', 'viewModal', 'reasonModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (event.target === modal) {
                    closeModal(modalId);
                }
            });
        };
    </script>
</body>
</html>