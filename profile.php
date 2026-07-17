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

// Ажурирање на профилот
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullname = $_POST['fullname'] ?? '';
    $company = $_POST['company'] ?? '';
    $email = $_POST['email'] ?? '';
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET fullname = ?, company = ?, email = ? WHERE id = ?");
        $stmt->execute([$fullname, $company, $email, $_SESSION['user_id']]);
        $success = "Профилот е успешно ажуриран!";
        $user['fullname'] = $fullname;
        $user['company'] = $company;
        $user['email'] = $email;
    } catch(PDOException $e) {
        $error = "Грешка при ажурирање на профилот: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мојот Профил - Карго Евиденција</title>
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
                <li><a href="ships.php"><i class="fas fa-ship"></i> Бродови</a></li>
                <?php if ($is_admin): ?>
                <li><a href="admin_users.php"><i class="fas fa-users"></i> Корисници</a></li>
                <li><a href="admin_reports.php"><i class="fas fa-chart-bar"></i> Извештаи</a></li>
                <?php endif; ?>
                <li><a href="profile.php" class="active"><i class="fas fa-user"></i> Мојот профил</a></li>
                <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Одјава</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <div>
                    <h2>Мојот Профил</h2>
                    <?php if ($is_admin): ?>
                    <p class="subtitle"><i class="fas fa-crown"></i> Администратор</p>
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

            <!-- Profile Info Cards -->
            <div class="dashboard-cards">
                <div class="card">
                    <div class="card-header">
                        <h3>Кориснички Информации</h3>
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <div class="card-content">
                        <p><strong>Корисничко име:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                        <p><strong>Е-пошта:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                        <p><strong>Телефон:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'Не внесено'); ?></p>
                        <p><strong>Регистриран на:</strong> <?php echo date('d.m.Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>Компанија</h3>
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="card-content">
                        <p><strong>Име на компанија:</strong> <?php echo htmlspecialchars($user['company']); ?></p>
                        <p><strong>Адреса:</strong> <?php echo htmlspecialchars($user['address'] ?? 'Не внесено'); ?></p>
                    </div>
                </div>

                <?php if ($is_admin): ?>
                <div class="card card-admin">
                    <div class="card-header">
                        <h3>Администраторски Привилегии</h3>
                        <i class="fas fa-crown"></i>
                    </div>
                    <div class="card-content">
                        <p><i class="fas fa-check"></i> Пристап до сите корисници</p>
                        <p><i class="fas fa-check"></i> Управување со системот</p>
                        <p><i class="fas fa-check"></i> Генерирање извештаи</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Profile Update Form -->
            <div class="form-container">
                <h3 class="form-title"><i class="fas fa-edit"></i> Ажурирај ги информациите</h3>
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="fullname">Цело име *</label>
                        <input type="text" id="fullname" name="fullname" class="form-control" 
                               value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="company">Компанија *</label>
                            <input type="text" id="company" name="company" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['company']); ?>" required>
                        </div>
                        
                        <div class="form-group half">
                            <label for="email">Е-пошта *</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group half">
                            <label for="phone">Телефон</label>
                            <input type="text" id="phone" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        </div>
                        
                        <div class="form-group half">
                            <label for="address">Адреса</label>
                            <input type="text" id="address" name="address" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save"></i> Зачувај промени
                        </button>
                    </div>
                </form>
            </div>

            <div class="footer">
                <p>© 2024 Карго Евиденција - Систем за водење евиденции. Сите права задржани.</p>
                <div class="system-info">
                    <span><?php echo $is_admin ? 'Администраторски мод' : 'Кориснички мод'; ?></span>
                    <span>Корисник: <?php echo htmlspecialchars($user['fullname']); ?></span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>