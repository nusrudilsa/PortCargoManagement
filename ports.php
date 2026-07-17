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

// Вчитување на пристаништа од базата
try {
    $stmt = $pdo->prepare("SELECT * FROM ports ORDER BY port_name");
    $stmt->execute();
    $ports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $ports = [];
    $error = "Грешка при вчитување на пристаништа: " . $e->getMessage();
}

// Статистики за пристаништа
try {
    $total_ports = count($ports);
    $active_ports = $pdo->query("SELECT COUNT(*) as count FROM ports WHERE status = 'active'")->fetch()['count'] ?? 0;
    $total_capacity = $pdo->query("SELECT SUM(capacity) as total FROM ports")->fetch()['total'] ?? 0;
    $busy_ports = $pdo->query("SELECT COUNT(*) as count FROM ports WHERE current_usage >= capacity * 0.8")->fetch()['count'] ?? 0;
} catch(PDOException $e) {
    $total_ports = $active_ports = $total_capacity = $busy_ports = 0;
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карго Евиденција - Пристаништа</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="proektna_style.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="icon" type="image/png" sizes="32x32" href="sliki/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="sliki/favicon-16x16.png">
    <style>
        .port-map {
            height: 300px;
            width: 100%;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px solid #3498db;
        }
        
        .port-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .port-stat-card {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .port-stat-card i {
            font-size: 24px;
            color: #3498db;
            margin-bottom: 10px;
        }
        
        .port-details {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .port-status-active {
            color: #27ae60;
            background: #d4edda;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .port-status-maintenance {
            color: #e74c3c;
            background: #f8d7da;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        
        .port-usage {
            height: 10px;
            background: #eee;
            border-radius: 5px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .port-usage-fill {
            height: 100%;
            border-radius: 5px;
            transition: width 0.3s;
        }
        
        .usage-low { background: #27ae60; }
        .usage-medium { background: #f39c12; }
        .usage-high { background: #e74c3c; }
    </style>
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
                <li><a href="ports.php" class="active"><i class="fas fa-map-marked-alt"></i> Пристаништа</a></li>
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
                    <h2>Пристаништа - Мрежа на пристаништа</h2>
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

            <!-- Пристаништа мапа -->
            <div class="port-map" id="portMap"></div>

            <!-- Статистики за пристаништа -->
            <div class="port-stats-grid">
                <div class="port-stat-card">
                    <i class="fas fa-anchor"></i>
                    <h4>Вкупно Пристаништа</h4>
                    <div class="stat-value"><?php echo $total_ports; ?></div>
                    <div class="stat-desc"><?php echo $active_ports; ?> активни</div>
                </div>
                
                <div class="port-stat-card">
                    <i class="fas fa-ship"></i>
                    <h4>Капацитет</h4>
                    <div class="stat-value"><?php echo number_format($total_capacity); ?></div>
                    <div class="stat-desc">Вкупно места за бродови</div>
                </div>
                
                <div class="port-stat-card">
                    <i class="fas fa-chart-line"></i>
                    <h4>Искористеност</h4>
                    <div class="stat-value"><?php echo $busy_ports; ?></div>
                    <div class="stat-desc">Над 80% искористеност</div>
                </div>
                
                <div class="port-stat-card">
                    <i class="fas fa-exchange-alt"></i>
                    <h4>Промет</h4>
                    <div class="stat-value"><?php echo $total_ports * 3; ?></div>
                    <div class="stat-desc">Просечно бродови на ден</div>
                </div>
            </div>

            <!-- Листа на пристаништа -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Листа на Пристаништа</h3>
                    <div class="table-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Пребарај пристаништа..." id="searchPorts">
                        </div>
                        <?php if ($is_admin): ?>
                        <button class="btn-small btn-primary" onclick="addPort()">
                            <i class="fas fa-plus"></i> Додади Пристаниште
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <table id="portsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Име на Пристаниште</th>
                            <th>Град</th>
                            <th>Држава</th>
                            <th>Капацитет</th>
                            <th>Искористеност</th>
                            <th>Статус</th>
                            <th>Акции</th>
                        </tr>
                    </thead>
                    <tbody id="portsTableBody">
                        <?php if (!empty($ports)): ?>
                            <?php foreach($ports as $port): 
                                $usage_percentage = $port['capacity'] > 0 ? ($port['current_usage'] / $port['capacity']) * 100 : 0;
                                $usage_class = $usage_percentage < 50 ? 'usage-low' : ($usage_percentage < 80 ? 'usage-medium' : 'usage-high');
                            ?>
                            <tr>
                                <td><?php echo $port['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($port['port_name']); ?></strong>
                                    <div class="small-text"><?php echo htmlspecialchars($port['code'] ?? ''); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($port['city']); ?></td>
                                <td><?php echo htmlspecialchars($port['country']); ?></td>
                                <td>
                                    <div><?php echo number_format($port['current_usage']); ?> / <?php echo number_format($port['capacity']); ?></div>
                                    <div class="port-usage">
                                        <div class="port-usage-fill <?php echo $usage_class; ?>" 
                                             style="width: <?php echo min($usage_percentage, 100); ?>%"></div>
                                    </div>
                                </td>
                                <td><?php echo round($usage_percentage); ?>%</td>
                                <td>
                                    <?php if ($port['status'] == 'active'): ?>
                                        <span class="port-status-active">
                                            <i class="fas fa-check-circle"></i> Активен
                                        </span>
                                    <?php else: ?>
                                        <span class="port-status-maintenance">
                                            <i class="fas fa-tools"></i> Одржување
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="action-buttons">
                                    <button class="action-btn view-btn" onclick="viewPort(<?php echo $port['id']; ?>)" title="Детали">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <?php if ($is_admin): ?>
                                    <button class="action-btn edit-btn" onclick="editPort(<?php echo $port['id']; ?>)" title="Измени">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn delete-btn" onclick="deletePort(<?php echo $port['id']; ?>)" title="Избриши">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="no-data">
                                    <div class="no-data">
                                        <i class="fas fa-anchor"></i>
                                        <p>Нема пристаништа во системот.</p>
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
        // Иницијализирај мапа со пристаништа
        const portMap = L.map('portMap').setView([41.5, 16.5], 5);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(portMap);
        
        // Додади маркери за пристаништа
        <?php if (!empty($ports)): ?>
            <?php foreach($ports as $port): ?>
                <?php if (!empty($port['latitude']) && !empty($port['longitude'])): ?>
                    const marker<?php echo $port['id']; ?> = L.marker([<?php echo $port['latitude']; ?>, <?php echo $port['longitude']; ?>]).addTo(portMap);
                    marker<?php echo $port['id']; ?>.bindPopup(`
                        <b><?php echo htmlspecialchars($port['port_name']); ?></b><br>
                        <?php echo htmlspecialchars($port['city']); ?>, <?php echo htmlspecialchars($port['country']); ?><br>
                        Капацитет: <?php echo $port['capacity']; ?> бродови<br>
                        Статус: <?php echo $port['status'] == 'active' ? 'Активен' : 'Во одржување'; ?>
                    `);
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>

        // Пребарување во табела
        document.getElementById('searchPorts').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#portsTableBody tr');
            
            rows.forEach(row => {
                if (!row.classList.contains('no-data')) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                }
            });
        });

        // Модал функционалности
        const portModal = document.getElementById('portModal');
        const closePortButtons = document.querySelectorAll('.close-port-modal');

        function showPortModal() {
            if (portModal) {
                portModal.style.display = 'block';
            }
        }

        function hidePortModal() {
            if (portModal) {
                portModal.style.display = 'none';
                document.getElementById('portForm').reset();
            }
        }

        if (closePortButtons) {
            closePortButtons.forEach(btn => {
                btn.addEventListener('click', hidePortModal);
            });
        }

        window.addEventListener('click', function(event) {
            if (portModal && event.target == portModal) {
                hidePortModal();
            }
        });

        // Пристаништа функции
        function addPort() {
            if (document.getElementById('portModalTitle')) {
                document.getElementById('portModalTitle').textContent = 'Додади Ново Пристаниште';
                document.getElementById('portForm').reset();
                document.getElementById('port_id').value = '';
                showPortModal();
            }
        }

        function editPort(portId) {
            if (document.getElementById('portModalTitle')) {
                document.getElementById('portModalTitle').textContent = 'Измени Пристаниште';
                // Овде треба да се вчитаат податоците за пристаништето
                showPortModal();
            }
        }

        function viewPort(portId) {
            // Може да се отвори страница со детали за пристаништето
            alert('Детали за пристаништето со ID: ' + portId);
        }

        function deletePort(portId) {
            if (confirm('Дали сте сигурни дека сакате да го избришете ова пристаниште?')) {
                fetch('save_port.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        'action': 'delete_port',
                        'port_id': portId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Пристаништето е успешно избришано.');
                        location.reload();
                    } else {
                        alert('Грешка: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Грешка при комуникација со серверот');
                });
            }
        }

        // Submit на формата за пристаниште
        if (document.getElementById('portForm')) {
            document.getElementById('portForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const portId = document.getElementById('port_id').value;
                const action = portId ? 'update_port' : 'add_port';
                
                const formData = new FormData();
                formData.append('action', action);
                formData.append('port_id', portId);
                formData.append('port_name', document.getElementById('port_name').value);
                formData.append('port_code', document.getElementById('port_code').value);
                formData.append('city', document.getElementById('port_city').value);
                formData.append('country', document.getElementById('port_country').value);
                formData.append('capacity', document.getElementById('port_capacity').value);
                formData.append('latitude', document.getElementById('port_latitude').value);
                formData.append('longitude', document.getElementById('port_longitude').value);
                formData.append('status', document.getElementById('port_status').value);
                formData.append('description', document.getElementById('port_description').value);

                fetch('save_port.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(portId ? 'Пристаништето е успешно ажурирано!' : 'Пристаништето е успешно додадено!');
                        hidePortModal();
                        location.reload();
                    } else {
                        alert('Грешка: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Грешка при комуникација со серверот');
                });
            });
        }

        // Update current time
        function updateCurrentTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('mk-MK', {
                hour: '2-digit',
                minute: '2-digit'
            });
            const dateString = now.toLocaleDateString('mk-MK', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
            if (document.getElementById('currentTime')) {
                document.getElementById('currentTime').textContent = `${dateString} ${timeString}`;
            }
        }

        // Иницијализирај
        document.addEventListener('DOMContentLoaded', function() {
            updateCurrentTime();
            setInterval(updateCurrentTime, 60000);
        });
    </script>
</body>
</html>