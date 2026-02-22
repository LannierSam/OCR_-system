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

// Fetch all students
$stmt = $pdo->prepare("
    SELECT u.*, 
           h.name as hostel_name, 
           r.room_number,
           a.status as allocation_status
    FROM users u
    LEFT JOIN allocations a ON u.id = a.user_id AND a.academic_year = ? AND a.semester = ?
    LEFT JOIN rooms r ON a.room_id = r.id
    LEFT JOIN hostels h ON r.hostel_id = h.id
    WHERE u.role = 'student'
    ORDER BY u.full_name ASC
");
$stmt->execute([getCurrentAcademicYear(), getCurrentSemester()]);
$students = $stmt->fetchAll();

// Handle export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="students_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Full Name', 'Index Number', 'Email', 'Mobile Number', 'Parent Contact', 'Program', 'Level', 'Hostel', 'Room', 'Status']);
    
    foreach ($students as $student) {
        fputcsv($output, [
            $student['full_name'],
            $student['index_number'],
            $student['email'],
            $student['mobile_number'] ?? '',
            $student['parent_contact'] ?? '',
            $student['program'],
            $student['level'],
            $student['hostel_name'] ?? '',
            $student['room_number'] ?? '',
            $student['allocation_status'] ?? ''
        ]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Students</h1>
                <div class="flex space-x-2">
                    <a href="?export=csv" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg flex items-center">
                        <i class="fas fa-file-csv mr-2"></i> Export to CSV
                    </a>
                </div>
            </div>
            
            <!-- Advanced Search/Filter Section -->
            <div class="bg-white p-4 rounded-lg shadow mb-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                    <div class="flex-1 md:mr-4">
                        <input type="text" id="searchInput" placeholder="Search by name, index number, email, or parent contact..." 
                               class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    
                    <div class="flex flex-wrap gap-2">
                        <select id="levelFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Levels</option>
                            <option value="100">Level 100</option>
                            <option value="200">Level 200</option>
                            <option value="300">Level 300</option>
                            <option value="400">Level 400</option>
                        </select>
                        
                        <select id="allocationFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">All Allocations</option>
                            <option value="allocated">Allocated</option>
                            <option value="not_allocated">Not Allocated</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                        </select>
                        
                        <select id="contactFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Contact Info</option>
                            <option value="has_mobile">Has Mobile</option>
                            <option value="no_mobile">No Mobile</option>
                            <option value="has_parent">Has Parent Contact</option>
                            <option value="no_parent">No Parent Contact</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Students Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Program/Level</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Allocation</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($students as $student): ?>
                                <tr class="student-row" 
                                    data-level="<?php echo $student['level']; ?>"
                                    data-allocation="<?php echo empty($student['hostel_name']) ? 'not_allocated' : $student['allocation_status']; ?>"
                                    data-mobile="<?php echo htmlspecialchars($student['mobile_number'] ?? ''); ?>"
                                    data-parent="<?php echo htmlspecialchars($student['parent_contact'] ?? ''); ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <img class="h-10 w-10 rounded-full object-cover" 
                                                     src="/allocation-system/uploads/profile_pictures/<?php echo $student['profile_picture']; ?>" 
                                                     alt="Profile">
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900 student-name">
                                                    <?php echo htmlspecialchars($student['full_name']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500 student-index">
                                                    <?php echo htmlspecialchars($student['index_number']); ?>
                                                </div>
                                                <div class="text-sm text-gray-500 student-email">
                                                    <?php echo htmlspecialchars($student['email']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">
                                            <?php if (!empty($student['mobile_number'])): ?>
                                                <div><i class="fas fa-phone text-gray-400 mr-1"></i> <?php echo htmlspecialchars($student['mobile_number']); ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($student['parent_contact'])): ?>
                                                <div><i class="fas fa-user-friends text-gray-400 mr-1"></i> <?php echo htmlspecialchars($student['parent_contact']); ?></div>
                                            <?php endif; ?>
                                            <?php if (empty($student['mobile_number']) && empty($student['parent_contact'])): ?>
                                                <span class="text-gray-400">No contacts</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900"><?php echo htmlspecialchars($student['program']); ?></div>
                                        <div class="text-sm text-gray-500">Level <?php echo $student['level']; ?></div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if ($student['hostel_name']): ?>
                                            <div class="text-sm text-gray-900"><?php echo htmlspecialchars($student['hostel_name']); ?></div>
                                            <div class="text-sm text-gray-500">Room <?php echo htmlspecialchars($student['room_number']); ?></div>
                                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                                <?php echo $student['allocation_status'] === 'approved' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                                                <?php echo ucfirst($student['allocation_status']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-gray-400">Not allocated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <a href="student_details.php?id=<?php echo $student['id']; ?>" class="text-blue-600 hover:text-blue-800 mr-3">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const levelFilter = document.getElementById('levelFilter');
            const allocationFilter = document.getElementById('allocationFilter');
            const contactFilter = document.getElementById('contactFilter');
            
            function filterStudents() {
                const searchTerm = searchInput.value.toLowerCase();
                const levelValue = levelFilter.value;
                const allocationValue = allocationFilter.value;
                const contactValue = contactFilter.value;
                
                document.querySelectorAll('.student-row').forEach(row => {
                    const name = row.querySelector('.student-name').textContent.toLowerCase();
                    const index = row.querySelector('.student-index').textContent.toLowerCase();
                    const email = row.querySelector('.student-email').textContent.toLowerCase();
                    const level = row.getAttribute('data-level');
                    const allocation = row.getAttribute('data-allocation');
                    const mobile = row.getAttribute('data-mobile') || '';
                    const parent = row.getAttribute('data-parent') || '';
                    
                    let showBySearch = name.includes(searchTerm) || 
                                      index.includes(searchTerm) || 
                                      email.includes(searchTerm) ||
                                      mobile.includes(searchTerm) ||
                                      parent.includes(searchTerm);
                    
                    let showByLevel = levelValue === '' || level === levelValue;
                    let showByAllocation = allocationValue === '' || allocation === allocationValue;
                    
                    let showByContact = true;
                    if (contactValue === 'has_mobile') {
                        showByContact = mobile !== '';
                    } else if (contactValue === 'no_mobile') {
                        showByContact = mobile === '';
                    } else if (contactValue === 'has_parent') {
                        showByContact = parent !== '';
                    } else if (contactValue === 'no_parent') {
                        showByContact = parent === '';
                    }
                    
                    row.style.display = (showBySearch && showByLevel && showByAllocation && showByContact) ? '' : 'none';
                });
            }
            
            searchInput.addEventListener('input', filterStudents);
            levelFilter.addEventListener('change', filterStudents);
            allocationFilter.addEventListener('change', filterStudents);
            contactFilter.addEventListener('change', filterStudents);
        });
    </script>
</body>
</html>