<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$configPath = '../../config/security_settings.json';
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'No data received']);
    exit;
}

// Ensure the file exists
if (!file_exists($configPath)) {
    echo json_encode(['status' => 'error', 'message' => 'Configuration file not found']);
    exit;
}

// Load existing to merge or validate structure
$existing = json_decode(file_get_contents($configPath), true);

// Update specific fields
foreach ($data as $key => $value) {
    if (array_key_exists($key, $existing)) {
        $existing[$key] = $value;
    }
}

// Save back to file
if (file_put_contents($configPath, json_encode($existing, JSON_PRETTY_PRINT))) {
    echo json_encode(['status' => 'success', 'message' => 'Security settings updated successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save settings']);
}
