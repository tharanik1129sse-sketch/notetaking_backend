<?php
header("Content-Type: application/json");
include "db.php";

echo json_encode([
    "status" => "success",
    "message" => "Database connected successfully"
]);
?>
