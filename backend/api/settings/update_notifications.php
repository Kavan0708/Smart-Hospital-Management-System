<?php
header('Content-Type: application/json');
require_once '../../config/cors.php';
require_once '../../utils/jwt.php';

// Security: Only Admins can update settings
$token = JWT::get_bearer_token();
$payload = JWT::decode($token);

if (!$payload || strtolower($payload['role']) !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']);
    exit();
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid data']);
    exit();
}

$configPath = '../../config/notification_settings.json';
$settings = [];
if (file_exists($configPath)) {
    $settings = json_decode(file_get_contents($configPath), true);
}

// Merge new settings
foreach ($data as $key => $value) {
    $settings[$key] = $value;
}

if (file_put_contents($configPath, json_encode($settings, JSON_PRETTY_PRINT))) {
    echo json_encode(['status' => 'success', 'message' => 'Settings updated']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save settings']);
}
?>
