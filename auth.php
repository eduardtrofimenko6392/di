<?php
session_start();
require_once 'db_config.php';

function showMessage($msg, $isError = true) {
    header('Content-Type: text/html; charset=utf-8');
    $color = $isError ? '#d9534f' : '#5cb85c';
    echo "<!DOCTYPE html><html><head><meta charset='utf-8'><title>Сообщение</title></head>
          <body style='font-family:sans-serif; max-width:600px; margin:40px auto; padding:20px; border:1px solid #ccc; border-radius:6px; color:#333; background:#fafafa;'>
          <div style='color:$color; font-weight:bold;'>" . htmlspecialchars($msg) . "</div>
          <p><a href='index.php'>Вернуться на главную</a></p>
          </body></html>";
    exit;
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Ошибка подключения к БД. Проверьте AMPPS и db_config.php. Ошибка: " . $e->getMessage());
}

// Выход
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    showMessage('Вы вышли из системы', false);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'register') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            showMessage('Некорректный email');
        }
        if (strlen($password) < 6) {
            showMessage('Пароль должен быть не короче 6 символов');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare("INSERT INTO users (email, password_hash) VALUES (?, ?)");
            $stmt->execute([$email, $hash]);
            showMessage('Регистрация успешна. Теперь войдите.', false);
        } catch (\PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false || strpos($e->getMessage(), '1062') !== false) {
                showMessage('Пользователь с таким email уже существует.');
            } else {
                error_log("Register DB error: " . $e->getMessage());
                showMessage('Ошибка базы данных. Попробуйте позже.');
            }
        }
    } elseif ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if (!$user) {
            showMessage('Пользователь не найден.');
        }
        if (password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['email'] = $email;
            header("Location: index.php");
            exit;
        } else {
            showMessage('Неверный пароль.');
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title><?= isset($_GET['mode']) && $_GET['mode']==='register' ? 'Регистрация' : 'Вход' ?></title>
  <style>
    :root { --primary: #007bff; --bg: #f4f6f9; --card: #fff; --border: #e0e4e8; }
    body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin:0; padding:20px; }
    .container { max-width: 480px; margin: 0 auto; }
    .card { background: var(--card); padding: 32px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
    h2 { text-align:center; margin-bottom:24px; color:#2c3e50; }
    .form-group { margin-bottom:16px; }
    .form-group label { display:block; margin-bottom:6px; font-size:14px; color:#555; }
    .form-group input { width:100%; padding:10px; border:1px solid var(--border); border-radius:6px; box-sizing:border-box; }
    button { width:100%; padding:12px; background:var(--primary); color:#fff; border:none; border-radius:6px; cursor:pointer; font-size:15px; }
    button:hover { opacity:0.9; }
    .nav-link { text-align:center; margin-top:16px; font-size:14px; }
    .nav-link a { color:var(--primary); text-decoration:none; }
  </style>
</head>
<body>
<div class="container">
  <div class="card">
    <?php if (isset($_GET['mode']) && $_GET['mode'] === 'register'): ?>
      <h2>Регистрация</h2>
      <form method="post">
        <input type="hidden" name="action" value="register">
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" required>
        </div>
        <div class="form-group">
          <label>Пароль (мин. 6 символов)</label>
          <input type="password" name="password" required>
        </div>
        <button>Зарегистрироваться</button>
      </form>
      <div class="nav-link"><a href="auth.php">← Войти</a></div>
    <?php else: ?>
      <h2>Вход</h2>
      <form method="post">
        <input type="hidden" name="action" value="login">
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" required>
        </div>
        <div class="form-group">
          <label>Пароль</label>
          <input type="password" name="password" required>
        </div>
        <button>Войти</button>
      </form>
      <div class="nav-link"><a href="auth.php?mode=register">← Регистрация</a></div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
