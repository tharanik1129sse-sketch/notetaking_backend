<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// ------------ DATABASE CONNECTION ------------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";   // <<< YOUR REAL DATABASE NAME

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => false, "message" => "DB connection failed"]);
    exit;
}

// ------------ READ INPUT JSON ------------
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["action"])) {
    echo json_encode(["status" => false, "message" => "Invalid Request"]);
    exit;
}

$action = $data["action"];

// ======================= ADD TAG ============================
if ($action == "add") {

    if (!isset($data["task_id"], $data["tag"])) {
        echo json_encode(["status" => false, "message" => "task_id or tag missing"]);
        exit;
    }

    $task_id = intval($data["task_id"]);
    $tag     = $data["tag"];

    $stmt = $conn->prepare("INSERT INTO task_tags (task_id, tag_name) VALUES (?, ?)");
    $stmt->bind_param("is", $task_id, $tag);

    if ($stmt->execute()) {
        echo json_encode(["status" => true, "message" => "Tag Added"]);
    } else {
        echo json_encode(["status" => false, "message" => "Failed to add tag"]);
    }
    exit;
}

// ======================= GET TAGS ============================
if ($action == "get") {

    if (isset($data["task_id"])) {
        // Get tags for one task
        $task_id = intval($data["task_id"]);

        $stmt = $conn->prepare("SELECT id, tag_name FROM task_tags WHERE task_id=? ORDER BY id DESC");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $result = $stmt->get_result();
    } 
    else {
        // Get all tags
        $result = $conn->query("SELECT * FROM task_tags ORDER BY id DESC");
    }

    $tags = [];
    while ($row = $result->fetch_assoc()) {
        $tags[] = $row;
    }

    echo json_encode(["status" => true, "tags" => $tags]);
    exit;
}

// ======================= DELETE TAG ============================
if ($action == "delete") {

    if (!isset($data["id"])) {
        echo json_encode(["status" => false, "message" => "Tag ID missing"]);
        exit;
    }

    $id = intval($data["id"]);

    $stmt = $conn->prepare("DELETE FROM task_tags WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(["status" => true, "message" => "Tag Deleted"]);
    exit;
}

// ======================= UPDATE TAG ============================
if ($action == "update") {

    if (!isset($data["id"], $data["tag"])) {
        echo json_encode(["status" => false, "message" => "id or tag missing"]);
        exit;
    }

    $id     = intval($data["id"]);
    $newTag = $data["tag"];

    $stmt = $conn->prepare("UPDATE task_tags SET tag_name=? WHERE id=?");
    $stmt->bind_param("si", $newTag, $id);

    if ($stmt->execute()) {
        echo json_encode(["status" => true, "message" => "Tag Updated"]);
    } else {
        echo json_encode(["status" => false, "message" => "Update Failed"]);
    }
    exit;
}

// ======================= INVALID ACTION ============================
echo json_encode(["status" => false, "message" => "Invalid Action"]);
exit;

?>
