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
        $stmt = $pdo->prepare("
            SELECT s.*, u.fullname as owner_name, u.company as owner_company 
            FROM ships s 
            LEFT JOIN users u ON s.user_id = u.id 
            ORDER BY s.created_at DESC
        ");
        $stmt->execute();
        $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM ships WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$_SESSION['user_id']]);
        $ships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch(PDOException $e) {
    $ships = [];
    $error = "Грешка при вчитување на бродови: " . $e->getMessage();
}

// Статистики
try {
    if ($is_admin) {
        $total_ships = $pdo->query("SELECT COUNT(*) as count FROM ships")->fetch()['count'] ?? 0;
        $moving_ships = $pdo->query("SELECT COUNT(*) as count FROM ships WHERE status IN ('moving', 'approaching')")->fetch()['count'] ?? 0;
        $anchored_ships = $pdo->query("SELECT COUNT(*) as count FROM ships WHERE status = 'anchored'")->fetch()['count'] ?? 0;
        $avg_speed = $pdo->query("SELECT AVG(speed) as avg FROM ships WHERE speed > 0")->fetch()['avg'] ?? 0;
    } else {
        $total_ships = count($ships);
        $moving_ships = 0;
        $anchored_ships = 0;
        $avg_speed = 0;
        foreach ($ships as $ship) {
            if ($ship['status'] === 'moving' || $ship['status'] === 'approaching') {
                $moving_ships++;
            } else if ($ship['status'] === 'anchored') {
                $anchored_ships++;
            }
            $avg_speed += $ship['speed'] ?? 0;
        }
        $avg_speed = $total_ships > 0 ? $avg_speed / $total_ships : 0;
    }
} catch(PDOException $e) {
    $total_ships = $moving_ships = $anchored_ships = $avg_speed = 0;
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карго Евиденција - Бродови</title>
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
                <li><a href="cargo.php"><i class="fas fa-box"></i> Карго</a></li>
                <li><a href="ships.php" class="active"><i class="fas fa-ship"></i> Бродови</a></li>
                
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
                    <h2>Бродови - Управување со флота</h2>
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

            <!-- Статистики за бродови -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <h3>Вкупно Бродови</h3>
                        <i class="fas fa-ship"></i>
                    </div>
                    <div class="card-value"><?php echo $total_ships; ?></div>
                    <div class="card-desc">
                        <?php echo $moving_ships . ' на пат, ' . $anchored_ships . ' впристаниште'; ?>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Просечна Брзина</h3>
                        <i class="fas fa-tachometer-alt"></i>
                    </div>
                    <div class="card-value"><?php echo round($avg_speed, 1); ?> чв.</div>
                    <div class="card-desc">Просечна брзина на бродовите</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Активни Бродови</h3>
                        <i class="fas fa-anchor"></i>
                    </div>
                    <div class="card-value"><?php echo $moving_ships; ?></div>
                    <div class="card-desc">Бродови во движење</div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Успешност</h3>
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="card-value">
                        <?php echo $total_ships > 0 ? round(($anchored_ships / $total_ships) * 100) : 0; ?>%
                    </div>
                    <div class="card-desc">Испорачани бродови</div>
                </div>
            </div>

            <!-- Табела на бродови -->
            <div class="table-container">
                <div class="table-header">
                    <h3>
                        <?php echo $is_admin ? 'Сите Бродови во Системот' : 'Мои Бродови'; ?>
                        <span class="table-count">(<?php echo count($ships); ?>)</span>
                    </h3>
                    <div class="table-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Пребарај бродови..." id="searchShips">
                        </div>
                        <button id="refreshShips" class="btn-small">
                            <i class="fas fa-sync-alt"></i> Освежи
                        </button>
                        <button class="btn-small btn-primary" onclick="addShip()">
                            <i class="fas fa-plus"></i> Додади Брод
                        </button>
                    </div>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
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
                            <th>Брзина</th>
                            <th>Статус</th>
                            <th>Напредок</th>
                            <th>Датум</th>
                            <th>Акции</th>
                        </tr>
                    </thead>
                    <tbody id="shipsTableBody">
                        <?php if (!empty($ships)): ?>
                            <?php foreach($ships as $ship): 
                                $eta = '';
                                if ($ship['status'] == 'moving' || $ship['status'] == 'approaching') {
                                    $hours_left = round((1 - $ship['progress']) * 24);
                                    if ($hours_left <= 1) {
                                        $eta = 'За 1 час';
                                    } else if ($hours_left <= 24) {
                                        $eta = 'За ' . $hours_left . ' часа';
                                    } else {
                                        $days = floor($hours_left / 24);
                                        $eta = 'За ' . $days . ' дена';
                                    }
                                }
                            ?>
                            <tr>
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
                                <td>
                                    <strong><?php echo htmlspecialchars($ship['ship_name']); ?></strong>
                                    <?php if ($eta): ?>
                                    <div class="small-text"><?php echo $eta; ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($ship['from_port']); ?></td>
                                <td><?php echo htmlspecialchars($ship['to_port']); ?></td>
                                <td><?php echo number_format($ship['cargo_weight'], 0); ?></td>
                                <td>
                                    <span class="cargo-type cargo-<?php echo strtolower(preg_replace('/[^A-Za-z0-9]/', '', $ship['cargo_type'])); ?>">
                                        <?php echo htmlspecialchars($ship['cargo_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($ship['status'] == 'moving' || $ship['status'] == 'approaching'): ?>
                                    <span class="ship-speed">
                                        <i class="fas fa-tachometer-alt"></i>
                                        <?php echo $ship['speed'] ?? 15; ?> чв.
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status status-<?php echo $ship['status']; ?>">
                                        <?php 
                                        if ($ship['status'] == 'moving') echo 'Во движење';
                                        elseif ($ship['status'] == 'approaching') echo 'Приближување';
                                        elseif ($ship['status'] == 'anchored') echo 'Впристаниште';
                                        else echo htmlspecialchars($ship['status']);
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="progress-container">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $ship['progress'] * 100; ?>%"></div>
                                        </div>
                                        <span class="progress-text"><?php echo round($ship['progress'] * 100); ?>%</span>
                                    </div>
                                </td>
                                <td><?php echo date('d.m.Y', strtotime($ship['created_at'])); ?></td>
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
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo $is_admin ? '12' : '11'; ?>" class="no-data">
                                    <div class="no-data">
                                        <i class="fas fa-ship"></i>
                                        <p><?php echo $is_admin ? 'Нема бродови во системот.' : 'Немате бродови.'; ?></p>
                                        <p>Додадете брод со копчето погоре.</p>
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

    <!-- Модал за додавање/едитирање брод -->
    
                
                        

    <script>
        // Пребарување во табела
        document.getElementById('searchShips').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#shipsTableBody tr');
            
            rows.forEach(row => {
                if (!row.classList.contains('no-data')) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                }
            });
        });

        // Освежи ја табелата
        document.getElementById('refreshShips').addEventListener('click', function() {
            location.reload();
        });

        // Модал функционалности
        const shipModal = document.getElementById('shipModal');
        const closeShipButtons = document.querySelectorAll('.close-ship-modal');

        function showShipModal() {
            shipModal.style.display = 'block';
        }

        function hideShipModal() {
            shipModal.style.display = 'none';
            document.getElementById('shipForm').reset();
        }

        closeShipButtons.forEach(btn => {
            btn.addEventListener('click', hideShipModal);
        });

        window.addEventListener('click', function(event) {
            if (event.target == shipModal) {
                hideShipModal();
            }
        });

        // Бродови функции
        function addShip() {
            document.getElementById('shipModalTitle').textContent = 'Додади Нов Брод';
            document.getElementById('shipForm').reset();
            document.getElementById('ship_id').value = '';
            <?php if (!$is_admin): ?>
            document.getElementById('user_id').value = <?php echo $user['id']; ?>;
            <?php endif; ?>
            showShipModal();
        }

        function editShip(shipId) {
            document.getElementById('shipModalTitle').textContent = 'Измени Брод';
            // Овде треба да се вчитаат податоците за бродот
            showShipModal();
        }

        function viewShip(shipId) {
            window.open('ship_details.php?id=' + shipId, '_blank');
        }

        function deleteShip(shipId) {
            if (confirm('Дали сте сигурни дека сакате да го избришете овој брод?')) {
                fetch('save_ship.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        'action': 'delete_ship',
                        'ship_id': shipId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Бродот е успешно избришан.');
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

        // Submit на формата за брод
        document.getElementById('shipForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const shipId = document.getElementById('ship_id').value;
            const action = shipId ? 'update_ship' : 'add_ship';
            
            const formData = new FormData();
            formData.append('action', action);
            formData.append('ship_id', shipId);
            formData.append('ship_name', document.getElementById('ship_name').value);
            formData.append('from_port', document.getElementById('from_port').value);
            formData.append('to_port', document.getElementById('to_port').value);
            formData.append('cargo_weight', document.getElementById('cargo_weight').value);
            formData.append('cargo_type', document.getElementById('cargo_type').value);
            formData.append('speed', document.getElementById('speed').value);
            formData.append('status', document.getElementById('status').value);
            formData.append('notes', document.getElementById('notes').value);
            
            <?php if ($is_admin): ?>
            formData.append('user_id', document.getElementById('user_id').value);
            <?php else: ?>
            formData.append('user_id', <?php echo $user['id']; ?>);
            <?php endif; ?>

            fetch('save_ship.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(shipId ? 'Бродот е успешно ажуриран!' : 'Бродот е успешно додаден!');
                    hideShipModal();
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
            document.getElementById('currentTime').textContent = `${dateString} ${timeString}`;
        }

        // Иницијализирај
        document.addEventListener('DOMContentLoaded', function() {
            updateCurrentTime();
            setInterval(updateCurrentTime, 60000);
        });
    </script>
</body>
</html>