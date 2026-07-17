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
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit();
    }
} catch(PDOException $e) {
    die("Грешка при вчитување на кориснички информации");
}

// Проверка за admin привилегии
$is_admin = isset($user['role']) && $user['role'] == 'admin';

// Вчитување на бродови од базата
try {
    if ($is_admin) {
        // Админ гледа СИТЕ бродови
        $stmt = $pdo->prepare("
            SELECT s.*, u.fullname as owner_name, u.company as owner_company 
            FROM ships s 
            LEFT JOIN users u ON s.user_id = u.id 
            ORDER BY s.created_at DESC
        ");
        $stmt->execute();
        $user_ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else {
        // Обичен корисник гледа само свои бродови
        $stmt = $pdo->prepare("SELECT * FROM ships WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $user_ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(PDOException $e) {
    $user_ships = [];
}

// ПРЕСМЕТАЈ ГИ СТАТИСТИКИТЕ ОД БАЗАТА
try {
    if ($is_admin) {
        // Статистики за администратор
        $total_ships = count($user_ships);
        
        $moving_ships = 0;
        $anchored_ships = 0;
        $total_cargo_weight = 0;
        
        foreach ($user_ships as $ship) {
            if ($ship['status'] == 'moving' || $ship['status'] == 'approaching') {
                $moving_ships++;
            } else if ($ship['status'] == 'anchored') {
                $anchored_ships++;
            }
            if (isset($ship['cargo_weight'])) {
                $total_cargo_weight += floatval($ship['cargo_weight']);
            }
        }
        
        // Пресметај ги дополнителните статистики за admin
        $total_users_stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $total_users = $total_users_stmt->fetch()['count'];
        
        $active_users_stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
        $active_users = $active_users_stmt->fetch()['count'];
        
    } else {
        // Статистики за обичен корисник
        $total_ships = count($user_ships);
        $moving_ships = 0;
        $anchored_ships = 0;
        $total_cargo_weight = 0;
        
        foreach ($user_ships as $ship) {
            if ($ship['status'] == 'moving' || $ship['status'] == 'approaching') {
                $moving_ships++;
            } else if ($ship['status'] == 'anchored') {
                $anchored_ships++;
            }
            if (isset($ship['cargo_weight'])) {
                $total_cargo_weight += floatval($ship['cargo_weight']);
            }
        }
    }
    
    $success_rate = $total_ships > 0 ? round(($anchored_ships / $total_ships) * 100) : 0;
    
} catch(PDOException $e) {
    $total_ships = 0;
    $moving_ships = 0;
    $anchored_ships = 0;
    $total_cargo_weight = 0;
    $success_rate = 100;
    if ($is_admin) {
        $total_users = 0;
        $active_users = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карго Евиденција - Контролна Табла</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
                <li><a href="proektna.php" class="active"><i class="fas fa-home"></i> Контролна табла</a></li>
                <li><a href="ports.php"><i class="fas fa-map-marked-alt"></i> Пристаништа</a></li>
                <li><a href="cargo.php"><i class="fas fa-box"></i> Карго</a></li>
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
                    <h2>Контролна табла - Карго Евиденција</h2>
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
                        <?php else: ?>
                        <span class="user-role user"><i class="fas fa-user"></i> Корисник</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <?php if ($is_admin): ?>
                <!-- АДМИН DASHBOARD -->
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Сите Бродови</h3>
                        <i class="fas fa-ship"></i>
                    </div>
                    <div class="card-value"><?php echo $total_ships; ?></div>
                    <div class="card-desc">
                        <?php echo $moving_ships . ' на пат, ' . $anchored_ships . ' во пристаниште'; ?>
                    </div>
                </div>
                
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Корисници</h3>
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-value"><?php echo $total_users ?? '0'; ?></div>
                    <div class="card-desc">
                        <?php echo ($active_users ?? '0') . ' активни корисници'; ?>
                    </div>
                </div>
                
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Вкупно Карго</h3>
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="card-value"><?php echo number_format($total_cargo_weight, 0); ?> kg</div>
                    <div class="card-desc">Тежина на сиот товар</div>
                </div>
                
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Успешност</h3>
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-value"><?php echo $success_rate; ?>%</div>
                    <div class="card-desc">Стапка на успешни испораки</div>
                </div>
                
                <?php else: ?>
                <!-- КОРИСНИК DASHBOARD -->
                <div class="card">
                    <div class="card-header">
                        <h3>Мои Бродови</h3>
                        <i class="fas fa-ship"></i>
                    </div>
                    <div class="card-value"><?php echo $total_ships; ?></div>
                    <div class="card-desc">
                        <?php echo $moving_ships . ' на пат, ' . $anchored_ships . ' во пристаниште'; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Вкупно Карго</h3>
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="card-value"><?php echo number_format($total_cargo_weight, 0); ?> kg</div>
                    <div class="card-desc">Тежина на товар</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Ваши Бродови</h3>
                        <i class="fas fa-anchor"></i>
                    </div>
                    <div class="card-value"><?php echo isset($user['ship_count']) ? htmlspecialchars($user['ship_count']) : '0'; ?></div>
                    <div class="card-desc">Вкупно регистрирани бродови</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Испорачано</h3>
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-value"><?php echo $anchored_ships; ?></div>
                    <div class="card-desc"><?php echo $success_rate; ?>% успешност</div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Map and Form Section -->
            <div class="content-section">
                <!-- МАПА КОНТЕЈНЕР -->
                <div class="map-container">
                    <div class="map-header">
                        <h3 class="form-title">
                            <i class="fas fa-map-marked-alt"></i> 
                            <?php echo $is_admin ? 'Сите Бродови на Мапа' : 'Мои Бродови на Мапа'; ?>
                        </h3>
                        <div class="map-controls">
                            <button id="refreshMap" class="btn-small">
                                <i class="fas fa-sync-alt"></i> Освежи
                            </button>
                            <button id="fitBounds" class="btn-small">
                                <i class="fas fa-expand"></i> Прикажи сите
                            </button>
                            <button id="fullscreenBtn" class="btn-small">
                                <i class="fas fa-expand-arrows-alt"></i> Цел екран
                            </button>
                            <button id="zoomInBtn" class="btn-small">
                                <i class="fas fa-search-plus"></i>
                            </button>
                            <button id="zoomOutBtn" class="btn-small">
                                <i class="fas fa-search-minus"></i>
                            </button>
                            <button id="showAllRoutes" class="btn-small">
                                <i class="fas fa-route"></i> Покажи траки
                            </button>
                        </div>
                    </div>
                    
                    <!-- МАПАТА СО ВИСИНА 200px -->
                    <div id="map" style="height: 500px; width: 100%; border: 2px solid #3498db; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);"></div>
                    
                    <!-- СТАТИСТИКИ ПОД МАПАТА -->
                    <div class="map-stats">
                        <div class="stat-item">
                            <i class="fas fa-ship" style="color: #27ae60;"></i>
                            <span>Бродови на пат: <strong id="movingCount"><?php echo $moving_ships; ?></strong></span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-anchor" style="color: #e74c3c;"></i>
                            <span>Бродови во пристаниште: <strong id="anchoredCount"><?php echo $anchored_ships; ?></strong></span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-map-marker-alt" style="color: #3498db;"></i>
                            <span>Пристаништа: <strong id="portsCount">6</strong></span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-ruler-combined" style="color: #9b59b6;"></i>
                            <span>Вкупно бродови: <strong><?php echo $total_ships; ?></strong></span>
                        </div>
                    </div>
                    
                    <div class="map-legend">
                        <div><span class="legend-dot port-dot"></span> Пристаниште</div>
                        <div><span class="legend-dot ship-moving"></span> Брод во движење</div>
                        <div><span class="legend-dot ship-anchored"></span> Брод во пристаниште</div>
                        <?php if ($is_admin): ?>
                        <div><span class="legend-dot ship-other-user"></span> Брод на друг корисник</div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- ФОРМА КОНТЕЈНЕР -->
                <div class="form-container">
                    <h3 class="form-title"><i class="fas fa-plus-circle"></i> Додади Нов Брод</h3>
                    <form id="shipForm">
                        <div class="form-group">
                            <label for="shipName">Име на Брод *</label>
                            <input type="text" id="shipName" class="form-control" placeholder="Внесете име на брод" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="fromPort">Од Пристаниште *</label>
                                <select id="fromPort" class="form-control" required>
                                    <option value="">Изберете...</option>
                                    <?php
                                    $fallback_ports = ['Бари', 'Драч', 'Сплит', 'Дубровник', 'Крф'];
                                    foreach ($fallback_ports as $port) {
                                        echo '<option value="' . htmlspecialchars($port) . '">' . htmlspecialchars($port) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            
                            <div class="form-group half">
                                <label for="toPort">До Пристаниште *</label>
                                <select id="toPort" class="form-control" required>
                                    <option value="">Изберете...</option>
                                    <?php
                                    foreach ($fallback_ports as $port) {
                                        echo '<option value="' . htmlspecialchars($port) . '">' . htmlspecialchars($port) . '</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group half">
                                <label for="cargoWeight">Тежина (kg) *</label>
                                <input type="number" id="cargoWeight" class="form-control" placeholder="1000" min="1" max="1000000" required>
                            </div>
                            
                            <div class="form-group half">
                                <label for="cargoType">Тип на Карго *</label>
                                <select id="cargoType" class="form-control" required>
                                    <option value="">Изберете...</option>
                                    <option value="Контејнери">Контејнери</option>
                                    <option value="Насипен">Насипен</option>
                                    <option value="Течен">Течен</option>
                                    <option value="Генерален">Генерален</option>
                                    <option value="Опасен">Опасен</option>
                                </select>
                            </div>
                        </div>
                        
                        <?php if ($is_admin): ?>
                        <div class="form-group">
                            <label for="assignUser">Додели на корисник</label>
                            <select id="assignUser" class="form-control">
                                <option value="<?php echo $user['id']; ?>">Себеси</option>
                                <?php
                                try {
                                    $users_stmt = $pdo->query("SELECT id, fullname, company FROM users WHERE id != " . $user['id'] . " ORDER BY fullname");
                                    $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($users as $usr) {
                                        echo '<option value="' . $usr['id'] . '">' . htmlspecialchars($usr['fullname']) . ' (' . htmlspecialchars($usr['company']) . ')</option>';
                                    }
                                } catch (PDOException $e) {
                                    // Игнорирај грешка
                                }
                                ?>
                            </select>
                            <small class="form-text">Како администратор можете да доделите брод на кој било корисник</small>
                        </div>
                        <?php endif; ?>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Зачувај Брод
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fas fa-undo"></i> Ресетирај
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Табела за бродови -->
            <div class="table-container">
                <div class="table-header">
                    <h3>
                        <?php echo $is_admin ? 'Сите Бродови во Системот' : 'Мои Бродови'; ?>
                        <span class="table-count">(<?php echo count($user_ships); ?>)</span>
                    </h3>
                    <div class="table-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Пребарај бродови..." id="searchShips">
                        </div>
                        <button id="refreshTable" class="btn-small">
                            <i class="fas fa-sync-alt"></i> Освежи
                        </button>
                    </div>
                </div>
                <table id="shipsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <?php if ($is_admin): ?>
                            <th>Сопственик</th>
                            <?php endif; ?>
                            <th>Име на Брод</th>
                            <th>Од</th>
                            <th>До</th>
                            <th>Тежина (kg)</th>
                            <th>Тип на Карго</th>
                            <th>Статус</th>
                            <th>Напредок</th>
                            <th>Акции</th>
                        </tr>
                    </thead>
                    <tbody id="shipsTableBody">
                        <?php if (!empty($user_ships)): ?>
                            <?php foreach($user_ships as $ship): ?>
                            <tr id="shipRow_<?php echo $ship['id']; ?>" 
                                class="<?php echo ($is_admin && isset($ship['user_id']) && $ship['user_id'] != $user['id']) ? 'other-user-ship' : ''; ?>">
                                <td><?php echo $ship['id']; ?></td>
                                <?php if ($is_admin): ?>
                                <td>
                                    <?php if (isset($ship['owner_name'])): ?>
                                    <div class="ship-owner">
                                        <strong><?php echo htmlspecialchars($ship['owner_name']); ?></strong>
                                        <small><?php echo htmlspecialchars($ship['owner_company'] ?? ''); ?></small>
                                    </div>
                                    <?php else: ?>
                                    <span class="unknown-owner">Непознат</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                                <td><strong><?php echo htmlspecialchars($ship['ship_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ship['from_port']); ?></td>
                                <td><?php echo htmlspecialchars($ship['to_port']); ?></td>
                                <td><?php echo number_format($ship['cargo_weight'], 0); ?></td>
                                <td>
                                    <span class="cargo-type cargo-<?php echo strtolower(preg_replace('/[^A-Za-z0-9]/', '', $ship['cargo_type'])); ?>">
                                        <?php echo htmlspecialchars($ship['cargo_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status status-<?php echo ($ship['status'] == 'moving' || $ship['status'] == 'approaching') ? 'in-transit' : 'pending'; ?>">
                                        <?php 
                                        if ($ship['status'] == 'moving') echo 'Во движење';
                                        elseif ($ship['status'] == 'approaching') echo 'Приближување';
                                        elseif ($ship['status'] == 'anchored') echo 'Во пристаниште';
                                        else echo htmlspecialchars($ship['status']);
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="progress-container">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo isset($ship['progress']) ? ($ship['progress'] * 100) : '0'; ?>%"></div>
                                        </div>
                                        <span class="progress-text"><?php echo isset($ship['progress']) ? round($ship['progress'] * 100) : '0'; ?>%</span>
                                    </div>
                                </td>
                                <td class="action-buttons">
                                    <button class="action-btn view-btn" onclick="viewShip(<?php echo $ship['id']; ?>)" title="Детали">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($is_admin || (!isset($ship['user_id']) || $ship['user_id'] == $user['id'])): ?>
                                    <button class="action-btn edit-btn" onclick="editShip(<?php echo $ship['id']; ?>)" title="Измени">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn delete-btn" onclick="deleteShip(<?php echo $ship['id']; ?>)" title="Избриши">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="action-btn" disabled title="Немате дозвола">
                                        <i class="fas fa-lock"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $is_admin ? '10' : '9'; ?>" class="no-ships">
                                    <div class="no-data">
                                        <i class="fas fa-ship"></i>
                                        <p><?php echo $is_admin ? 'Нема бродови во системот.' : 'Немате додадено бродови.'; ?></p>
                                        <p>Додадете брод со формата погоре.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="footer">
                <p>© 2024 Карго Евиденција - Систем за водење евиденции. Сите права задржани.</p>
                <div class="system-info">
                    <span id="currentTime"></span>
                    <span><?php echo $is_admin ? 'Администраторски мод' : 'Кориснички мод'; ?></span>
                    <span>Корисник: <?php echo htmlspecialchars($user['fullname']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Глобални променливи
    const map = L.map('map', {
        center: [41.5, 16.5],
        zoom: 6,
        minZoom: 3,
        maxZoom: 15,
        zoomControl: false
    }).setView([41.5, 16.5], 6);
    
    const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
    const currentUserId = <?php echo $user['id']; ?>;
    let ships = [];
    let shipMarkers = {};
    let portMarkers = [];
    let shipRoutes = {};
    let showAllRoutes = false;
    let movementIntervals = {};

    // Координати на пристаништа
    const portCoordinates = {
        'Бари': { lat: 41.1253, lng: 16.8660, city: "Бари", country: "Италија", capacity: 50 },
        'Драч': { lat: 41.3167, lng: 19.4500, city: "Драч", country: "Албанија", capacity: 30 },
        'Сплит': { lat: 43.5081, lng: 16.4402, city: "Сплит", country: "Хрватска", capacity: 40 },
        'Дубровник': { lat: 42.6403, lng: 18.1083, city: "Дубровник", country: "Хрватска", capacity: 25 },
        'Крф': { lat: 39.6243, lng: 19.9217, city: "Крф", country: "Грција", capacity: 35 }
    };

    // Иницијализирај ја мапата
    function initializeMap() {
        // Додади OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Додади custom zoom контроли
        L.control.zoom({
            position: 'topright'
        }).addTo(map);

        // Вчитување на податоци
        loadPorts();
        loadShips();
        
        // Го ажурира бројачот на пристаништа
        document.getElementById('portsCount').textContent = Object.keys(portCoordinates).length;
    }

    // Вчитување на пристаништа
    function loadPorts() {
        // чисти ги стари маркери
        portMarkers.forEach(marker => {
            if (map.hasLayer(marker)) {
                map.removeLayer(marker);
            }
        });
        portMarkers = [];
        
        // Додава  пристаништата од portCoordinates
        Object.entries(portCoordinates).forEach(([name, data]) => {
            const marker = L.marker([data.lat, data.lng], {
                icon: L.divIcon({
                    html: `<div class="port-marker">
                             <i class="fas fa-anchor"></i>
                           </div>`,
                    className: 'port-marker-container',
                    iconSize: [40, 40]
                })
            }).addTo(map);
            
            marker.bindPopup(`
                <div class="port-popup">
                    <h4><i class="fas fa-anchor"></i> ${name}</h4>
                    <p><strong>Локација:</strong> ${data.city}, ${data.country}</p>
                    <p><strong>Капацитет:</strong> ${data.capacity} бродови</p>
                    <p><strong>Статус:</strong> <span class="port-status-active">Активен</span></p>
                </div>
            `);
            
            portMarkers.push(marker);
        });
    }

    // Вчитување на бродови
    function loadShips() {
        console.log('Вчитување на бродови...');
        
        // Прво пробај со API
        fetch('api/get_ships.php?admin=' + (isAdmin ? '1' : '0'))
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    console.log('API успешно вчита бродови:', data.ships);
                    // Конвертирај го progress во број
                    ships = data.ships.map(ship => ({
                        ...ship,
                        progress: parseFloat(ship.progress) || 0
                    }));
                    displayShips();
                } else {
                    console.error('Error loading ships from API:', data.message);
                    usePHPData();
                }
            })
            .catch(error => {
                console.error('Error loading ships from API:', error);
                usePHPData();
            });
    }

    // Користи PHP податоци
    function usePHPData() {
        console.log('Користам PHP податоци за бродовите');
        
        // Користи податоци од PHP session
        ships = <?php echo json_encode($user_ships); ?>;
        console.log('PHP бродови:', ships);
        
        // Конвертирај го progress во број
        ships = ships.map(ship => ({
            ...ship,
            progress: parseFloat(ship.progress) || 0
        }));
        
        displayShips();
    }

    // Прикажува бродови
    function displayShips() {
        // чисти стари маркери, рути и интервали
        Object.values(shipMarkers).forEach(marker => {
            if (map.hasLayer(marker)) {
                map.removeLayer(marker);
            }
        });
        shipMarkers = {};
        
        Object.values(shipRoutes).forEach(route => {
            if (map.hasLayer(route)) {
                map.removeLayer(route);
            }
        });
        shipRoutes = {};
        
        // чисти интервали за движење
        Object.values(movementIntervals).forEach(interval => {
            clearInterval(interval);
        });
        movementIntervals = {};
        
        // Додава бродови на мапата (САМО ОНИЕ КОИ НЕ СЕ ВО ПЛОВИДБА)
        ships.forEach(ship => {
            if (ship.status !== 'anchored') {
                addShipToMap(ship);
            }
        });
        
        // Ажурира статистики
        updateMapStats();
        
        // Прикажува бродови на мапата
        if (ships.length > 0) {
            setTimeout(fitMapToShips, 500);
        }
        
        console.log('Вкупно бродови:', ships.length);
        const movingShips = ships.filter(s => s.status === 'moving' || s.status === 'approaching');
        console.log('Бродови во движење:', movingShips.length);
        movingShips.forEach(ship => {
            console.log(`- Брод ${ship.id}: ${ship.ship_name}, Напредок: ${ship.progress}`);
        });
    }

    // Додава брод на мапа
    function addShipToMap(ship) {
        console.log('Додавам брод на мапа:', ship.id, ship.ship_name, ship.status, 'Напредок:', ship.progress);
        
        // Проверува дали progress е број
        if (typeof ship.progress !== 'number') {
            console.log('Грешка: progress не е број, конвертирам:', ship.progress);
            ship.progress = parseFloat(ship.progress) || 0;
        }
        
        // Определи ја позицијата на бродот
        let lat, lng;
        
        // Провери дали бродот има координати во базата
        if (ship.latitude && ship.longitude) {
            lat = parseFloat(ship.latitude);
            lng = parseFloat(ship.longitude);
        } else {
            // Ако нема координати во базата, постави ги според пристаништето
            if (ship.status === 'anchored') {
                // Бродот е во пристаниште - на крајното пристаниште
                if (portCoordinates[ship.to_port]) {
                    lat = portCoordinates[ship.to_port].lat;
                    lng = portCoordinates[ship.to_port].lng;
                } else if (portCoordinates[ship.from_port]) {
                    lat = portCoordinates[ship.from_port].lat;
                    lng = portCoordinates[ship.from_port].lng;
                } else {
                    lat = 41.5;
                    lng = 16.5;
                }
            } else {
                // Бродот е во движење - на почетното пристаниште
                if (portCoordinates[ship.from_port]) {
                    lat = portCoordinates[ship.from_port].lat;
                    lng = portCoordinates[ship.from_port].lng;
                } else {
                    lat = 41.5;
                    lng = 16.5;
                }
            }
        }
        
        let color, iconClass;
        
        if (isAdmin && ship.user_id && ship.user_id != currentUserId) {
            color = '#9b59b6';
            iconClass = 'other-user';
        } else if (ship.status === 'moving' || ship.status === 'approaching') {
            color = '#27ae60';
            iconClass = 'moving';
        } else {
            color = '#e74c3c';
            iconClass = 'anchored';
        }
        
        const marker = L.marker([lat, lng], {
            icon: L.divIcon({
                html: `<div class="ship-marker ${iconClass}" style="background:${color};">
                         <i class="fas fa-ship"></i>
                       </div>`,
                className: 'ship-marker-container',
                iconSize: [35, 35]
            })
        }).addTo(map);

        // Создава рута помеѓу пристаништата
        if (portCoordinates[ship.from_port] && portCoordinates[ship.to_port] && 
            (ship.status === 'moving' || ship.status === 'approaching')) {
            createShipRoute(ship, lat, lng);
        }

        // Создава popup содржина
        const popupContent = createPopupContent(ship);
        marker.bindPopup(popupContent);
        shipMarkers[ship.id] = marker;
        
        // Стартува анимација ако бродот е во движење
        if (ship.status === 'moving' || ship.status === 'approaching') {
            console.log('Стартувам движење за брод:', ship.id, ship.ship_name);
            startShipMovement(ship);
        }
    }

    // Креирај рута за брод
    function createShipRoute(ship, currentLat, currentLng) {
        const fromPort = portCoordinates[ship.from_port];
        const toPort = portCoordinates[ship.to_port];
        
        if (!fromPort || !toPort) return;
        
        // Креирај полилинија помеѓу пристаништата
        const route = L.polyline([
            [fromPort.lat, fromPort.lng],
            [toPort.lat, toPort.lng]
        ], {
            color: '#3498db',
            weight: 2,
            opacity: 0.6,
            dashArray: '10, 10',
            className: 'ship-route'
        });
        
        // Додади ја рутата на мапата само ако showAllRoutes е true
        if (showAllRoutes) {
            route.addTo(map);
        }
        
        shipRoutes[ship.id] = route;
    }

    // Стартувај движење на брод
    function startShipMovement(ship) {
        if (!portCoordinates[ship.from_port] || !portCoordinates[ship.to_port]) {
            console.log('Не можам да започнам движење: недостасуваат пристаништа за брод', ship.id);
            return;
        }
        
        const fromPort = portCoordinates[ship.from_port];
        const toPort = portCoordinates[ship.to_port];
        
        // Осигури се дека progress е број
        if (typeof ship.progress !== 'number') {
            ship.progress = parseFloat(ship.progress) || 0;
        }
        
        console.log('Започнувам движење на брод:', ship.id, ship.ship_name, 
                   'Од:', ship.from_port, 'До:', ship.to_port, 
                   'Напредок:', ship.progress);
        
        // Прекини го претходниот интервал ако постои
        if (movementIntervals[ship.id]) {
            clearInterval(movementIntervals[ship.id]);
        }
        
        // Интервал за движење
        movementIntervals[ship.id] = setInterval(() => {
            if (!shipMarkers[ship.id]) {
                clearInterval(movementIntervals[ship.id]);
                console.log('Маркерот за бродот', ship.id, 'не постои');
                return;
            }
            
            const currentShipIndex = ships.findIndex(s => s.id == ship.id);
            if (currentShipIndex === -1) {
                clearInterval(movementIntervals[ship.id]);
                console.log('Бродот', ship.id, 'не е пронајден во низата');
                return;
            }
            
            const currentShip = ships[currentShipIndex];
            
            // Осигури се дека progress е број
            if (typeof currentShip.progress !== 'number') {
                currentShip.progress = parseFloat(currentShip.progress) || 0;
            }
            currentShip.progress += 0.0001; // 1% секои 5 секунди 
            console.log('Брод', currentShip.id, 'Напредок:', currentShip.progress.toFixed(2));
            // Пресметај нова позиција
            const lat = fromPort.lat + (toPort.lat - fromPort.lat) * currentShip.progress;
            const lng = fromPort.lng + (toPort.lng - fromPort.lng) * currentShip.progress;
            // Зачувај ја позицијата во базата на секој 5-ти чекор (секои 25 секунди)
            if (Math.round(currentShip.progress * 100) % 5 === 0) {
                saveShipPosition({
                    ...currentShip,
                    latitude: lat,
                    longitude: lng
                });
            }
            
            if (currentShip.progress >= 0.95 && currentShip.status === 'moving') {
                currentShip.status = 'approaching';
                console.log('Бродот', currentShip.id, 'се приближува');
                // Зачувај ја промената на статусот
                saveShipPosition(currentShip);
                // Ажурирај го маркерот
                updateShipMarker(currentShip);
                // Ажурирај го статусот во табелата
                updateShipInTable(currentShip);
            }
            
            if (currentShip.progress >= 1) {
                currentShip.progress = 1;
                currentShip.status = 'anchored';
                clearInterval(movementIntervals[ship.id]);
                console.log('Бродот', currentShip.id, 'закотвен');
                
                // ЗГОЛЕМИ ЈА УСПЕШНОСТА
                increaseSuccessRate();
                
                // Зачувај ја финалната позиција
                saveShipPosition({
                    ...currentShip,
                    latitude: toPort.lat,
                    longitude: toPort.lng
                });
                
                // ИЗБРИШИ ГО ОД МАПАТА
                removeShipFromMap(currentShip.id);
                
                // Ажурирај ги статистиките
                updateMapStats();
                // Ажурирај го статусот во табелата
                updateShipInTable(currentShip);
            }
            
            // Ажурирај ја позицијата на маркерот
            if (shipMarkers[ship.id]) {
                shipMarkers[ship.id].setLatLng([lat, lng]);
                
                // Ажурирај ја содржината на popup-от
                shipMarkers[ship.id].getPopup().setContent(createPopupContent(currentShip));
            }
            
            // Ажурирај ја рутата на мапата
            updateShipRoute(currentShip);
            
        }, 5000); // Се движи на секои 5 секунди (побавно)
    }

    // Избриши брод од мапа
    function removeShipFromMap(shipId) {
        // Избриши го маркерот
        if (shipMarkers[shipId]) {
            map.removeLayer(shipMarkers[shipId]);
            delete shipMarkers[shipId];
            console.log('Маркерот за бродот', shipId, 'е избришан од мапата');
        }
        
        // Избриши ја рутата
        if (shipRoutes[shipId]) {
            map.removeLayer(shipRoutes[shipId]);
            delete shipRoutes[shipId];
            console.log('Рутата за бродот', shipId, 'е избришана од мапата');
        }
        
        // Избриши го интервалот
        if (movementIntervals[shipId]) {
            clearInterval(movementIntervals[shipId]);
            delete movementIntervals[shipId];
            console.log('Интервалот за движење на бродот', shipId, 'е избришан');
        }
    }

    // Ажурирај го маркерот на брод
    function updateShipMarker(ship) {
        if (!shipMarkers[ship.id]) return;
        
        let color, iconClass;
        
        if (isAdmin && ship.user_id && ship.user_id != currentUserId) {
            color = '#9b59b6';
            iconClass = 'other-user';
        } else if (ship.status === 'moving' || ship.status === 'approaching') {
            color = '#27ae60';
            iconClass = 'moving';
        } else {
            color = '#e74c3c';
            iconClass = 'anchored';
        }
        
        // Ажурирај го иконот
        const newIcon = L.divIcon({
            html: `<div class="ship-marker ${iconClass}" style="background:${color};">
                     <i class="fas fa-ship"></i>
                   </div>`,
            className: 'ship-marker-container',
            iconSize: [35, 35]
        });
        
        shipMarkers[ship.id].setIcon(newIcon);
    }

    // Ажурирај ја рутата на брод
    function updateShipRoute(ship) {
        if (!shipRoutes[ship.id]) return;
        
        const fromPort = portCoordinates[ship.from_port];
        const toPort = portCoordinates[ship.to_port];
        
        if (!fromPort || !toPort) return;
        
        // Ажурирај ја линијата
        shipRoutes[ship.id].setLatLngs([
            [fromPort.lat, fromPort.lng],
            [toPort.lat, toPort.lng]
        ]);
    }

    // Создај popup содржина
    function createPopupContent(ship) {
        // Осигури се дека progress е број
        const progressValue = typeof ship.progress === 'number' ? ship.progress : parseFloat(ship.progress) || 0;
        const progressPercent = Math.round(progressValue * 100);
        
        let popupContent = `
            <div class="ship-popup">
                <h4><i class="fas fa-ship"></i> ${ship.ship_name}</h4>
                <p><strong>ID:</strong> ${ship.id}</p>
                <p><strong>Од:</strong> ${ship.from_port}</p>
                <p><strong>До:</strong> ${ship.to_port}</p>
                <p><strong>Тежина:</strong> ${parseInt(ship.cargo_weight).toLocaleString()} kg</p>
                <p><strong>Тип:</strong> ${ship.cargo_type}</p>
                <p><strong>Статус:</strong> <span class="ship-status">${getStatusText(ship.status)}</span></p>
                <p><strong>Напредок:</strong> ${progressPercent}%</p>
        `;
        
        if (isAdmin && ship.owner_name) {
            popupContent += `<p><strong>Сопственик:</strong> ${ship.owner_name}</p>`;
        }
        
        if (portCoordinates[ship.from_port] && portCoordinates[ship.to_port]) {
            popupContent += `
                <div class="popup-actions">
                    <button onclick="focusOnShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-crosshairs"></i> Фокусирај
                    </button>
                    <button onclick="viewShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-info-circle"></i> Детали
                    </button>
                    <button onclick="toggleRoute(${ship.id})" class="btn-popup">
                        <i class="fas fa-route"></i> ${shipRoutes[ship.id] && map.hasLayer(shipRoutes[ship.id]) ? 'Сокриј' : 'Покажи'} трака
                    </button>
                </div>
            `;
        } else {
            popupContent += `
                <div class="popup-actions">
                    <button onclick="focusOnShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-crosshairs"></i> Фокусирај
                    </button>
                    <button onclick="viewShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-info-circle"></i> Детали
                    </button>
                </div>
            `;
        }
        
        popupContent += `</div>`;
        
        return popupContent;
    }

    // Ажурирај го бродот во табелата
    function updateShipInTable(ship) {
        const row = document.getElementById(`shipRow_${ship.id}`);
        if (!row) {
            console.log('Редот за брод', ship.id, 'не е пронајден');
            return;
        }
        
        // Ажурирај го статусот
        const statusCell = row.querySelector('.status');
        if (statusCell) {
            statusCell.textContent = getStatusText(ship.status);
            statusCell.className = 'status ' + (ship.status === 'moving' || ship.status === 'approaching' ? 'status-in-transit' : 'status-pending');
        }
        
        // Ажурирај го напредокот
        const progressFill = row.querySelector('.progress-fill');
        const progressText = row.querySelector('.progress-text');
        if (progressFill && progressText) {
            const progressValue = typeof ship.progress === 'number' ? ship.progress : parseFloat(ship.progress) || 0;
            const progressPercent = Math.round(progressValue * 100);
            progressFill.style.width = `${progressPercent}%`;
            progressText.textContent = `${progressPercent}%`;
        }
        
        console.log('Ажуриран брод во табелата:', ship.id, 'Статус:', ship.status, 'Напредок:', ship.progress);
    }

    // Прикажи ги сите бродови на мапата
    function fitMapToShips() {
        const allMarkers = [...Object.values(shipMarkers), ...portMarkers];
        
        if (allMarkers.length === 0) {
            map.setView([41.5, 16.5], 6);
            return;
        }
        
        const bounds = L.latLngBounds(
            allMarkers.map(marker => marker.getLatLng())
        );
        
        map.fitBounds(bounds, { 
            padding: [50, 50],
            maxZoom: 10 
        });
    }

    // Submit на формата
    document.getElementById('shipForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const shipName = document.getElementById('shipName').value.trim();
        const fromPort = document.getElementById('fromPort').value;
        const toPort = document.getElementById('toPort').value;
        const cargoWeight = document.getElementById('cargoWeight').value;
        const cargoType = document.getElementById('cargoType').value;
        const assignUser = document.getElementById('assignUser') ? document.getElementById('assignUser').value : currentUserId;
        
        // Валидација
        if (!shipName) {
            alert('Ве молиме внесете име на бродот');
            return;
        }
        
        if (!fromPort || !toPort) {
            alert('Ве молине изберете почетно и крајно пристаниште');
            return;
        }
        
        if (fromPort === toPort) {
            alert('Грешка: Почетното и крајното пристаниште не можат да бидат исти!');
            return;
        }

        if (!cargoWeight || cargoWeight <= 0 || cargoWeight > 1000000) {
            alert('Тежината треба да биде помеѓу 1 и 1,000,000 kg');
            return;
        }
        
        if (!cargoType) {
            alert('Ве молине изберете тип на карго');
            return;
        }

        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Зачувување...';
        submitBtn.disabled = true;

        // Креирај FormData објект
        const formData = new FormData();
        formData.append('ship_name', shipName);
        formData.append('from_port', fromPort);
        formData.append('to_port', toPort);
        formData.append('cargo_weight', cargoWeight);
        formData.append('cargo_type', cargoType);
        formData.append('assign_user', assignUser);
        
        // Додади ги координатите од почетното пристаниште
        if (portCoordinates[fromPort]) {
            formData.append('latitude', portCoordinates[fromPort].lat);
            formData.append('longitude', portCoordinates[fromPort].lng);
        }
        
        formData.append('action', 'add_ship');

        fetch('save_ship.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log("Server response:", data);
            
            if (data.success) {
                alert('Бродот е успешно додаден! Бродот ќе се појави на почетното пристаниште и ќе започне да се движи.');
                // Освежи ја страницата за да се прикажат новите податоци
                location.reload();
            } else {
                alert('Грешка при зачувување на бродот: ' + (data.message || 'Непозната грешка'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Грешка при комуникација со серверот. Проверете го конзолата за повеќе детали.');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });

    // Event Listeners за мапа контроли
    document.getElementById('refreshMap').addEventListener('click', function() {
        console.log('Освежување на мапата...');
        loadShips();
        loadPorts();
        alert('Мапата е освежена!');
    });

    document.getElementById('fitBounds').addEventListener('click', fitMapToShips);

    // Fullscreen функционалност
    document.getElementById('fullscreenBtn').addEventListener('click', function() {
        const mapContainer = document.querySelector('.map-container');
        const isFullscreen = mapContainer.classList.contains('fullscreen-mode');
        
        if (!isFullscreen) {
            mapContainer.classList.add('fullscreen-mode');
            this.innerHTML = '<i class="fas fa-compress"></i> Излези';
            
            // Сокриј ги другите елементи
            document.querySelectorAll('.sidebar, .form-container, .table-container, .footer').forEach(el => {
                el.style.display = 'none';
            });
            
        } else {
            mapContainer.classList.remove('fullscreen-mode');
            this.innerHTML = '<i class="fas fa-expand-arrows-alt"></i> Цел екран';
            
            // Прикажи ги другите елементи
            document.querySelectorAll('.sidebar, .form-container, .table-container, .footer').forEach(el => {
                el.style.display = '';
            });
        }
        
        // Прилагоди ја големината на мапата
        setTimeout(() => {
            map.invalidateSize();
            if (!isFullscreen) {
                fitMapToShips();
            }
        }, 300);
    });

    // Zoom контроли
    document.getElementById('zoomInBtn').addEventListener('click', function() {
        map.zoomIn();
    });

    document.getElementById('zoomOutBtn').addEventListener('click', function() {
        map.zoomOut();
    });

    // Покажи/сокриј ги сите траки
    document.getElementById('showAllRoutes').addEventListener('click', function() {
        showAllRoutes = !showAllRoutes;
        
        Object.values(shipRoutes).forEach(route => {
            if (showAllRoutes) {
                if (!map.hasLayer(route)) {
                    route.addTo(map);
                }
            } else {
                if (map.hasLayer(route)) {
                    map.removeLayer(route);
                }
            }
        });
        
        this.innerHTML = showAllRoutes ? 
            '<i class="fas fa-route"></i> Сокриј траки' : 
            '<i class="fas fa-route"></i> Покажи траки';
    });

    // Контроли табела
    document.getElementById('refreshTable').addEventListener('click', function() {
        console.log('Освежување на табелата...');
        loadShips();
        alert('Табелата е освежена!');
    });

    // Пребарување во табела
    document.getElementById('searchShips').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#shipsTableBody tr');
        
        let visibleCount = 0;
        
        rows.forEach(row => {
            if (row.classList.contains('no-ships')) {
                return;
            }
            
            const text = row.textContent.toLowerCase();
            const isVisible = text.includes(searchTerm);
            row.style.display = isVisible ? '' : 'none';
            
            if (isVisible) visibleCount++;
        });
        
        // Ажурирај го бројачот
        document.querySelector('.table-count').textContent = '(' + visibleCount + ')';
    });

    // ESC копче за излез од fullscreen
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const mapContainer = document.querySelector('.map-container');
            if (mapContainer.classList.contains('fullscreen-mode')) {
                document.getElementById('fullscreenBtn').click();
            }
        }
    });

    // Помошни функции
    function getStatusText(status) {
        const statusMap = {
            'moving': 'Во движење',
            'approaching': 'Приближување',
            'anchored': 'Во пристаниште'
        };
        return statusMap[status] || status;
    }
    //преглед на брод
    function viewShip(shipId) {
        window.open('ship_details.php?id=' + shipId, '_blank');
    }

    function editShip(shipId) {
        const ship = ships.find(s => s.id == shipId);
        if (ship && (isAdmin || ship.user_id == currentUserId)) {
            // Пополни ги полињата во формата
            document.getElementById('shipName').value = ship.ship_name;
            document.getElementById('fromPort').value = ship.from_port;
            document.getElementById('toPort').value = ship.to_port;
            document.getElementById('cargoWeight').value = ship.cargo_weight;
            document.getElementById('cargoType').value = ship.cargo_type;
            
            if (isAdmin && document.getElementById('assignUser')) {
                document.getElementById('assignUser').value = ship.user_id;
            }
            
            // Скролај до формата
            document.querySelector('.form-container').scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
            
            // Фокусирај на името на бродот
            document.getElementById('shipName').focus();
            
            alert('Бродот "' + ship.ship_name + '" е подготвен за измена. Направете ги промените и кликнете "Зачувај Брод".');
        } else {
            alert('Немате дозвола да го менувате овој брод.');
        }
    }
//Функцијам за бришење брод
    function deleteShip(shipId) {
        const ship = ships.find(s => s.id == shipId);
        if (!ship) {
            alert('Бродот не е пронајден');
            return;
        }
        
        if (!isAdmin && ship.user_id != currentUserId) {
            alert('Немате дозвола да го избришете овој брод.');
            return;
        }
        
        const shipName = ship.ship_name || 'непознат брод';
        
        if (confirm('Дали сте сигурни дека сакате да го избришете бродот "' + shipName + '"?\n\nОваа акција е неповратна!')) {
            // Креирај FormData објект
            const formData = new FormData();
            formData.append('action', 'delete_ship');
            formData.append('ship_id', shipId);
            
            fetch('save_ship.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Бродот "' + shipName + '" е успешно избришан.');
                    // Освежи ја страницата
                    location.reload();
                } else {
                    alert('Грешка при бришење: ' + (data.message || 'Непозната грешка'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Грешка при комуникација со серверот');
            });
        }
    }
    //Докус на брод
    function focusOnShip(shipId) {
        const ship = ships.find(s => s.id == shipId);
        if (ship && shipMarkers[shipId]) {
            map.setView(shipMarkers[shipId].getLatLng(), 12);
            shipMarkers[shipId].openPopup();
        }
    }
    //Статус на брод во движење/во појдување
    function updateMapStats() {
        const movingShips = ships.filter(s => s.status === 'moving' || s.status === 'approaching').length;
        const anchoredShips = ships.filter(s => s.status === 'anchored').length;
        
        document.getElementById('movingCount').textContent = movingShips;
        document.getElementById('anchoredCount').textContent = anchoredShips;
        
        console.log('Ажурирани статистики: Во движење:', movingShips, 'Појдени:', anchoredShips);
    }
    //прикажува трака по која ќе се движат бродовите
    function toggleRoute(shipId) {
        const route = shipRoutes[shipId];
        if (route) {
            if (map.hasLayer(route)) {
                map.removeLayer(route);
            } else {
                route.addTo(map);
            }
        }
    }

    // Функција за зачувување на позицијата на бродот во базата
    function saveShipPosition(ship) {
        const formData = new FormData();
        formData.append('action', 'update_ship_position');
        formData.append('ship_id', ship.id);
        formData.append('progress', ship.progress);
        formData.append('latitude', ship.latitude || portCoordinates[ship.from_port].lat);
        formData.append('longitude', ship.longitude || portCoordinates[ship.from_port].lng);
        formData.append('status', ship.status);
        
        fetch('save_ship.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Позицијата на бродот е зачувана:', ship.id);
            } else {
                console.error('Грешка при зачувување:', data.message);
            }
        })
        .catch(error => {
            console.error('Грешка:', error);
        });
    }

    // Update current time
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('mk-MK', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        const dateString = now.toLocaleDateString('mk-MK', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        document.getElementById('currentTime').textContent = `${dateString} ${timeString}`;
    }

    // Иницијализирај сè
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Страницата е вчитана. Иницијализација на мапата...');
        initializeMap();
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
        
        // Додади event listener за ресетирање на формата
        document.querySelector('button[type="reset"]').addEventListener('click', function() {
            setTimeout(() => {
                document.getElementById('shipName').focus();
            }, 100);
        });
        
        // Фокусирај на првото поле при вчитување
        setTimeout(() => {
            if (document.getElementById('shipName')) {
                document.getElementById('shipName').focus();
            }
        }, 500);
        
        console.log('Иницијализацијата е завршена. Проверете го конзолатот за дебаг информации.');
    });
</script>
</body>
</html>