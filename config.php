<?php
declare(strict_types=1);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Yekaterinburg');
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'kontur_studio');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DEMO_MODE', false);        // false перед публикацией: скрывает демо-подсказки
define('SEED_DEMO_STATS', false); // true только для демонстрационного графика (помечается отдельно)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (substr($scriptDir, -6) === '/admin') $scriptDir = substr($scriptDir, 0, -6);
define('BASE', rtrim($scriptDir, '/') . '/');
define('ROOT', __DIR__);
define('LOG_FILE', ROOT . '/storage/logs/error.log.php');
session_name('KONTURSESS');
if (PHP_VERSION_ID >= 70300) session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
else session_set_cookie_params(0, '/; samesite=Lax', '', false, true);
session_start();

function log_write($msg) {
    $dir = dirname(LOG_FILE);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    if (!file_exists(LOG_FILE)) @file_put_contents(LOG_FILE, "<?php http_response_code(404); exit; ?>\n");
    @error_log('[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", 3, LOG_FILE);
}
set_exception_handler(function (Throwable $e) {
    log_write(get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    $isApi = strpos($_SERVER['SCRIPT_NAME'] ?? '', 'api.php') !== false;
    if (!headers_sent()) http_response_code(500);
    if ($isApi) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'message' => 'Ошибка сервера. Подробности в закрытом журнале.'], JSON_UNESCAPED_UNICODE); }
    else echo '<!doctype html><html lang="ru"><meta charset="utf-8"><title>Ошибка · KONTUR</title><body style="font-family:Georgia,serif;background:#F4F0E8;color:#1B1712;display:grid;place-items:center;min-height:100vh;margin:0"><div style="text-align:center;max-width:420px;padding:24px"><div style="font-size:56px">✕</div><h1 style="font-weight:400">Что-то пошло не так</h1><p style="color:#5A5348">Мы уже записали ошибку в закрытый журнал. Попробуйте ещё раз.</p><a href="' . BASE . 'index.php" style="color:#A87B2F">← На главную</a></div></body></html>';
    exit;
});

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    try { $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts); }
    catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Unknown database') !== false || (int)$e->getCode() === 1049) {
            $r = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
            $r->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, $opts);
            install_database($pdo);
        } else throw $e;
    }
    if (!$pdo->query("SHOW TABLES LIKE 'users'")->fetch()) install_database($pdo);
    // ручной импорт database.sql оставлял INSTALL — чиним только эти маркеры, чужие пароли не трогаем
    if ($pdo->query("SELECT COUNT(*) c FROM users WHERE pass_hash='INSTALL'")->fetch()['c'] > 0) fix_demo_passwords($pdo);
    return $pdo;
}
function install_database(PDO $pdo): void {
    foreach (explode(";\n", file_get_contents(ROOT . '/database.sql')) as $chunk) {
        $chunk = trim(preg_replace('/^--.*$/m', '', $chunk));
        if ($chunk !== '') $pdo->exec($chunk);
    }
    fix_demo_passwords($pdo);
    if (!is_dir(ROOT . '/storage/logs')) @mkdir(ROOT . '/storage/logs', 0775, true);
    if (!is_dir(ROOT . '/data')) @mkdir(ROOT . '/data', 0775, true);
    if (SEED_DEMO_STATS) seed_demo_visits($pdo);
    generate_xml();
    settings_all(true);
}
function fix_demo_passwords(PDO $pdo): void {
    $demo = ['admin@kontur.ru' => 'admin123', 'editor@kontur.ru' => 'editor123', 'client@kontur.ru' => 'client123'];
    $st = $pdo->prepare("SELECT id,email FROM users WHERE pass_hash='INSTALL'"); $st->execute();
    $up = $pdo->prepare("UPDATE users SET pass_hash=? WHERE id=?");
    foreach ($st->fetchAll() as $u) if (isset($demo[$u['email']])) $up->execute([password_hash($demo[$u['email']], PASSWORD_DEFAULT), $u['id']]);
}
function seed_demo_visits(PDO $pdo): void {
    $paths = ['index.php', 'masters.php', 'portfolio.php', 'schedule.php', 'shop.php', 'booking.php', 'contacts.php'];
    $ins = $pdo->prepare("INSERT INTO visits (day,path,is_unique,is_demo,ts) VALUES (?,?,?,1,?)");
    for ($d = 10; $d >= 1; $d--) {
        $day = date('Y-m-d', strtotime("-$d day"));
        $views = 16 + (10 - $d) * 4 + ($d % 3) * 5;
        for ($i = 0; $i < $views; $i++) { $h = 10 + ($i * 7) % 11; $m = ($i * 13) % 60; $ins->execute([$day, $paths[$i % 7], $i % 5 < 3 ? 1 : 0, "$day " . sprintf('%02d:%02d', $h, $m) . ':00']); }
    }
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p): string { return BASE . $p; }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }
function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_ok(): bool { $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''); return is_string($t) && $t !== '' && hash_equals(csrf_token(), $t); }
function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) { $st = db()->prepare("SELECT id,name,email,phone,role FROM users WHERE id=?"); $st->execute([(int)$_SESSION['uid']]); $u = $st->fetch() ?: null; if (!$u) unset($_SESSION['uid']); }
    return $u;
}
function is_staff(): bool { $u = user(); return $u && in_array($u['role'], ['admin', 'editor'], true); }
function is_admin(): bool { $u = user(); return $u && $u['role'] === 'admin'; }
function flash(string $m, string $t = 'ok'): void { $_SESSION['flash'][] = ['m' => $m, 't' => $t]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function settings_all(bool $refresh = false): array { static $s = null; if ($s === null || $refresh) $s = db()->query("SELECT k,v FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR); return $s; }
function setting(string $k, string $def = ''): string { return settings_all()[$k] ?? $def; }
function save_setting(string $k, string $v): void { $st = db()->prepare("INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)"); $st->execute([$k, $v]); settings_all(true); }
function money($n): string { return number_format((int)$n, 0, '', ' ') . ' ₽'; }
function wd(): array { return [1 => 'Понедельник', 2 => 'Вторник', 3 => 'Среда', 4 => 'Четверг', 5 => 'Пятница', 6 => 'Суббота', 7 => 'Воскресенье']; }
function wd_short(): array { return [1 => 'Пн', 2 => 'Вт', 3 => 'Ср', 4 => 'Чт', 5 => 'Пт', 6 => 'Сб', 7 => 'Вс']; }
function status_map(): array { return ['new' => 'Новая', 'confirmed' => 'Подтверждена', 'done' => 'Выполнена', 'declined' => 'Отклонена', 'canceled' => 'Отменена']; }
function badge(string $s): string { return '<span class="badge b-' . e($s) . '">' . e(status_map()[$s] ?? $s) . '</span>'; }
function hue_css(): array { return ['steel' => '#606876', 'sepia' => '#7C5B3E', 'oxide' => '#9C4632', 'slate' => '#5C6C8F', 'sage' => '#6F7F58']; }
function hue_color(string $k): string { return hue_css()[$k] ?? '#606876'; }
function slot_label(array $r): string { return wd_short()[(int)$r['weekday']] . ' · ' . substr($r['time_start'], 0, 5) . '–' . substr($r['time_end'], 0, 5) . ' · ' . $r['kind']; }
function next_date(int $weekday, $time_start = null): string {
    $diff = (($weekday - (int)date('N')) + 7) % 7;
    $date = date('Y-m-d', strtotime("+$diff day"));
    if ($diff === 0 && $time_start !== null && strtotime($date . ' ' . substr((string)$time_start, 0, 5)) <= time()) $date = date('Y-m-d', strtotime($date . ' +7 day'));
    return $date;
}
function fmt_date(?string $d, bool $withDay = false): string {
    if (!$d) return '—';
    $m = [1 => 'янв', 'фев', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сен', 'окт', 'ноя', 'дек'];
    $t = strtotime($d);
    return ($withDay ? wd_short()[(int)date('N', $t)] . ', ' : '') . date('j', $t) . ' ' . $m[(int)date('n', $t)];
}
function parse_date($s): ?string {
    if (!is_string($s) || $s === '') return null;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    $err = DateTime::getLastErrors();
    if (!$d || ($err && ($err['warning_count'] > 0 || $err['error_count'] > 0)) || $d->format('Y-m-d') !== $s) return null;
    return $s;
}
function str_field(array $in, string $key, int $max, int $min = 0): array {
    if (!isset($in[$key]) || !is_string($in[$key])) return ['', 'Поле должно быть строкой.'];
    $v = trim($in[$key]);
    if (mb_strlen($v) < $min) return [$v, 'Слишком короткое значение.'];
    if (mb_strlen($v) > $max) return [$v, 'Максимум ' . $max . ' символов.'];
    return [$v, ''];
}

function fetch_slots(array $f = [], ?string $date = null): array {
    $where = ['m.active=1']; $p = [];
    if (!empty($f['master_id'])) { $where[] = 's.master_id=?'; $p[] = (int)$f['master_id']; }
    if (!empty($f['kind'])) { $where[] = 's.kind=?'; $p[] = $f['kind']; }
    if (!empty($f['q'])) { $where[] = '(m.name LIKE ? OR m.style LIKE ? OR m.tags LIKE ? OR s.kind LIKE ?)'; $q = '%' . $f['q'] . '%'; array_push($p, $q, $q, $q, $q); }
    $st = db()->prepare("SELECT s.*, m.name master_name, m.style master_style, m.hue, m.price_min, m.price_hour FROM slots s JOIN masters m ON m.id=s.master_id WHERE " . implode(' AND ', $where) . " ORDER BY s.weekday, s.time_start");
    $st->execute($p);
    $rows = $st->fetchAll();
    $days = array_fill(1, 7, 0);
    foreach ($rows as &$r) {
        $d = $date ?: next_date((int)$r['weekday'], $r['time_start']);
        $r['date'] = $d;
        $r['left'] = slot_left((int)$r['id'], $d);
        $days[(int)$r['weekday']]++;
    }
    unset($r);
    if (!empty($f['day'])) $rows = array_values(array_filter($rows, function ($r) use ($f) { return (int)$r['weekday'] === (int)$f['day']; }));
    return ['rows' => $rows, 'days' => $days];
}
function slot_left(int $slotId, string $date): int {
    $st = db()->prepare("SELECT seats FROM slots WHERE id=?"); $st->execute([$slotId]); $s = $st->fetch();
    if (!$s) return 0;
    $st = db()->prepare("SELECT COUNT(*) c FROM requests WHERE slot_id=? AND pref_date=? AND deleted=0 AND status IN ('new','confirmed')");
    $st->execute([$slotId, $date]);
    return max(0, (int)$s['seats'] - (int)$st->fetch()['c']);
}

function validate_booking(array $in): array {
    $err = [];
    [$name, $eName] = str_field($in, 'name', 100, 2); if ($eName) $err['name'] = $eName;
    [$phone, $ePhone] = str_field($in, 'phone', 30, 1); if ($ePhone) $err['phone'] = $ePhone; elseif (strlen(preg_replace('/\D/', '', $phone)) < 10) $err['phone'] = 'Не меньше 10 цифр.';
    [$email, $eEmail] = str_field($in, 'email', 120, 0); if ($eEmail) $err['email'] = $eEmail; elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err['email'] = 'Похоже, в e-mail опечатка.';
    [$idea, $eIdea] = str_field($in, 'idea', 1000, 0); if ($eIdea) $err['idea'] = $eIdea;
    if (isset($in['website']) && is_string($in['website']) && trim($in['website']) !== '') $err['form'] = 'Заявка отклонена антиспам-проверкой.';
    $masterId = isset($in['master_id']) ? (int)$in['master_id'] : 0;
    $slotId = isset($in['slot_id']) ? (int)$in['slot_id'] : 0;
    $date = parse_date($in['pref_date'] ?? null);
    if ($masterId < 1) $err['master_id'] = 'Выберите мастера.';
    else { $st = db()->prepare("SELECT id FROM masters WHERE id=? AND active=1"); $st->execute([$masterId]); if (!$st->fetch()) $err['master_id'] = 'Мастер недоступен.'; }
    $slot = null;
    if ($slotId < 1) $err['slot_id'] = 'Выберите время из расписания.';
    else {
        $st = db()->prepare("SELECT s.*, m.active FROM slots s JOIN masters m ON m.id=s.master_id WHERE s.id=?"); $st->execute([$slotId]); $slot = $st->fetch();
        if (!$slot || !(int)$slot['active']) $err['slot_id'] = 'Это время недоступно.';
        elseif ($masterId > 0 && (int)$slot['master_id'] !== $masterId) $err['slot_id'] = 'Это время относится к другому мастеру.';
        else $masterId = (int)$slot['master_id'];
    }
    if (!$date) $err['pref_date'] = 'Укажите дату в формате ГГГГ-ММ-ДД.';
    else {
        if ($date < date('Y-m-d')) $err['pref_date'] = 'Дата не может быть в прошлом.';
        elseif ($slot && (int)date('N', strtotime($date)) !== (int)$slot['weekday']) $err['pref_date'] = 'Дата не совпадает с днём недели окна.';
        elseif ($slot && strtotime($date . ' ' . substr($slot['time_start'], 0, 5)) <= time()) $err['pref_date'] = 'Это время уже прошло.';
    }
    if (empty($in['consent'])) $err['consent'] = 'Нужно согласие на обработку данных.';
    return [$err, ['name' => $name, 'phone' => $phone, 'email' => $email, 'idea' => $idea, 'master_id' => $masterId, 'slot_id' => $slotId, 'pref_date' => $date]];
}
function booking_create(int $userId, array $in): array {
    if ($userId < 1) return [['form' => 'Войдите, чтобы записаться на сеанс.'], 0];
    [$err, $d] = validate_booking($in);
    if ($err) return [$err, 0];
    $nonce = isset($in['nonce']) && is_string($in['nonce']) ? $in['nonce'] : '';
    if ($nonce !== '' && isset($_SESSION['nonce_req'][$nonce])) return [[], (int)$_SESSION['nonce_req'][$nonce]];
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT s.id, s.seats FROM slots s JOIN masters m ON m.id=s.master_id AND m.active=1 WHERE s.id=? FOR UPDATE");
        $st->execute([$d['slot_id']]); $slot = $st->fetch();
        if (!$slot) { $pdo->rollBack(); return [['slot_id' => 'Это время недоступно.'], 0]; }
        $st = $pdo->prepare("SELECT COUNT(*) c FROM requests WHERE slot_id=? AND pref_date=? AND deleted=0 AND status IN ('new','confirmed')");
        $st->execute([$d['slot_id'], $d['pref_date']]);
        if ((int)$st->fetch()['c'] >= (int)$slot['seats']) { $pdo->rollBack(); return [['slot_id' => 'На эту дату мест не осталось.'], 0]; }
        $st = $pdo->prepare("INSERT INTO requests (user_id,master_id,slot_id,name,phone,email,idea,pref_date,status,created_at) VALUES (?,?,?,?,?,?,?,?,'new',NOW())");
        $st->execute([$userId, $d['master_id'], $d['slot_id'], $d['name'], $d['phone'], $d['email'], $d['idea'], $d['pref_date']]);
        $id = (int)$pdo->lastInsertId();
        $pdo->commit();
        if ($nonce !== '') $_SESSION['nonce_req'][$nonce] = $id;
        $_SESSION['last_req'] = $id;
        return [[], $id];
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function request_cancel(int $id, array $actor): array {
    $st = db()->prepare("SELECT user_id,status FROM requests WHERE id=? AND deleted=0"); $st->execute([$id]); $r = $st->fetch();
    if (!$r || ((int)$r['user_id'] !== (int)$actor['id'] && !in_array($actor['role'], ['admin', 'editor'], true))) return [false, 'Заявка не найдена.', ''];
    if (!in_array($r['status'], ['new', 'confirmed'], true)) return [false, 'Эту заявку уже нельзя отменить.', ''];
    db()->prepare("UPDATE requests SET status='canceled' WHERE id=?")->execute([$id]);
    return [true, '', $r['status']];
}
function request_uncancel(int $id, array $actor): array {
    // сервер сам решает статус возврата (только new), prev из запроса игнорируется
    $pdo = db();
    $st = $pdo->prepare("SELECT user_id,status,slot_id,pref_date FROM requests WHERE id=? AND deleted=0"); $st->execute([$id]); $r = $st->fetch();
    if (!$r || ((int)$r['user_id'] !== (int)$actor['id'] && !in_array($actor['role'], ['admin', 'editor'], true))) return [false, 'Заявка не найдена.'];
    if ($r['status'] !== 'canceled') return [false, 'Заявка не была отменена.'];
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT s.seats FROM slots s JOIN masters m ON m.id=s.master_id AND m.active=1 WHERE s.id=? FOR UPDATE"); $st->execute([(int)$r['slot_id']]); $slot = $st->fetch();
        if (!$slot) { $pdo->rollBack(); return [false, 'Это время недоступно.']; }
        $st = $pdo->prepare("SELECT COUNT(*) c FROM requests WHERE slot_id=? AND pref_date=? AND deleted=0 AND status IN ('new','confirmed') AND id<>?"); $st->execute([(int)$r['slot_id'], $r['pref_date'], $id]);
        if ((int)$st->fetch()['c'] >= (int)$slot['seats']) { $pdo->rollBack(); return [false, 'Место уже занято, вернуть нельзя.']; }
        $pdo->prepare("UPDATE requests SET status='new' WHERE id=?")->execute([$id]);
        $pdo->commit();
        return [true, ''];
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}
function request_status_staff(int $id, string $status): array {
    if (!array_key_exists($status, status_map())) return [false, 'Неизвестный статус.'];
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("SELECT slot_id,pref_date,status FROM requests WHERE id=? AND deleted=0 FOR UPDATE"); $st->execute([$id]); $r = $st->fetch();
        if (!$r) { $pdo->rollBack(); return [false, 'Заявка не найдена.']; }
        if (in_array($status, ['new', 'confirmed'], true) && !in_array($r['status'], ['new', 'confirmed'], true)) {
            $st = $pdo->prepare("SELECT s.seats FROM slots s JOIN masters m ON m.id=s.master_id AND m.active=1 WHERE s.id=? FOR UPDATE"); $st->execute([(int)$r['slot_id']]); $slot = $st->fetch();
            $st = $pdo->prepare("SELECT COUNT(*) c FROM requests WHERE slot_id=? AND pref_date=? AND deleted=0 AND status IN ('new','confirmed') AND id<>?"); $st->execute([(int)$r['slot_id'], $r['pref_date'], $id]);
            if (!$slot || (int)$st->fetch()['c'] >= (int)$slot['seats']) { $pdo->rollBack(); return [false, 'На эту дату нет свободного места.']; }
        }
        $pdo->prepare("UPDATE requests SET status=? WHERE id=?")->execute([$status, $id]);
        $pdo->commit();
        return [true, ''];
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(cart()); }
function cart_set(int $id, int $qty): int {
    $c = cart();
    if ($qty <= 0) { unset($c[$id]); $_SESSION['cart'] = $c; return 0; }
    $st = db()->prepare("SELECT stock FROM products WHERE id=? AND active=1"); $st->execute([$id]); $p = $st->fetch();
    if (!$p || (int)$p['stock'] < 1) { unset($c[$id]); $_SESSION['cart'] = $c; return 0; }
    $q = min($qty, (int)$p['stock']);
    $c[$id] = $q; $_SESSION['cart'] = $c; return $q;
}
function cart_items(): array {
    $c = cart(); if (!$c) return [];
    $ph = implode(',', array_fill(0, count($c), '?'));
    $st = db()->prepare("SELECT * FROM products WHERE id IN ($ph) AND active=1 AND stock>0"); $st->execute(array_keys($c));
    $out = [];
    foreach ($st->fetchAll() as $p) { $p['qty'] = min($c[$p['id']], (int)$p['stock']); $p['line'] = $p['qty'] * (int)$p['price']; $out[] = $p; }
    return $out;
}
function cart_total(): int { return array_sum(array_column(cart_items(), 'line')); }
function validate_contact(array $in): array {
    $err = [];
    [$name, $eN] = str_field($in, 'name', 100, 2); if ($eN) $err['name'] = $eN;
    [$phone, $eP] = str_field($in, 'phone', 30, 1); if ($eP) $err['phone'] = $eP; elseif (strlen(preg_replace('/\D/', '', $phone)) < 10) $err['phone'] = 'Не меньше 10 цифр.';
    return [$err, ['name' => $name, 'phone' => $phone]];
}
function checkout_create(?int $userId, array $in): array {
    [$err, $d] = validate_contact($in);
    $items = cart_items();
    if (!$items) $err['form'] = 'Корзина пуста.';
    if ($err) return [$err, 0, 0, ''];
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $total = 0; $locked = [];
        foreach ($items as $i) {
            $st = $pdo->prepare("SELECT id,name,price,stock FROM products WHERE id=? AND active=1 FOR UPDATE"); $st->execute([$i['id']]); $p = $st->fetch();
            if (!$p || (int)$p['stock'] < $i['qty']) { $pdo->rollBack(); return [['form' => 'Товар «' . $i['name'] . '» закончился. Обновите корзину.'], 0, 0, '']; }
            $locked[] = ['id' => (int)$p['id'], 'name' => $p['name'], 'price' => (int)$p['price'], 'qty' => $i['qty']];
            $total += (int)$p['price'] * $i['qty'];
        }
        $st = $pdo->prepare("INSERT INTO orders (user_id,name,phone,total,status,created_at) VALUES (?,?,?,?,'new',NOW())");
        $st->execute([$userId, $d['name'], $d['phone'], $total]);
        $oid = (int)$pdo->lastInsertId();
        $it = $pdo->prepare("INSERT INTO order_items (order_id,product_id,product_name,qty,price) VALUES (?,?,?,?,?)");
        $dec = $pdo->prepare("UPDATE products SET stock=stock-? WHERE id=? AND stock>=?");
        foreach ($locked as $l) {
            $it->execute([$oid, $l['id'], $l['name'], $l['qty'], $l['price']]);
            $dec->execute([$l['qty'], $l['id'], $l['qty']]);
            if ($dec->rowCount() !== 1) { $pdo->rollBack(); return [['form' => 'Недостаточно остатка. Обновите корзину.'], 0, 0, '']; }
        }
        $pdo->commit();
        $_SESSION['cart'] = []; $_SESSION['last_order'] = $oid;
        return [[], $oid, $total, $d['name']];
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
}

function log_visit(): void {
    try {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
        if (strpos($script, '/admin/') !== false || strpos($script, 'api.php') !== false || strpos($script, 'logout.php') !== false) return;
        $day = date('Y-m-d');
        $unique = empty($_SESSION['vd'][$day]) ? 1 : 0;
        $_SESSION['vd'][$day] = 1;
        db()->prepare("INSERT INTO visits (day,path,is_unique,is_demo,ts) VALUES (?,?,?,0,NOW())")->execute([$day, basename($script) ?: 'index.php', $unique]);
    } catch (Throwable $e) { log_write('Счётчик: ' . $e->getMessage()); }
}
function generate_xml(): int {
    $rows = fetch_slots()['rows'];
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<?xml-stylesheet type="text/xsl" href="schedule.xsl"?>' . "\n" . '<schedule studio="KONTUR" updated="' . date('Y-m-d H:i') . '">' . "\n";
    foreach ($rows as $r) {
        $xml .= '  <session id="' . $r['id'] . '" day="' . $r['weekday'] . '" dayName="' . e(wd()[(int)$r['weekday']]) . '"><master>' . e($r['master_name']) . '</master><style>' . e($r['master_style']) . '</style><kind>' . e($r['kind']) . '</kind><start>' . substr($r['time_start'], 0, 5) . '</start><end>' . substr($r['time_end'], 0, 5) . '</end><seats>' . (int)$r['seats'] . '</seats><price>от ' . money($r['price_min']) . '</price></session>' . "\n";
    }
    $xml .= '</schedule>';
    if (!is_dir(ROOT . '/data')) @mkdir(ROOT . '/data', 0775, true);
    $tmp = ROOT . '/data/schedule.xml.tmp';
    file_put_contents($tmp, $xml);
    rename($tmp, ROOT . '/data/schedule.xml');
    return count($rows);
}
function sql_val($v): string { if ($v === null) return 'NULL'; return "'" . str_replace(['\\', "'", "\n", "\r"], ['\\\\', "\\'", '\n', '\r'], (string)$v) . "'"; }
function tables_list(): array { return ['users', 'masters', 'works', 'slots', 'requests', 'products', 'orders', 'order_items', 'news', 'settings', 'visits', 'rate_limits']; }
function make_dump(): string {
    $pdo = db();
    $out = '-- KONTUR SQL dump · ' . date('Y-m-d H:i') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";
    foreach (array_reverse(tables_list()) as $t) $out .= "DROP TABLE IF EXISTS `$t`;\n";
    foreach (tables_list() as $t) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $out .= preg_replace('/\s+/', ' ', $create) . ";\n";
        foreach ($pdo->query("SELECT * FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $r) $out .= "INSERT INTO `$t` VALUES (" . implode(',', array_map('sql_val', $r)) . ");\n";
    }
    return $out . "SET FOREIGN_KEY_CHECKS=1;\n";
}
function restore_dump(string $content): array {
    if (strpos($content, 'KONTUR') === false) return ['ok' => false, 'message' => 'Неизвестный формат дампа.'];
    $pdo = db();
    $tmp = 'kontur_tmp_' . substr(md5(uniqid('', true)), 0, 8);
    $prev = 'kontur_prev_' . date('YmdHis');
    try { $pdo->exec("CREATE DATABASE `$tmp` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); }
    catch (Throwable $e) { return ['ok' => false, 'message' => 'Нет прав на временную базу: ' . $e->getMessage()]; }
    $n = 0; $ins = 0;
    foreach (explode(";\n", $content) as $chunk) {
        $chunk = trim(preg_replace('/^--.*$/m', '', $chunk));
        if ($chunk === '') continue;
        try { $pdo->exec("USE `$tmp`"); $pdo->exec($chunk); $n++; if (stripos($chunk, 'INSERT') === 0) $ins++; }
        catch (Throwable $e) { $pdo->exec("USE `" . DB_NAME . "`"); $pdo->exec("DROP DATABASE `$tmp`"); return ['ok' => false, 'message' => 'Импорт остановлен: ' . $e->getMessage()]; }
    }
    $pdo->exec("USE `$tmp`");
    $verify = [];
    foreach (tables_list() as $t) { try { $verify[$t] = (int)$pdo->query("SELECT COUNT(*) c FROM `$t`")->fetch()['c']; } catch (Throwable $e) { $verify[$t] = -1; } }
    $fk = (int)$pdo->query("SELECT COUNT(*) c FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='$tmp' AND REFERENCED_TABLE_NAME IS NOT NULL")->fetch()['c'];
    $pdo->exec("USE `" . DB_NAME . "`");
    $bad = array_filter($verify, function ($v) { return $v < 0; });
    if ($bad || $fk < 8) { $pdo->exec("DROP DATABASE `$tmp`"); return ['ok' => false, 'message' => 'Дамп неполный: нет обязательных таблиц или связей. Рабочая база не изменена.', 'verify' => $verify]; }
    try {
        $pdo->exec("CREATE DATABASE `$prev` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pairs = [];
        foreach (tables_list() as $t) $pairs[] = "`" . DB_NAME . "`.`$t` TO `$prev`.`$t`";
        foreach (tables_list() as $t) $pairs[] = "`$tmp`.`$t` TO `" . DB_NAME . "`.`$t`";
        $pdo->exec("RENAME TABLE " . implode(', ', $pairs));
        $pdo->exec("DROP DATABASE `$tmp`");
    } catch (Throwable $e) { return ['ok' => false, 'message' => 'Ошибка замены: ' . $e->getMessage() . '. Предыдущая копия: ' . $prev, 'verify' => $verify]; }
    fix_demo_passwords($pdo); settings_all(true); generate_xml();
    return ['ok' => true, 'message' => "Восстановлено: $n операторов, $ins строк. Предыдущая копия сохранена в базе $prev.", 'verify' => $verify];
}
function rate_blocked(string $key): bool {
    $st = db()->prepare("SELECT n,t FROM rate_limits WHERE k=?"); $st->execute([$key]); $r = $st->fetch();
    if (!$r) return false;
    if (time() - (int)$r['t'] > 60) { db()->prepare("DELETE FROM rate_limits WHERE k=?")->execute([$key]); return false; }
    return (int)$r['n'] >= 5;
}
function rate_hit(string $key): void {
    $now = time();
    $st = db()->prepare("SELECT n,t FROM rate_limits WHERE k=?"); $st->execute([$key]); $r = $st->fetch();
    if (!$r || $now - (int)$r['t'] > 60) db()->prepare("REPLACE INTO rate_limits (k,n,t) VALUES (?,1,?)")->execute([$key, $now]);
    else db()->prepare("UPDATE rate_limits SET n=n+1 WHERE k=?")->execute([$key]);
}
function rate_clear(string $key): void { db()->prepare("DELETE FROM rate_limits WHERE k=?")->execute([$key]); }
require_once ROOT . '/includes/art.php';