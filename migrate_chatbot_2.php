<?php
require_once 'backend/config/db.php';
try {
    // 1. Rename column
    $pdo->exec("ALTER TABLE Chatbot_Logs CHANGE patient_id user_id INT(10) NULL");
    
    // 2. Clear old data if necessary (optional - let's keep it to see what happens)
    // $pdo->exec("UPDATE Chatbot_Logs SET user_id = NULL"); 
    
    echo "Column renamed from patient_id to user_id successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
