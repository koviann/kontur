<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
function out(array $d, int $code = 200): void { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
$action = $_REQUEST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) out(['ok' => false, 'message' => 'CSRF-токен не прошёл проверку. Обновите страницу.'], 403);
switch ($action) {
case 'schedule': {
    $f = ['master_id' => (int)($_GET['master_id'] ?? 0), 'day' => (int)($_GET['day'] ?? 0), 'kind' => trim((string)($_GET['kind'] ?? '')), 'q' => trim((string)($_GET['q'] ?? ''))];
    $data = fetch_slots($f);
    $rows = array_map(function ($r) {
        return ['id' => (int)$r['id'], 'master_id' => (int)$r['master_id'], 'dayShort' => wd_short()[(int)$r['weekday']], 'dayName' => wd()[(int)$r['weekday']], 'time' => substr($r['time_start'], 0, 5) . '–' . substr($r['time_end'], 0, 5), 'master' => $r['master_name'], 'style' => $r['master_style'], 'hue' => hue_color($r['hue']), 'kind' => $r['kind'], 'seats' => (int)$r['seats'], 'left' => (int)$r['left'], 'date' => $r['date'], 'price' => 'от ' . money($r['price_min'])];
    }, $data['rows']);
    out(['ok' => true, 'rows' => $rows, 'days' => $data['days']]);
}
case 'art': { $key = $_GET['key'] ?? ''; if (!array_key_exists($key, art_labels())) out(['ok' => false], 404); out(['ok' => true, 'svg' => art_svg($key)]); }
case 'booking': {
    $u = user(); if (!$u) out(['ok' => false, 'errors' => ['form' => 'Войдите, чтобы записаться.'], 'message' => 'Нужен вход.'], 403);
    [$err, $id] = booking_create((int)$u['id'], $_POST);
    if ($err) out(['ok' => false, 'errors' => $err, 'message' => isset($err['form']) ? $err['form'] : 'Проверьте выделенные поля.']);
    out(['ok' => true, 'id' => $id, 'name' => trim((string)$_POST['name'])]);
}
case 'cart_add': {
    $id = (int)($_POST['id'] ?? 0); $qty = max(1, (int)($_POST['qty'] ?? 1));
    $cur = cart()[$id] ?? 0;
    $st = db()->prepare("SELECT stock FROM products WHERE id=? AND active=1"); $st->execute([$id]); $p = $st->fetch();
    if (!$p) out(['ok' => false, 'message' => 'Товар не найден.']);
    if ((int)$p['stock'] < 1) out(['ok' => false, 'message' => 'Товара нет в наличии.']);
    if ($cur + $qty > (int)$p['stock']) out(['ok' => false, 'message' => 'В наличии только ' . (int)$p['stock'] . ' шт.']);
    $q = cart_set($id, $cur + $qty);
    if ($q < 1) out(['ok' => false, 'message' => 'Товар недоступен.']);
    out(['ok' => true, 'count' => cart_count()]);
}
case 'cart_update': {
    $id = (int)($_POST['id'] ?? 0); $qty = (int)($_POST['qty'] ?? 0);
    $q = cart_set($id, $qty);
    if ($qty > 0 && $q < 1) out(['ok' => false, 'message' => 'Товар недоступен или закончился.']);
    $lines = []; foreach (cart_items() as $i) $lines[$i['id']] = ['qty' => (int)$i['qty'], 'line' => (int)$i['line']];
    out(['ok' => true, 'count' => cart_count(), 'total' => cart_total(), 'lines' => $lines]);
}
case 'checkout': {
    $u = user();
    [$err, $id, $total, $name] = checkout_create($u ? (int)$u['id'] : null, $_POST);
    if ($err) out(['ok' => false, 'errors' => $err, 'message' => isset($err['form']) ? $err['form'] : 'Проверьте поля формы.']);
    out(['ok' => true, 'id' => $id, 'total' => $total, 'name' => $name]);
}
case 'request_status': {
    if (!is_staff()) out(['ok' => false, 'message' => 'Недостаточно прав.'], 403);
    [$ok, $msg] = request_status_staff((int)($_POST['id'] ?? 0), (string)($_POST['status'] ?? ''));
    out(['ok' => $ok, 'message' => $msg]);
}
case 'request_delete': case 'request_restore': {
    if (!is_staff()) out(['ok' => false, 'message' => 'Недостаточно прав.'], 403);
    db()->prepare("UPDATE requests SET deleted=? WHERE id=?")->execute([$action === 'request_delete' ? 1 : 0, (int)($_POST['id'] ?? 0)]);
    out(['ok' => true]);
}
case 'request_bulk': {
    if (!is_staff()) out(['ok' => false, 'message' => 'Недостаточно прав.'], 403);
    $ids = array_values(array_filter(array_map('intval', (array)($_POST['ids'] ?? []))));
    if (!$ids) out(['ok' => false, 'message' => 'Ничего не выбрано.']);
    $op = $_POST['op'] ?? ''; $ph = implode(',', array_fill(0, count($ids), '?'));
    if ($op === 'delete' || $op === 'restore') { db()->prepare("UPDATE requests SET deleted=? WHERE id IN ($ph)")->execute(array_merge([$op === 'delete' ? 1 : 0], $ids)); }
    elseif (array_key_exists($op, status_map())) { foreach ($ids as $id) { [$ok, $msg] = request_status_staff($id, $op); if (!$ok) out(['ok' => false, 'message' => $msg]); } }
    else out(['ok' => false, 'message' => 'Неизвестная операция.']);
    out(['ok' => true, 'n' => count($ids)]);
}
case 'request_cancel': {
    $u = user(); if (!$u) out(['ok' => false, 'message' => 'Нужен вход.'], 403);
    [$ok, $msg, $prev] = request_cancel((int)($_POST['id'] ?? 0), $u);
    out(['ok' => $ok, 'message' => $msg, 'prev' => $prev]);
}
case 'request_uncancel': {
    $u = user(); if (!$u) out(['ok' => false, 'message' => 'Нужен вход.'], 403);
    [$ok, $msg] = request_uncancel((int)($_POST['id'] ?? 0), $u); // prev из запроса НЕ используется
    out(['ok' => $ok, 'message' => $msg]);
}
case 'order_status': {
    if (!is_staff()) out(['ok' => false, 'message' => 'Недостаточно прав.'], 403);
    $status = $_POST['status'] ?? '';
    if (!in_array($status, ['new', 'done'], true)) out(['ok' => false, 'message' => 'Неизвестный статус.']);
    db()->prepare("UPDATE orders SET status=? WHERE id=?")->execute([$status, (int)($_POST['id'] ?? 0)]);
    out(['ok' => true]);
}
default: out(['ok' => false, 'message' => 'Неизвестное действие.'], 400);
}