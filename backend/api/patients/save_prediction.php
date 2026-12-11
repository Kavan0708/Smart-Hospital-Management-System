<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../config/db.php';
require_once '../../utils/jwt.php';

$token = JWT::get_bearer_token();
$payload = JWT::decode($token);

if (!$payload) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$user_id = $payload['id'];
$role = strtolower($payload['role']);

$input = json_decode(file_get_contents("php://input"), true);
if (!$input) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
    exit();
}

$symptoms = $input['symptoms'] ?? '';
$disease = $input['disease'] ?? '';
$confidence = $input['confidence'] ?? 0;
// Strip percentage sign if present
$confidence = floatval(str_replace('%', '', $confidence));

$patient_id = $input['patient_id'] ?? null;

try {
    // If not provided and user is a patient, resolve patient_id
    if (!$patient_id && $role === 'patient') {
        $stmt = $pdo->prepare("SELECT patient_id FROM Patients WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $patient_id = $stmt->fetchColumn() ?: null;
    }

    $stmt = $pdo->prepare("INSERT INTO Disease_Predictions (patient_id, symptoms, predicted_disease, confidence_score, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$patient_id, $symptoms, $disease, $confidence]);

    echo json_encode(['status' => 'success', 'message' => 'AI Prediction saved successfully']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
