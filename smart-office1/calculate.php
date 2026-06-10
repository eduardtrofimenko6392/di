<?php
require_once 'db_config.php';
session_start();

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    error_log("DB connection error: " . $e->getMessage());
    die("Ошибка подключения к БД. Проверьте AMPPS и db_config.php.");
}

$area = filter_input(INPUT_POST, 'area', FILTER_VALIDATE_FLOAT);
$roomTypeId = filter_input(INPUT_POST, 'room_type_id', FILTER_VALIDATE_INT);
$height = filter_input(INPUT_POST, 'height', FILTER_VALIDATE_FLOAT) ?: 3.0;

if (!$area || $area <= 0 || $area > 1000) die("Некорректная площадь.");
if (!$roomTypeId) die("Выберите тип помещения.");

// Получаем тип помещения
$stmt = $pdo->prepare("SELECT * FROM room_types WHERE id = ?");
$stmt->execute([$roomTypeId]);
$room = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$room) die("Тип помещения не найден.");

$effectiveHeight = $height ?: $room['default_height'];
$layoutFactor = $room['layout_factor'];

// Получаем базовый датчик PIR для расчёта покрытия
$stmt = $pdo->prepare("SELECT coverage_area_base, height_factor FROM sensors WHERE type = 'pir'");
$stmt->execute();
$sPir = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$sPir) die("Датчик PIR не найден в БД.");

// Корректировка покрытия по высоте (простая экспонента)
$coverageAtHeight = $sPir['coverage_area_base'] * pow($sPir['height_factor'], abs($effectiveHeight - 3));
$countPir = max(1, (int)ceil(($area / $coverageAtHeight) * $layoutFactor));

$sensorTypes = ['pir','light','temp_hum','co2','leak','door'];
$resultItems = [];
$totalCost = 0.0;

foreach ($sensorTypes as $type) {
    // Получаем датчик
    $stmt = $pdo->prepare("SELECT id, type, name, coverage_area_base, price FROM sensors WHERE type = ?");
    $stmt->execute([$type]);
    $sensor = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sensor) continue;

    // Получаем правило для этого типа помещения
    $stmt = $pdo->prepare(
        "SELECT mandatory, coefficient FROM calculation_rules WHERE sensor_type = ? AND room_type_id = ?"
    );
    $stmt->execute([$type, $roomTypeId]);
    $rule = $stmt->fetch(PDO::FETCH_ASSOC);

    $mandatory = $rule ? (bool)$rule['mandatory'] : false;
    $coeff = $rule ? (float)$rule['coefficient'] : 1.0;

    $count = 0;
    if ($type === 'pir') {
        $count = $countPir;
    } elseif ($type === 'light') {
        // Освещённость обычно 1 на помещение или по зонам; сделаем 1 + 0.3 на каждые 20 кв.м
        $count = max(1, (int)ceil(1 + ($area / 20) * 0.3));
    } elseif ($type === 'temp_hum') {
        // T/H: 1 датчик + 1 доп. на 40 кв.м для больших помещений
        $count = max(1, 1 + (int)floor($area / 40));
    } elseif ($type === 'co2') {
        // CO₂ чаще нужен в переговорных/open-space; если правило не требует, можно 0
        $count = $mandatory ? 1 : 0;
    } elseif ($type === 'leak') {
        // Протечка: чаще всего 1–2, или по правилу
        $count = $mandatory ? max(1, (int)ceil($area / 30)) : 0;
    } elseif ($type === 'door') {
        // Дверь: условно 1 на помещение
        $count = 1;
    }

    // Применяем коэффициент планировки
    if ($count > 0) {
        $count = (int)ceil($count * $coeff);
    }

    if ($count > 0) {
        $itemTotal = $count * $sensor['price'];
        $resultItems[] = [
            'type'  => $sensor['type'],
            'name'  => $sensor['name'],
            'count' => $count,
            'price' => (float)$sensor['price'],
            'total' => (float)$itemTotal
        ];
        $totalCost += $itemTotal;
    }
}

// Сохраняем расчёт
$userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$stmt = $pdo->prepare("INSERT INTO calculations (user_id, area, room_type_id, height, result_json, cost_total) VALUES (?,?,?,?,?,?)");
$stmt->execute([
    $userId,
    (float)$area,
    $roomTypeId,
    (float)$effectiveHeight,
    json_encode($resultItems, JSON_UNESCAPED_UNICODE),
    (float)$totalCost
]);
$calcId = (int)$pdo->lastInsertId();

// Генерируем простую SVG-схему (прямоугольник + точки)
function generateSvg($area, $height, $items) {
    $w = 400; $h = 240;
    // Пропорции: пусть ширина ~ sqrt(area)*k, но ограничиваем
    $ratio = sqrt($area / ($w * $h)) * 1.2;
    $svgW = min(500, max(300, (int)($w * $ratio)));
    $svgH = min(320, max(200, (int)($h * $ratio)));

    $points = [];
    // Простая эвристика расстановки: сетка
    $totalSensors = array_sum(array_column($items, 'count'));
    $cols = max(2, (int)sqrt($totalSensors));
    $rows = (int)ceil($totalSensors / $cols);
    $cellW = $svgW / ($cols + 1);
    $cellH = $svgH / ($rows + 1);

    $idx = 0;
    foreach ($items as $item) {
        for ($i = 0; $i < $item['count']; $i++) {
            $x = $cellW + ($idx % $cols) * $cellW;
            $y = $cellH + (int)($idx / $cols) * $cellH;
            // Небольшие случайные смещения, чтобы не было идеально ровно
            $x += mt_rand(-10, 10);
            $y += mt_rand(-10, 10);
            $points[] = ['x'=>$x, 'y'=>$y, 'type'=>$item['type']];
            $idx++;
        }
    }

    $colors = [
        'pir'=>'#007bff', 'light'=>'#ffc107', 'temp_hum'=>'#28a745',
        'co2'=>'#dc3545', 'leak'=>'#17a2b8', 'door'=>'#6c757d'
    ];

    $svg = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $svg .= "<svg width=\"$svgW\" height=\"$svgH\" xmlns=\"http://www.w3.org/2000/svg\">\n";
    $svg .= "  <rect x=\"0\" y=\"0\" width=\"$svgW\" height=\"$svgH\" fill=\"#f8f9fa\" stroke=\"#dee2e6\" rx=\"6\"/>\n";
    foreach ($points as $p) {
        $c = $colors[$p['type']] ?? '#666';
        $svg .= "  <circle cx=\"{$p['x']}\" cy=\"{$p['y']}\" r=\"8\" fill=\"$c\" stroke=\"#fff\" stroke-width=\"2\"/>\n";
    }
    $svg .= "  <text x=\"10\" y=\"20\" font-family=\"sans-serif\" font-size=\"12\" fill=\"#555\">";
    $svg .= "Площадь: " . number_format($area, 1) . " кв.м, высота: {$height} м";
    $svg .= "</text>\n";
    $svg .= "</svg>";
    return $svg;
}
$svgXml = generateSvg($area, $effectiveHeight, $resultItems);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <title>Результат расчёта</title>
  <style>
    :root { --primary: #007bff; --bg: #f4f6f9; --card: #fff; --border: #e0e4e8; }
    body { font-family: 'Segoe UI', sans-serif; background: var(--bg); margin:0; padding:20px; }
    .container { max-width: 960px; margin: 0 auto; }
    .card { background: var(--card); padding: 24px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
    h1 { margin-top:0; color: #2c3e50; }
    .nav { margin-bottom:20px; font-size:14px; }
    .nav a { color: var(--primary); text-decoration:none; margin-right:12px; }
    table { width:100%; border-collapse:collapse; margin:20px 0; font-size:14px;}
    th,td { border:1px solid var(--border); padding:10px; text-align:left; }
    th { background:#f8f9fa; }
    .cost { font-weight:bold; color:var(--primary); }
    .svg-container { overflow:auto; border:1px solid var(--border); border-radius:6px; background:#fff; margin:10px 0; }
    @media(max-width:600px) { .svg-container { max-height:320px; } }
  </style>
</head>
<body>
<div class="container">
  <div class="card">
    <div class="nav">
      <a href="index.php">← На главную</a>
      <?php if (!empty($_SESSION['user_id'])): ?>
        <a href="history.php">История расчётов</a>
      <?php endif; ?>
    </div>
    <h1>Рекомендация по датчикам</h1>
    <p>Помещение: <b><?= htmlspecialchars($room['name']) ?></b>, площадь <?= number_format($area, 1) ?> кв. м, высота <?= $effectiveHeight ?> м.</p>

    <div class="svg-container">
      <?= $svgXml ?>
    </div>

    <table>
      <thead>
        <tr><th>Датчик</th><th>Кол-во</th><th>Цена/шт.</th><th>Итого</th></tr>
      </thead>
      <tbody>
        <?php foreach ($resultItems as $item): ?>
          <tr>
            <td><?= htmlspecialchars($item['name']) ?></td>
            <td><?= (int)$item['count'] ?> шт.</td>
            <td><?= number_format((float)$item['price'], 0) ?> ₽</td>
            <td class="cost"><?= number_format((float)$item['total'], 0) ?> ₽</td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <td colspan="3" style="text-align:right; font-weight:600;">Итого:</td>
          <td class="cost"><?= number_format((float)$totalCost, 0) ?> ₽</td>
        </tr>
      </tbody>
    </table>

    <h3>Экологичность и энергоэффективность (для раздела ВКР)</h3>
    <p style="font-size:14px; color:#555;">
      Примерный расчёт экономии (упрощённо):<br>
      Предположим, в помещении 6 светильников по 15 Вт. Без датчика присутствия они горят 8 часов в сутки впустую.<br>
      Экономия за год ≈ <?= number_format(6 * 15 / 1000 * 8 * 365, 1) ?> кВт·ч.<br>
      Установка датчиков присутствия сокращает простой освещения, уменьшая углеродный след и затраты.
    </p>

    <p style="margin-top:20px; font-size:13px; color:#777;">
      ID расчёта: <?= (int)$calcId ?> (сохраняется в БД для истории).
    </p>
  </div>
</div>
</body>
</html>
