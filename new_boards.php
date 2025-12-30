<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// ---------- DB CONFIG ----------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking"; // <- put your actual DB name here (use the exact name shown in phpMyAdmin)

// ---------- CONNECT ----------
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    echo json_encode(["status" => false, "message" => "DB connection failed: " . $conn->connect_error]);
    exit;
}

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => false, "message" => "Invalid request method. Use POST."]);
    $conn->close();
    exit;
}

// Read JSON input
$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data) {
    echo json_encode(["status" => false, "message" => "Invalid JSON or empty body"]);
    $conn->close();
    exit;
}

// Validate required fields
if (empty($data['name']) || empty($data['color']) || !isset($data['icon'])) {
    echo json_encode(["status" => false, "message" => "Missing required fields: name, color, icon"]);
    $conn->close();
    exit;
}

$name  = $data['name'];
$color = $data['color'];
$icon  = $data['icon'];

// Prepared statement to prevent SQL injection
$stmt = $conn->prepare("INSERT INTO new_boards (name, color, icon) VALUES (?, ?, ?)");
if (!$stmt) {
    echo json_encode(["status" => false, "message" => "Prepare failed: " . $conn->error]);
    $conn->close();
    exit;
}

$stmt->bind_param("sss", $name, $color, $icon);

if ($stmt->execute()) {
    $insert_id = $stmt->insert_id;
    echo json_encode([
        "status" => true,
        "message" => "Board created successfully",
        "board_id" => $insert_id
    ]);
} else {
    echo json_encode(["status" => false, "message" => "Insert failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
