<?php
if (!function_exists('getUnreadNotificationsCount')) {
    function getUnreadNotificationsCount($pdo, $user_id) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    }
}

// Get user data from database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<header class="bg-white shadow">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center py-4">
            <div class="flex items-center">

                <h1 class="ml-3 text-2xl font-bold text-gray-900">HCU Hostel Admin Portal</h1>
            </div>
            
            <div class="flex items-center space-x-4">
                <div class="relative">
                    <a href="/allocation-system/admin/notifications.php" class="text-gray-600 hover:text-gray-900">
                        <i class="fas fa-bell text-xl"></i>
                        <?php if ($unread_count = getUnreadNotificationsCount($pdo, $_SESSION['user_id'])): ?>
                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                                <?php echo $unread_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
                
                <?php
                // Fetch user data if not already set
                if (!isset($user)) {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $user = $stmt->fetch();
                }
                ?>
                
                <div class="flex items-center">
                    <img class="h-8 w-8 rounded-full object-cover" 
                         src="/allocation-system/uploads/profile_pictures/<?php echo $user['profile_picture'] ?? 'default.png'; ?>" 
                         alt="Profile">
                    <span class="ml-2 text-gray-700"><?php echo $user['full_name'] ?? 'User'; ?></span>
                </div>
                
                <div class="relative ml-3">
                    <button type="button" 
                            onclick="toggleDropdown()"
                            class="text-gray-600 hover:text-gray-900">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    
                    <div id="userDropdown" 
                         class="hidden absolute right-0 mt-2 w-48 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5">
                        <a href="/allocation-system/admin/profile.php" 
                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-2"></i> Profile
                        </a>
                        <a href="/allocation-system/admin/settings.php" 
                           class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-cog mr-2"></i> Settings
                        </a>
                        <hr class="my-1">
                        <a href="/allocation-system/auth/logout.php" 
                           class="block px-4 py-2 text-sm text-red-700 hover:bg-gray-100">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
function toggleDropdown() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('hidden');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('userDropdown');
    const button = event.target.closest('button');
    if (!button && !dropdown.contains(event.target)) {
        dropdown.classList.add('hidden');
    }
});
</script>