<?php
session_start();
require_once 'config.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email)) {
        $errors[] = "Внесете е-пошта";
    }
    
    if (empty($password)) {
        $errors[] = "Внесете лозинка";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id, fullname, email, password, company, ship_count FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['company'] = $user['company'];
                $_SESSION['ship_count'] = $user['ship_count'];
                $_SESSION['logged_in'] = true;
                
                header("Location: proektna.php");
                exit();
            } else {
                $errors[] = "Погрешна е-пошта или лозинка";
            }
        } catch(PDOException $e) {
            $errors[] = "Системска грешка. Ве молиме обидете се повторно.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Најава - Пристаниште Бродоград</title>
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
                    <li><a href="signup.php">Регистрација</a></li>
                    <li><a href="login.php" class="active">Најава</a></li>
                    <li><a href="contact.html">Контакт</a></li>
                </ul>
                <div class="mobile-menu">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <section class="hero" style="padding: 4rem 0; background: linear-gradient(rgba(26, 82, 118, 0.8), rgba(26, 82, 118, 0.9)), url('https://images.unsplash.com/photo-1561715276-a2d087060f1d?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');">
        <div class="container">
            <h1>Најава</h1>
            <p>Најавете се на вашата сметка</p>
        </div>
    </section>

    <section id="login">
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

                <form action="login.php" method="POST">
                    <div class="form-group">
                        <label for="email">Е-пошта</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Лозинка</label>
                        <input type="password" id="password" name="password" class="form-control" required>
                    </div>
                    <div class="form-group" style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Запомни ме</label>
                        </div>
                        <a href="#" style="color: var(--primary-color);">Заборавена лозинка?</a>
                    </div>
                    <button type="submit" class="btn" style="width: 100%;">Најави се</button>
                </form>
                <p style="text-align: center; margin-top: 1.5rem;">Немате сметка? <a href="signup.php" style="color: var(--primary-color);">Регистрирајте се</a></p>
                
                <div style="background: #e2f0ff; padding: 15px; border-radius: 8px; margin-top: 20px; border-left: 4px solid #1e3c72;">
                    <h4 style="margin: 0 0 10px 0; color: #1e3c72;">Тест корисник:</h4>
                    <p style="margin: 5px 0;"><strong>Е-пошта:</strong> test@pristaniste.mk</p>
                    <p style="margin: 5px 0;"><strong>Лозинка:</strong> password</p>
                    
                </div>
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