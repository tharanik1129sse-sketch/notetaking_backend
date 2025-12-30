<?php
header("Content-Type: application/json");

// -----------------------------------------
// DATABASE CONNECTION
// -----------------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";  // <-- Change to your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// Get action
$action = isset($_GET['action']) ? $_GET['action'] : "get";

// Read JSON body
$input = json_decode(file_get_contents("php://input"), true);


// -----------------------------------------
// ACTION: INSERT SUPPORT MESSAGE
// -----------------------------------------
if ($action === "insert") {

    if (!isset($input['user_id']) || !isset($input['message'])) {
        echo json_encode(["status" => "error", "message" => "user_id and message required"]);
        exit;
    }

    $user_id = $input['user_id'];
    $message = $input['message'];

    $stmt = $conn->prepare("INSERT INTO help_support (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $message);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Support message added"]);
    exit;
}



// -----------------------------------------
// ACTION: GET ALL SUPPORT MESSAGES
// -----------------------------------------
if ($action === "get") {

    $data = [];
    $result = $conn->query("SELECT * FROM help_support ORDER BY created_at DESC");

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}



// -----------------------------------------
// ACTION: DELETE ONE MESSAGE
// -----------------------------------------
if ($action === "delete") {

    if (!isset($input['id'])) {
        echo json_encode(["status" => "error", "message" => "id required"]);
        exit;
    }

    $id = $input['id'];

    $stmt = $conn->prepare("DELETE FROM help_support WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Message deleted"]);
    exit;
}



// -----------------------------------------
// ACTION: CLEAR ALL MESSAGES
// -----------------------------------------
if ($action === "clear") {

    $conn->query("DELETE FROM help_support");

    echo json_encode(["status" => "success", "message" => "All messages cleared"]);
    exit;
}



// -----------------------------------------
// DEFAULT: GET
// -----------------------------------------
$result = $conn->query("SELECT * FROM help_support ORDER BY created_at DESC");
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode(["status" => "success", "data" => $data]);
exit;

?>
