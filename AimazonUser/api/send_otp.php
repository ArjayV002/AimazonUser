<?php
require_once '../config.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($conn === null) {
    echo json_encode(['success' => false, 'message' => 'DB_ERROR: Failed to connect to the database. Check config.php and XAMPP status.']);
    exit;
}

function generate_otp() {
    return str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
}

function mask_phone($phone) {
    if (strlen($phone) >= 10) {
        return substr($phone, 0, 4) . '******' . substr($phone, -1);
    }
    return 'XXX-XXXX';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['phone'])) {
    $phone_number = trim($_POST['phone']);

    if (!preg_match('/^\+?\d{10,15}$/', $phone_number)) {
        echo json_encode(['success' => false, 'message' => 'Invalid phone number format.']);
        exit;
    }

    $otp_code = generate_otp();
    $otp_duration_minutes = 5;

    $expires_at = date('Y-m-d H:i:s', time() + ($otp_duration_minutes * 60)); 

    $stmt_delete = $conn->prepare("DELETE FROM otp_requests WHERE phone_number = ? AND is_verified = 0");
    $stmt_delete->bind_param("s", $phone_number);
    $stmt_delete->execute();
    $stmt_delete->close();


    $stmt_insert = $conn->prepare("INSERT INTO otp_requests (phone_number, otp_code, expires_at) VALUES (?, ?, ?)");
    $stmt_insert->bind_param("sss", $phone_number, $otp_code, $expires_at);
    
    if ($stmt_insert->execute()) {
        
        $masked_phone = mask_phone($phone_number);

        $_SESSION['verification_phone'] = $phone_number;

        error_log("DEV/TEST OTP for $phone_number: $otp_code");

        echo json_encode([
            'success' => true,
            'message' => 'Verification code sent.',
            'masked_phone' => $masked_phone,
        ]);

    } else {
        error_log("MySQL Insert Error in send_otp.php: " . $conn->error); 
        echo json_encode(['success' => false, 'message' => 'Failed to save OTP to database.']);
    }

    $stmt_insert->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method or missing phone number.']);
}
?>