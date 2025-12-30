<?php
require_once 'db.php'; // Make sure db.php connects to your database
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Read raw JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Validate input
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid or empty JSON input']);
    exit;
}

$email = trim($data['email'] ?? '');
$action = trim($data['action'] ?? '');
$otp_code = trim($data['otp_code'] ?? '');

// Validate email
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Valid email is required']);
    exit;
}

if (empty($action) || !in_array($action, ['send', 'verify'])) {
    echo json_encode(['status' => 'error', 'message' => 'Action must be send or verify']);
    exit;
}

// ---------------- SEND OTP ----------------
if ($action === 'send') {
    $otp = rand(100000, 999999);
    $expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes')); // OTP expires in 10 minutes

    $stmt = $conn->prepare("INSERT INTO email_verification (email, otp_code, expires_at) VALUES (?, ?, ?)");
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: '.$conn->error]);
        exit;
    }

    $stmt->bind_param("sss", $email, $otp, $expires_at);

    if ($stmt->execute()) {
        // TODO: Use mail() or an email library to send OTP
        echo json_encode([
            'status' => 'success',
            'message' => 'OTP sent successfully',
            'otp_code' => $otp // For testing only
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to generate OTP']);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// ---------------- VERIFY OTP ----------------
if ($action === 'verify') {
    if (empty($otp_code)) {
        echo json_encode(['status' => 'error', 'message' => 'OTP code is required for verification']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, otp_code, is_verified, expires_at 
                            FROM email_verification 
                            WHERE email = ? 
                            ORDER BY created_at DESC LIMIT 1");
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: '.$conn->error]);
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'No OTP found for this email']);
        exit;
    }

    $record = $result->fetch_assoc();
    $stmt->close();

    if ($record['is_verified']) {
        echo json_encode(['status' => 'error', 'message' => 'OTP already verified']);
        exit;
    }

    if (date('Y-m-d H:i:s') > $record['expires_at']) {
        echo json_encode(['status' => 'error', 'message' => 'OTP expired']);
        exit;
    }

    if ($record['otp_code'] !== $otp_code) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid OTP']);
        exit;
    }

    // Mark as verified
    $stmt = $conn->prepare("UPDATE email_verification SET is_verified = 1 WHERE id = ?");
    $stmt->bind_param("i", $record['id']);
    $stmt->execute();
    $stmt->close();

    echo json_encode(['status' => 'success', 'message' => 'Email verified successfully']);
    $conn->close();
    exit;
}
?>
