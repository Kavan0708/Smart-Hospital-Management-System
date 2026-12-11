<?php
require_once '../../config/cors.php';
require_once '../../config/db.php';
require_once '../../utils/jwt.php';

$data = json_decode(file_get_contents("php://input"));

if(isset($data->email) && isset($data->password)) {
    $email = trim($data->email);
    $password = $data->password;

    // Load security settings
    $configPath = '../../config/security_settings.json';
    $security = ['jwtExpiry' => 24, 'loginAttempts' => 5];
    if (file_exists($configPath)) {
        $security = json_decode(file_get_contents($configPath), true);
    }

    // Login Attempts Tracking (File-based to avoid new DB tables as requested)
    $attemptsDir = '../../config/login_attempts/';
    if (!is_dir($attemptsDir)) mkdir($attemptsDir, 0777, true);
    $attemptFile = $attemptsDir . md5($email) . '.json';
    
    $attemptData = ['count' => 0, 'last_attempt' => 0];
    if (file_exists($attemptFile)) {
        $attemptData = json_decode(file_get_contents($attemptFile), true);
    }

    // Check Lockout (Locked for 15 mins if limit reached)
    if ($attemptData['count'] >= $security['loginAttempts'] && (time() - $attemptData['last_attempt']) < 900) {
        $timeLeft = ceil((900 - (time() - $attemptData['last_attempt'])) / 60);
        echo json_encode(['status' => 'error', 'message' => "Too many attempts. Locked for $timeLeft minutes."]);
        exit;
    }

    // Join with Roles table to get the role name
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.first_name, u.last_name, u.email, u.password, r.role_name 
        FROM Users u 
        JOIN Roles r ON u.role_id = r.role_id 
        WHERE u.email = ?
    ");
    $stmt->execute([$email]);

    if($stmt->rowCount() > 0) {
        $user = $stmt->fetch();
        if(password_verify($password, $user['password'])) {
            // Success: Reset attempts
            if (file_exists($attemptFile)) unlink($attemptFile);

            $expiryHours = isset($security['jwtExpiry']) ? $security['jwtExpiry'] : 24;
            $payload = [
                'id' => $user['user_id'],
                'name' => $user['first_name'] . ' ' . $user['last_name'],
                'email' => $user['email'],
                'role' => strtolower($user['role_name']),
                'iat' => time(),
                'exp' => time() + (60 * 60 * $expiryHours)
            ];
            
            $token = JWT::encode($payload);
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Login successful',
                'token' => $token,
                'user' => [
                    'id' => $user['user_id'],
                    'name' => $user['first_name'] . ' ' . $user['last_name'],
                    'role' => strtolower($user['role_name'])
                ]
            ]);
        } else {
            // Failure: Update attempts
            $attemptData['count']++;
            $attemptData['last_attempt'] = time();
            file_put_contents($attemptFile, json_encode($attemptData));
            
            $remaining = $security['loginAttempts'] - $attemptData['count'];
            $msg = $remaining > 0 ? "Invalid password. $remaining attempts left." : "Account locked for 15 minutes.";
            echo json_encode(['status' => 'error', 'message' => $msg]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Incomplete data']);
}
?>
