<?php
// Simple test to see if PHP is working
header('Content-Type: application/json');
echo json_encode([
    'status' => 'ok',
    'message' => 'Reports endpoint is reachable',
    'method' => $_SERVER['REQUEST_METHOD'],
    'path' => $_SERVER['REQUEST_URI']
]);
?>