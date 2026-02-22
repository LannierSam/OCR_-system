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

// Handle receipt verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receipt_id = $_POST['receipt_id'];
    $status = $_POST['status'];
    $reason = $_POST['reason'] ?? '';

    $stmt = $pdo->prepare("
        UPDATE receipts 
        SET status = ?, rejection_reason = ?, verified_at = NOW(), verified_by = ?
        WHERE id = ?
    ");

    if ($stmt->execute([$status, $reason, $_SESSION['user_id'], $receipt_id])) {
        // Get receipt details for notification
        $stmt = $pdo->prepare("
            SELECT r.*, u.id as user_id, u.email
            FROM receipts r
            JOIN users u ON r.user_id = u.id
            WHERE r.id = ?
        ");
        $stmt->execute([$receipt_id]);
        $receipt = $stmt->fetch();

        // Create notification
        $message = $status === 'approved' 
            ? "Your payment receipt has been verified and approved."
            : "Your payment receipt has been rejected. Reason: {$reason}";

        createNotification($pdo, $receipt['user_id'], 'receipt_' . $status, $message);
        $_SESSION['success'] = "Receipt status updated successfully.";
    }
}

// Get all receipts
$stmt = $pdo->prepare("
    SELECT r.*,
           u.full_name, u.index_number, u.program, u.level,
           v.full_name as verifier_name
    FROM receipts r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    ORDER BY r.created_at DESC
");
$stmt->execute();
$receipts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Receipts</title>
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
                <h2 class="text-2xl font-bold mb-6">Verify Payment Receipts</h2>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Submitted</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Verified By</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($receipts as $receipt): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($receipt['full_name']); ?>
                                        </div>
                                        <div class="text-sm text-gray-500">
                                            <?php echo htmlspecialchars($receipt['index_number']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900">
                                            <?php echo formatAmount($receipt['amount']); ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php echo match($receipt['status']) {
                                                'pending' => 'bg-yellow-100 text-yellow-800',
                                                'approved' => 'bg-green-100 text-green-800',
                                                'rejected' => 'bg-red-100 text-red-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            }; ?>">
                                            <?php echo ucfirst($receipt['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <?php echo date('M j, Y', strtotime($receipt['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        <?php echo $receipt['verifier_name'] ? htmlspecialchars($receipt['verifier_name']) : '-'; ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm font-medium">
                                        <a href="../uploads/receipts/<?php echo $receipt['file_path']; ?>" 
                                           target="_blank"
                                           class="text-blue-600 hover:text-blue-900 mr-3">
                                            View Receipt
                                        </a>
                                        <?php if ($receipt['status'] === 'pending'): ?>
                                            <button onclick="approveReceipt(<?php echo $receipt['id']; ?>)"
                                                    class="text-green-600 hover:text-green-900 mr-3">
                                                Approve
                                            </button>
                                            <button onclick="rejectReceipt(<?php echo $receipt['id']; ?>)"
                                                    class="text-red-600 hover:text-red-900">
                                                Reject
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for rejection reason -->
    <div id="rejectionModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3 text-center">
                <h3 class="text-lg leading-6 font-medium text-gray-900">Rejection Reason</h3>
                <div class="mt-2 px-7 py-3">
                    <textarea id="rejectionReason" class="w-full px-3 py-2 text-gray-700 border rounded-lg focus:outline-none" 
                              rows="4" placeholder="Enter reason for rejection"></textarea>
                </div>
                <div class="items-center px-4 py-3">
                    <button id="confirmReject" class="px-4 py-2 bg-red-500 text-white text-base font-medium rounded-md shadow-sm hover:bg-red-600 focus:outline-none">
                        Confirm
                    </button>
                    <button onclick="closeRejectionModal()" class="px-4 py-2 bg-gray-500 text-white text-base font-medium rounded-md shadow-sm hover:bg-gray-600 focus:outline-none ml-3">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentReceiptId = null;

        function approveReceipt(id) {
            if (confirm('Are you sure you want to approve this receipt?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="receipt_id" value="${id}">
                    <input type="hidden" name="status" value="approved">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function rejectReceipt(id) {
            currentReceiptId = id;
            document.getElementById('rejectionModal').classList.remove('hidden');
        }

        function closeRejectionModal() {
            document.getElementById('rejectionModal').classList.add('hidden');
            document.getElementById('rejectionReason').value = '';
            currentReceiptId = null;
        }

        document.getElementById('confirmReject').addEventListener('click', function() {
            const reason = document.getElementById('rejectionReason').value.trim();
            if (!reason) {
                alert('Please provide a reason for rejection');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="receipt_id" value="${currentReceiptId}">
                <input type="hidden" name="status" value="rejected">
                <input type="hidden" name="reason" value="${reason}">
            `;
            document.body.appendChild(form);
            form.submit();
        });
    </script>

    <?php include '../includes/footer.php'; ?>
</body>
</html>