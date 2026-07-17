<?php
require_once '../config.php';

try {
    $stmt = $pdo->query("SELECT * FROM ports ORDER BY port_name");
    $ports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'ports' => $ports
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Грешка при вчитување на пристаништа'
    ]);
}
?>