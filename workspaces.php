<?php
require_once 'db.php'; // Make sure this connects to your MySQL
header('Content-Type: application/json');
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);
$action = trim($data['action'] ?? '');

// Validate action
if (!$action || !in_array($action, ['create', 'list'])) {
    echo json_encode(['status' => 'error', 'message' => 'Action must be create or list']);
    exit;
}

// ---------------- CREATE WORKSPACE ----------------
if ($action === 'create') {
    $user_id = $data['user_id'] ?? '';
    $workspace_name = trim($data['workspace_name'] ?? '');
    $workspace_icon = trim($data['workspace_icon'] ?? '');

    if (empty($user_id) || empty($workspace_name)) {
        echo json_encode(['status' => 'error', 'message' => 'user_id and workspace_name are required']);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO workspaces (user_id, workspace_name, workspace_icon) VALUES (?, ?, ?)");
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: '.$conn->error]);
        exit;
    }

    $stmt->bind_param("iss", $user_id, $workspace_name, $workspace_icon);
    if ($stmt->execute()) {
        echo json_encode([
            'status' => 'success',
            'message' => 'Workspace created successfully',
            'workspace_id' => $stmt->insert_id
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Failed to create workspace']);
    }

    $stmt->close();
    $conn->close();
    exit;
}

// ---------------- LIST WORKSPACES ----------------
if ($action === 'list') {
    $user_id = $data['user_id'] ?? '';
    if (empty($user_id)) {
        echo json_encode(['status' => 'error', 'message' => 'user_id is required']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, user_id, workspace_name, workspace_icon, created_at FROM workspaces WHERE user_id = ?");
    if (!$stmt) {
        echo json_encode(['status' => 'error', 'message' => 'Prepare failed: '.$conn->error]);
        exit;
    }

    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $workspaces = [];
    while ($row = $result->fetch_assoc()) {
        $workspaces[] = $row;
    }

    echo json_encode(['status' => 'success', 'workspaces' => $workspaces]);

    $stmt->close();
    $conn->close();
    exit;
}
?>
