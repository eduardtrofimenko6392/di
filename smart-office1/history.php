<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header("Location: auth.php");
    exit;
}
require_once 'db_config.php';

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}

$stmt = $pdo->prepare("
    SELECT c.id, c.area, c.height, c.created_at, c.cost_total, c.result_json, rt.name AS room_name
    FROM calculations c
    JOIN room_types rt ON c.room_type_id = rt.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([(int)$_SESSION['user_id']]);
$calculations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>История расчётов</title>
  <style>
    :root { --primary: #007bff; --bg: #f4f6f9; --card: #fff; --border: #e0e4e8; }
    body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin:0; padding:20px; }
    .container { max-width: 960px; margin: 0 auto; }
    .card { background: var(--card); padding: 24px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
    h1 { margin-top:0; color: #2c3e50; }
    .nav { margin-bottom:20px; font-size:14px; }
    .nav a { color: var(--primary); text-decoration:none; margin-right:12px; }
    table { width:100%; border-collapse:collapse; margin:20px 0; font-size:14px;}
    th,td { border:1px solid var(--border); padding:10px; text-align:left; vertical-align:top; }
    th { background:#f8f9fa; }
    .cost { font-weight:bold; color:var(--primary); }
    .details-btn {
      background:#e2e6ea; color:#333; border:none; border-radius:4px;
      padding:6px 12px; cursor:pointer; font-size:13px;
    }
    .details-btn:hover { background:#d2d6da; }
  </style>
</head>
<body>
<div class="container">
  <div class="card">
    <div class="nav">
      <a href="index.php">← На главную</a>
      <a href="auth.php?action=logout">Выйти</a>
    </div>
    <h1>История расчётов</h1>
    <?php if (empty($calculations)): ?>
      <p>Пока нет сохранённых расчётов.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>Дата</th>
            <th>Помещение</th>
            <th>Площадь</th>
            <th>Высота</th>
            <th>Итого</th>
            <th>Состав</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($calculations as $row): ?>
            <tr>
              <td><?= htmlspecialchars(date('d.m.Y H:i', strtotime($row['created_at']))) ?></td>
              <td><?= htmlspecialchars($row['room_name']) ?></td>
              <td><?= number_format((float)$row['area'], 1) ?> кв. м</td>
              <td><?= $row['height'] ?> м</td>
              <td class="cost"><?= number_format((float)$row['cost_total'], 0) ?> ₽</td>
              <td>
                <button class="details-btn" onclick="showDetails('<?= json_encode($row['result_json'], JSON_UNESCAPED_UNICODE) ?>')">
                  Показать состав
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>
<script>
  function showDetails(jsonStr) {
    const data = JSON.parse(jsonStr);
    let html = '<ul style="margin:10px 0 0 20px; font-size:14px;">';
    data.forEach(d => {
      html += `<li>${d.name}: ${d.count} шт. × ${d.price} ₽ = ${d.total} ₽</li>`;
    });
    html += '</ul>';
    alert('Состав датчиков:\n' + html.replace(/<[^>]*>?/gm, '')); // упрощённо для демо
  }
</script>
</body>
</html>
