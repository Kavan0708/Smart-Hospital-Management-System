<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$data = json_decode(file_get_contents("php://input"), true);
$service_id = $data['service_id'] ?? '';
$action = $data['action'] ?? ''; // 'start' or 'stop'

$services = [
    'chatbot' => [
        'port' => 5002, 
        'dir' => 'c:/xampp/htdocs/Medisphere-Project/backend/ai_service/ai_chatbot',
        'cmd' => 'python app.py'
    ],
    'xrayAnalysis' => [
        'port' => 5003, 
        'dir' => 'c:/xampp/htdocs/Medisphere-Project/backend/ai_service/medical_imaging',
        'cmd' => 'python app.py'
    ],
    'diseasePrediction' => [
        'port' => 5004, 
        'dir' => 'c:/xampp/htdocs/Medisphere-Project/backend/ai_service/disease_prediction',
        'cmd' => 'python app.py'
    ],
    'faceRecognition' => [
        'port' => 5005, 
        'dir' => 'c:/xampp/htdocs/Medisphere-Project/backend/ai_service/face_service',
        'cmd' => 'python app.py'
    ]
];

if (!isset($services[$service_id])) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid service ID']);
    exit;
}

$svc = $services[$service_id];

if ($action === 'stop') {
    // 1. Find the PID using netstat - look specifically for LISTENING
    $output = [];
    exec("netstat -ano | findstr :{$svc['port']} | findstr LISTENING", $output);
    
    $pids = [];
    foreach ($output as $line) {
        // Regex to extract the PID (last number in the line)
        if (preg_match('/(\d+)$/', trim($line), $matches)) {
            $pids[] = $matches[1];
        }
    }
    
    if (empty($pids)) {
        echo json_encode(['status' => 'success', 'message' => 'Service already stopped']);
        exit;
    }
    
    // 2. Kill the PIDs
    foreach (array_unique($pids) as $pid) {
        exec("taskkill /F /PID $pid /T");
    }
    
    echo json_encode(['status' => 'success', 'message' => 'Service stopped successfully']);

} elseif ($action === 'start') {
    // 1. Verify not already running (specifically check for LISTENING)
    $check = [];
    exec("netstat -ano | findstr :{$svc['port']} | findstr LISTENING", $check);
    if (!empty($check)) {
        echo json_encode(['status' => 'error', 'message' => 'Service is already running']);
        exit;
    }
    
    // 2. Start service in background
    $dir = str_replace('/', DIRECTORY_SEPARATOR, $svc['dir']);
    
    // Command structured for Windows background execution via PHP
    // start /B runs it in background, cmd /c ensures it executes and detaches
    $command = "cd /d \"$dir\" && start /B python app.py > NUL 2>&1";
    
    pclose(popen("start /B cmd /c \"$command\"", "r"));
    
    echo json_encode(['status' => 'success', 'message' => 'Service start command issued']);

} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
}
