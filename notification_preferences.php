<?php

// Correct API endpoint URL
$apiUrl = "https://your-api-domain.com/endpoint";

// User ID
$userId = "12345";

// Auth token (if required)
$authToken = "YOUR_ACCESS_TOKEN"; 

// Data to send in the API request
$data = [
    "user_id"            => $userId,
    "daily_summary"      => 1,
    "task_reminders"     => 1,
    "weekly_review"      => 0,
    "daily_summary_time" => "08:00",
    "weekly_review_day"  => "Sunday"
];

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL            => $apiUrl,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($data),
    CURLOPT_HTTPHEADER     => array_filter([
        "Content-Type: application/json",
        "Accept: application/json",
        !empty($authToken) ? "Authorization: Bearer $authToken" : null
    ]),
]);

$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Error handling
if (curl_errno($ch)) {
    echo json_encode([
        "status"  => "error",
        "message" => curl_error($ch)
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        "status"     => "success",
        "http_code"  => $httpCode,
        "response"   => json_decode($response, true)
    ], JSON_PRETTY_PRINT);
}

curl_close($ch);
