<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// -------- DATABASE CONNECTION --------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";  // <-- your database name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

// -------- READ INPUT JSON --------
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["action"])) {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$action = $data["action"];

switch ($action) {

    // -----------------------------------------------------
    // CREATE NEW TASK
    // -----------------------------------------------------
    case "create_task":

        if (!isset($data["title"])) {
            echo json_encode(["status" => "error", "message" => "Task title required"]);
            exit;
        }

        $title       = $data["title"];
        $description = $data["description"] ?? "";
        $deadline    = $data["deadline"] ?? null;
        $column_name = $data["column_name"] ?? "To Do";
        $priority    = $data["priority"] ?? "medium";

        $stmt = $conn->prepare("INSERT INTO task_new (title, description, deadline, column_name, priority) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $description, $deadline, $column_name, $priority);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "task_id" => $stmt->insert_id]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to create task"]);
        }
        break;


    // -----------------------------------------------------
    // ADD TAG TO TASK
    // -----------------------------------------------------
    case "add_tag":

        if (!isset($data["task_id"], $data["tag_name"])) {
            echo json_encode(["status" => "error", "message" => "task_id or tag missing"]);
            exit;
        }

        $task_id = intval($data["task_id"]);
        $tag     = $data["tag_name"];

        $stmt = $conn->prepare("INSERT INTO task_tags_new (task_id, tag_name) VALUES (?, ?)");
        $stmt->bind_param("is", $task_id, $tag);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Tag added"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to add tag"]);
        }
        break;


    // -----------------------------------------------------
    // GET ALL TASKS
    // -----------------------------------------------------
    case "get_tasks":

        $result = $conn->query("SELECT * FROM task_new ORDER BY id DESC");
        $tasks = [];

        while ($row = $result->fetch_assoc()) {
            $tasks[] = $row;
        }

        echo json_encode(["status" => "success", "tasks" => $tasks]);
        break;


    // -----------------------------------------------------
    // GET TAGS FOR A TASK
    // -----------------------------------------------------
    case "get_tags":

        if (!isset($data["task_id"])) {
            echo json_encode(["status" => "error", "message" => "task_id missing"]);
            exit;
        }

        $task_id = intval($data["task_id"]);

        $stmt = $conn->prepare("SELECT * FROM task_tags_new WHERE task_id=?");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();

        $result = $stmt->get_result();
        $tags = [];

        while ($row = $result->fetch_assoc()) {
            $tags[] = $row;
        }

        echo json_encode(["status" => "success", "tags" => $tags]);
        break;


    // -----------------------------------------------------
    // DELETE A TASK
    // -----------------------------------------------------
    case "delete_task":

        if (!isset($data["id"])) {
            echo json_encode(["status" => "error", "message" => "id missing"]);
            exit;
        }

        $id = intval($data["id"]);

        $stmt = $conn->prepare("DELETE FROM task_new WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        echo json_encode(["status" => "success", "message" => "Task deleted"]);
        break;


    // -----------------------------------------------------
    default:
        echo json_encode(["status" => "error", "message" => "Invalid action"]);
        break;
}

$conn->close();
?>
