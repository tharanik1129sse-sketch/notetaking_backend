<?php
header("Content-Type: application/json");

// -----------------------------------------
// DATABASE CONNECTION
// -----------------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";   // <<< CHANGE TO YOUR DATABASE NAME

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// Allow both GET and POST
$action = isset($_GET['action']) ? $_GET['action'] : "get";

// Read JSON input
$input = json_decode(file_get_contents("php://input"), true);


// -----------------------------------------
// ACTION: INSERT LOG
// -----------------------------------------
if ($action === "insert") {

    if (!isset($input['user_id'])) {
        echo json_encode(["status" => "error", "message" => "user_id missing"]);
        exit;
    }

    $user_id = $input['user_id'];

    $stmt = $conn->prepare("INSERT INTO deleted_accounts (user_id) VALUES (?)");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Deleted account logged"]);
    exit;
}



// -----------------------------------------
// ACTION: GET LOGS (DEFAULT ACTION)
// -----------------------------------------
if ($action === "get") {

    $data = [];
    $result = $conn->query("SELECT * FROM deleted_accounts ORDER BY deleted_at DESC");

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}



// -----------------------------------------
// ACTION: DELETE ONE LOG
// -----------------------------------------
if ($action === "delete") {

    if (!isset($input['id'])) {
        echo json_encode(["status" => "error", "message" => "id missing"]);
        exit;
    }

    $id = $input['id'];

    $stmt = $conn->prepare("DELETE FROM deleted_accounts WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "Log deleted"]);
    exit;
}



// -----------------------------------------
// ACTION: CLEAR ALL LOGS
// -----------------------------------------
if ($action === "clear") {

    $conn->query("DELETE FROM deleted_accounts");

    echo json_encode(["status" => "success", "message" => "All logs cleared"]);
    exit;
}



// -----------------------------------------
// DEFAULT FAIL-SAFE (NEVER RETURNS INVALID ACTION)
// -----------------------------------------
$action = "get";
$result = $conn->query("SELECT * FROM deleted_accounts ORDER BY deleted_at DESC");
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode(["status" => "success", "data" => $data]);
exit;

?>
