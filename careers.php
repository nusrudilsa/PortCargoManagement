<!DOCTYPE html>
<html lang="mk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Кариери - Пристаниште Бродоград</title>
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
                    <li><a href="careers.php" class="active">Кариери</a></li>
                    <li><a href="signup.php">Регистрација</a></li>
                    <li><a href="login.php">Најава</a></li>
                    <li><a href="contact.html">Контакт</a></li>
                </ul>
                <div class="mobile-menu">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <section class="hero" style="background: linear-gradient(rgba(26, 82, 118, 0.8), rgba(26, 82, 118, 0.9)), url('https://images.unsplash.com/photo-1548625363-2bebdb6b1d71?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');">
        <div class="container">
            <h1>Кариери</h1>
            <p>Придружи ни се на нашиот тим од професионалци</p>
        </div>
    </section>

    <section id="careers">
        <div class="container">
            <div class="section-title">
                <h2>Отворени Позиции</h2>
                <p>Пристаниште Бродоград постојано бара талентирани и посветени професионалци</p>
            </div>
            
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Позиција</th>
                            <th>Оддел</th>
                            <th>Локација</th>
                            <th>Тип на работа</th>
                            <th>Акција</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Портар</td>
                            <td>Операции</td>
                            <td>Пристаниште</td>
                            <td>Полно работно време</td>
                            <td><a href="#" class="btn">Аплицирај</a></td>
                        </tr>
                        <tr>
                            <td>Логистички координатор</td>
                            <td>Логистика</td>
                            <td>Канцеларија</td>
                            <td>Полно работно време</td>
                            <td><a href="#" class="btn">Аплицирај</a></td>
                        </tr>
                        <tr>
                            <td>Механичар за бродови</td>
                            <td>Одржување</td>
                            <td>Работничка зона</td>
                            <td>Полно работно време</td>
                            <td><a href="#" class="btn">Аплицирај</a></td>
                        </tr>
                        <tr>
                            <td>Безбедносен инспектор</td>
                            <td>Безбедност</td>
                            <td>Пристаниште</td>
                            <td>Смена</td>
                            <td><a href="#" class="btn">Аплицирај</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section id="benefits" style="background-color: var(--light-color);">
        <div class="container">
            <div class="section-title">
                <h2>Предности за вработените</h2>
            </div>
            <div class="cards">
                <div class="card">
                    <div class="card-content">
                        <h3>Конкурентна плата</h3>
                        <p>Нудиме конкурентни плати кои се прилагодени на пазарот и вашите вештини и искуство.</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-content">
                        <h3>Здравствено осигурување</h3>
                        <p>Комплетно здравствено осигурување за вас и вашето семејство.</p>
                    </div>
                </div>
                <div class="card">
                    <div class="card-content">
                        <h3>Обука и развој</h3>
                        <p>Постојани можности за обука и професионален развој.</p>
                    </div>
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
                        <li><i class="fas fa-map-marker-alt"></i> Улица „Пристанишна“ бр. 15, Скопје</li>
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