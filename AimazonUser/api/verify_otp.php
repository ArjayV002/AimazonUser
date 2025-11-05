<?php
require_once '../config.php';

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($conn === null) {
    echo json_encode(['success' => false, 'message' => 'DB_ERROR: Failed to connect to the database.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp'])) {
    $entered_otp = trim($_POST['otp']);

    $phone_number = $_SESSION['verification_phone'] ?? null;

    if (!$phone_number) {
        echo json_encode(['success' => false, 'message' => 'Session error. Please request the OTP again.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT otp_code, expires_at FROM otp_requests WHERE phone_number = ? AND is_verified = 0 ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $phone_number);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'No active or valid OTP found for this number.']);
        $stmt->close();
        exit;
    }
    
    $otp_data = $result->fetch_assoc();
    $stored_otp = $otp_data['otp_code'];
    $expires_at_timestamp = strtotime($otp_data['expires_at']);

    $stmt->close();

    if (time() > $expires_at_timestamp) {
        $stmt_expire = $conn->prepare("UPDATE otp_requests SET is_verified = 1 WHERE phone_number = ? AND otp_code = ?");
        $stmt_expire->bind_param("ss", $phone_number, $stored_otp);
        $stmt_expire->execute();
        $stmt_expire->close();
        
        echo json_encode(['success' => false, 'message' => 'OTP expired. Please request a new code.']);
        exit;
    }

    if ($entered_otp === $stored_otp) {
        $stmt_update = $conn->prepare("UPDATE otp_requests SET is_verified = 1 WHERE phone_number = ? AND otp_code = ?");
        $stmt_update->bind_param("ss", $phone_number, $stored_otp);
        $stmt_update->execute();
        $stmt_update->close();

        $_SESSION['is_phone_verified'] = true; 
        
        echo json_encode([
            'success' => true,
            'message' => 'Verification successful! You can now place your order.',
            'verified_phone' => $phone_number
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP entered.']);
    }

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request or missing OTP.']);
}
?>