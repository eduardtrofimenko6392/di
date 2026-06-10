<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Умный офис: подбор датчиков</title>
  <style>
    :root { --primary: #007bff; --bg: #f4f6f9; --card: #fff; --border: #e0e4e8; }
    body { font-family: 'Segoe UI', Roboto, sans-serif; background: var(--bg); margin:0; padding:20px; }
    .container { max-width: 960px; margin: 0 auto; }
    .card { background: var(--card); padding: 32px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
    h1 { text-align: center; margin-bottom: 24px; color: #2c3e50; }
    .user-bar { text-align: right; margin-bottom: 20px; font-size: 14px; }
    .user-bar a { margin-left: 12px; color: var(--primary); text-decoration: none; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media(max-width:768px) { .form-grid { grid-template-columns: 1fr; } }
    .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #333; }
    .form-group input, .form-group select { width: 100%; padding: 12px; border: 1px solid var(--border); border-radius: 6px; box-sizing: border-box; font-size: 15px; }
    .form-group input:focus, .form-group select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(0,123,255,0.1); }
    button.submit-btn { width: 100%; padding: 14px; background: var(--primary); color: #fff; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; margin-top: 10px; }
    button.submit-btn:hover { opacity: 0.9; }
    .example-row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
    .example { background: #eef7ff; border: 1px dashed #9acdfb; color: #005ea3; padding: 8px 12px; border-radius: 6px; font-size: 13px; cursor: pointer; }
    .example:hover { background: #dbefff; }
  </style>    
  <script>
      function fillExample(area, roomId, height) {
        document.querySelector('input[name="area"]').value = area;
        document.querySelector('select[name="room_type_id"]').value = roomId;
        document.querySelector('input[name="height"]').value = height;
      }
    </script>
  </head>
  <body>
    <div class="container">
      <div class="card">
        <h1>Умный офис: подбор датчиков</h1>
        <div class="user-bar">
          <?php if (!empty($_SESSION['user_id'])): ?>
            Привет, <?= htmlspecialchars($_SESSION['email']) ?> |
            <a href="auth.php?action=logout">Выйти</a> |
            <a href="history.php">История</a>
          <?php else: ?>
            <a href="auth.php">Войти / Регистрация</a>
          <?php endif; ?>
        </div>

        <form action="calculate.php" method="post">
          <div class="form-grid">
            <div class="form-group">
              <label>Площадь помещения, кв. м</label>
              <input type="number" name="area" step="0.1" min="1" max="1000" placeholder="Например, 25" required>
            </div>
            <div class="form-group">
              <label>Тип помещения</label>
              <select name="room_type_id" required>
                <option value="" disabled selected>Выберите тип</option>
                <?php
                  require_once 'db_config.php';
                  try {
                    $pdo = new PDO($dsn, $user, $pass, $options);
                    $stmt = $pdo->query("SELECT id, name FROM room_types ORDER BY id");
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                      echo "<option value='{$row['id']}'>{$row['name']}</option>";
                    }
                  } catch (\PDOException $e) {
                    error_log("Index DB error: " . $e->getMessage());
                    echo "<option value=''>Ошибка БД (проверьте AMPPS/db_config)</option>";
                  }
                ?>
              </select>
            </div>
            <div class="form-group">
              <label>Высота потолков, м (по умолчанию 3)</label>
              <input type="number" name="height" step="0.1" min="2" max="6" placeholder="3.0">
            </div>
          </div>
          <p style="font-size:13px; color:#777; margin-top:10px;">
            Система учтёт перегородки и сценарии использования.
          </p>
          <div class="example-row">
            <div class="example" onclick="fillExample(20,1,3)">Кабинет 20 кв. м</div>
            <div class="example" onclick="fillExample(60,2,3)">Open‑space 60 кв. м</div>
            <div class="example" onclick="fillExample(30,3,3)">Переговорная 30 кв. м</div>
          </div>
          <button type="submit" class="submit-btn">Получить рекомендацию</button>
        </form>
      </div>
    </div>
    <script>
      function fillExample(area, roomId, height) {
        document.querySelector('input[name="area"]').value = area;
        document.querySelector('select[name="room_type_id"]').value = roomId;
        document.querySelector('input[name="height"]').value = height;
      }
    </script>
  </body>
</html>
