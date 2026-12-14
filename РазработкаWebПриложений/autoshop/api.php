<?php
require __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? 'state';

function fail(string $msg): void { throw new Exception($msg); }

// Запись в журнал действий
function logAction(PDO $pdo, string $text): void {
    $pdo->prepare('INSERT INTO log (time, text) VALUES (?, ?)')->execute([date('Y-m-d H:i:s'), $text]);
}

try {
    // Все изменения выполняются в транзакции: либо применяется всё действие целиком, либо ничего
    if ($action !== 'estimate') $pdo->beginTransaction();

    switch ($action) {
    case 'state':
        break;

    case 'estimate': // расчёт цены и срока для предпросмотра на форме
        echo json_encode(estimate($in['title'] ?? '', $in['brand'] ?? '', (int)($in['year'] ?? 0)));
        exit;

    case 'add_mechanic':
        $name = trim($in['name'] ?? '');
        $exp = $in['exp'] ?? '';
        if ($name === '') fail('Введите имя');
        if (!is_numeric($exp) || $exp < 0) fail('Опыт должен быть числом ≥ 0');
        $pdo->prepare('INSERT INTO mechanics (name, exp) VALUES (?, ?)')->execute([$name, (int)$exp]);
        logAction($pdo, "Добавлен механик: $name, опыт " . (int)$exp . " лет");
        break;

    case 'delete_mechanic':
        $m = $pdo->prepare('SELECT name, order_id FROM mechanics WHERE id = ?');
        $m->execute([$in['id'] ?? 0]);
        $row = $m->fetch();
        if (!$row) fail('Механик не найден');
        if ($row['order_id'] !== null) fail('Нельзя удалить: у механика есть активный заказ');
        $pdo->prepare('DELETE FROM mechanics WHERE id = ?')->execute([$in['id']]);
        logAction($pdo, 'Удалён механик: ' . $row['name']);
        break;

    case 'create_order':
        $title = $in['title'] ?? '';
        $brand = $in['brand'] ?? '';
        $model = $in['model'] ?? '';
        $year  = (int)($in['year'] ?? 0);
        $gid   = (int)($in['garage_id'] ?? 0);
        if (!isset($SERVICES[$title])) fail('Выберите услугу');
        if (!isset($BRANDS[$brand]) || !in_array($model, $BRANDS[$brand]['models'], true)) fail('Выберите марку и модель');
        $est = estimate($title, $brand, $year); // проверяет год и считает цену и срок

        $g = $pdo->prepare('SELECT name, places FROM garages WHERE id = ?');
        $g->execute([$gid]);
        $garage = $g->fetch();
        if (!$garage) fail('Выберите гараж');
        $b = $pdo->prepare("SELECT COUNT(*) c FROM orders WHERE status = 'active' AND garage_id = ?");
        $b->execute([$gid]);
        if ($b->fetch()['c'] >= $garage['places']) fail('В выбранном гараже нет свободных мест');

        $pdo->prepare('INSERT INTO orders (title, car_brand, car_model, car_year, date, price, hours, garage_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$title, $brand, $model, $year, date('Y-m-d'), $est['price'], $est['hours'], $gid]);
        logAction($pdo, 'Создан заказ #' . $pdo->lastInsertId() . ": $title, $brand $model $year, {$est['price']} BYN, {$garage['name']}");
        break;

    case 'assign':
        $o = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'active'");
        $o->execute([$in['orderId'] ?? 0]);
        $order = $o->fetch();
        if (!$order) fail('Заказ не найден или не активен');
        if ($order['mechanic_id'] !== null) fail('Механик уже назначен');
        $m = $pdo->prepare('SELECT * FROM mechanics WHERE id = ?');
        $m->execute([$in['mechanicId'] ?? 0]);
        $mech = $m->fetch();
        if (!$mech || $mech['order_id'] !== null) fail('Механик занят');
        $pdo->prepare('UPDATE orders SET mechanic_id = ? WHERE id = ?')->execute([$mech['id'], $order['id']]);
        $pdo->prepare('UPDATE mechanics SET order_id = ? WHERE id = ?')->execute([$order['id'], $mech['id']]);
        logAction($pdo, "Заказ #{$order['id']}: назначен механик {$mech['name']}");
        break;

    case 'finish': // status: done | cancelled
        $status = $in['status'] ?? '';
        if (!in_array($status, ['done', 'cancelled'], true)) fail('Неверный статус');
        $o = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND status = 'active'");
        $o->execute([$in['id'] ?? 0]);
        $order = $o->fetch();
        if (!$order) fail('Заказ не найден или уже закрыт');
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $order['id']]);
        $pdo->prepare('UPDATE mechanics SET order_id = NULL WHERE order_id = ?')->execute([$order['id']]);
        logAction($pdo, "Заказ #{$order['id']} " . ($status === 'done' ? "закрыт, выручка {$order['price']} BYN" : 'отменён'));
        break;

    case 'add_garage':
        $name = trim($in['name'] ?? ''); $places = $in['places'] ?? '';
        if ($name === '') fail('Введите название');
        if (!is_numeric($places) || $places <= 0) fail('Мест должно быть больше нуля');
        $pdo->prepare('INSERT INTO garages (name, places) VALUES (?, ?)')->execute([$name, (int)$places]);
        logAction($pdo, "Добавлен гараж: $name, мест " . (int)$places);
        break;

    case 'reset':
        $pdo->exec('DELETE FROM mechanics; DELETE FROM orders; DELETE FROM garages; DELETE FROM log; DELETE FROM sqlite_sequence;');
        seed($pdo);
        logAction($pdo, 'Данные сброшены к начальным');
        break;

    default:
        fail('Неизвестное действие');
    }

    $pdo->commit();

    echo json_encode([
        'mechanics' => $pdo->query('SELECT * FROM mechanics ORDER BY id')->fetchAll(),
        'orders'    => $pdo->query('SELECT * FROM orders ORDER BY id')->fetchAll(),
        'garages'   => $pdo->query('SELECT * FROM garages ORDER BY id')->fetchAll(),
        'log'       => $pdo->query('SELECT * FROM log ORDER BY id DESC LIMIT 30')->fetchAll(),
        'catalog'   => ['services' => $SERVICES, 'brands' => $BRANDS, 'year' => (int)date('Y')],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
