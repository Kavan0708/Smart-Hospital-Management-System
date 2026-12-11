<?php
require_once '../../config/cors.php';
require_once '../../config/db.php';
require_once '../../utils/jwt.php';

// Only Admin/Staff should normally search everything, but let's allow based on JWT
$token = JWT::get_bearer_token();
$payload = JWT::decode($token);

if (!$payload) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$query = isset($_GET['q']) ? $_GET['q'] : '';
if (strlen($query) < 2) {
    echo json_encode(["status" => "success", "data" => []]);
    exit();
}

try {
    $results = [];
    $search = "%$query%";

    // 1. Search Patients
    $stmt = $pdo->prepare("
        SELECT 'patient' as type, patient_id as id, CONCAT(u.first_name, ' ', u.last_name) as title, u.email as subtitle
        FROM Patients p
        JOIN Users u ON p.user_id = u.user_id
        WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.phone LIKE ?
        LIMIT 3
    ");
    $stmt->execute([$search, $search, $search]);
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // 2. Search Doctors
    $stmt = $pdo->prepare("
        SELECT 'doctor' as type, doctor_id as id, CONCAT(u.first_name, ' ', u.last_name) as title, specialization as subtitle
        FROM Doctors d
        JOIN Users u ON d.user_id = u.user_id
        WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR specialization LIKE ?
        LIMIT 3
    ");
    $stmt->execute([$search, $search, $search]);
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // 3. Search Appointments (by ID or Patient Name)
    $stmt = $pdo->prepare("
        SELECT 'appointment' as type, a.appointment_id as id, CONCAT('Appt #', a.appointment_id) as title, CONCAT(u.first_name, ' ', u.last_name) as subtitle
        FROM Appointments a
        JOIN Patients p ON a.patient_id = p.patient_id
        JOIN Users u ON p.user_id = u.user_id
        WHERE a.appointment_id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?
        LIMIT 3
    ");
    $stmt->execute([$search, $search, $search]);
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));

    // 4. Static Module Shortcuts (Smart Navigation)
    $modules = [
        ['type' => 'module', 'id' => '/billing', 'title' => 'Billing Management', 'subtitle' => 'Navigate to Bills'],
        ['type' => 'module', 'id' => '/monitoring', 'title' => 'System Monitoring', 'subtitle' => 'Navigate to Logs'],
        ['type' => 'module', 'id' => '/beds', 'title' => 'Bed Allocation', 'subtitle' => 'Hospital Capacity'],
        ['type' => 'module', 'id' => '/appointments', 'title' => 'Appointment List', 'subtitle' => 'Booking Oversight'],
    ];

    foreach ($modules as $mod) {
        if (stripos($mod['title'], $query) !== false || stripos($mod['id'], $query) !== false) {
            $results[] = $mod;
        }
    }

    echo json_encode(["status" => "success", "data" => $results]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
