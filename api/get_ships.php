<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Не сте најавени']);
    exit();
}

try {
    $is_admin = isset($_GET['admin']) && $_GET['admin'] == '1';
    $user_id = $_SESSION['user_id'];
    
    if ($is_admin) {
        // Админ гледа сите бродови
        $stmt = $pdo->prepare("
            SELECT s.*, u.fullname as owner_name, u.company as owner_company 
            FROM ships s 
            LEFT JOIN users u ON s.user_id = u.id 
            ORDER BY s.created_at DESC
        ");
        $stmt->execute();
        $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Обичен корисник гледа само свои бродови
        $stmt = $pdo->prepare("
            SELECT s.* 
            FROM ships s 
            WHERE s.user_id = ? 
            ORDER BY s.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Конвертирај ги броевите во правилни формати
    foreach ($ships as &$ship) {
        $ship['cargo_weight'] = floatval($ship['cargo_weight']);
        $ship['progress'] = floatval($ship['progress']);
        if (isset($ship['latitude'])) {
            $ship['latitude'] = floatval($ship['latitude']);
        }
        if (isset($ship['longitude'])) {
            $ship['longitude'] = floatval($ship['longitude']);
        }
    }
    
    echo json_encode([
        'success' => true,
        'ships' => $ships,
        'count' => count($ships)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Грешка при вчитување на бродовите',
        'error' => $e->getMessage()
    ]);
}
?>