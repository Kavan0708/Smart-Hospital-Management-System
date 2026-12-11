<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

$configPath = '../../config/security_settings.json';

if (!file_exists($configPath)) {
    echo json_encode(['status' => 'error', 'message' => 'Configuration file not found']);
    exit;
}

$settings = json_decode(file_get_contents($configPath), true);

echo json_encode([
    'status' => 'success',
    'data' => $settings
]);
