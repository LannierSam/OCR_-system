<?php
session_start();
require_once '../config/db_connect.php';
require_once '../includes/auth_check.php';
require_once '../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['selected_room'])) {
    header("Location: select_hostel.php");
    exit();
}

$room_id = $_POST['selected_room'];
$hostel_id = $_POST['hostel_id'];

// Fetch room and hostel details
$stmt = $pdo->prepare("
    SELECT r.*, h.name as hostel_name, h.price_per_semester
    FROM rooms r
    JOIN hostels h ON r.hostel_id = h.id
    WHERE r.id = ? AND h.id = ?
");
$stmt->execute([$room_id, $hostel_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = "Invalid room selected.";
    header("Location: select_hostel.php");
    exit();
}

// Fetch available beds
$stmt = $pdo->prepare("
    SELECT b.*, 
           (SELECT COUNT(*) FROM allocations a 
            WHERE a.bed_id = b.id 
            AND a.academic_year = ? 
            AND a.semester = ?) as is_allocated
    FROM beds b
    WHERE b.room_id = ? AND b.status = 'available'
    HAVING is_allocated = 0
");
$stmt->execute([getCurrentAcademicYear(), getCurrentSemester(), $room_id]);
$beds = $stmt->fetchAll();

// Handle bed selection submission
if (isset($_POST['selected_bed'])) {
    $bed_id = $_POST['selected_bed'];
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Create allocation
        $stmt = $pdo->prepare("
            INSERT INTO allocations (user_id, room_id, bed_id, academic_year, semester)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $room_id,
            $bed_id,
            getCurrentAcademicYear(),
            getCurrentSemester()
        ]);

        // Update bed status
        $stmt = $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = ?");
        $stmt->execute([$bed_id]);

        // Create notification
        createNotification(
            $pdo, 
            $_SESSION['user_id'], 
            'allocation_pending',
            "Your room allocation request is pending approval."
        );

        $pdo->commit();
        $_SESSION['success'] = "Room allocation request submitted successfully!";
        header("Location: dashboard.php");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "An error occurred. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Room Selection</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .bed-item.selected { background-color: #EFF6FF; border-color: #3B82F6; }
        .bed-item.occupied { background-color: #FEE2E2; cursor: not-allowed; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="flex-1 p-8 pl-64">
            <div class="max-w-4xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold">Confirm Room Selection</h2>
                    <a href="select_room.php?hostel=<?php echo $hostel_id; ?>" class="text-blue-500 hover:text-blue-700">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Rooms
                    </a>
                </div>

                <?php if (isset($error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <h3 class="text-lg font-bold mb-4">Selected Room Details</h3>
                    <div class="grid grid-cols-2 gap-4 text-gray-600">
                        <div>
                            <p class="mb-2"><strong>Hostel:</strong> <?php echo htmlspecialchars($room['hostel_name']); ?></p>
                            <p class="mb-2"><strong>Room Number:</strong> <?php echo htmlspecialchars($room['room_number']); ?></p>
                            <p><strong>Floor:</strong> <?php echo $room['floor_number']; ?></p>
                        </div>
                        <div>
                            <p class="mb-2"><strong>Price:</strong> <?php echo formatAmount($room['price_per_semester']); ?>/semester</p>
                            <p><strong>Available Beds:</strong> <?php echo count($beds); ?></p>
                        </div>
                    </div>
                </div>

                <form method="POST" class="bg-white rounded-lg shadow p-6">
                    <h3 class="text-lg font-bold mb-4">Select Bed</h3>
                    <input type="hidden" name="selected_room" value="<?php echo $room_id; ?>">
                    <input type="hidden" name="hostel_id" value="<?php echo $hostel_id; ?>">
                    <input type="hidden" name="selected_bed" id="selected_bed">

                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
                        <?php foreach ($beds as $bed): ?>
                            <div class="bed-item border-2 rounded-lg p-4 cursor-pointer text-center"
                                 data-bed-id="<?php echo $bed['id']; ?>">
                                <i class="fas fa-bed text-2xl mb-2"></i>
                                <p>Bed <?php echo $bed['bed_number']; ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" id="confirm-btn" 
                                class="bg-blue-500 text-white px-6 py-2 rounded-lg hover:bg-blue-600 disabled:opacity-50"
                                disabled>
                            Confirm Selection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
        document.querySelectorAll('.bed-item').forEach(bed => {
            bed.addEventListener('click', function() {
                if (!this.classList.contains('occupied')) {
                    document.querySelectorAll('.bed-item').forEach(b => b.classList.remove('selected'));
                    this.classList.add('selected');
                    document.getElementById('selected_bed').value = this.dataset.bedId;
                    document.getElementById('confirm-btn').disabled = false;
                }
            });
        });
    </script>
</body>
</html>