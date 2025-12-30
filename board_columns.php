<?php
header("Content-Type: application/json");

// ---------- DATABASE CONNECTION ----------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";   // <<< CHANGE THIS TO YOUR DATABASE NAME

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => false, "message" => "DB Connection Failed"]);
    exit;
}

// ---------- READ RAW JSON INPUT ----------
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["action"])) {
    echo json_encode(["status" => false, "message" => "Invalid Action"]);
    exit;
}

$action = $data["action"];

// ---------- ACTION HANDLER ----------
switch ($action) {

    // -------------------------------------------------------
    // CREATE COLUMN
    // -------------------------------------------------------
    case "create":
        if (!isset($data["board_id"]) || !isset($data["name"]) || !isset($data["position"])) {
            echo json_encode(["status" => false, "message" => "Missing required fields"]);
            exit;
        }

        $board_id = $data["board_id"];
        $name     = $data["name"];
        $position = $data["position"];

        $stmt = $conn->prepare("INSERT INTO board_columns (board_id, name, position) VALUES (?, ?, ?)");
        $stmt->bind_param("isi", $board_id, $name, $position);

        if ($stmt->execute()) {
            echo json_encode([
                "status" => true,
                "message" => "Column Created Successfully",
                "insert_id" => $stmt->insert_id
            ]);
        } else {
            echo json_encode(["status" => false, "message" => "Insert Failed"]);
        }
        break;

    // -------------------------------------------------------
    // READ ALL COLUMNS
    // -------------------------------------------------------
    case "read":
        $result = $conn->query("SELECT * FROM board_columns ORDER BY position ASC");
        $rows = [];

        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        echo json_encode(["status" => true, "data" => $rows]);
        break;

    // -------------------------------------------------------
    // UPDATE COLUMN
    // -------------------------------------------------------
    case "update":
        if (!isset($data["id"])) {
            echo json_encode(["status" => false, "message" => "ID Missing"]);
            exit;
        }

        $id   = $data["id"];
        $name = $data["name"] ?? null;
        $pos  = $data["position"] ?? null;

        $stmt = $conn->prepare("UPDATE board_columns SET name=?, position=? WHERE id=?");
        $stmt->bind_param("sii", $name, $pos, $id);

        if ($stmt->execute()) {
            echo json_encode(["status" => true, "message" => "Column Updated"]);
        } else {
            echo json_encode(["status" => false, "message" => "Update Failed"]);
        }
        break;

    // -------------------------------------------------------
    // DELETE COLUMN
    // -------------------------------------------------------
    case "delete":
        if (!isset($data["id"])) {
            echo json_encode(["status" => false, "message" => "ID Missing"]);
            exit;
        }

        $id = $data["id"];
        $stmt = $conn->prepare("DELETE FROM board_columns WHERE id=?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            echo json_encode(["status" => true, "message" => "Column Deleted"]);
        } else {
            echo json_encode(["status" => false, "message" => "Delete Failed"]);
        }
        break;

    // -------------------------------------------------------
    default:
        echo json_encode(["status" => false, "message" => "Invalid Action"]);
        break;
}

$conn->close();
?>
