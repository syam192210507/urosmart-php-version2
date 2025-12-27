<?php
// Log everything without authentication
header('Content-Type: application/json');

$logData = [
    'method' => $_SERVER['REQUEST_METHOD'],
    'headers' => getallheaders(),
    'raw_body' => file_get_contents("php://input"),
    'decoded_body' => json_decode(file_get_contents("php://input"), true)
];

file_put_contents(__DIR__ . '/../../request_log.txt', json_encode($logData, JSON_PRETTY_PRINT) . "\n\n", FILE_APPEND);

echo json_encode([
    'status' => 'logged',
    'message' => 'Request logged to request_log.txt'
]);
?>