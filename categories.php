<?php
require_once 'db.php';
header("Content-Type: application/json");
error_reporting(E_ALL);

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["status" => "error", "message" => "Invalid JSON"]);
    exit;
}

$action = $data["action"] ?? "";

/* ---------------- SAVE CATEGORIES ---------------- */
if ($action === "save") {

    $categories = $data["categories"] ?? [];

    if (!is_array($categories) || empty($categories)) {
        echo json_encode(["status" => "error", "message" => "Categories must be an array"]);
        exit;
    }

    // Delete old categories
    $conn->query("DELETE FROM categories");

    $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");

    if (!$stmt) {
        echo json_encode(["status" => "error", "message" => $conn->error]);
        exit;
    }

    foreach ($categories as $cat) {
        $stmt->bind_param("s", $cat);
        $stmt->execute();
    }

    echo json_encode([
        "status" => "success",
        "message" => "Categories saved successfully"
    ]);

    $stmt->close();
    $conn->close();
    exit;
}

/* ---------------- GET CATEGORIES ---------------- */
if ($action === "get") {

    $result = $conn->query("SELECT id, name FROM categories");

    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }

    echo json_encode([
        "status" => "success",
        "categories" => $categories
    ]);

    $conn->close();
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid action"]);
?>
