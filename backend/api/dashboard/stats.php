<?php
require_once '../../config/cors.php';
require_once '../../config/db.php';
require_once '../../utils/jwt.php';

// Prevent unwanted output
// ob_clean(); 
header('Content-Type: application/json');

// Error handling that returns JSON
function jsonError($message) {
    echo json_encode(['status' => 'error', 'message' => $message]);
    exit();
}

try {
    $token = JWT::get_bearer_token();
    if (!$token) {
        jsonError('No token provided');
    }
    
    $payload = JWT::decode($token);
    if (!$payload) {
        http_response_code(401);
        jsonError('Unauthorized');
    }
} catch (Exception $e) {
    jsonError($e->getMessage());
}

$role = strtolower($payload['role']);
$user_id = $payload['id'];

$stats = [];

try {
    // Generate Real Activities feed for all roles
    $activities = [];
    
    // Get recent Appointments (Global system events)
    $stmt_apps = $pdo->query("SELECT 'Appointment' as type, CONCAT(u.first_name, ' ', u.last_name) as title, a.status as subtitle, a.appointment_date as time FROM Appointments a JOIN Patients p ON a.patient_id = p.patient_id JOIN Users u ON p.user_id = u.user_id ORDER BY a.appointment_id DESC LIMIT 3");
    while($ra = $stmt_apps->fetch(PDO::FETCH_ASSOC)) {
        $isToday = date('Y-m-d') === date('Y-m-d', strtotime($ra['time']));
        $activities[] = [
            'type' => 'appointment',
            'title' => "New Appointment: " . $ra['title'],
            'subtitle' => "Status: " . $ra['subtitle'],
            'time' => date('H:i', strtotime($ra['time'])) . ($isToday ? " today" : " on " . date('M d', strtotime($ra['time'])))
        ];
    }

    // Get recent Visitors
    $recent_visitors = $pdo->query("SELECT visitor_name, entry_time FROM Visitors ORDER BY visitor_id DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
    foreach($recent_visitors as $rv) {
        $isToday = date('Y-m-d') === date('Y-m-d', strtotime($rv['entry_time']));
        $activities[] = [
            'type' => 'visitor',
            'title' => "Security: New Visitor Enrolled",
            'subtitle' => "Visitor logged: " . $rv['visitor_name'],
            'time' => date('H:i', strtotime($rv['entry_time'])) . ($isToday ? "" : " on " . date('M d', strtotime($rv['entry_time'])))
        ];
    }
    $stats['recent_activities'] = $activities;

    if ($role == 'admin') {
        $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM Users")->fetchColumn();
        $stats['total_doctors'] = $pdo->query("SELECT COUNT(*) FROM Doctors")->fetchColumn();
        $stats['total_patients'] = $pdo->query("SELECT COUNT(*) FROM Patients")->fetchColumn();
        $stats['total_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments")->fetchColumn();
        $stats['today_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE appointment_date = CURDATE()")->fetchColumn();
        
        // Revenue Stats
        $stats['total_revenue'] = $pdo->query("SELECT SUM(paid_amount) FROM Billing")->fetchColumn() ?: 0;
        
        // Monthly Revenue Data (Last 7 Months)
        $revenue_query = "
            SELECT DATE_FORMAT(payment_date, '%b') as name, SUM(paid_amount) as revenue 
            FROM Billing 
            WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 7 MONTH)
            GROUP BY MONTH(payment_date)
            ORDER BY payment_date ASC";
        $stats['revenue_analytics'] = $pdo->query($revenue_query)->fetchAll(PDO::FETCH_ASSOC);

        // Weekly Patient Trends (Last 7 Days)
        $trends_query = "
            SELECT DAYNAME(appointment_date) as name, COUNT(*) as patients 
            FROM Appointments 
            WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            GROUP BY appointment_date
            ORDER BY appointment_date ASC";
        $stats['patient_trends'] = $pdo->query($trends_query)->fetchAll(PDO::FETCH_ASSOC);

    } elseif ($role == 'doctor') {
        // Get doctor_id
        $stmt = $pdo->prepare("SELECT doctor_id FROM Doctors WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $doctor_id = $stmt->fetchColumn();

        if ($doctor_id) {
            $stats['my_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE doctor_id = $doctor_id")->fetchColumn();
            $stats['today_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE doctor_id = $doctor_id AND appointment_date = CURDATE()")->fetchColumn();
            $stats['pending_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE doctor_id = $doctor_id AND status = 'Pending'")->fetchColumn();
        }
    } elseif ($role == 'patient') {
        // Get patient_id
        $stmt = $pdo->prepare("SELECT patient_id FROM Patients WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $patient_id = $stmt->fetchColumn();

        if ($patient_id) {
            $stats['my_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE patient_id = $patient_id")->fetchColumn();
            $stats['upcoming_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE patient_id = $patient_id AND appointment_date >= CURDATE()")->fetchColumn();
        }
    } elseif ($role == 'staff') {
        // Ward occupancy summary
        try {
            $total_beds = $pdo->query("SELECT COUNT(*) FROM Beds")->fetchColumn() ?: 1;
            $occupied_beds = $pdo->query("SELECT COUNT(*) FROM Beds WHERE status = 'Occupied'")->fetchColumn();
            $stats['occupied_beds'] = round(($occupied_beds / $total_beds) * 100);
            $stats['available_beds'] = $pdo->query("SELECT COUNT(*) FROM Beds WHERE status = 'Available'")->fetchColumn();
            $stats['active_visitors'] = $pdo->query("SELECT COUNT(*) FROM Visitors WHERE exit_time IS NULL")->fetchColumn();
            
            // Personal attendance summary
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE user_id = ? AND MONTH(date) = MONTH(CURRENT_DATE())");
            $stmt->execute([$user_id]);
            $stats['my_attendance_count'] = $stmt->fetchColumn();
        } catch (Exception $e) { }
    } elseif ($role == 'receptionist') {
        $stats['today_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE appointment_date = CURDATE()")->fetchColumn();
        $stats['pending_appointments'] = $pdo->query("SELECT COUNT(*) FROM Appointments WHERE status = 'Pending'")->fetchColumn();
        $stats['total_patients'] = $pdo->query("SELECT COUNT(*) FROM Patients")->fetchColumn();
    }

    echo json_encode(['status' => 'success', 'data' => $stats]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
}
?>
