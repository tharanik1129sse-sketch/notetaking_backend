<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

// ───────────────────────────────────────────────
// Mock Data for "My Boards" Screen (as in UI)
// ───────────────────────────────────────────────

$response = [
    "status" => "success",
    "screen" => "My Boards",
    "recentBoards" => [
        [
            "id" => 1,
            "title" => "Product Launch",
            "icon" => "gift",               // UI icon
            "tasks" => 12,                  // total tasks
            "progress" => 65,               // % completed
            "progressColor" => "blue"       // UI progress bar
        ],
        [
            "id" => 2,
            "title" => "Home Renovation",
            "icon" => "user",
            "tasks" => 8,
            "progress" => 30,
            "progressColor" => "green"
        ],
        [
            "id" => 3,
            "title" => "React Learning",
            "icon" => "book",
            "tasks" => 5,
            "progress" => 15,
            "progressColor" => "orange"
        ]
    ],
    "createNewBoard" => true
];

// Output response
echo json_encode($response, JSON_PRETTY_PRINT);
