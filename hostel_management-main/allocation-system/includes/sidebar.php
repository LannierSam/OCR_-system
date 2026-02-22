<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_role = $_SESSION['role'] ?? '';
?>

<!-- Mobile Menu Toggle -->
<button class="mobile-toggle fixed top-4 left-4 z-50 bg-blue-600 text-white p-2 rounded-lg md:hidden">
    <i class="fas fa-bars"></i>
</button>

<!-- Mobile Overlay -->
<div class="mobile-overlay fixed inset-0 bg-black bg-opacity-50 z-40 hidden"></div>

<?php if ($user_role === 'admin'): ?>
    <div class="sidebar fixed top-0 left-0 h-screen bg-gray-900 text-white w-64 overflow-y-auto z-50 transition-transform duration-300 ease-in-out transform -translate-x-full md:translate-x-0">
        <div class="flex justify-center items-center py-6 border-b border-gray-700">
            <img class="h-20 w-auto" src="/allocation-system/assets/images/logo.png" alt="HCU Logo">
        </div>
        <div class="p-4 bg-gray-800">
            <h2 class="text-xl font-bold flex items-center">
                <i class="fas fa-user-shield mr-2"></i>Admin Panel
            </h2>
            <p class="text-xs text-gray-400 mt-1">Manage hostel allocations</p>
        </div>
        
        <nav class="mt-4">
            <div class="px-4 py-2 text-xs text-gray-400 uppercase">Main</div>
            <a href="/allocation-system/admin/dashboard.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'dashboard.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-tachometer-alt w-5 mr-3"></i>
                <span>Dashboard</span>
            </a>
            
            <div class="px-4 py-2 text-xs text-gray-400 uppercase mt-4">User Management</div>
            <a href="/allocation-system/admin/students.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'students.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-user-graduate w-5 mr-3"></i>
                <span>Students</span>
            </a>
            
            <div class="px-4 py-2 text-xs text-gray-400 uppercase mt-4">Hostel Management</div>
            <a href="/allocation-system/admin/hostels.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'hostels.php' || $current_page === 'manage_hostels.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-building w-5 mr-3"></i>
                <span>Manage Hostels</span>
            </a>
            
            <a href="/allocation-system/admin/rooms.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'rooms.php' || $current_page === 'manage_rooms.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-door-open w-5 mr-3"></i>
                <span>Manage Rooms</span>
            </a>
            
            <a href="/allocation-system/admin/receipts.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'receipts.php' || $current_page === 'verify_receipts.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-receipt w-5 mr-3"></i>
                <span>Verify Receipts</span>
            </a>
            
            <a href="/allocation-system/admin/approve_rooms.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'approve_rooms.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-check-circle w-5 mr-3"></i>
                <span>Approve Rooms</span>
            </a>
            
            <a href="/allocation-system/admin/reset_allocations.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'reset_allocations.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-redo-alt w-5 mr-3"></i>
                <span>Reset Allocations</span>
            </a>
            
            <a href="/allocation-system/admin/change_requests.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'change_requests.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-exchange-alt w-5 mr-3"></i>
                <span>Room Changes</span>
            </a>
            
            <a href="/allocation-system/admin/maintenance.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'maintenance.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-tools w-5 mr-3"></i>
                <span>Maintenance</span>
            </a>
            
            <div class="px-4 py-2 text-xs text-gray-400 uppercase mt-4">Communication</div>
            <a href="/allocation-system/admin/chat.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'chat.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-comments w-5 mr-3"></i>
                <span>Student Chat</span>
            </a>
            
            <a href="/allocation-system/admin/announcements.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'announcements.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-bullhorn w-5 mr-3"></i>
                <span>Announcements</span>
            </a>
            
            <div class="px-4 py-2 text-xs text-gray-400 uppercase mt-4">System</div>
            <a href="/allocation-system/admin/audit_logs.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'audit_logs.php' ? 'bg-blue-600 text-white' : 'text-gray-300 hover:bg-gray-700'; ?>">
                <i class="fas fa-history w-5 mr-3"></i>
                <span>Audit Logs</span>
            </a>
        </nav>
        
        <div class="border-t border-gray-700 mt-6 pt-4 pb-8 px-6">
            <a href="/allocation-system/auth/logout.php" class="flex items-center py-2 text-red-400 hover:text-red-300">
                <i class="fas fa-sign-out-alt w-5 mr-3"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="sidebar fixed top-0 left-0 h-screen bg-gray-900 text-white w-64 overflow-y-auto z-50 transition-transform duration-300 ease-in-out transform -translate-x-full md:translate-x-0">
        <div class="flex justify-center items-center py-6 border-b border-blue-800">
            <img class="h-20 w-auto" src="/allocation-system/assets/images/logo.png" alt="HCU Logo">
        </div>
        <div class="p-4 bg-blue-800">
            <h2 class="text-xl font-bold flex items-center">
                <i class="fas fa-user-graduate mr-2"></i>Student Portal
            </h2>
            <p class="text-xs text-blue-200 mt-1">Hostel allocation system</p>
        </div>
        
        <nav class="mt-4">
            <div class="px-4 py-2 text-xs text-blue-300 uppercase">Main</div>
            <a href="/allocation-system/student/dashboard.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'dashboard.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-tachometer-alt w-5 mr-3"></i>
                <span>Dashboard</span>
            </a>
            
            <div class="px-4 py-2 text-xs text-blue-300 uppercase mt-4">My Account</div>
            <a href="/allocation-system/student/profile.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'profile.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-user-circle w-5 mr-3"></i>
                <span>My Profile</span>
            </a>
            
            
            <div class="px-4 py-2 text-xs text-blue-300 uppercase mt-4">Hostel</div>
            <a href="/allocation-system/student/upload_receipt.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'upload_receipt.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-receipt w-5 mr-3"></i>
                <span>Upload Receipt</span>
            </a>
            
            <a href="/allocation-system/student/select_hostel.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'select_hostel.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-building w-5 mr-3"></i>
                <span>Select Room</span>
            </a>
            
            <a href="/allocation-system/student/maintenance_request.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'maintenance_request.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-tools w-5 mr-3"></i>
                <span>Report Issue</span>
            </a>
            
            <a href="/allocation-system/student/change_room.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'change_room.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-exchange-alt w-5 mr-3"></i>
                <span>Change Room</span>
            </a>
            
            <div class="px-4 py-2 text-xs text-blue-300 uppercase mt-4">Communication</div>
            <a href="/allocation-system/student/chat.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'chat.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-comments w-5 mr-3"></i>
                <span>Chat with Admin</span>
            </a>
            
            <a href="/allocation-system/student/notifications.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'notifications.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-bell w-5 mr-3"></i>
                <span>Notifications</span>
                <?php 
                if (isset($_SESSION['user_id'])) {
                    $unread = getUnreadNotificationsCount($pdo, $_SESSION['user_id']);
                    if ($unread > 0): 
                ?>
                <span class="ml-auto bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full"><?php echo $unread; ?></span>
                <?php endif; } ?>
            </a>
            
            <a href="/allocation-system/student/announcements.php" class="flex items-center px-6 py-3 <?php echo $current_page === 'announcements.php' ? 'bg-blue-600 text-white' : 'text-blue-100 hover:bg-blue-700'; ?>">
                <i class="fas fa-bullhorn w-5 mr-3"></i>
                <span>Announcements</span>
            </a>
        </nav>
        
        <div class="border-t border-blue-800 mt-6 pt-4 pb-8 px-6">
            <a href="/allocation-system/auth/logout.php" class="flex items-center py-2 text-red-300 hover:text-red-200">
                <i class="fas fa-sign-out-alt w-5 mr-3"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>
<?php endif; ?>

<style>
    @media (max-width: 768px) {
        body {
            padding-left: 0 !important;
        }
        .sidebar {
            box-shadow: 2px 0 8px rgba(0,0,0,0.3);
        }
        .sidebar.active {
            transform: translateX(0);
        }
        .mobile-overlay.active {
            display: block;
        }
        .pl-64 {
            padding-left: 0 !important;
        }
    }
</style>

<script>
    function toggleSidebar() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-overlay');
        const body = document.body;
        
        sidebar.classList.toggle('active');
        overlay.classList.toggle('active');
        body.classList.toggle('overflow-hidden');
    }

    // Add click event to mobile toggle button
    document.querySelector('.mobile-toggle').addEventListener('click', toggleSidebar);

    // Close sidebar when clicking overlay
    document.querySelector('.mobile-overlay').addEventListener('click', toggleSidebar);

    // Handle window resize
    window.addEventListener('resize', function() {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.mobile-overlay');
        const body = document.body;
        
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            body.classList.remove('overflow-hidden');
        }
    });
</script>



