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

// Fetch admin details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

// Fetch statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
$stmt->execute();
$totalStudents = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM allocations WHERE academic_year = ? AND semester = ?");
$stmt->execute([getCurrentAcademicYear(), getCurrentSemester()]);
$totalAllocations = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM maintenance_requests WHERE status = 'pending'");
$stmt->execute();
$pendingRequests = $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM hostels");
$stmt->execute();
$totalHostels = $stmt->fetch()['total'];

// Fetch recent allocations
$stmt = $pdo->prepare("
    SELECT a.*, u.full_name, u.index_number, h.name as hostel_name, r.room_number, b.bed_number
    FROM allocations a
    JOIN users u ON a.user_id = u.id
    JOIN rooms r ON a.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    JOIN beds b ON a.bed_id = b.id
    WHERE a.academic_year = ? AND a.semester = ?
    ORDER BY a.created_at DESC
    LIMIT 5
");
$stmt->execute([getCurrentAcademicYear(), getCurrentSemester()]);
$recentAllocations = $stmt->fetchAll();

// Fetch pending maintenance requests
$stmt = $pdo->prepare("
    SELECT mr.*, u.full_name, u.index_number, h.name as hostel_name, r.room_number
    FROM maintenance_requests mr
    JOIN users u ON mr.user_id = u.id
    JOIN rooms r ON mr.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    WHERE mr.status = 'pending'
    ORDER BY mr.created_at DESC
    LIMIT 5
");
$stmt->execute();
$pendingMaintenanceRequests = $stmt->fetchAll();

// Fetch announcements
$stmt = $pdo->prepare("
    SELECT * FROM announcements 
    WHERE is_active = 1
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute();
$announcements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin Portal</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        .gradient-header {
            background: linear-gradient(90deg, #3b82f6 0%, #2563eb 100%);
        }
    </style>
</head>
<?php include "../includes/header.php" ?>
<body class="bg-gray-50">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="gradient-header rounded-lg shadow-md p-6 mb-8 text-white">
                <h1 class="text-2xl font-bold text-center">Admin Dashboard</h1>
                <p class="text-center text-blue-100 mt-2">Welcome back, <?php echo htmlspecialchars($admin['full_name']); ?></p>
            </div>
            
            <div class="max-w-6xl mx-auto">
                <!-- Two-column layout for main content -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left column - Admin info and statistics -->
                    <div class="lg:col-span-2">
                        <!-- Admin Profile Summary -->
                        <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
                            <div class="flex flex-col md:flex-row md:items-center">
                                <div class="md:w-1/4 flex justify-center mb-4 md:mb-0">
                                    <div class="relative">
                                        <img src="../uploads/profile_pictures/<?php echo htmlspecialchars($admin['profile_picture']); ?>" 
                                            alt="Profile" class="w-24 h-24 rounded-full object-cover border-4 border-blue-100">
                                        <div class="absolute bottom-0 right-0 bg-blue-500 rounded-full p-1 border-2 border-white">
                                            <a href="profile.php" class="text-white">
                                                <i class="fas fa-pencil-alt text-xs"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="md:w-3/4 text-center md:text-left md:pl-6">
                                    <h2 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($admin['full_name']); ?></h2>
                                    <div class="flex flex-wrap justify-center md:justify-start gap-2 mt-2">
                                        <span class="bg-blue-50 rounded-full px-3 py-1 text-xs text-blue-700 font-medium">
                                            Administrator
                                        </span>
                                        <span class="bg-gray-100 rounded-full px-3 py-1 text-xs text-gray-700 font-medium">
                                            <?php echo htmlspecialchars($admin['email']); ?>
                                        </span>
                                    </div>
                                    <div class="mt-3 flex flex-wrap justify-center md:justify-start gap-2">
                                        <a href="profile.php" class="inline-flex items-center px-3 py-1 border border-blue-300 text-xs rounded-md text-blue-700 bg-blue-50 hover:bg-blue-100">
                                            <i class="fas fa-user mr-1"></i> View Profile
                                        </a>
                                        <a href="change_password.php" class="inline-flex items-center px-3 py-1 border border-purple-300 text-xs rounded-md text-purple-700 bg-purple-50 hover:bg-purple-100">
                                            <i class="fas fa-key mr-1"></i> Change Password
                                        </a>
                                        <a href="settings.php" class="inline-flex items-center px-3 py-1 border border-green-300 text-xs rounded-md text-green-700 bg-green-50 hover:bg-green-100">
                                            <i class="fas fa-cog mr-1"></i> Settings
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Statistics Cards -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center">
                                <div class="bg-blue-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-users text-blue-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Total Students</h3>
                                <p class="text-2xl font-bold text-blue-600 mt-1"><?php echo $totalStudents; ?></p>
                            </div>
                            
                            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center">
                                <div class="bg-green-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-bed text-green-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Allocations</h3>
                                <p class="text-2xl font-bold text-green-600 mt-1"><?php echo $totalAllocations; ?></p>
                            </div>
                            
                            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center">
                                <div class="bg-red-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-tools text-red-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Pending Requests</h3>
                                <p class="text-2xl font-bold text-red-600 mt-1"><?php echo $pendingRequests; ?></p>
                            </div>
                            
                            <div class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center">
                                <div class="bg-purple-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-building text-purple-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Total Hostels</h3>
                                <p class="text-2xl font-bold text-purple-600 mt-1"><?php echo $totalHostels; ?></p>
                            </div>
                        </div>
                        
                        <!-- Recent Allocations -->
                        <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-xl font-bold text-gray-800">Recent Allocations</h2>
                                <a href="allocations.php" class="text-blue-600 hover:text-blue-800 text-sm">
                                    View All <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                            
                            <?php if (count($recentAllocations) > 0): ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hostel</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Room/Bed</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($recentAllocations as $allocation): ?>
                                                <tr>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="flex items-center">
                                                            <div>
                                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($allocation['full_name']); ?></div>
                                                                <div class="text-sm text-gray-500"><?php echo htmlspecialchars($allocation['index_number']); ?></div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="text-sm text-gray-900"><?php echo htmlspecialchars($allocation['hostel_name']); ?></div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <div class="text-sm text-gray-900">Room <?php echo htmlspecialchars($allocation['room_number']); ?>, Bed <?php echo $allocation['bed_number']; ?></div>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                            <?php echo $allocation['status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                            <?php echo ucfirst($allocation['status']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-gray-500">No recent allocations found.</div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Quick Actions Grid -->
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                            <a href="students.php" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center hover:bg-gray-50">
                                <div class="bg-blue-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-user-graduate text-blue-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Manage Students</h3>
                                <p class="text-xs text-gray-500 mt-1">View and edit students</p>
                            </a>
                            
                            <a href="hostels.php" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center hover:bg-gray-50">
                                <div class="bg-green-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-building text-green-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Manage Hostels</h3>
                                <p class="text-xs text-gray-500 mt-1">Add or edit hostels</p>
                            </a>
                            
                            <a href="maintenance.php" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center hover:bg-gray-50">
                                <div class="bg-red-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-tools text-red-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Maintenance</h3>
                                <p class="text-xs text-gray-500 mt-1">Handle requests</p>
                            </a>
                            
                            <a href="announcements.php" class="bg-white p-4 rounded-lg shadow-sm border border-gray-100 flex flex-col items-center text-center hover:bg-gray-50">
                                <div class="bg-purple-50 p-3 rounded-full mb-2">
                                    <i class="fas fa-bullhorn text-purple-500"></i>
                                </div>
                                <h3 class="font-medium text-gray-800">Announcements</h3>
                                <p class="text-xs text-gray-500 mt-1">Post updates</p>
                            </a>
                        </div>
                    </div>
                    
                    <!-- Right column - Announcements and Maintenance Requests -->
                    <div class="lg:col-span-1">
                        <!-- Announcements Card -->
                        <div class="bg-white rounded-xl shadow-md p-6 mb-8 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-xl font-bold text-gray-800">Announcements</h2>
                                <a href="announcements.php" class="text-blue-600 hover:text-blue-800 text-sm">
                                    Manage <i class="fas fa-cog ml-1"></i>
                                </a>
                            </div>
                            
                            <?php if (count($announcements) > 0): ?>
                                <div class="space-y-4 max-h-80 overflow-y-auto pr-2">
                                    <?php foreach ($announcements as $announcement): ?>
                                        <div class="border-l-4 border-blue-400 pl-4 py-1">
                                            <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                            <p class="text-sm text-gray-600 mt-1"><?php echo$announcement['content']; ?></p>
                                            <p class="text-xs text-gray-500 mt-2 flex items-center">
                                                <i class="far fa-clock mr-1"></i> 
                                                <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                            </p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="flex flex-col items-center justify-center h-40">
                                    <div class="bg-blue-50 p-4 rounded-full mb-3">
                                        <i class="fas fa-bell-slash text-blue-400 text-xl"></i>
                                    </div>
                                    <p class="text-gray-500 text-center">No announcements at this time.</p>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mt-4 text-center">
                                <a href="announcements.php" class="inline-flex items-center px-3 py-2 border border-blue-300 text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-50 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                    <i class="fas fa-plus mr-1"></i> Add New Announcement
                                </a>
                            </div>
                        </div>
                        
                        <!-- Pending Maintenance Requests -->
                        <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-xl font-bold text-gray-800">Pending Maintenance</h2>
                                <a href="maintenance.php" class="text-blue-600 hover:text-blue-800 text-sm">
                                    View All <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                            
                            <?php if (count($pendingMaintenanceRequests) > 0): ?>
                                <div class="space-y-4 max-h-80 overflow-y-auto pr-2">
                                    <?php foreach ($pendingMaintenanceRequests as $request): ?>
                                        <div class="border border-gray-200 rounded-lg p-3 hover:bg-gray-50">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($request['issue_type']); ?></h3>
                                                    <p class="text-sm text-gray-600 mt-1"><?php echo nl2br(htmlspecialchars($request['description'])); ?></p>
                                                </div>
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                    Pending
                                                </span>
                                            </div>
                                            <div class="mt-2 text-xs text-gray-500">
                                                <div class="flex items-center">
                                                    <i class="fas fa-user mr-1"></i>
                                                    <span><?php echo htmlspecialchars($request['full_name']); ?></span>
                                                </div>
                                                <div class="flex items-center mt-1">
                                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                                    <span><?php echo htmlspecialchars($request['hostel_name']); ?>, Room <?php echo htmlspecialchars($request['room_number']); ?></span>
                                                </div>
                                                <div class="flex items-center mt-1">
                                                    <i class="far fa-clock mr-1"></i>
                                                    <span><?php echo date('M d, Y', strtotime($request['created_at'])); ?></span>
                                                </div>
                                            </div>
                                            <div class="mt-3 flex justify-end">
                                                <a href="maintenance.php?id=<?php echo $request['id']; ?>" class="inline-flex items-center px-2 py-1 border border-gray-300 text-xs rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                                    <i class="fas fa-eye mr-1"></i> View Details
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="flex flex-col items-center justify-center h-40">
                                    <div class="bg-green-50 p-4 rounded-full mb-3">
                                        <i class="fas fa-check text-green-400 text-xl"></i>
                                    </div>
                                    <p class="text-gray-500 text-center">No pending maintenance requests.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>