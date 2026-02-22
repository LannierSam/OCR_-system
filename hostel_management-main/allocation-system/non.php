// Handle room approval
if (isset($_POST['approve'])) {
    $allocation_id = $_POST['allocation_id'];
    
    // Get allocation details
    $stmt = $pdo->prepare("
        SELECT a.*, u.email, u.full_name, u.index_number, r.room_number, h.name as hostel_name
        FROM room_allocations a
        JOIN users u ON a.student_id = u.id
        JOIN rooms r ON a.room_id = r.id
        JOIN hostels h ON r.hostel_id = h.id
        WHERE a.id = ?
    ");
    $stmt->execute([$allocation_id]);
    $allocation = $stmt->fetch();

    // Update allocation status
    $stmt = $pdo->prepare("UPDATE room_allocations SET status = 'approved', approved_at = NOW() WHERE id = ?");
    if ($stmt->execute([$allocation_id])) {
        // Send email notification
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            // Recipients
            $mail->setFrom(SMTP_USER, 'Hostel Administration');
            $mail->addAddress($allocation['email'], $allocation['full_name']);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Room Allocation Approved';
            $mail->Body = "
                <h2>Room Allocation Approved</h2>
                <p>Dear {$allocation['full_name']},</p>
                <p>Your room allocation request has been approved. Here are your room details:</p>
                <ul>
                    <li><strong>Hostel:</strong> {$allocation['hostel_name']}</li>
                    <li><strong>Room Number:</strong> {$allocation['room_number']}</li>
                    <li><strong>Index Number:</strong> {$allocation['index_number']}</li>
                </ul>
                <p>Please proceed to make your payment within the next 48 hours to secure your allocation.</p>
                <p>Best regards,<br>Hostel Administration</p>
            ";

            $mail->send();
            
            // Create notification
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, message, created_at)
                VALUES (?, 'room_approved', 'Your room allocation has been approved', NOW())
            ");
            $stmt->execute([$allocation['student_id']]);

            $_SESSION['success'] = "Room allocation approved and email sent successfully.";
        } catch (Exception $e) {
            $_SESSION['error'] = "Email could not be sent. Allocation approved but notification failed.";
        }
    } else {
        $_SESSION['error'] = "Failed to approve room allocation.";
    }

    header("Location: approve_rooms.php");
    exit();
}

// Handle room rejection
if (isset($_POST['reject'])) {
    $allocation_id = $_POST['allocation_id'];
    $reason = $_POST['reject_reason'];

    // Get student email
    $stmt = $pdo->prepare("
        SELECT u.email, u.full_name, u.id as student_id
        FROM room_allocations a
        JOIN users u ON a.student_id = u.id
        WHERE a.id = ?
    ");
    $stmt->execute([$allocation_id]);
    $student = $stmt->fetch();

    // Update allocation status
    $stmt = $pdo->prepare("UPDATE room_allocations SET status = 'rejected', reject_reason = ? WHERE id = ?");
    if ($stmt->execute([$reason, $allocation_id])) {
        // Send rejection email
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            // Recipients
            $mail->setFrom(SMTP_USER, 'Hostel Administration');
            $mail->addAddress($student['email'], $student['full_name']);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Room Allocation Request Rejected';
            $mail->Body = "
                <h2>Room Allocation Update</h2>
                <p>Dear {$student['full_name']},</p>
                <p>Unfortunately, your room allocation request has been rejected.</p>
                <p><strong>Reason:</strong> {$reason}</p>
                <p>Please contact the hostel administration for more information or submit a new request.</p>
                <p>Best regards,<br>Hostel Administration</p>
            ";

            $mail->send();
            
            // Create notification
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type, message, created_at)
                VALUES (?, 'room_rejected', ?, NOW())
            ");
            $stmt->execute([$student['student_id'], "Your room allocation was rejected: $reason"]);

            $_SESSION['success'] = "Room allocation rejected and email sent successfully.";
        } catch (Exception $e) {
            $_SESSION['error'] = "Email could not be sent. Allocation rejected but notification failed.";
        }
    } else {
        $_SESSION['error'] = "Failed to reject room allocation.";
    }

    header("Location: approve_rooms.php");
    exit();
}