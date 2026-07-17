<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    die(json_encode(['success' => false, 'message' => 'Не сте најавени']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_status') {
        $ship_id = $_POST['ship_id'] ?? 0;
        $status = $_POST['status'] ?? '';
        
        // Провери дали корисникот има пристап до овој брод
        try {
            if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
                // Админ може да го ажурира секој брод
                $stmt = $pdo->prepare("UPDATE ships SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$status, $ship_id]);
            } else {
                // Обичен корисник може да го ажурира само својот брод
                $stmt = $pdo->prepare("UPDATE ships SET status = ?, updated_at = NOW() WHERE id = ? AND user_id = ?");
                $stmt->execute([$status, $ship_id, $_SESSION['user_id']]);
            }
            
            echo json_encode(['success' => true]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Грешка при ажурирање']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Неважечка акција']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Неважечки метод']);
}
?>