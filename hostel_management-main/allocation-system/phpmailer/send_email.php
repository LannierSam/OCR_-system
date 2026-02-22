<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

function sendVerificationEmail($to, $name, $verification_link) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'aeo023a@hcuc.edu.gh'; // Replace with your email
        $mail->Password = 'kbxj szfm qktk vcjx'; // Replace with your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('aeo023a@hcuc.edu.gh', 'Hostel Allocation System');
        $mail->addAddress($to, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Email Address';
        $mail->Body = "
            <h2>Hello $name,</h2>
            <p>Thank you for registering with the Hostel Allocation System.</p>
            <p>Please click the link below to verify your email address:</p>
            <p><a href='$verification_link'>Verify Email Address</a></p>
            <p>If you didn't create this account, please ignore this email.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}