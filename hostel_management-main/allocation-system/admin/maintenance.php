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

// Handle status update
if (isset($_POST['update_status']) && isset($_POST['request_id']) && isset($_POST['status'])) {
    $request_id = $_POST['request_id'];
    $status = $_POST['status'];
    $admin_notes = isset($_POST['admin_notes']) ? trim($_POST['admin_notes']) : '';
    
    try {
        $stmt = $pdo->prepare("UPDATE maintenance_requests SET status = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $admin_notes, $request_id]);
        
        // Get user ID for notification
        $stmt = $pdo->prepare("SELECT user_id, issue_type FROM maintenance_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        // Create notification for student
        $message = "Your maintenance request for '{$request['issue_type']}' has been updated to: " . ucfirst(str_replace('_', ' ', $status));
        createNotification($pdo, $request['user_id'], 'maintenance', $message);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'update_maintenance', "Updated maintenance request ID: $request_id to status: $status");
        
        $_SESSION['success'] = "Maintenance request status updated successfully!";
        header("Location: maintenance.php");
        exit();
    } catch (PDOException $e) {
        $error = "Error updating status: " . $e->getMessage();
    }
}

// Handle request deletion
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $request_id = $_GET['delete'];
    
    try {
        // Get user ID for notification
        $stmt = $pdo->prepare("SELECT user_id, issue_type FROM maintenance_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        $request = $stmt->fetch();
        
        // Delete the request
        $stmt = $pdo->prepare("DELETE FROM maintenance_requests WHERE id = ?");
        $stmt->execute([$request_id]);
        
        // Create notification for student
        $message = "Your maintenance request for '{$request['issue_type']}' has been removed by the administrator.";
        createNotification($pdo, $request['user_id'], 'maintenance', $message);
        
        // Log activity
        logActivity($_SESSION['user_id'], 'delete_maintenance', "Deleted maintenance request ID: $request_id");
        
        $_SESSION['success'] = "Maintenance request deleted successfully!";
        header("Location: maintenance.php");
        exit();
    } catch (PDOException $e) {
        $error = "Error deleting request: " . $e->getMessage();
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query based on filters
$query = "
    SELECT mr.*, u.full_name, u.index_number, r.room_number, h.name as hostel_name
    FROM maintenance_requests mr
    JOIN users u ON mr.user_id = u.id
    JOIN rooms r ON mr.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE 1=1
";

$params = [];

if ($status_filter !== 'all') {
    $query .= " AND mr.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (u.full_name LIKE ? OR u.index_number LIKE ? OR r.room_number LIKE ? OR mr.issue_type LIKE ? OR mr.description LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
}

$query .= " ORDER BY 
    CASE 
        WHEN mr.status = 'pending' THEN 1
        WHEN mr.status = 'in_progress' THEN 2
        WHEN mr.status = 'completed' THEN 3
    END, 
    mr.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$maintenance_requests = $stmt->fetchAll();

// Get counts for dashboard
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM maintenance_requests GROUP BY status");
$stmt->execute();
$status_counts = [];
while ($row = $stmt->fetch()) {
    $status_counts[$row['status']] = $row['count'];
}
$total_requests = array_sum($status_counts);
$pending_count = isset($status_counts['pending']) ? $status_counts['pending'] : 0;
$in_progress_count = isset($status_counts['in_progress']) ? $status_counts['in_progress'] : 0;
$completed_count = isset($status_counts['completed']) ? $status_counts['completed'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Requests - Hostel Management System</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-md p-6 mb-6 text-white">
                <h1 class="text-2xl font-bold text-center">Maintenance Requests</h1>
                <p class="text-center text-blue-100 mt-2">Manage student maintenance requests</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                    <p><?php echo $error; ?></p>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6" role="alert">
                    <p><?php echo $_SESSION['success']; ?></p>
                </div>
                <?php unset($_SESSION['success']); ?>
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
                            <i class="fas fa-tools text-blue-500"></i>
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
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-500">In Progress</p>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $in_progress_count; ?></h3>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <i class="fas fa-spinner text-purple-500"></i>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm text-gray-500">Completed</p>
                            <h3 class="text-2xl font-bold text-gray-800"><?php echo $completed_count; ?></h3>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-check text-green-500"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filters and Search -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <form method="GET" action="" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1">
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Filter by Status</label>
                        <select id="status" name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Requests</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        </select>
                    </div>
                    
                    <div class="flex-1">
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <div class="relative">
                            <input type="text" id="search" name="search" placeholder="Search by name, ID, room, issue..." class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" value="<?php echo htmlspecialchars($search); ?>">
                            <button type="submit" class="absolute right-0 top-0 h-full px-4 text-gray-500 hover:text-blue-500">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                            Apply Filters
                        </button>
                        
                        <?php if (!empty($search) || $status_filter !== 'all'): ?>
                            <a href="maintenance.php" class="ml-2 bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500">
                                Clear
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <!-- Maintenance Requests Table -->
            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-200">
                    <h3 class="font-semibold text-gray-700">Maintenance Requests</h3>
                </div>
                
                <?php if (count($maintenance_requests) > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Issue</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($maintenance_requests as $request): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div>
                                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($request['full_name']); ?></div>
                                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($request['index_number']); ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="text-sm text-gray-900"><?php echo htmlspecialchars($request['hostel_name']); ?></div>
                                            <div class="text-sm text-gray-500">Room <?php echo htmlspecialchars($request['room_number']); ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($request['issue_type']); ?></div>
                                            <div class="text-sm text-gray-500 max-w-xs truncate"><?php echo htmlspecialchars($request['description']); ?></div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <?php if ($request['status'] === 'pending'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                    Pending
                                                </span>
                                            <?php elseif ($request['status'] === 'in_progress'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">
                                                    In Progress
                                                </span>
                                            <?php elseif ($request['status'] === 'completed'): ?>
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                    Completed
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                            <?php echo date('M d, Y', strtotime($request['created_at'])); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                            <button type="button" onclick="openModal(<?php echo $request['id']; ?>, '<?php echo htmlspecialchars(addslashes($request['issue_type'])); ?>', '<?php echo htmlspecialchars(addslashes($request['description'])); ?>', '<?php echo $request['status']; ?>', '<?php echo htmlspecialchars(addslashes($request['admin_notes'] ?? '')); ?>')" class="text-blue-600 hover:text-blue-900 mr-3">
                                                <i class="fas fa-edit"></i> Update
                                            </button>
                                            <a href="?delete=<?php echo $request['id']; ?>" class="text-red-600 hover:text-red-900" onclick="return confirm('Are you sure you want to delete this request?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="p-6 text-center text-gray-500">
                        <p>No maintenance requests found</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal for updating status -->
    <div id="updateModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-medium text-gray-900">Update Maintenance Request</h3>
                <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form id="updateForm" method="POST" action="">
                <input type="hidden" id="request_id" name="request_id" value="">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Issue Type</label>
                    <p id="modal_issue_type" class="text-gray-900"></p>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <p id="modal_description" class="text-gray-700 text-sm"></p>
                </div>
                
                <div class="mb-4">
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select id="modal_status" name="status" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="pending">Pending</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="admin_notes" class="block text-sm font-medium text-gray-700 mb-1">Admin Notes</label>
                    <textarea id="modal_admin_notes" name="admin_notes" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Add notes about this maintenance request..."></textarea>
                </div>
                
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal()" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-gray-500">
                        Cancel
                    </button>
                    <button type="submit" name="update_status" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        Update Status
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id, issueType, description, status, adminNotes) {
            document.getElementById('request_id').value = id;
            document.getElementById('modal_issue_type').textContent = issueType;
            document.getElementById('modal_description').textContent = description;
            document.getElementById('modal_status').value = status;
            document.getElementById('modal_admin_notes').value = adminNotes;
            document.getElementById('updateModal').classList.remove('hidden');
        }
        
        function closeModal() {
            document.getElementById('updateModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        document.getElementById('updateModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>