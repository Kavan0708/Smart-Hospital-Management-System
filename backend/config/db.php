<?php
$host = 'localhost';
$db_name = 'medisphere_shms';
$username = 'root';
$password = '';
define('PYTHON_AI_SERVICE_URL', 'http://127.0.0.1:5001'); // Change this in production
define('AI_SERVICES_HOST', '127.0.0.1'); // For status checks


try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    die();
}
?>
