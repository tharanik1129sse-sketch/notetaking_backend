<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";

$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die(json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]));
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);

// Validate input
if (
    empty($data['full_name']) ||
    empty($data['email'])
) {
    echo json_encode([
        "status" => "error",
        "message" => "Full Name and Email are required"
    ]);
    exit;
}

$full_name    = $data['full_name'];
$email        = $data['email'];
$bio          = $data['bio'] ?? "";
$phone        = $data['phone'] ?? "";
$member_since = $data['member_since'] ?? "";
$workspace    = $data['workspace'] ?? "";
$profile_image = $data['profile_image'] ?? "";

// Prepare and execute insert query
$stmt = $conn->prepare("
    INSERT INTO user_profiles_new 
    (full_name, email, bio, phone, member_since, workspace, profile_image) 
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    "sssssss",
    $full_name,
    $email,
    $bio,
    $phone,
    $member_since,
    $workspace,
    $profile_image
);

if ($stmt->execute()) {
    echo json_encode([
        "status" => "success",
        "message" => "Profile saved successfully",
        "id" => $stmt->insert_id
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to insert data",
        "error" => $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
