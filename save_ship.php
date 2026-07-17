<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Не сте најавени']);
    exit();
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => 'Непозната акција'];

try {
    switch ($action) {
        case 'add_ship':
            $ship_name = $_POST['ship_name'] ?? '';
            $from_port = $_POST['from_port'] ?? '';
            $to_port = $_POST['to_port'] ?? '';
            $cargo_weight = $_POST['cargo_weight'] ?? 0;
            $cargo_type = $_POST['cargo_type'] ?? '';
            $user_id = $_POST['assign_user'] ?? $_SESSION['user_id'];
            $latitude = $_POST['latitude'] ?? 0;
            $longitude = $_POST['longitude'] ?? 0;
            
            // Валидација
            if (empty($ship_name) || empty($from_port) || empty($to_port)) {
                $response['message'] = 'Сите полиња се задолжителни';
                break;
            }
            
            // Проверка дали пристаништата постојат
            $valid_ports = ['Бари', 'Драч', 'Сплит', 'Дубровник', 'Крф'];
            if (!in_array($from_port, $valid_ports) || !in_array($to_port, $valid_ports)) {
                $response['message'] = 'Невалидно пристаниште';
                break;
            }
            
            // Додади нов брод
            $stmt = $pdo->prepare("
                INSERT INTO ships 
                (ship_name, from_port, to_port, cargo_weight, cargo_type, status, progress, user_id, latitude, longitude, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?, 'moving', 0, ?, ?, ?, NOW(), NOW())
            ");
            
            $stmt->execute([
                $ship_name,
                $from_port,
                $to_port,
                $cargo_weight,
                $cargo_type,
                $user_id,
                $latitude,
                $longitude
            ]);
            
            $response['success'] = true;
            $response['message'] = 'Бродот е успешно додаден';
            $response['ship_id'] = $pdo->lastInsertId();
            break;
            
        case 'update_ship_position':
            $ship_id = $_POST['ship_id'] ?? 0;
            $progress = $_POST['progress'] ?? 0;
            $latitude = $_POST['latitude'] ?? 0;
            $longitude = $_POST['longitude'] ?? 0;
            $status = $_POST['status'] ?? 'moving';
            
            if ($ship_id <= 0) {
                $response['message'] = 'Невалидно ID на брод';
                break;
            }
            
            // Ажурирај ја позицијата и статусот
            $stmt = $pdo->prepare("
                UPDATE ships 
                SET progress = ?, latitude = ?, longitude = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([$progress, $latitude, $longitude, $status, $ship_id]);
            
            $response['success'] = true;
            $response['message'] = 'Позицијата е ажурирана';
            break;
            
        case 'delete_ship':
            $ship_id = $_POST['ship_id'] ?? 0;
            $user_id = $_SESSION['user_id'];
            
            if ($ship_id <= 0) {
                $response['message'] = 'Невалидно ID на брод';
                break;
            }
            
            // Провери дали корисникот има дозвола
            $stmt = $pdo->prepare("SELECT user_id FROM ships WHERE id = ?");
            $stmt->execute([$ship_id]);
            $ship = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Провери дали корисникот е admin
            $user_stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $user_stmt->execute([$user_id]);
            $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
            $is_admin = ($user['role'] ?? '') === 'admin';
            
            if (!$ship) {
                $response['message'] = 'Бродот не е пронајден';
            } elseif ($is_admin || $ship['user_id'] == $user_id) {
                // Избриши го бродот
                $delete_stmt = $pdo->prepare("DELETE FROM ships WHERE id = ?");
                $delete_stmt->execute([$ship_id]);
                
                $response['success'] = true;
                $response['message'] = 'Бродот е избришан';
            } else {
                $response['message'] = 'Немате дозвола да го избришете овој брод';
            }
            break;
            
        case 'delete_arrived_ship':
            $ship_id = $_POST['ship_id'] ?? 0;
            
            if ($ship_id <= 0) {
                $response['message'] = 'Невалидно ID на брод';
                break;
            }
            
            // Избриши го бродот што пристигнал
            $stmt = $pdo->prepare("DELETE FROM ships WHERE id = ? AND status = 'anchored'");
            $stmt->execute([$ship_id]);
            
            $response['success'] = true;
            $response['message'] = 'Пристигнатиот брод е избришан';
            break;
            
        default:
            $response['message'] = 'Непозната акција';
    }
    
} catch (PDOException $e) {
    $response['message'] = 'Грешка со базата на податоци: ' . $e->getMessage();
}

echo json_encode($response);
?>