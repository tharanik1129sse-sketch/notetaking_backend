<?php
header("Content-Type: application/json");

// --------------------------------------------------------
// DATABASE CONNECTION
// --------------------------------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";   // <-- Change to your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// GET ACTION (Default = get)
$action = isset($_GET['action']) ? $_GET['action'] : "get";

// Read JSON body for POST requests
$input = json_decode(file_get_contents("php://input"), true);



// --------------------------------------------------------
// ADD NEW USER SETTINGS
// --------------------------------------------------------
if ($action === "add") {

    if (!isset($input['user_id'])) {
        echo json_encode(["status" => "error", "message" => "user_id is required"]);
        exit;
    }

    $user_id = $input['user_id'];
    $theme   = isset($input['theme']) ? $input['theme'] : "system";
    $notifications_enabled = isset($input['notifications_enabled']) ? $input['notifications_enabled'] : 1;
    $language = isset($input['language']) ? $input['language'] : "en-US";

    $stmt = $conn->prepare("
        INSERT INTO user_settings (user_id, theme, notifications_enabled, language)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("isis", $user_id, $theme, $notifications_enabled, $language);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "User settings added"]);
    exit;
}



// --------------------------------------------------------
// UPDATE USER SETTINGS
// --------------------------------------------------------
if ($action === "update") {

    if (!isset($input['id'])) {
        echo json_encode(["status" => "error", "message" => "id is required"]);
        exit;
    }

    $id = $input['id'];

    $theme   = isset($input['theme']) ? $input['theme'] : null;
    $notifications_enabled = isset($input['notifications_enabled']) ? $input['notifications_enabled'] : null;
    $language = isset($input['language']) ? $input['language'] : null;

    $stmt = $conn->prepare("
        UPDATE user_settings
        SET 
            theme = COALESCE(?, theme),
            notifications_enabled = COALESCE(?, notifications_enabled),
            language = COALESCE(?, language)
        WHERE id = ?
    ");
    $stmt->bind_param("sisi", $theme, $notifications_enabled, $language, $id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "User settings updated"]);
    exit;
}



// --------------------------------------------------------
// GET USER SETTINGS (ALL)
// --------------------------------------------------------
if ($action === "get") {

    $result = $conn->query("SELECT * FROM user_settings ORDER BY updated_at DESC");
    $data = [];

    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }

    echo json_encode(["status" => "success", "data" => $data]);
    exit;
}



// --------------------------------------------------------
// DELETE USER SETTINGS
// --------------------------------------------------------
if ($action === "delete") {

    if (!isset($input['id'])) {
        echo json_encode(["status" => "error", "message" => "id is required"]);
        exit;
    }

    $id = $input['id'];

    $stmt = $conn->prepare("DELETE FROM user_settings WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(["status" => "success", "message" => "User settings deleted"]);
    exit;
}



// --------------------------------------------------------
// DEFAULT → GET ALL SETTINGS
// --------------------------------------------------------
$result = $conn->query("SELECT * FROM user_settings ORDER BY updated_at DESC");
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode(["status" => "success", "data" => $data]);
exit;

?>
