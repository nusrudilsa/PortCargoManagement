<?php
session_start();
require_once 'config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $company = trim($_POST['company']);
    $ship_count = intval($_POST['ship_count']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm-password'];
    
    // Валидација
    if (empty($fullname)) $errors[] = "Внесете име и презиме";
    if (empty($email)) $errors[] = "Внесете е-пошта";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Внесете валидна е-пошта";
    if (empty($phone)) $errors[] = "Внесете телефон";
    if (empty($company)) $errors[] = "Внесете име на компанија";
    if ($ship_count < 0) $errors[] = "Бројот на бродови не може да биде негативен";
    if (empty($password)) $errors[] = "Внесете лозинка";
    elseif (strlen($password) < 6) $errors[] = "Лозинката мора да има најмалку 6 карактери";
    if ($password !== $confirm_password) $errors[] = "Лозинките не се совпаѓаат";
    
    // Проверка дали е-поштата веќе постои
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $errors[] = "Е-поштата е веќе регистрирана";
            }
        } catch(PDOException $e) {
            $errors[] = "Грешка при проверка на е-пошта";
        }
    }
    
    // Регистрација на корисник
    if (empty($errors)) {
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (fullname, email, phone, company, ship_count, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$fullname, $email, $phone, $company, $ship_count, $hashed_password]);
            
            $_SESSION['success_message'] = "Регистрацијата е успешна! Сега можете да се најавите.";
            header("Location: login.php");
            exit();
            
        } catch(PDOException $e) {
            $errors[] = "Грешка при регистрација";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрација - Пристаниште Бродоград</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" sizes="32x32" href="sliki/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="sliki/favicon-16x16.png">
</head>
<body>
    <header>
        <div class="container">
            <nav>
                <a href="index.html" class="logo">
                    <i class="fas fa-anchor"></i>
                    Пристаниште Бродоград
                </a>
                <ul class="nav-links">
                    <li><a href="index.html">Почетна</a></li>
                    <li><a href="about.html">За нас</a></li>
                    <li><a href="careers.php">Кариери</a></li>
                    <li><a href="signup.php" class="active">Регистрација</a></li>
                    <li><a href="login.php">Најава</a></li>
                    <li><a href="contact.html">Контакт</a></li>
                </ul>
                <div class="mobile-menu">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <section class="hero" style="padding: 4rem 0; background: linear-gradient(rgba(26, 82, 118, 0.8), rgba(26, 82, 118, 0.9)), url('https://images.unsplash.com/photo-1551524164-6ca5e3e7c9db?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');">
        <div class="container">
            <h1>Регистрација</h1>
            <p>Креирајте ваша сметка за да ги користите нашите услуги</p>
        </div>
    </section>

    <section id="signup">
        <div class="container">
            <div class="form-container">
                <?php if (!empty($errors)): ?>
                    <div class="error-message">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="success-message">
                        <?php 
                        echo $_SESSION['success_message']; 
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <form action="signup.php" method="POST">
                    <div class="form-group">
                        <label for="fullname">Име и презиме *</label>
                        <input type="text" id="fullname" name="fullname" class="form-control" value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Е-пошта *</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Телефон *</label>
                        <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="company">Име на компанија *</label>
                        <input type="text" id="company" name="company" class="form-control" value="<?php echo isset($_POST['company']) ? htmlspecialchars($_POST['company']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="ship_count">Број на бродови *</label>
                        <input type="number" id="ship_count" name="ship_count" class="form-control" value="<?php echo isset($_POST['ship_count']) ? htmlspecialchars($_POST['ship_count']) : '0'; ?>" min="0" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Лозинка *</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm-password">Потврди лозинка *</label>
                        <input type="password" id="confirm-password" name="confirm-password" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">Се согласувам со условите на користење и политиката за приватност</label>
                    </div>
                    <button type="submit" class="btn" style="width: 100%;">Регистрирај се</button>
                </form>
                <p style="text-align: center; margin-top: 1.5rem;">Веќе имате сметка? <a href="login.php" style="color: var(--primary-color);">Најавете се</a></p>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Пристаниште Бродоград</h3>
                    <p>Модерно пристаниште со најсовремени услуги за управување со бродови, товар и логистика.</p>
                </div>
                <div class="footer-section">
                    <h3>Брзи Линкови</h3>
                    <ul class="footer-links">
                        <li><a href="index.html">Почетна</a></li>
                        <li><a href="about.html">За нас</a></li>
                        <li><a href="careers.php">Кариери</a></li>
                        <li><a href="contact.html">Контакт</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h3>Контакт Информации</h3>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt"></i> Улица „Пристанишна" бр. 15, Скопје</li>
                        <li><i class="fas fa-phone"></i> +389 2 123 456</li>
                        <li><i class="fas fa-envelope"></i> info@pristaniste.mk</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2023 Пристаниште Бродоград. Сите права се задржани.</p>
            </div>
        </div>
    </footer>

    <script src="script.js"></script>
</body>
</html>