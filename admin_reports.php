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
if (!isset($user['role']) || $user['role'] != 'admin') {
    header("Location: proektna.php");
    exit();
}

// Функција за добивање статистики за период
function getStatsByPeriod($pdo, $period) {
    $sql = "";
    $params = [];
    
    switch($period) {
        case 'today':
            $sql = "WHERE DATE(created_at) = CURDATE()";
            break;
        case 'week':
            $sql = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $sql = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'year':
            $sql = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)";
            break;
        default:
            $sql = "";
    }
    
    $stats = [];
    
    // Бродови во периодот
    $stats['ships_in_period'] = $pdo->query("SELECT COUNT(*) as count FROM ships $sql")->fetch()['count'] ?? 0;
    
    // Корисници во периодот
    $stats['users_in_period'] = $pdo->query("SELECT COUNT(*) as count FROM users $sql")->fetch()['count'] ?? 0;
    
    // Товар во периодот
    $stats['cargo_in_period'] = $pdo->query("SELECT SUM(cargo_weight) as total FROM ships $sql")->fetch()['total'] ?? 0;
    
    // Процент на успешност во периодот
    $stats['success_rate_period'] = $pdo->query("SELECT 
        ROUND((SUM(CASE WHEN status = 'anchored' THEN 1 ELSE 0 END) / COUNT(*)) * 100) as rate 
        FROM ships $sql")->fetch()['rate'] ?? 0;
    
    return $stats;
}

// Функција за добивање на најактивни пристаништа
function getActivePorts($pdo, $limit = 5) {
    $stmt = $pdo->prepare("
        SELECT from_port as port, COUNT(*) as ship_count
        FROM ships 
        GROUP BY from_port 
        ORDER BY ship_count DESC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Функција за добивање на најчести типови на карго
function getPopularCargoTypes($pdo) {
    $stmt = $pdo->query("
        SELECT cargo_type, COUNT(*) as count, 
               ROUND((COUNT(*) / (SELECT COUNT(*) FROM ships) * 100), 1) as percentage
        FROM ships 
        GROUP BY cargo_type 
        ORDER BY count DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Функција за добивање на дневни статистики
function getDailyStats($pdo, $days = 7) {
    $stmt = $pdo->prepare("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as ship_count,
            SUM(cargo_weight) as total_cargo,
            SUM(CASE WHEN status = 'anchored' THEN 1 ELSE 0 END) as delivered_ships
        FROM ships 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
        GROUP BY DATE(created_at)
        ORDER BY date DESC
    ");
    $stmt->execute([$days]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Функција за добивање на системски метрики
function getSystemMetrics($pdo) {
    $metrics = [];
    
    // Просечно време за испорака
    $metrics['avg_delivery_time'] = $pdo->query("
        SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR, created_at, updated_at))) as avg_hours
        FROM ships 
        WHERE status = 'anchored'
    ")->fetch()['avg_hours'] ?? 0;
    
    // Најдолга испорака
    $metrics['max_delivery_time'] = $pdo->query("
        SELECT MAX(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as max_hours
        FROM ships 
        WHERE status = 'anchored'
    ")->fetch()['max_hours'] ?? 0;
    
    // Најкратка испорака
    $metrics['min_delivery_time'] = $pdo->query("
        SELECT MIN(TIMESTAMPDIFF(HOUR, created_at, updated_at)) as min_hours
        FROM ships 
        WHERE status = 'anchored'
    ")->fetch()['min_hours'] ?? 0;
    
    // Корисници со најмногу бродови
    $metrics['top_users'] = $pdo->query("
        SELECT u.fullname, COUNT(s.id) as ship_count
        FROM users u
        LEFT JOIN ships s ON u.id = s.user_id
        GROUP BY u.id
        ORDER BY ship_count DESC
        LIMIT 3
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    return $metrics;
}

// Вчитување на статистики со помош на функциите
try {
    // Основни бројачи
    $total_ships = $pdo->query("SELECT COUNT(*) as count FROM ships")->fetch()['count'] ?? 0;
    $total_users = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch()['count'] ?? 0;
    $moving_ships = $pdo->query("SELECT COUNT(*) as count FROM ships WHERE status = 'moving'")->fetch()['count'] ?? 0;
    $anchored_ships = $pdo->query("SELECT COUNT(*) as count FROM ships WHERE status = 'anchored'")->fetch()['count'] ?? 0;
    $approaching_ships = $pdo->query("SELECT COUNT(*) as count FROM ships WHERE status = 'approaching'")->fetch()['count'] ?? 0;
    
    // Корисници по тип
    $regular_users = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch()['count'] ?? 0;
    $admin_users = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch()['count'] ?? 0;
    
    // Најнови бродови
    $recent_ships = $pdo->query("SELECT * FROM ships ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Најнови корисници
    $recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Дополнителни статистики преку функции
    $active_ports = getActivePorts($pdo, 5);
    $popular_cargo = getPopularCargoTypes($pdo);
    $daily_stats = getDailyStats($pdo, 7);
    $system_metrics = getSystemMetrics($pdo);
    $weekly_stats = getStatsByPeriod($pdo, 'week');
    $monthly_stats = getStatsByPeriod($pdo, 'month');
    
} catch(PDOException $e) {
    $error = "Грешка при вчитување на статистики";
    $total_ships = $total_users = $moving_ships = $anchored_ships = $approaching_ships = 0;
    $regular_users = $admin_users = 0;
    $recent_ships = $recent_users = [];
    $active_ports = $popular_cargo = $daily_stats = $system_metrics = [];
    $weekly_stats = $monthly_stats = [];
}

// Претворање на податоците за JavaScript
$daily_stats_json = json_encode($daily_stats);
$popular_cargo_json = json_encode($popular_cargo);
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карго Евиденција - Извештаи</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="proektna_style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="sliki/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="sliki/favicon-16x16.png">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .stat-card i {
            font-size: 24px;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin: 5px 0;
        }
        
        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .recent-activity {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .recent-activity h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            border-bottom: 2px solid #eee;
            padding-bottom: 8px;
        }
        
        .activity-list {
            list-style: none;
            padding: 0;
        }
        
        .activity-list li {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .activity-list li:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .activity-info {
            flex-grow: 1;
        }
        
        .activity-title {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .activity-time {
            font-size: 12px;
            color: #7f8c8d;
        }
        
        .export-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-export {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.3s;
        }
        
        .btn-export:hover {
            background: #2980b9;
        }
        
        .btn-export.pdf {
            background: #e74c3c;
        }
        
        .btn-export.pdf:hover {
            background: #c0392b;
        }
        
        .btn-export.excel {
            background: #27ae60;
        }
        
        .btn-export.excel:hover {
            background: #229954;
        }
        
        /* Нови стилови за дополнителни секции */
        .additional-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stats-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .stats-section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            border-bottom: 2px solid #eee;
            padding-bottom: 8px;
        }
        
        .stats-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .stats-item:last-child {
            border-bottom: none;
        }
        
        .stats-item span:first-child {
            color: #666;
        }
        
        .stats-item span:last-child {
            font-weight: bold;
            color: #2c3e50;
        }
        
        .chart-placeholder {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 40px 20px;
            text-align: center;
            color: #666;
            margin: 10px 0;
            border: 2px dashed #dee2e6;
        }
        
        .chart-placeholder i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #adb5bd;
        }
        
        .period-comparison {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .period-btn {
            padding: 8px 15px;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .period-btn.active {
            background: #3498db;
            color: white;
            border-color: #3498db;
        }
        
        .period-btn:hover:not(.active) {
            background: #e9ecef;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h1><i class="fas fa-ship"></i> Карго Евиденција</h1>
                <div class="admin-badge">
                    <i class="fas fa-crown"></i> Администратор
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="proektna.php"><i class="fas fa-home"></i> Контролна табла</a></li>
                <li><a href="ports.php"><i class="fas fa-map-marked-alt"></i> Пристаништа</a></li>
                <li><a href="cargo.php"><i class="fas fa-box"></i> Карго</a></li>
                <li><a href="ships.php"><i class="fas fa-ship"></i> Бродови</a></li>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> Корисници</a></li>
                <li><a href="admin_reports.php" class="active"><i class="fas fa-chart-bar"></i> Извештаи</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Мојот профил</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Одјава</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h2>Администраторски Извештаи</h2>
                    <p class="subtitle">Преглед на системски статистики</p>
                </div>
                <div class="user-info">
                    <img src="https://i.pravatar.cc/150?img=<?php echo $user['id']; ?>" alt="User">
                    <div class="user-details">
                        <span class="user-name"><?php echo htmlspecialchars($user['fullname']); ?></span>
                        <span class="user-company"><?php echo htmlspecialchars($user['company']); ?></span>
                        <span class="user-role admin"><i class="fas fa-crown"></i> Администратор</span>
                    </div>
                </div>
            </div>

            <!-- Период контроли -->
            <div class="period-comparison">
                <button class="period-btn active" onclick="switchPeriod('week')">Оваа недела</button>
                <button class="period-btn" onclick="switchPeriod('month')">Овој месец</button>
                <button class="period-btn" onclick="switchPeriod('year')">Оваа година</button>
                <button class="period-btn" onclick="switchPeriod('all')">Сите периоди</button>
            </div>

            <!-- Основни статистики -->
            <div class="stats-grid">
                <div class="stat-card" onclick="showDetail('ships')">
                    <i class="fas fa-ship"></i>
                    <div class="stat-value"><?php echo $total_ships; ?></div>
                    <div class="stat-label">Вкупно Бродови</div>
                    <small><?php echo $weekly_stats['ships_in_period'] ?? 0; ?> оваа недела</small>
                </div>
                
                <div class="stat-card" onclick="showDetail('users')">
                    <i class="fas fa-users"></i>
                    <div class="stat-value"><?php echo $total_users; ?></div>
                    <div class="stat-label">Вкупно Корисници</div>
                    <small><?php echo $weekly_stats['users_in_period'] ?? 0; ?> нови оваа недела</small>
                </div>
                
                <div class="stat-card" onclick="showDetail('moving')">
                    <i class="fas fa-truck-moving"></i>
                    <div class="stat-value"><?php echo $moving_ships; ?></div>
                    <div class="stat-label">Бродови на Пат</div>
                    <small><?php echo $approaching_ships; ?> се приближуваат</small>
                </div>
                
                <div class="stat-card" onclick="showDetail('anchored')">
                    <i class="fas fa-anchor"></i>
                    <div class="stat-value"><?php echo $anchored_ships; ?></div>
                    <div class="stat-label">Бродови вПристаниште</div>
                    <?php 
                        $success_rate = $total_ships > 0 ? round(($anchored_ships / $total_ships) * 100) : 0;
                    ?>
                    <small>Успешност: <?php echo $success_rate; ?>%</small>
                </div>
            </div>

            <!-- Дополнителни статистики -->
            <div class="additional-stats">
                <div class="stats-section">
                    <h3><i class="fas fa-chart-line"></i> Дневни статистики (7 дена)</h3>
                    <?php if (!empty($daily_stats)): ?>
                        <?php foreach($daily_stats as $day): ?>
                        <div class="stats-item">
                            <span><?php echo date('d.m', strtotime($day['date'])); ?></span>
                            <span><?php echo $day['ship_count']; ?> бродови</span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="chart-placeholder">
                            <i class="fas fa-chart-bar"></i>
                            <p>Нема податоци за последните 7 дена</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="stats-section">
                    <h3><i class="fas fa-map-marked-alt"></i> Најактивни пристаништа</h3>
                    <?php if (!empty($active_ports)): ?>
                        <?php foreach($active_ports as $port): ?>
                        <div class="stats-item">
                            <span><?php echo htmlspecialchars($port['port']); ?></span>
                            <span><?php echo $port['ship_count']; ?> бродови</span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="chart-placeholder">
                            <i class="fas fa-anchor"></i>
                            <p>Нема податоци за пристаништа</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="stats-section">
                    <h3><i class="fas fa-box"></i> Популарност на карго</h3>
                    <?php if (!empty($popular_cargo)): ?>
                        <?php foreach($popular_cargo as $cargo): ?>
                        <div class="stats-item">
                            <span><?php echo htmlspecialchars($cargo['cargo_type']); ?></span>
                            <span><?php echo $cargo['percentage']; ?>%</span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="chart-placeholder">
                            <i class="fas fa-box"></i>
                            <p>Нема податоци за типови на карго</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Системски метрики -->
            <div class="stats-section">
                <h3><i class="fas fa-cogs"></i> Системски метрики</h3>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));">
                    <div class="stat-card">
                        <i class="fas fa-clock"></i>
                        <div class="stat-value"><?php echo $system_metrics['avg_delivery_time'] ?? 0; ?>ч</div>
                        <div class="stat-label">Просечно време</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-hourglass-end"></i>
                        <div class="stat-value"><?php echo $system_metrics['max_delivery_time'] ?? 0; ?>ч</div>
                        <div class="stat-label">Најдолга испорака</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-hourglass-start"></i>
                        <div class="stat-value"><?php echo $system_metrics['min_delivery_time'] ?? 0; ?>ч</div>
                        <div class="stat-label">Најкратка испорака</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-trophy"></i>
                        <?php if (!empty($system_metrics['top_users'])): ?>
                            <div class="stat-value"><?php echo $system_metrics['top_users'][0]['fullname'] ?? 'N/A'; ?></div>
                            <div class="stat-label">Најактивен корисник</div>
                        <?php else: ?>
                            <div class="stat-value">N/A</div>
                            <div class="stat-label">Најактивен корисник</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Неодамнешна активност -->
            <div class="recent-activity">
                <h3><i class="fas fa-history"></i> Неодамнешна Активност</h3>
                <ul class="activity-list">
                    <!-- Неодамнешни бродови -->
                    <?php if (!empty($recent_ships)): ?>
                        <?php foreach($recent_ships as $ship): ?>
                        <li>
                            <div class="activity-icon">
                                <i class="fas fa-ship"></i>
                            </div>
                            <div class="activity-info">
                                <div class="activity-title">Нов брод: <?php echo htmlspecialchars($ship['ship_name']); ?></div>
                                <div class="activity-time">
                                    <?php echo date('d.m.Y H:i', strtotime($ship['created_at'])); ?> 
                                    | <?php echo htmlspecialchars($ship['from_port']); ?> → <?php echo htmlspecialchars($ship['to_port']); ?>
                                    | <?php echo number_format($ship['cargo_weight'], 0); ?> kg
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    
                    <!-- Неодамнешни корисници -->
                    <?php if (!empty($recent_users)): ?>
                        <?php foreach($recent_users as $recent_user): ?>
                        <li>
                            <div class="activity-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="activity-info">
                                <div class="activity-title">Нов корисник: <?php echo htmlspecialchars($recent_user['fullname']); ?></div>
                                <div class="activity-time">
                                    <?php echo date('d.m.Y H:i', strtotime($recent_user['created_at'])); ?> 
                                    | <?php echo htmlspecialchars($recent_user['company']); ?>
                                    | <?php echo htmlspecialchars($recent_user['role']); ?>
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Експорт секција -->
            <div class="export-section">
                <h3 style="margin-top: 0;"><i class="fas fa-download"></i> Експорт на Извештаи</h3>
                <div class="export-buttons">
                    <button class="btn-export pdf" onclick="exportPDF()">
                        <i class="fas fa-file-pdf"></i> PDF Извештај
                    </button>
                    <button class="btn-export excel" onclick="exportExcel()">
                        <i class="fas fa-file-excel"></i> Excel Податоци
                    </button>
                    <button class="btn-export" onclick="exportShipsCSV()">
                        <i class="fas fa-file-csv"></i> Бродови CSV
                    </button>
                    <button class="btn-export" onclick="exportUsersCSV()">
                        <i class="fas fa-users"></i> Корисници CSV
                    </button>
                    <button class="btn-export" onclick="printReports()">
                        <i class="fas fa-print"></i> Печати
                    </button>
                    <button class="btn-export" onclick="exportCustomReport()">
                        <i class="fas fa-cog"></i> Прилагоден извештај
                    </button>
                </div>
            </div>

            <div class="footer">
                <p>© 2024 Карго Евиденција - Систем за водење евиденции</p>
                <div class="system-info">
                    <span><?php echo date('d.m.Y H:i:s'); ?></span>
                    <span>Администраторски извештаи</span>
                    <span id="liveUpdate">Ажурирано: сега</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Функции за период
        let currentPeriod = 'week';
        
        function switchPeriod(period) {
            currentPeriod = period;
            
            // Ажурирај ги активните копчиња
            document.querySelectorAll('.period-btn').forEach(btn => {
                btn.classList.remove('active');
                if (btn.textContent.toLowerCase().includes(period)) {
                    btn.classList.add('active');
                }
            });
            
            // Покажи порака
            showMessage('Превчитување статистики за ' + getPeriodName(period) + '...');
            
            // Во реална апликација, тука би било AJAX повик за ажурирање на податоците
            setTimeout(() => {
                showMessage('Статистиките се ажурирани за ' + getPeriodName(period), 'success');
            }, 1000);
        }
        
        function getPeriodName(period) {
            const names = {
                'week': 'оваа недела',
                'month': 'овој месец',
                'year': 'оваа година',
                'all': 'сите периоди'
            };
            return names[period] || period;
        }
        
        // Детални прегледи
        function showDetail(type) {
            const details = {
                'ships': 'Детали за сите бродови во системот',
                'users': 'Листа на сите корисници',
                'moving': 'Бродови кои моментално се во движење',
                'anchored': 'Бродови кои се закотвени во пристаништа'
            };
            
            showMessage('Вчитување детали за ' + (details[type] || type) + '...');
            
            // Во реална апликација, ова би отворило модал или нова страница
            setTimeout(() => {
                // Симулација на вчитување на детали
                const detailWindow = window.open('', '_blank');
                detailWindow.document.write(`
                    <html>
                        <head>
                            <title>Детали за ${type}</title>
                            <style>
                                body { font-family: Arial, sans-serif; padding: 20px; }
                                h1 { color: #3498db; }
                            </style>
                        </head>
                        <body>
                            <h1>Детали за: ${details[type] || type}</h1>
                            <p>Оваа функција ќе биде имплементирана во иднина.</p>
                            <button onclick="window.close()">Затвори</button>
                        </body>
                    </html>
                `);
            }, 500);
        }
        
        // Експорт функции
        function exportPDF() {
            showMessage('Генерирање PDF извештај...');
            setTimeout(() => {
                showMessage('PDF извештајот е спремен за преземање!', 'success');
                // Симулација на преземање
                const link = document.createElement('a');
                link.href = '#';
                link.download = 'izvestaj_' + new Date().toISOString().split('T')[0] + '.pdf';
                link.click();
            }, 1500);
        }
        
        function exportExcel() {
            showMessage('Генерирање Excel датотека...');
            setTimeout(() => {
                showMessage('Excel датотеката е спремна за преземање!', 'success');
            }, 1500);
        }
        
        function exportShipsCSV() {
            window.location.href = 'export_ships.php?format=csv&period=' + currentPeriod;
        }
        
        function exportUsersCSV() {
            window.location.href = 'export_users.php?format=csv';
        }
        
        function exportCustomReport() {
            showMessage('Отворање опции за прилагоден извештај...');
            
            // Создај модал за прилагоден извештај
            const modal = document.createElement('div');
            modal.style.cssText = `
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
            `;
            
            modal.innerHTML = `
                <div style="background: white; padding: 30px; border-radius: 10px; max-width: 500px; width: 90%;">
                    <h3 style="margin-top: 0;"><i class="fas fa-cog"></i> Прилагоден извештај</h3>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px;">Временски период:</label>
                        <select id="customPeriod" style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                            <option value="week">Оваа недела</option>
                            <option value="month">Овој месец</option>
                            <option value="year">Оваа година</option>
                            <option value="all">Сите податоци</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; margin-bottom: 5px;">Тип на податоци:</label>
                        <div>
                            <label><input type="checkbox" checked> Бродови</label><br>
                            <label><input type="checkbox" checked> Корисници</label><br>
                            <label><input type="checkbox"> Пристаништа</label><br>
                            <label><input type="checkbox"> Карго статистики</label>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button onclick="this.closest('div[style*=\"position: fixed\"]').remove()" 
                                style="padding: 8px 20px; background: #e74c3c; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Откажи
                        </button>
                        <button onclick="generateCustomReport()" 
                                style="padding: 8px 20px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer;">
                            Генерирај
                        </button>
                    </div>
                </div>
            `;
            
            document.body.appendChild(modal);
        }
        
        function generateCustomReport() {
            showMessage('Генерирање прилагоден извештај...', 'info');
            document.querySelector('div[style*="position: fixed"]').remove();
            
            setTimeout(() => {
                showMessage('Прилагодениот извештај е спремен за преземање!', 'success');
            }, 2000);
        }
        
        function printReports() {
            window.print();
        }
        
        // Live update функција
        function updateLiveStats() {
            // Симулирај live ажурирање
            const now = new Date();
            document.getElementById('liveUpdate').textContent = 
                'Ажурирано: ' + now.getHours().toString().padStart(2, '0') + ':' + 
                now.getMinutes().toString().padStart(2, '0') + ':' + 
                now.getSeconds().toString().padStart(2, '0');
        }
        
        // Функција за прикажување пораки
        function showMessage(message, type = 'info') {
            // Прво отстрани ги постоечките пораки
            const existingMessages = document.querySelectorAll('.alert-message');
            existingMessages.forEach(msg => msg.remove());
            
            // Бои за различни типови на пораки
            const colors = {
                'info': '#3498db',
                'success': '#27ae60',
                'error': '#e74c3c',
                'warning': '#f39c12'
            };
            
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert-message';
            alertDiv.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: ${colors[type] || colors.info};
                color: white;
                padding: 15px 20px;
                border-radius: 5px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.2);
                z-index: 10000;
                display: flex;
                align-items: center;
                gap: 10px;
                animation: slideInRight 0.3s ease;
            `;
            
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
                <div>${message}</div>
                <button onclick="this.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; margin-left: 10px;">
                    <i class="fas fa-times"></i>
                </button>
            `;
            
            document.body.appendChild(alertDiv);
            
            // Автоматско бришење после 3 секунди
            setTimeout(() => {
                if (alertDiv.parentElement) {
                    alertDiv.style.animation = 'slideOutRight 0.3s ease forwards';
                    setTimeout(() => {
                        if (alertDiv.parentElement) {
                            alertDiv.remove();
                        }
                    }, 300);
                }
            }, 3000);
        }
        
        // Иницијализација
        document.addEventListener('DOMContentLoaded', function() {
            // Стартувај live updates
            setInterval(updateLiveStats, 1000);
            
            // Додади CSS за анимации
            const style = document.createElement('style');
            style.textContent = `
                @keyframes slideInRight {
                    from {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                    to {
                        transform: translateX(0);
                        opacity: 1;
                    }
                }
                
                @keyframes slideOutRight {
                    from {
                        transform: translateX(0);
                        opacity: 1;
                    }
                    to {
                        transform: translateX(100%);
                        opacity: 0;
                    }
                }
                
                @media print {
                    .sidebar, .export-section, .period-comparison, .user-info {
                        display: none !important;
                    }
                    
                    .main-content {
                        margin-left: 0 !important;
                        width: 100% !important;
                    }
                    
                    .stat-card {
                        break-inside: avoid;
                    }
                }
            `;
            document.head.appendChild(style);
        });
    </script>
</body>
</html>