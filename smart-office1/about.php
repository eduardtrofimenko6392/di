<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>О проекте: Умный офис</title>
  <style>
    :root { --primary: #007bff; --bg: #f4f6f9; --card: #fff; --border: #e0e4e8; }
    body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin:0; padding:20px; }
    .container { max-width: 960px; margin: 0 auto; }
    .card { background: var(--card); padding: 32px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
    h1, h2 { color: #2c3e50; }
    .nav { margin-bottom:24px; font-size:14px; }
    .nav a { color: var(--primary); text-decoration:none; margin-right:12px; }
    ul { line-height:1.6; }
    pre { background:#f8f9fa; padding:12px; border:1px solid var(--border); border-radius:6px; overflow-x:auto; font-size:13px; }
    code { font-family: monospace; }
  </style>
</head>
<body>
<div class="container">
  <div class="card">
    <div class="nav">
      <a href="index.php">← На главную</a>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="history.php">История</a> |
        <a href="auth.php?action=logout">Выйти</a>
      <?php else: ?>
        <a href="auth.php">Войти</a>
      <?php endif; ?>
    </div>

    <h1>О проекте «Умный офис»</h1>

    <h2>Назначение системы</h2>
    <p>Веб‑сервис помогает проектировщикам быстро подобрать IoT‑датчики для офисных помещений: рассчитывает количество, даёт ориентировочную стоимость и формирует схему размещения.</p>

    <h2>Ключевые особенности (для ВКР)</h2>
    <ul>
      <li><b>Расчёт с учётом высоты и планировки:</b> коэффициенты покрытия зависят от высоты потолков и типа помещения.</li>
      <li><b>База данных правил:</b> цены, коэффициенты и обязательность датчиков вынесены в БД (удобно менять без правки кода).</li>
      <li><b>Авторизация и история:</b> сохраняет расчёты пользователя (демонстрирует работу с сессиями и таблицами).</li>
      <li><b>Визуализация:</b> генерация SVG‑схемы размещения датчиков на лету.</li>
    </ul>

    <h2>Раздел 6.1 (Безопасность) — как реализовано</h2>
    <ul>
      <li><b>SQL‑инъекции:</b> используются подготовленные выражения (PDO) во всех запросах.</li>
      <li><b>XSS:</b> при выводе пользовательских данных применяется <code>htmlspecialchars()</code>.</li>
      <li><b>Пароли:</b> хранятся в виде хеша (<code>password_hash/password_verify</code>).</li>
      <li><b>Доступ к конфигам:</b> <code>.htaccess</code> запрещает прямой доступ к <code>db_config.php</code>.</li>
    </ul>
    <p><b>Пример безопасного запроса (фрагмент <code>auth.php</code>):</b></p>
    <pre>
$stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();
if (password_verify($password, $user['password_hash'])) { ... }
    </pre>

    <h2>Экологичность и энергоэффективность</h2>
    <ul>
      <li>Снижение избыточной закупки датчиков → меньше электронных отходов.</li>
      <li>Датчики присутствия уменьшают время работы освещения в пустых помещениях.</li>
      <li>Мониторинг CO₂ и температуры позволяет оптимизировать вентиляцию и отопление.</li>
    </ul>

    <h2>Стек и развёртывание (преддипломная практика)</h2>
    <ul>
      <li><b>Сервер:</b> AMPPS (Apache + MySQL + PHP).</li>
      <li><b>БД:</b> MySQL, нормализованная схема.</li>
      <li><b>Отладка:</b> решались типовые проблемы (порт Apache, ошибка 1045 Access Denied).</li>
    </ul>

    <h2>Перспективы развития</h2>
    <ul>
      <li>Интеграция с MQTT/Zigbee для реальных устройств.</li>
      <li>Загрузка плана помещения (DXF/SVG) для точной расстановки.</li>
      <li>Аналитика потребления энергии по датчикам.</li>
    </ul>
  </div>
</div>
</body>
</html>
