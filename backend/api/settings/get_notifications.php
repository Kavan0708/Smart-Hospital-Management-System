<?php
header('Content-Type: application/json');
require_once '../../config/cors.php';
require_once '../../utils/jwt.php';

// Security: Only Admins can view settings
$token = JWT::get_bearer_token();
$payload = JWT::decode($token);

if (!$payload || strtolower($payload['role']) !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized Access']);
    exit();
}

$configPath = '../../config/notification_settings.json';
if (file_exists($configPath)) {
    $settings = json_decode(file_get_contents($configPath), true);
    echo json_encode(['status' => 'success', 'data' => $settings]);
} else {
    // Default settings
    $defaults = [
        "email" => true,
        "sms" => false,
        "whatsapp" => true,
        "alertThreshold" => 75
    ];
    echo json_encode(['status' => 'success', 'data' => $defaults]);
}
?>
