<?php
require_once 'backend/config/db.php';
try {
    // Rename back to patient_id
    $pdo->exec("ALTER TABLE Chatbot_Logs CHANGE user_id patient_id INT(10) NULL");
    echo "Column renamed back to patient_id successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
