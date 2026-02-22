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

// Handle bed operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $room_id = (int)$_POST['room_id'];
                $bed_number = trim($_POST['bed_number']);
                
                $stmt = $pdo->prepare("INSERT INTO beds (room_id, bed_number, status) VALUES (?, ?, 'available')");
                $stmt->execute([$room_id, $bed_number]);
                $_SESSION['success'] = "Bed added successfully.";
                break;
                
            case 'update':
                $bed_id = (int)$_POST['bed_id'];
                $status = $_POST['status'];
                
                $stmt = $pdo->prepare("UPDATE beds SET status = ? WHERE id = ?");
                $stmt->execute([$status, $bed_id]);
                $_SESSION['success'] = "Bed status updated successfully.";
                break;
                
            case 'delete':
                $bed_id = (int)$_POST['bed_id'];
                
                $stmt = $pdo->prepare("DELETE FROM beds WHERE id = ? AND status = 'available'");
                $stmt->execute([$bed_id]);
                $_SESSION['success'] = "Bed deleted successfully.";
                break;
        }
        header('Location: beds.php');
        exit();
    }
}

// Get all beds with room and hostel information
$stmt = $pdo->prepare("
    SELECT b.*, r.room_number, h.name as hostel_name
    FROM beds b
    JOIN rooms r ON b.room_id = r.id
    JOIN hostels h ON r.hostel_id = h.id
    ORDER BY h.name, r.room_number, b.bed_number
");
$stmt->execute();
$beds = $stmt->fetchAll();

// Get all rooms for the add bed form
$stmt = $pdo->prepare("
    SELECT r.id, r.room_number, h.name as hostel_name
    FROM rooms r
    JOIN hostels h ON r.hostel_id = h.id
    ORDER BY h.name, r.room_number
");
$stmt->execute();
$rooms = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Beds</title>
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
                <h2 class="text-2xl font-bold mb-6">Manage Beds</h2>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <!-- Add Bed Form -->
                <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                    <h3 class="text-lg font-semibold mb-4">Add New Bed</h3>
                    <form method="POST" class="flex gap-4 items-end">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Room</label>
                            <select name="room_id" required class="w-full border rounded-lg px-3 py-2">
                                <?php foreach ($rooms as $room): ?>
                                    <option value="<?php echo $room['id']; ?>">
                                        <?php echo htmlspecialchars($room['hostel_name'] . ' - Room ' . $room['room_number']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Bed Number</label>
                            <input type="text" name="bed_number" required 
                                   class="w-full border rounded-lg px-3 py-2"
                                   placeholder="e.g., A1">
                        </div>
                        
                        <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded-lg hover:bg-blue-600">
                            Add Bed
                        </button>
                    </form>
                </div>
                
                <!-- Beds List -->
                <div class="bg-white rounded-lg shadow-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hostel</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Room</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bed</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($beds as $bed): ?>
                                <tr>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($bed['hostel_name']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($bed['room_number']); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($bed['bed_number']); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                            <?php echo $bed['status'] === 'available' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                            <?php echo ucfirst($bed['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($bed['status'] === 'available'): ?>
                                            <form method="POST" class="inline">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="bed_id" value="<?php echo $bed['id']; ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-900"
                                                        onclick="return confirm('Are you sure you want to delete this bed?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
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
</body>
</html>