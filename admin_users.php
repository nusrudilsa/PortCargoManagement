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

// Вчитување на сите корисници
try {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               COUNT(s.id) as ship_count,
               SUM(s.cargo_weight) as total_cargo_weight
        FROM users u 
        LEFT JOIN ships s ON u.id = s.user_id 
        GROUP BY u.id 
        ORDER BY u.created_at DESC
    ");
    $stmt->execute();
    $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $all_users = [];
    $error = "Грешка при вчитување на корисници: " . $e->getMessage();
}

// Статистики
try {
    $total_users = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch()['count'] ?? 0;
    $active_users = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1")->fetch()['count'] ?? 0;
    $admin_users = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch()['count'] ?? 0;
    $total_ships_users = $pdo->query("SELECT COUNT(DISTINCT user_id) as count FROM ships")->fetch()['count'] ?? 0;
} catch(PDOException $e) {
    $total_users = $active_users = $admin_users = $total_ships_users = 0;
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Карго Евиденција - Корисници</title>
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
                <div class="admin-badge">
                    <i class="fas fa-crown"></i> Администратор
                </div>
            </div>
            <ul class="nav-links">
                <li><a href="proektna.php"><i class="fas fa-home"></i> Контролна табла</a></li>
                <li><a href="ports.php"><i class="fas fa-map-marked-alt"></i> Пристаништа</a></li>
                <li><a href="cargo.php"><i class="fas fa-box"></i> Карго</a></li>
                <li><a href="ships.php"><i class="fas fa-ship"></i> Бродови</a></li>
                <li><a href="admin_users.php" class="active"><i class="fas fa-users"></i> Корисници</a></li>
                <li><a href="admin_reports.php"><i class="fas fa-chart-bar"></i> Извештаи</a></li>
                <li><a href="profile.php"><i class="fas fa-user"></i> Мојот профил</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Одјава</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h2>Управување со Корисници</h2>
                    <p class="subtitle"><i class="fas fa-crown"></i> Администраторски пристап</p>
                </div>
                <div class="user-info">
                    <div class="user-details">
                        <span class="user-name"><?php echo htmlspecialchars($user['fullname']); ?></span>
                        <span class="user-company"><?php echo htmlspecialchars($user['company']); ?></span>
                        <span class="user-role admin"><i class="fas fa-crown"></i> Администратор</span>
                    </div>
                </div>
            </div>

            <!-- Статистики за корисници -->
            <div class="dashboard-cards">
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Вкупно Корисници</h3>
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="card-value"><?php echo $total_users; ?></div>
                    <div class="card-desc"><?php echo $active_users; ?> активни корисници</div>
                </div>
                
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Администратори</h3>
                        <i class="fas fa-crown"></i>
                    </div>
                    <div class="card-value"><?php echo $admin_users; ?></div>
                    <div class="card-desc">Администраторски профили</div>
                </div>
                
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Корисници со Бродови</h3>
                        <i class="fas fa-ship"></i>
                    </div>
                    <div class="card-value"><?php echo $total_ships_users; ?></div>
                    <div class="card-desc">Корисници со регистрирани бродови</div>
                </div>
                
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Регистрации</h3>
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div class="card-value"><?php echo $total_users; ?></div>
                    <div class="card-desc">Вкупно регистрирани корисници</div>
                </div>
            </div>

            <!-- Табела на корисници -->
            <div class="table-container">
                <div class="table-header">
                    <h3>Сите Корисници во Системот</h3>
                    <div class="table-actions">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" placeholder="Пребарај корисници..." id="searchUsers">
                        </div>
                    </div>
                </div>
                
                <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Корисник</th>
                            <th>Е-пошта</th>
                            <th>Компанија</th>
                            <th>Телефон</th>
                            <th>Бродови</th>
                            <th>Карго (кг)</th>
                            <th>Тип</th>
                            <th>Статус</th>
                            <th>Датум</th>
                            <th>Акции</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (!empty($all_users)): ?>
                            <?php foreach($all_users as $usr): ?>
                            <tr>
                                <td><?php echo $usr['id']; ?></td>
                                <td>
                                    <div class="user-cell">
                                        <div>
                                            <strong><?php echo htmlspecialchars($usr['fullname']); ?></strong>
                                            <div class="small-text">@<?php echo htmlspecialchars($usr['username']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($usr['email']); ?></td>
                                <td><?php echo htmlspecialchars($usr['company']); ?></td>
                                <td><?php echo htmlspecialchars($usr['phone']); ?></td>
                                <td>
                                    <span class="badge"><?php echo $usr['ship_count'] ?? 0; ?></span>
                                </td>
                                <td>
                                    <?php if ($usr['total_cargo_weight'] > 0): ?>
                                    <span class="badge badge-success"><?php echo number_format($usr['total_cargo_weight'], 0); ?> кг</span>
                                    <?php else: ?>
                                    <span class="badge badge-secondary">0 кг</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($usr['role'] == 'admin'): ?>
                                    <span class="badge badge-admin">
                                        <i class="fas fa-crown"></i> Администратор
                                    </span>
                                    <?php else: ?>
                                    <span class="badge badge-user">
                                        <i class="fas fa-user"></i> Корисник
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($usr['is_active'] == 1): ?>
                                    <span class="status status-active">
                                        <i class="fas fa-check-circle"></i> Активен
                                    </span>
                                    <?php else: ?>
                                    <span class="status status-inactive">
                                        <i class="fas fa-times-circle"></i> Неактивен
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d.m.Y', strtotime($usr['created_at'])); ?></td>
                                <td class="action-buttons">
                                    <button class="action-btn view-btn" onclick="viewUser(<?php echo $usr['id']; ?>)" title="Детали">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="action-btn edit-btn" onclick="editUser(<?php echo $usr['id']; ?>)" title="Измени">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($usr['id'] != $user['id']): ?>
                                    <button class="action-btn delete-btn" onclick="deleteUser(<?php echo $usr['id']; ?>)" title="Избриши">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php else: ?>
                                    <button class="action-btn" disabled title="Не можете да се избришете себеси">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="no-data">
                                    <div class="no-data">
                                        <i class="fas fa-users"></i>
                                        <p>Нема корисници во системот.</p>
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
                    <span>Администраторски мод</span>
                    <span>Корисник: <?php echo htmlspecialchars($user['fullname']); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Модал за додавање/едитирање корисник -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="userModalTitle">Додади Нов Корисник</h3>
                <span class="close-user-modal">&times;</span>
            </div>
            <form id="userForm">
                <div class="modal-body">
                    <input type="hidden" id="user_id">
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="fullname">Цело Име *</label>
                            <input type="text" id="fullname" class="form-control" required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="username">Корисничко Име *</label>
                            <input type="text" id="username" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="email">Е-пошта *</label>
                            <input type="email" id="email" class="form-control" required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="phone">Телефон</label>
                            <input type="tel" id="phone" class="form-control">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="company">Компанија *</label>
                            <input type="text" id="company" class="form-control" required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="password">Лозинка *</label>
                            <input type="password" id="password" class="form-control" required>
                            <small class="form-text">Минимум 6 карактери</small>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="role">Ролја *</label>
                            <select id="role" class="form-control" required>
                                <option value="user">Корисник</option>
                                <option value="admin">Администратор</option>
                            </select>
                        </div>
                        
                        <div class="form-group half">
                            <label for="is_active">Статус *</label>
                            <select id="is_active" class="form-control" required>
                                <option value="1">Активен</option>
                                <option value="0">Неактивен</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Адреса</label>
                        <textarea id="address" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary close-user-modal">Откажи</button>
                    <button type="submit" class="btn btn-primary">Зачувај</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Пребарување во табела
        document.getElementById('searchUsers').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('#usersTableBody tr');
            
            rows.forEach(row => {
                if (!row.classList.contains('no-data')) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                }
            });
        });

        // Модал функционалности
        const userModal = document.getElementById('userModal');
        const closeUserButtons = document.querySelectorAll('.close-user-modal');

        function showUserModal() {
            userModal.style.display = 'block';
        }

        function hideUserModal() {
            userModal.style.display = 'none';
            document.getElementById('userForm').reset();
        }

        closeUserButtons.forEach(btn => {
            btn.addEventListener('click', hideUserModal);
        });

        window.addEventListener('click', function(event) {
            if (event.target == userModal) {
                hideUserModal();
            }
        });

        // Кориснички функции
        function addUser() {
            document.getElementById('userModalTitle').textContent = 'Додади Нов Корисник';
            document.getElementById('userForm').reset();
            document.getElementById('user_id').value = '';
            document.getElementById('password').required = true;
            showUserModal();
        }

        function editUser(userId) {
            document.getElementById('userModalTitle').textContent = 'Измени Корисник';
            // Овде треба да се вчитаат податоците за корисникот
            document.getElementById('password').required = false;
            document.getElementById('password').placeholder = "Оставете празно за да не се менува";
            showUserModal();
        }

        function viewUser(userId) {
            window.open('user_details.php?id=' + userId, '_blank');
        }

        function deleteUser(userId) {
            if (confirm('Дали сте сигурни дека сакате да го избришете овој корисник?\nСите негови бродови и карго ќе бидат избришани!')) {
                fetch('save_user.php', {
                    method: 'POST',
                    body: new URLSearchParams({
                        'action': 'delete_user',
                        'user_id': userId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Корисникот е успешно избришан.');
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

        // Submit на формата за корисник
        document.getElementById('userForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const userId = document.getElementById('user_id').value;
            const action = userId ? 'update_user' : 'add_user';
            const password = document.getElementById('password').value;
            
            if (!userId && password.length < 6) {
                alert('Лозинката мора да има најмалку 6 карактери');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', action);
            formData.append('user_id', userId);
            formData.append('fullname', document.getElementById('fullname').value);
            formData.append('username', document.getElementById('username').value);
            formData.append('email', document.getElementById('email').value);
            formData.append('phone', document.getElementById('phone').value);
            formData.append('company', document.getElementById('company').value);
            formData.append('role', document.getElementById('role').value);
            formData.append('is_active', document.getElementById('is_active').value);
            formData.append('address', document.getElementById('address').value);
            
            if (password || !userId) {
                formData.append('password', password);
            }

            fetch('save_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(userId ? 'Корисникот е успешно ажуриран!' : 'Корисникот е успешно додаден!');
                    hideUserModal();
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