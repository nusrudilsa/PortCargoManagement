<?php
// config.php
$host = 'localhost';
$dbname = 'cargo_system';
$username = 'root';  // промени го ако е потребно
$password = 'usbw';      // промени го ако е потребно

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // Постави PDO да фрла exceptions на грешки
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Овозможи emulated prepares за подобар debug
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    error_log("Database connection successful");
    
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Грешка при поврзување со базата на податоци: " . $e->getMessage());
}

// Сесија
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>