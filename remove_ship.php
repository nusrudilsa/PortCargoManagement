<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Не сте најавени']);
    exit();
}

header('Content-Type: application/json');

// Овој скрипт само го означува бродот како "скриен" или "отстранет од мапата"
// но НЕ го брише од базата

$action = $_POST['action'] ?? '';
$ship_id = $_POST['ship_id'] ?? 0;
$response = ['success' => false, 'message' => 'Непозната акција'];

try {
    // Провери дали ship_id е валиден
    if ($ship_id <= 0) {
        $response['message'] = 'Невалидно ID на брод';
        echo json_encode($response);
        exit();
    }
    
    // Провери дали бродот постои
    $check_stmt = $pdo->prepare("SELECT id, ship_name FROM ships WHERE id = ?");
    $check_stmt->execute([$ship_id]);
    $ship = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$ship) {
        $response['message'] = 'Бродот не е пронајден';
        echo json_encode($response);
        exit();
    }
    
    // Опција 1: Додади ново поле во базата за да се означи дека бродот е скриен
    // Ако немате поле 'is_hidden' или 'removed_from_map', користете ја следната опција 2
    
    // Провери дали колоната 'is_hidden' постои
    $column_check = $pdo->query("SHOW COLUMNS FROM ships LIKE 'is_hidden'");
    if ($column_check->rowCount() > 0) {
        // Ажурирај го полето is_hidden
        $stmt = $pdo->prepare("UPDATE ships SET is_hidden = 1 WHERE id = ?");
        $stmt->execute([$ship_id]);
        $response['success'] = true;
        $response['message'] = 'Бродот "' . $ship['ship_name'] . '" е означен како скриен од мапата';
    } else {
        // Опција 2: Користи ја колоната 'status' за да означиш дека бродот е "скриен"
        $stmt = $pdo->prepare("UPDATE ships SET status = 'hidden', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$ship_id]);
        $response['success'] = true;
        $response['message'] = 'Бродот "' . $ship['ship_name'] . '" е означен како скриен од мапата';
    }
    
} catch (PDOException $e) {
    $response['message'] = 'Грешка со базата на податоци: ' . $e->getMessage();
}

echo json_encode($response);
?>