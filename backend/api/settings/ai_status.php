<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

$services = [
    'chatbot' => ['port' => 5002, 'name' => 'Chatbot NLP Engine'],
    'xrayAnalysis' => ['port' => 5003, 'name' => 'X-Ray Analysis Engine'],
    'diseasePrediction' => ['port' => 5004, 'name' => 'Disease Prediction Service'],
    'faceRecognition' => ['port' => 5005, 'name' => 'Face Attendance System']
];

include '../../config/db.php';
$status_data = [];
foreach ($services as $id => $info) {
    $start_time = microtime(true);
    $host = defined('AI_SERVICES_HOST') ? AI_SERVICES_HOST : '127.0.0.1';
    $fp = @fsockopen($host, $info['port'], $errno, $errstr, 0.2); // 200ms timeout
    $end_time = microtime(true);
    
    $is_running = ($fp !== false);
    if ($fp) fclose($fp);
    
    $status_data[$id] = [
        'running' => $is_running,
        'latency' => $is_running ? round(($end_time - $start_time) * 1000, 2) . 'ms' : 'N/A'
    ];
}

echo json_encode([
    'status' => 'success',
    'data' => $status_data
]);
