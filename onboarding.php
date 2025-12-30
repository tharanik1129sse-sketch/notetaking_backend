<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");

$conn = new mysqli("localhost", "root", "", "note_taking");

if ($conn->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$action = trim($data['action'] ?? '');

/* ===================== SIGNUP ===================== */
if ($action === "signup") {

    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = trim($data['password'] ?? '');

    if ($username == "" || $email == "" || $password == "") {
        echo json_encode([
            "status" => "error",
            "message" => "All fields are required"
        ]);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid email"
        ]);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode([
            "status" => "error",
            "message" => "Password must be at least 6 characters"
        ]);
        exit;
    }

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo json_encode([
            "status" => "error",
            "message" => "Email already registered"
        ]);
        exit;
    }

    $verification_code = rand(100000, 999999);
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $conn->prepare(
        "INSERT INTO users (username, email, password, verification_code)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param(
        "ssss",
        $username,
        $email,
        $hashedPassword,
        $verification_code
    );

    if ($stmt->execute()) {
        echo json_encode([
            "status" => "success",
            "message" => "Signup successful. Verify your email.",
            "verification_code" => $verification_code
        ]);
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Signup failed"
        ]);
    }
    exit;
}

/* ================= VERIFY EMAIL =================== */
if ($action === "verify_email") {

    $email = trim($data['email'] ?? '');
    $code = trim($data['code'] ?? '');

    if ($email == "" || $code == "") {
        echo json_encode([
            "status" => "error",
            "message" => "Email and code required"
        ]);
        exit;
    }

    $stmt = $conn->prepare(
        "SELECT id FROM users WHERE email = ? AND verification_code = ?"
    );
    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {

        $update = $conn->prepare(
            "UPDATE users 
             SET is_verified = 1, verification_code = NULL 
             WHERE email = ?"
        );
        $update->bind_param("s", $email);
        $update->execute();

        echo json_encode([
            "status" => "success",
            "message" => "Email verified successfully"
        ]);

    } else {
        echo json_encode([
            "status" => "error",
            "message" => "Invalid verification code"
        ]);
    }
    exit;
}

/* ================= INVALID ACTION ================= */
echo json_encode([
    "status" => "error",
    "message" => "Invalid action"
]);
