<?php
require_once 'db.php';
header('Content-Type: application/json');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Read raw JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Check if JSON is received
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or empty JSON input']);
    exit;
}

$email = trim($data['email'] ?? '');
$action = trim($data['action'] ?? '');
$otp_code = trim($data['otp_code'] ?? '');

// Basic validation
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Valid email is required']);
    exit;
}

if (empty($action) || !in_array($action, ['send', 'verify'])) {
    echo json_encode(['status' => 'error', 'message' => 'Action must be send or verify']);
    exit;
}

// ----------------- SEND OTP -----------------
if ($action === 'send') {
    $otp = rand(100000, 999999);
    $expires_at = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    $stmt = $conn->prepare("INSERT INTO otp_verification (email, otp_code, expires_at) VALUES (?, ?, ?)");
    if (!$stmt) {
        echo json_encode(['status'=>'error','message'=>'Prepare failed: '.$conn->error]);
        $conn->close();
        exit;
    }

    $stmt->bind_param("sss", $email, $otp, $expires_at);
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'OTP sent successfully', 'otp_code' => $otp]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to generate OTP']);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// ----------------- VERIFY OTP -----------------
if ($action === 'verify') {
    if (empty($otp_code)) {
        echo json_encode(['status' => 'error', 'message' => 'OTP code is required for verification']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, otp_code, is_verified, expires_at 
                            FROM otp_verification 
                            WHERE email = ? 
                            ORDER BY created_at DESC LIMIT 1");
    if (!$stmt) {
        echo json_encode(['status'=>'error','message'=>'Prepare failed: '.$conn->error]);
        $conn->close();
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'No OTP found for this email']);
        $stmt->close();
        $conn->close();
        exit;
    }

    $otp_record = $result->fetch_assoc();
    $stmt->close();

    if ($otp_record['is_verified']) {
        echo json_encode(['status' => 'error', 'message' => 'OTP already verified']);
        $conn->close();
        exit;
    }

    if (date('Y-m-d H:i:s') > $otp_record['expires_at']) {
        echo json_encode(['status' => 'error', 'message' => 'OTP expired']);
        $conn->close();
        exit;
    }

    if ($otp_record['otp_code'] !== $otp_code) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid OTP']);
        $conn->close();
        exit;
    }

    $stmt = $conn->prepare("UPDATE otp_verification SET is_verified = 1 WHERE id = ?");
    if (!$stmt) {
        echo json_encode(['status'=>'error','message'=>'Prepare failed: '.$conn->error]);
        $conn->close();
        exit;
    }

    $stmt->bind_param("i", $otp_record['id']);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['status' => 'success', 'message' => 'OTP verified successfully']);
    $conn->close();
    exit;
}
?>
