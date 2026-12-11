<?php
require_once '../../config/cors.php';
require_once '../../config/db.php';
require_once '../../utils/jwt.php';

$token = JWT::get_bearer_token();
$payload = JWT::decode($token);

if (!$payload || strtolower($payload['role']) != 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $hardDelete = isset($_GET['hard']) && $_GET['hard'] === 'true';
    
    // Check if user exists
    $stmt = $pdo->prepare("SELECT role_id, (SELECT role_name FROM Roles r WHERE r.role_id = u.role_id) as role_name FROM Users u WHERE user_id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit();
    }

    $role_name = $user['role_name'];

    // Simple protection: Don't let admin delete themselves
    if ($payload['id'] == $id) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete yourself']);
        exit();
    }

    try {
        $pdo->beginTransaction();

        if ($hardDelete) {
            // Get IDs needed for cascading
            if ($role_name === 'Patient') {
                $p_stmt = $pdo->prepare("SELECT patient_id FROM Patients WHERE user_id = ?");
                $p_stmt->execute([$id]);
                $patient_id = $p_stmt->fetchColumn();

                if ($patient_id) {
                    $pdo->prepare("DELETE FROM Insurance_Claims WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Billing WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Documents WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Reports WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Bed_Allocations WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Visitors WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Disease_Predictions WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Chatbot_Logs WHERE patient_id = ?")->execute([$patient_id]);
                    $pdo->prepare("DELETE FROM Appointments WHERE patient_id = ?")->execute([$patient_id]);
                }
            } else if ($role_name === 'Doctor') {
                $d_stmt = $pdo->prepare("SELECT doctor_id FROM Doctors WHERE user_id = ?");
                $d_stmt->execute([$id]);
                $doctor_id = $d_stmt->fetchColumn();

                if ($doctor_id) {
                    $pdo->prepare("DELETE FROM Reports WHERE doctor_id = ?")->execute([$doctor_id]);
                    $pdo->prepare("DELETE FROM Appointments WHERE doctor_id = ?")->execute([$doctor_id]);
                }
            }

            $pdo->prepare("DELETE FROM Patients WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM Doctors WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM Staff WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM Receptionist WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM Attendance WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM Notifications WHERE user_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM ai_faces WHERE user_id = ?")->execute([$id]);
        }

        $stmt = $pdo->prepare("DELETE FROM Users WHERE user_id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        echo json_encode(['status' => 'success', 'message' => 'User deleted successfully']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => 'Delete failed: ' . $e->getMessage()]);
    }
    exit();
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create User (simplified version of register, but by admin)
    // Or Update User
    $data = json_decode(file_get_contents("php://input"));
    
    if (isset($data->action) && $data->action == 'delete') {
         // Alternative delete via POST if DELETE method issues
         // ... implementation same as above
    }
    
    if (isset($data->user_id)) {
        // UPDATE
        try {
            $sql = "UPDATE Users SET first_name=?, last_name=?, email=?, phone=?, gender=?, address=? WHERE user_id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $data->first_name, $data->last_name, $data->email, $data->phone, 
                $data->gender, $data->address, $data->user_id
            ]);
            echo json_encode(['status' => 'success', 'message' => 'User updated']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    } else {
        // CREATE
        // Requires all fields: first_name, last_name, email, password, role_id...
        // Admin likely wants to just add a doctor or staff quickly?
        // Let's implement full create
        try {
            // Check email
            $stmt = $pdo->prepare("SELECT user_id FROM Users WHERE email = ?");
            $stmt->execute([$data->email]);
            if ($stmt->fetch()) {
                echo json_encode(['status' => 'error', 'message' => 'Email already exists']);
                exit();
            }

            // Get role_id
            $stmt = $pdo->prepare("SELECT role_id FROM Roles WHERE role_name = ?");
            $stmt->execute([$data->role]);
            $role_id = $stmt->fetchColumn();

            $hash = password_hash($data->password, PASSWORD_BCRYPT);

            $sql = "INSERT INTO Users (role_id, first_name, last_name, email, phone, password, gender, dob, address, created_at, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'Active')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $role_id, $data->first_name, $data->last_name, $data->email, $data->phone, 
                $hash, $data->gender, $data->dob, $data->address
            ]);
            
            $user_id = $pdo->lastInsertId();

            // Insert into role specific table
            if (strtolower($data->role) == 'doctor') {
                $stmt = $pdo->prepare("INSERT INTO Doctors (user_id, specialization, department, qualification, years_of_experience) VALUES (?, 'General', 'General', 'MBBS', 0)");
                $stmt->execute([$user_id]);
            } elseif (strtolower($data->role) == 'patient') {
                $stmt = $pdo->prepare("INSERT INTO Patients (user_id, blood_group, emergency_contact, insurance_number, medical_history) VALUES (?, 'O+', 'N/A', 'N/A', '')");
                $stmt->execute([$user_id]);
            } elseif (strtolower($data->role) == 'receptionist') {
                $stmt = $pdo->prepare("INSERT INTO Receptionist (user_id, shift, created_at) VALUES (?, 'Morning', NOW())");
                $stmt->execute([$user_id]);
            } elseif (strtolower($data->role) == 'staff') {
                $stmt = $pdo->prepare("INSERT INTO Staff (user_id, designation, shift) VALUES (?, 'Nurse', 'Morning')");
                $stmt->execute([$user_id]);
            }

            echo json_encode(['status' => 'success', 'message' => 'User created successfully']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Create failed: ' . $e->getMessage()]);
        }
    }
}
?>
