<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Добивање на информации за корисникот
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Грешка при вчитување на кориснички информации");
}

// Проверка дали корисникот е администратор
$is_admin = isset($user['role']) && $user['role'] == 'admin';

// Вчитување на бродови со нивното карго
try {
    if ($is_admin) {
        $stmt = $pdo->prepare("
            SELECT s.*, u.fullname as owner_name, u.company as owner_company 
            FROM ships s 
            LEFT JOIN users u ON s.user_id = u.id 
            ORDER BY s.created_at DESC
        ");
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM ships WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
    }
    
    $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Пресметка на вкупна цена на карго
    $total_price = 0;
    $total_weight = 0;
    $price_by_type = [];
    
    foreach ($ships as $ship) {
        $ship_price = calculateCargoPrice($ship['cargo_type'], $ship['cargo_weight']);
        $ship['cargo_price'] = $ship_price;
        $total_price += $ship_price;
        $total_weight += $ship['cargo_weight'];
        
        // Групирај по тип на карго
        if (!isset($price_by_type[$ship['cargo_type']])) {
            $price_by_type[$ship['cargo_type']] = 0;
        }
        $price_by_type[$ship['cargo_type']] += $ship_price;
    }
    
} catch(PDOException $e) {
    $ships = [];
    $total_price = 0;
    $total_weight = 0;
    $price_by_type = [];
}

// Функција за пресметка на цена на карго
function calculateCargoPrice($type, $weight) {
    $price_per_ton = [
        'Контејнери' => 150,
        'Насипен' => 80,
        'Течен' => 120,
        'Генерален' => 100,
        'Опасен' => 250
    ];
    
    $base_price = $price_per_ton[$type] ?? 100;
    $tons = $weight / 1000; // Конвертирај kg во тони
    return $base_price * $tons;
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карго - Карго Евиденција</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="proektna_style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="sliki/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="sliki/favicon-16x16.png">
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h1><i class="fas fa-ship"></i> Карго Евиденција</h1>
                <?php if ($is_admin): ?>
                <div class="admin-badge">
                    <i class="fas fa-crown"></i> Администратор
                </div>
                <?php endif; ?>
            </div>
            <ul class="nav-links">
                <li><a href="proektna.php"><i class="fas fa-home"></i> Контролна табла</a></li>
                <li><a href="ports.php"><i class="fas fa-map-marked-alt"></i> Пристаништа</a></li>
                <li><a href="cargo.php" class="active"><i class="fas fa-box"></i> Карго</a></li>
                <li><a href="ships.php"><i class="fas fa-ship"></i> Бродови</a></li>
                <?php if ($is_admin): ?>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> Корисници</a></li>
                <li><a href="admin_reports.php"><i class="fas fa-chart-bar"></i> Извештаи</a></li>
                <?php endif; ?>
                <li><a href="profile.php"><i class="fas fa-user"></i> Мојот профил</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Одјава</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h2>Карго - Преглед на Товар</h2>
                    <?php if ($is_admin): ?>
                    <p class="subtitle"><i class="fas fa-crown"></i> Администраторски пристап</p>
                    <?php endif; ?>
                </div>
                <div class="user-info">
                    <img src="https://i.pravatar.cc/150?img=<?php echo $user['id']; ?>" alt="User">
                    <div class="user-details">
                        <span class="user-name"><?php echo htmlspecialchars($user['fullname']); ?></span>
                        <span class="user-company"><?php echo htmlspecialchars($user['company']); ?></span>
                        <?php if ($is_admin): ?>
                        <span class="user-role admin"><i class="fas fa-crown"></i> Администратор</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Карго статистики -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <h3>Вкупна Вредност</h3>
                        <i class="fas fa-euro-sign"></i>
                    </div>
                    <div class="card-value">€<?php echo number_format($total_price, 2); ?></div>
                    <div class="card-desc">Вкупна вредност на карго</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Вкупна Тежина</h3>
                        <i class="fas fa-weight-hanging"></i>
                    </div>
                    <div class="card-value"><?php echo number_format($total_weight, 0); ?> kg</div>
                    <div class="card-desc">Тежина на сиот товар</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Бродови со Карго</h3>
                        <i class="fas fa-ship"></i>
                    </div>
                    <div class="card-value"><?php echo count($ships); ?></div>
                    <div class="card-desc">Вкупно бродови со товар</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Просечна Цена</h3>
                        <i class="fas fa-calculator"></i>
                    </div>
                    <div class="card-value">
                        €<?php echo count($ships) > 0 ? number_format($total_price / count($ships), 2) : '0.00'; ?>
                    </div>
                    <div class="card-desc">Просечна вредност по брод</div>
                </div>
            </div>

            <!-- Табела со карго податоци -->
            <div class="table-container">
                <div class="table-header">
                    <h3>
                        <?php echo $is_admin ? 'Сите Карго Податоци' : 'Мои Карго Податоци'; ?>
                        <span class="table-count">(<?php echo count($ships); ?>)</span>
                    </h3>
                    <div class="table-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Пребарај карго..." id="searchCargo">
                        </div>
                    </div>
                </div>
                
                <?php if (empty($ships)): ?>
                <div class="no-data">
                    <i class="fas fa-box-open"></i>
                    <p>Нема податоци за карго.</p>
                    <p>Додадете брод со формата на главната страница.</p>
                </div>
                <?php else: ?>
                <table id="cargoTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <?php if ($is_admin): ?>
                            <th>Сопственик</th>
                            <?php endif; ?>
                            <th>Име на Брод</th>
                            <th>Тип на Карго</th>
                            <th>Тежина</th>
                            <th>Цена</th>
                            <th>Статус</th>
                            <th>Датум</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($ships as $ship): ?>
                        <tr>
                            <td><?php echo $ship['id']; ?></td>
                            <?php if ($is_admin): ?>
                            <td>
                                <strong><?php echo htmlspecialchars($ship['owner_name']); ?></strong>
                                <small><?php echo htmlspecialchars($ship['owner_company'] ?? ''); ?></small>
                            </td>
                            <?php endif; ?>
                            <td><strong><?php echo htmlspecialchars($ship['ship_name']); ?></strong></td>
                            <td>
                                <span class="cargo-type cargo-<?php echo strtolower(preg_replace('/[^A-Za-z0-9]/', '', $ship['cargo_type'])); ?>">
                                    <?php echo htmlspecialchars($ship['cargo_type']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($ship['cargo_weight'], 0); ?> kg</td>
                            <td>
                                <span class="price-value">€<?php echo number_format(calculateCargoPrice($ship['cargo_type'], $ship['cargo_weight']), 2); ?></span>
                            </td>
                            <td>
                                <span class="status status-<?php echo ($ship['status'] == 'moving' || $ship['status'] == 'approaching') ? 'in-transit' : 'pending'; ?>">
                                    <?php 
                                    if ($ship['status'] == 'moving') echo 'Во движење';
                                    elseif ($ship['status'] == 'approaching') echo 'Приближување';
                                    elseif ($ship['status'] == 'anchored') echo 'Впристаниште';
                                    else echo htmlspecialchars($ship['status']);
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($ship['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>

            <!-- Распределба на цена по тип -->
            <?php if (!empty($price_by_type)): ?>
            <div class="table-container">
                <div class="table-header">
                    <h3>Распределба на Вредност по Тип на Карго</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Тип на Карго</th>
                            <th>Вкупна Вредност</th>
                            <th>Процент</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($price_by_type as $type => $value): ?>
                        <tr>
                            <td>
                                <span class="cargo-type cargo-<?php echo strtolower(preg_replace('/[^A-Za-z0-9]/', '', $type)); ?>">
                                    <?php echo htmlspecialchars($type); ?>
                                </span>
                            </td>
                            <td><strong>€<?php echo number_format($value, 2); ?></strong></td>
                            <td>
                                <?php 
                                $percentage = $total_price > 0 ? ($value / $total_price) * 100 : 0;
                                ?>
                                <div class="progress-container">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                    </div>
                                    <span class="progress-text"><?php echo round($percentage, 1); ?>%</span>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <div class="footer">
                <p>© 2024 Карго Евиденција - Систем за водење евиденции. Сите права задржани.</p>
                <div class="system-info">
                    <span><?php echo $is_admin ? 'Администраторски мод' : 'Кориснички мод'; ?></span>
                    <span>Корисник: <?php echo htmlspecialchars($user['fullname']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Пребарување во табела
        document.getElementById('searchCargo').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#cargoTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    </script>
</body>
</html>