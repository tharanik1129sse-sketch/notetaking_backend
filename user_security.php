<?php
header("Content-Type: application/json");

// --------------------------------------------------------
// DATABASE CONNECTION
// --------------------------------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";  // <-- Change if needed

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// GET ACTION
$action = isset($_GET['action']) ? $_GET['action'] : "get";

// Read JSON body for POST requests
$input = json_decode(file_get_contents("php://input"), true);



// --------------------------------------------------------
// ADD NEW SECURITY ENTRY
// --------------------------------------------------------
if ($action === "add") {

    if (!isset($input['user_id'], $input['password_hash'])) {
        echo json_encode(["status" => "error", "message" => "user_id and password_hash required"]);
        exit;
    }

    $user_id = $input['user_id'];
    $password_hash = $input['password_hash'];
    $two_factor_enabled = isset($input['two_factor_enabled']) ? $input['two_factor_enabled'] : 0;
    $two_factor_secret = isset($input['two_factor_secret']) ? $input['two_factor_secret'] : null;

    $stmt = $conn->prepare("
        INSERT INTO user_security (user_id, password_hash, two_factor_enabled, two_factor_secret)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isis", $user_id, $password_hash, $two_factor_enabled, $two_factor_secret);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "User security added"]);
    exit;
}



// --------------------------------------------------------
// UPDATE EXISTING SECURITY ENTRY
// --------------------------------------------------------
if ($action === "update") {

    if (!isset($input['id'])) {
        echo json_encode(["status" => "error", "message" => "id required"]);
        exit;
    }

    $id = $input['id'];

    $password_hash = isset($input['password_hash']) ? $input['password_hash'] : null;
    $two_factor_enabled = isset($input['two_factor_enabled']) ? $input['two_factor_enabled'] : null;
    $two_factor_secret = isset($input['two_factor_secret']) ? $input['two_factor_secret'] : null;

    $stmt = $conn->prepare("
        UPDATE user_security 
        SET password_hash = COALESCE(?, password_hash),
            two_factor_enabled = COALESCE(?, two_factor_enabled),
            two_factor_secret = COALESCE(?, two_factor_secret)
        WHERE id = ?
    ");

    $stmt->bind_param("sisi", $password_hash, $two_factor_enabled, $two_factor_secret, $id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "User security updated"]);
    exit;
}



// --------------------------------------------------------
// GET ALL SECURITY RECORDS
// --------------------------------------------------------
if ($action === "get") {

    $result = $conn->query("SELECT * FROM user_security ORDER BY updated_at DESC");
    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}



// --------------------------------------------------------
// DELETE ONE RECORD
// --------------------------------------------------------
if ($action === "delete") {

    if (!isset($input['id'])) {
        echo json_encode(["status" => "error", "message" => "id required"]);
        exit;
    }

    $id = $input['id'];

    $stmt = $conn->prepare("DELETE FROM user_security WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Record deleted"]);
    exit;
}



// --------------------------------------------------------
// DEFAULT → GET
// --------------------------------------------------------
$result = $conn->query("SELECT * FROM user_security ORDER BY updated_at DESC");
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode(["status" => "success", "data" => $data]);
exit;

?>
