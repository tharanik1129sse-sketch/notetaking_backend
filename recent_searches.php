<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

// -------------------------------------
// DATABASE CONNECTION
// -------------------------------------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "note taking";   // <-- Use your exact DB name

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(["status" => false, "message" => "Database connection failed"]);
    exit;
}

// -------------------------------------
// READ INPUT
// -------------------------------------
$data = json_decode(file_get_contents("php://input"), true);

if (!$data || !isset($data["action"])) {
    echo json_encode(["status" => false, "message" => "Invalid Request"]);
    exit;
}

$action = $data["action"];

// =========================================================
// ADD SEARCH
// =========================================================
if ($action === "add") {

    if (!isset($data["search_text"])) {
        echo json_encode(["status" => false, "message" => "search_text missing"]);
        exit;
    }

    $user_id     = $data["user_id"] ?? 1;  
    $search_text = $data["search_text"];
    $category    = $data["category"] ?? "All";

    $stmt = $conn->prepare("INSERT INTO recent_searches (user_id, search_text, category) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $search_text, $category);

    if ($stmt->execute()) {
        echo json_encode(["status" => true, "message" => "Search Added"]);
    } else {
        echo json_encode(["status" => false, "message" => "Insert Failed"]);
    }

    exit;
}

// =========================================================
// GET ALL SEARCHES
// =========================================================
if ($action === "get") {

    $result = $conn->query("SELECT * FROM recent_searches ORDER BY id DESC");
    $searches = [];

    while ($row = $result->fetch_assoc()) {
        $searches[] = $row;
    }

    echo json_encode(["status" => true, "searches" => $searches]);
    exit;
}

// =========================================================
// GET SEARCHES BY USER
// =========================================================
if ($action === "get_by_user") {

    if (!isset($data["user_id"])) {
        echo json_encode(["status" => false, "message" => "user_id missing"]);
        exit;
    }

    $user_id = intval($data["user_id"]);

    $stmt = $conn->prepare("SELECT * FROM recent_searches WHERE user_id=? ORDER BY id DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $searches = [];
    while ($row = $result->fetch_assoc()) {
        $searches[] = $row;
    }

    echo json_encode(["status" => true, "searches" => $searches]);
    exit;
}

// =========================================================
// DELETE ONE SEARCH
// =========================================================
if ($action === "delete") {

    if (!isset($data["id"])) {
        echo json_encode(["status" => false, "message" => "id missing"]);
        exit;
    }

    $id = intval($data["id"]);

    $stmt = $conn->prepare("DELETE FROM recent_searches WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    echo json_encode(["status" => true, "message" => "Search Deleted"]);
    exit;
}

// =========================================================
// CLEAR ALL SEARCHES
// =========================================================
if ($action === "clear_all") {

    $conn->query("DELETE FROM recent_searches");

    echo json_encode(["status" => true, "message" => "All searches cleared"]);
    exit;
}

// ---------------------------------------------------------
echo json_encode(["status" => false, "message" => "Invalid Action"]);
$conn->close();
?>
