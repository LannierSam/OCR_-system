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

// Fetch all students with contact information
$stmt = $pdo->prepare("
    SELECT id, full_name, index_number, email, mobile_number, parent_name, parent_contact, gender, level, program
    FROM users
    WHERE role = 'student'
    ORDER BY full_name ASC
");
$stmt->execute();
$students = $stmt->fetchAll();

// Handle export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="student_contacts_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Full Name', 'Index Number', 'Email', 'Mobile Number', 'Parent/Guardian', 'Parent Contact', 'Gender', 'Level', 'Program']);
    
    foreach ($students as $student) {
        fputcsv($output, [
            $student['full_name'],
            $student['index_number'],
            $student['email'],
            $student['mobile_number'],
            $student['parent_name'],
            $student['parent_contact'],
            $student['gender'],
            $student['level'],
            $student['program']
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
    <title>Student Contacts - Admin Dashboard</title>
    <link rel="icon" type="image/png" href="../assets/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64 md:pl-64 sm:pl-0">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Student Contact Information</h1>
                <div class="flex space-x-2">
                    <a href="?export=csv" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-lg flex items-center">
                        <i class="fas fa-file-csv mr-2"></i> Export to CSV
                    </a>
                </div>
            </div>
            
            <!-- Search and Filter -->
            <div class="bg-white p-4 rounded-lg shadow mb-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between space-y-4 md:space-y-0">
                    <div class="flex-1 md:mr-4">
                        <input type="text" id="searchInput" placeholder="Search by name, index number, email, or contact..." 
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
                        
                        <select id="contactFilter" class="px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Contact Status</option>
                            <option value="has_mobile">Has Mobile</option>
                            <option value="no_mobile">No Mobile</option>
                            <option value="has_parent">Has Parent Contact</option>
                            <option value="no_parent">No Parent Contact</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <!-- Students Contact Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Mobile Number</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parent/Guardian</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Parent Contact</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($students as $student): ?>
                                <tr class="student-row" 
                                    data-level="<?php echo $student['level']; ?>"
                                    data-mobile="<?php echo htmlspecialchars($student['mobile_number'] ?? ''); ?>"
                                    data-parent="<?php echo htmlspecialchars($student['parent_contact'] ?? ''); ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div>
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
                                        <?php if (!empty($student['mobile_number'])): ?>
                                            <a href="tel:<?php echo htmlspecialchars($student['mobile_number']); ?>" class="text-blue-600 hover:text-blue-800">
                                                <?php echo htmlspecialchars($student['mobile_number']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-400">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($student['parent_name'])): ?>
                                            <?php echo htmlspecialchars($student['parent_name']); ?>
                                        <?php else: ?>
                                            <span class="text-gray-400">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php if (!empty($student['parent_contact'])): ?>
                                            <a href="tel:<?php echo htmlspecialchars($student['parent_contact']); ?>" class="text-blue-600 hover:text-blue-800">
                                                <?php echo htmlspecialchars($student['parent_contact']); ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-400">Not provided</span>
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
            const contactFilter = document.getElementById('contactFilter');
            
            function filterStudents() {
                const searchTerm = searchInput.value.toLowerCase();
                const levelValue = levelFilter.value;
                const contactValue = contactFilter.value;
                
                document.querySelectorAll('.student-row').forEach(row => {
                    const name = row.querySelector('.student-name').textContent.toLowerCase();
                    const index = row.querySelector('.student-index').textContent.toLowerCase();
                    const email = row.querySelector('.student-email').textContent.toLowerCase();
                    const level = row.getAttribute('data-level');
                    const mobile = row.getAttribute('data-mobile') || '';
                    const parent = row.getAttribute('data-parent') || '';
                    
                    let showBySearch = name.includes(searchTerm) || 
                                      index.includes(searchTerm) || 
                                      email.includes(searchTerm) ||
                                      mobile.includes(searchTerm) ||
                                      parent.includes(searchTerm);
                    
                    let showByLevel = levelValue === '' || level === levelValue;
                    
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
                    
                    row.style.display = (showBySearch && showByLevel && showByContact) ? '' : 'none';
                });
            }
            
            searchInput.addEventListener('input', filterStudents);
            levelFilter.addEventListener('change', filterStudents);
            contactFilter.addEventListener('change', filterStudents);
        });
    </script>
</body>
</html>