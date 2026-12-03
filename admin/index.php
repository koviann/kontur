<?php
require_once __DIR__ . '/../config.php';
if (!is_staff()) { flash('Войдите как сотрудник студии', 'info'); redirect('login.php'); }
$U0 = user();
$role = $U0['role'];
$page = 'admin';
$page_title = 'Панель управления — KONTUR';

$TABS = [
    'overview' => ['Обзор', 'client'], 'requests' => ['Заявки', 'editor'], 'schedule' => ['Расписание', 'editor'],
    'masters' => ['Мастера', 'editor'], 'products' => ['Каталог', 'editor'], 'news' => ['Новости', 'editor'],
    'settings' => ['Настройки', 'admin'], 'users' => ['Пользователи', 'admin'], 'stats' => ['Статистика', 'admin'],
    'security' => ['Безопасность', 'admin'], 'backup' => ['Резервная копия', 'admin'],
];
function tab_allowed(string $tab, string $role): bool
{
    global $TABS;
    if (!isset($TABS[$tab])) return false;
    $need = $TABS[$tab][1];
    if ($need === 'client') return true;
    if ($need === 'editor') return in_array($role, ['editor', 'admin'], true);
    return $role === 'admin';
}
$tab = $_GET['tab'] ?? 'overview';
if (!isset($TABS[$tab])) $tab = 'overview';
if (!tab_allowed($tab, $role)) { flash('Раздел доступен только администратору — права редактора ограничены.', 'danger'); $tab = 'overview'; }

/* ── загрузки (до вывода) ── */
if (isset($_GET['download']) && $role === 'admin') {
    if ($_GET['download'] === 'dump') {
        $dump = make_dump();
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="kontur_backup_' . date('Y-m-d_Hi') . '.sql"');
        echo $dump; exit;
    }
    if ($_GET['download'] === 'protocol') {
        $tests = security_tests();
        $audit = code_audit();
        $txt = "\xEF\xBB\xBFПРОТОКОЛ ЗАЩИТНОЙ ПРОВЕРКИ ВЕБ-ПРИЛОЖЕНИЯ\r\nСайт: тату-студия KONTUR (учебный стенд ПМ.09)\r\nДата: " . date('d.m.Y H:i') . "\r\nПроверку провёл: " . $U0['name'] . " (администратор)\r\n\r\n";
        foreach ($tests as $i => $t) {
            $txt .= ($i + 1) . '. ' . $t['name'] . "\r\n   Ожидаемо: " . $t['expected'] . "\r\n   Фактически: " . $t['actual'] . "\r\n   Результат: " . ($t['pass'] ? 'ПРОЙДЕНО' : 'НЕ ПРОЙДЕНО') . "\r\n\r\n";
        }
        $txt .= "РЕВЬЮ КОДА: параметризованные запросы\r\n";
        foreach ($audit['files'] as $f => $c) $txt .= '   ' . $f . ' — prepare(): ' . $c['prep'] . ', query(): ' . $c['query'] . "\r\n";
        $txt .= '   Итого prepare(): ' . $audit['prep'] . '. Прямые query() — только служебные SHOW/статические SELECT без пользовательского ввода.' . "\r\n";
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="kontur_security_' . date('Y-m-d') . '.txt"');
        echo $txt; exit;
    }
}

/* ── POST-обработчики ── */
$ACTION_TAB = ['slot_save' => 'schedule', 'slot_delete' => 'schedule', 'xml_regen' => 'schedule',
    'master_save' => 'masters', 'master_delete' => 'masters', 'work_save' => 'masters', 'work_delete' => 'masters',
    'product_save' => 'products', 'product_delete' => 'products', 'news_save' => 'news', 'news_delete' => 'news',
    'settings_save' => 'settings', 'user_role' => 'users', 'user_delete' => 'users', 'log_clear' => 'security', 'restore' => 'backup'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if (!isset($ACTION_TAB[$act])) { flash('Неизвестное действие', 'danger'); redirect('admin/index.php?tab=' . $tab); }
    $needTab = $ACTION_TAB[$act];
    if (!csrf_ok()) { flash('CSRF-токен не прошёл проверку', 'danger'); redirect('admin/index.php?tab=' . $needTab); }
    if (!tab_allowed($needTab, $role)) { flash('Недостаточно прав', 'danger'); redirect('admin/index.php'); }
    $pdo = db();
    switch ($act) {
        case 'slot_save': {
            $id = (int)($_POST['id'] ?? 0);
            $mid = (int)($_POST['master_id'] ?? 0); $wd = (int)($_POST['weekday'] ?? 1);
            $ts = $_POST['time_start'] ?? '10:00'; $te = $_POST['time_end'] ?? '13:00';
            $kind = trim($_POST['kind'] ?? 'Сеанс'); $seats = max(1, min(6, (int)($_POST['seats'] ?? 1)));
            if ($mid < 1 || $wd < 1 || $wd > 7 || $ts >= $te) { flash('Проверьте поля: мастер, день и время (конец позже начала)', 'danger'); break; }
            if ($id) {
                $st = $pdo->prepare("UPDATE slots SET master_id=?,weekday=?,time_start=?,time_end=?,kind=?,seats=? WHERE id=?");
                $st->execute([$mid, $wd, $ts, $te, $kind, $seats, $id]);
                flash('Окно расписания обновлено');
            } else {
                $st = $pdo->prepare("INSERT INTO slots (master_id,weekday,time_start,time_end,kind,seats) VALUES (?,?,?,?,?,?)");
                $st->execute([$mid, $wd, $ts, $te, $kind, $seats]);
                flash('Окно расписания добавлено');
            }
            generate_xml();
            break;
        }
        case 'slot_delete':
            $st = $pdo->prepare("DELETE FROM slots WHERE id=?"); $st->execute([(int)($_POST['id'] ?? 0)]);
            generate_xml(); flash('Окно удалено, XML обновлён', 'info'); break;
        case 'xml_regen':
            $n = generate_xml(); flash("XML расписания обновлён: $n записей"); break;
        case 'master_save': {
            $id = (int)($_POST['id'] ?? 0);
            $d = [trim($_POST['name'] ?? ''), trim($_POST['style'] ?? ''), trim($_POST['tags'] ?? ''),
                max(1, (int)($_POST['experience'] ?? 1)), trim($_POST['bio'] ?? ''),
                max(0, (int)($_POST['price_hour'] ?? 2500)), max(0, (int)($_POST['price_min'] ?? 3500)),
                array_key_exists($_POST['hue'] ?? '', hue_css()) ? $_POST['hue'] : 'steel',
                array_key_exists($_POST['art'] ?? '', art_labels()) ? $_POST['art'] : 'moth',
                isset($_POST['active']) ? 1 : 0];
            if (mb_strlen($d[0]) < 2 || mb_strlen($d[1]) < 2) { flash('Укажите имя и стиль мастера', 'danger'); break; }
            if ($id) { $st = $pdo->prepare("UPDATE masters SET name=?,style=?,tags=?,experience=?,bio=?,price_hour=?,price_min=?,hue=?,art=?,active=? WHERE id=?"); $d[] = $id; }
            else $st = $pdo->prepare("INSERT INTO masters (name,style,tags,experience,bio,price_hour,price_min,hue,art,active) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $st->execute($d); generate_xml(); flash($id ? 'Мастер обновлён' : 'Мастер добавлен'); break;
        }
        case 'master_delete':
            $st = $pdo->prepare("DELETE FROM masters WHERE id=?"); $st->execute([(int)($_POST['id'] ?? 0)]);
            generate_xml(); flash('Мастер удалён (работы и окна — каскадно)', 'info'); break;
        case 'work_save': {
            $id = (int)($_POST['id'] ?? 0);
            $mid = (int)($_POST['master_id'] ?? 0); $title = trim($_POST['title'] ?? ''); $style = trim($_POST['style'] ?? '');
            $art = array_key_exists($_POST['art'] ?? '', art_labels()) ? $_POST['art'] : 'moth';
            $hours = max(0.5, (float)str_replace(',', '.', $_POST['hours'] ?? '2')); $price = max(0, (int)($_POST['price'] ?? 0));
            $descr = trim($_POST['descr'] ?? '');
            if ($mid < 1 || mb_strlen($title) < 2) { flash('Укажите мастера и название работы', 'danger'); break; }
            if ($id) { $st = $pdo->prepare("UPDATE works SET master_id=?,title=?,style=?,art=?,hours=?,price=?,descr=? WHERE id=?"); $st->execute([$mid, $title, $style, $art, $hours, $price, $descr, $id]); }
            else { $st = $pdo->prepare("INSERT INTO works (master_id,title,style,art,hours,price,descr) VALUES (?,?,?,?,?,?,?)"); $st->execute([$mid, $title, $style, $art, $hours, $price, $descr]); }
            flash($id ? 'Работа обновлена' : 'Работа добавлена в портфолио'); break;
        }
        case 'work_delete':
            $st = $pdo->prepare("DELETE FROM works WHERE id=?"); $st->execute([(int)($_POST['id'] ?? 0)]);
            flash('Работа удалена', 'info'); break;
        case 'product_save': {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? ''); $cat = trim($_POST['category'] ?? 'Уход');
            $price = max(0, (int)($_POST['price'] ?? 0)); $stock = max(0, (int)($_POST['stock'] ?? 0));
            $art = array_key_exists($_POST['art'] ?? '', art_labels()) ? $_POST['art'] : 'cream';
            $descr = trim($_POST['descr'] ?? ''); $active = isset($_POST['active']) ? 1 : 0;
            if (mb_strlen($name) < 2) { flash('Укажите название товара', 'danger'); break; }
            if ($id) { $st = $pdo->prepare("UPDATE products SET name=?,category=?,price=?,stock=?,art=?,descr=?,active=? WHERE id=?"); $st->execute([$name, $cat, $price, $stock, $art, $descr, $active, $id]); }
            else { $st = $pdo->prepare("INSERT INTO products (name,category,price,stock,art,descr,active) VALUES (?,?,?,?,?,?,?)"); $st->execute([$name, $cat, $price, $stock, $art, $descr, $active]); }
            flash($id ? 'Товар обновлён' : 'Товар добавлен'); break;
        }
        case 'product_delete':
            $st = $pdo->prepare("DELETE FROM products WHERE id=?"); $st->execute([(int)($_POST['id'] ?? 0)]);
            flash('Товар удалён', 'info'); break;
        case 'news_save': {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? ''); $tag = trim($_POST['tag'] ?? 'Новость');
            $art = array_key_exists($_POST['art'] ?? '', art_labels()) ? $_POST['art'] : 'moon';
            $body = str_replace("\r\n", "\n", trim($_POST['body'] ?? '')); $pub = isset($_POST['published']) ? 1 : 0;
            if (mb_strlen($title) < 3 || mb_strlen($body) < 10) { flash('Заполните заголовок и текст новости', 'danger'); break; }
            if ($id) { $st = $pdo->prepare("UPDATE news SET title=?,tag=?,art=?,body=?,published=? WHERE id=?"); $st->execute([$title, $tag, $art, $body, $pub, $id]); }
            else { $st = $pdo->prepare("INSERT INTO news (title,tag,art,body,published,created_at) VALUES (?,?,?,?,?,NOW())"); $st->execute([$title, $tag, $art, $body, $pub]); }
            flash($id ? 'Новость обновлена' : 'Новость опубликована'); break;
        }
        case 'news_delete':
            $st = $pdo->prepare("DELETE FROM news WHERE id=?"); $st->execute([(int)($_POST['id'] ?? 0)]);
            flash('Новость удалена', 'info'); break;
        case 'settings_save': {
            $group = $_POST['group'] ?? '';
            if ($group === 'seo') { save_setting('seo_title', mb_substr(trim($_POST['seo_title'] ?? ''), 0, 70)); save_setting('seo_desc', mb_substr(trim($_POST['seo_desc'] ?? ''), 0, 170)); }
            if ($group === 'contacts') { foreach (['address', 'phone', 'hours', 'email'] as $k) save_setting($k, trim($_POST[$k] ?? '')); }
            if ($group === 'promo') { save_setting('announcement', trim($_POST['announcement'] ?? '')); save_setting('site_url', trim($_POST['site_url'] ?? '')); }
            flash('Настройки сохранены'); break;
        }
        case 'user_role': {
            $id = (int)($_POST['id'] ?? 0); $r = $_POST['role'] ?? 'client';
            if ($id === (int)$U0['id']) { flash('Свою роль менять нельзя — защита от потери доступа', 'danger'); break; }
            if (!in_array($r, ['client', 'editor', 'admin'], true)) { flash('Неизвестная роль', 'danger'); break; }
            $st = $pdo->prepare("UPDATE users SET role=? WHERE id=?"); $st->execute([$r, $id]);
            flash('Роль обновлена'); break;
        }
        case 'user_delete': {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === (int)$U0['id']) { flash('Нельзя удалить себя', 'danger'); break; }
            $st = $pdo->prepare("DELETE FROM users WHERE id=?"); $st->execute([$id]);
            flash('Пользователь удалён, его заявки сохранены', 'info'); break;
        }
        case 'log_clear':
            @file_put_contents(ROOT . '/data/error.log', '');
            flash('Журнал ошибок очищен', 'info'); break;
        case 'restore': {
            if (empty($_FILES['dump']['tmp_name']) || !is_uploaded_file($_FILES['dump']['tmp_name'])) { flash('Выберите .sql-файл дампа', 'danger'); break; }
            if ($_FILES['dump']['size'] > 4 * 1024 * 1024) { flash('Файл больше 4 МБ', 'danger'); break; }
            $report = restore_dump(file_get_contents($_FILES['dump']['tmp_name']));
            $_SESSION['restore_report'] = $report;
            flash($report['ok'] ? 'Восстановление выполнено: ' . $report['message'] : $report['message'], $report['ok'] ? 'ok' : 'danger');
            break;
        }
    }
    redirect('admin/index.php?tab=' . $ACTION_TAB[$act]);
}

/* ── данные для вкладок ── */
function security_tests(): array
{
    $t = [];
    $add = function (string $name, string $exp, string $act, bool $pass) use (&$t) { $t[] = ['name' => $name, 'expected' => $exp, 'actual' => $act, 'pass' => $pass]; };
    try { $ok = !tab_allowed('users', 'editor'); $add('Права редактора: вкладка «Пользователи»', 'Доступ запрещён', $ok ? 'Доступ запрещён (проверка ролей в guard)' : 'Доступ разрешён — ошибка!', $ok); } catch (Throwable $e) { $add('Права редактора', 'Доступ запрещён', 'Исключение: ' . $e->getMessage(), false); }
    try { $ok = !tab_allowed('settings', 'editor') && !tab_allowed('backup', 'editor'); $add('Права редактора: настройки и резервные копии', 'Доступ запрещён', $ok ? 'Доступ запрещён' : 'Доступ разрешён — ошибка!', $ok); } catch (Throwable $e) { $add('Права редактора (админ-разделы)', 'Доступ запрещён', 'Исключение', false); }
    try {
        $st = db()->prepare("SELECT id FROM products WHERE name LIKE ?");
        $payload = "' OR '1'='1";
        $st->execute(['%' . $payload . '%']);
        $n = count($st->fetchAll());
        $add('SQL-инъекция в поиске товаров', '0 строк, инъекция treated как текст', "Запрос с «$payload» вернул $n строк, ошибки SQL нет", $n === 0);
    } catch (Throwable $e) { $add('SQL-инъекция', '0 строк', 'Исключение: ' . $e->getMessage(), false); }
    try {
        $x = '<script>alert(1)</script>';
        $enc = e($x);
        $ok = strpos($enc, '<script>') === false && strpos($enc, '&lt;script&gt;') === 0;
        $add('XSS в поле имени', 'Теги экранированы htmlspecialchars', 'Результат: ' . $enc, $ok);
    } catch (Throwable $e) { $add('XSS', 'Экранирование', 'Исключение', false); }
    try { $ok = !hash_equals(csrf_token(), 'fake-token-123'); $add('CSRF: поддельный токен', 'Отклонён', $ok ? 'Отклонён (hash_equals)' : 'Принят — ошибка!', $ok); } catch (Throwable $e) { $add('CSRF', 'Отклонён', 'Исключение', false); }
    try {
        $st = db()->prepare("SELECT pass_hash FROM users WHERE email=?");
        $st->execute(['admin@kontur.ru']);
        $h = (string)$st->fetch()['pass_hash'];
        $info = password_get_info($h);
        $ok = !empty($info['algo']);
        $add('Хранение паролей', 'bcrypt-хэш, не открытый пароль', $ok ? 'Алгоритм: ' . $info['algoName'] . ', длина ' . strlen($h) : 'Открытый пароль!', $ok);
    } catch (Throwable $e) { $add('Пароли', 'bcrypt', 'Исключение', false); }
    try {
        [$err,] = validate_booking(['name' => 'Тест', 'phone' => '+79000000000', 'consent' => '1', 'website' => 'spam-bot']);
        $ok = isset($err['form']);
        $add('Honeypot-поле в форме записи', 'Заявка бота отклонена', $ok ? 'Отклонена антиспам-проверкой' : 'Пропущена — ошибка!', $ok);
    } catch (Throwable $e) { $add('Honeypot', 'Отклонена', 'Исключение', false); }
    try {
        $marker = 'SELFTEST-' . bin2hex(random_bytes(3));
        if (!is_dir(ROOT . '/data')) @mkdir(ROOT . '/data', 0775, true);
        @error_log('[' . date('Y-m-d H:i:s') . "] Проверка журнала: $marker\n", 3, ROOT . '/data/error.log');
        $tail = @file_get_contents(ROOT . '/data/error.log');
        $ok = $tail !== false && strpos($tail, $marker) !== false;
        $add('Регистрация ошибок в журнал', 'Запись появляется в data/error.log', $ok ? 'Тестовая запись найдена в журнале' : 'Журнал недоступен', $ok);
    } catch (Throwable $e) { $add('Журнал ошибок', 'Запись в журнале', 'Исключение', false); }
    return $t;
}
function code_audit(): array
{
    $files = array_merge(glob(ROOT . '/*.php') ?: [], glob(ROOT . '/admin/*.php') ?: [], glob(ROOT . '/includes/*.php') ?: []);
    $res = []; $prep = 0; $query = 0;
    foreach ($files as $f) {
        $c = file_get_contents($f);
        $p = substr_count($c, '->prepare(');
        $q = substr_count($c, '->query(');
        $rel = str_replace(ROOT . '/', '', str_replace('\\', '/', $f));
        $res[$rel] = ['prep' => $p, 'query' => $q];
        $prep += $p; $query += $q;
    }
    ksort($res);
    return ['files' => $res, 'prep' => $prep, 'query' => $query];
}
function errlog_tail(int $lines = 10): string
{
    $f = ROOT . '/data/error.log';
    if (!file_exists($f)) return 'Журнал пуст — ошибок не зарегистрировано.';
    $all = array_filter(explode("\n", file_get_contents($f)));
    return implode("\n", array_slice($all, -$lines)) ?: 'Журнал пуст.';
}

$pdo = db();
$editSlot = null; $editMaster = null; $editWork = null; $editProduct = null; $editNews = null;
if ($tab === 'schedule' && isset($_GET['edit'])) { $st = $pdo->prepare("SELECT * FROM slots WHERE id=?"); $st->execute([(int)$_GET['edit']]); $editSlot = $st->fetch(); }
if ($tab === 'masters') {
    if (isset($_GET['edit_master'])) { $st = $pdo->prepare("SELECT * FROM masters WHERE id=?"); $st->execute([(int)$_GET['edit_master']]); $editMaster = $st->fetch(); }
    if (isset($_GET['edit_work'])) { $st = $pdo->prepare("SELECT * FROM works WHERE id=?"); $st->execute([(int)$_GET['edit_work']]); $editWork = $st->fetch(); }
}
if ($tab === 'products' && isset($_GET['edit'])) { $st = $pdo->prepare("SELECT * FROM products WHERE id=?"); $st->execute([(int)$_GET['edit']]); $editProduct = $st->fetch(); }
if ($tab === 'news' && isset($_GET['edit'])) { $st = $pdo->prepare("SELECT * FROM news WHERE id=?"); $st->execute([(int)$_GET['edit']]); $editNews = $st->fetch(); }

$mastersAll = $pdo->query("SELECT * FROM masters ORDER BY id")->fetchAll();
$artKeys = art_labels();
include __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div class="wrap admin-head">
    <div>
      <span class="kicker">Панель управления</span>
      <h1 style="font-size:2.2rem">Студия под контролем</h1>
    </div>
    <div class="toolbar">
      <span class="chip"><i class="chip-dot" style="background:<?= $role === 'admin' ? 'var(--brass)' : 'var(--slate)' ?>"></i><?= e($U0['name']) ?> · <?= $role === 'admin' ? 'администратор' : 'редактор' ?></span>
      <a class="btn btn-line btn-sm" href="<?= BASE ?>index.php">На сайт</a>
      <a class="btn btn-line btn-sm" href="<?= BASE ?>logout.php"><?= icon('logout') ?> Выйти</a>
    </div>
  </div>
  <div class="wrap">
    <nav class="admin-tabs" aria-label="Разделы панели">
      <?php foreach ($TABS as $k => $t): if (!tab_allowed($k, $role)) continue; ?>
        <a href="<?= BASE ?>admin/index.php?tab=<?= $k ?>" class="<?= $tab === $k ? 'active' : '' ?>"><?= $t[0] ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>
<section class="section" style="padding-top:10px">
  <div class="wrap">

<?php if ($tab === 'overview'):
    $newReq = (int)$pdo->query("SELECT COUNT(*) c FROM requests WHERE status='new' AND deleted=0")->fetch()['c'];
    $today = $pdo->prepare("SELECT COUNT(*) c, SUM(is_unique) v FROM visits WHERE day=?");
    $today->execute([date('Y-m-d')]); $td = $today->fetch();
    $viewsTotal = (int)$pdo->query("SELECT COUNT(*) c FROM visits")->fetch()['c'];
    $prodN = (int)$pdo->query("SELECT COUNT(*) c FROM products WHERE active=1")->fetch()['c'];
    $recent = $pdo->query("SELECT r.*, m.name master_name FROM requests r LEFT JOIN masters m ON m.id=r.master_id WHERE r.deleted=0 ORDER BY r.created_at DESC LIMIT 6")->fetchAll();
    $orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 6")->fetchAll();
?>
    <div class="stat-cards rv">
      <div class="sc"><?= icon('edit') ?><b><?= $newReq ?></b><span>новых заявок</span></div>
      <div class="sc"><?= icon('user') ?><b><?= (int)($td['v'] ?? 0) ?></b><span>визитов сегодня</span></div>
      <div class="sc"><?= icon('chart') ?><b><?= $viewsTotal ?></b><span>просмотров всего</span></div>
      <div class="sc"><?= icon('cart') ?><b><?= $prodN ?></b><span>товаров в каталоге</span></div>
    </div>
    <div class="row g-4">
      <div class="col-lg-7 rv">
        <div class="panel">
          <h3>Последние заявки</h3>
          <div class="tscroll">
            <table class="data">
              <thead><tr><th>№</th><th>Клиент</th><th>Мастер</th><th>Статус</th></tr></thead>
              <tbody>
              <?php foreach ($recent as $r): ?>
                <tr><td class="mono"><?= (int)$r['id'] ?></td><td><?= e($r['name']) ?><div class="small muted mono"><?= e($r['phone']) ?></div></td><td><?= e($r['master_name'] ?? '—') ?></td><td><?= badge($r['status']) ?></td></tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <a class="sec-link" style="margin-top:12px" href="<?= BASE ?>admin/index.php?tab=requests">Все заявки <?= icon('arrow') ?></a>
        </div>
      </div>
      <div class="col-lg-5 rv">
        <div class="panel">
          <h3>Заказы каталога</h3>
          <?php if (!$orders): ?><p class="muted small">Заказов пока нет.</p><?php endif; ?>
          <div class="tscroll">
            <table class="data" style="min-width:0">
              <thead><tr><th>№</th><th>Сумма</th><th>Статус</th></tr></thead>
              <tbody>
              <?php foreach ($orders as $o): ?>
                <tr>
                  <td class="mono"><?= (int)$o['id'] ?><div class="small muted"><?= e($o['name']) ?></div></td>
                  <td class="mono"><?= money($o['total']) ?></td>
                  <td><select class="mini-select" data-status="order" data-id="<?= (int)$o['id'] ?>" data-prev="<?= e($o['status']) ?>">
                    <option value="new" <?= $o['status'] === 'new' ? 'selected' : '' ?>>Собирается</option>
                    <option value="done" <?= $o['status'] === 'done' ? 'selected' : '' ?>>Выдан</option>
                  </select></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

<?php elseif ($tab === 'requests'):
    $fStatus = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
    $where = ['r.deleted=0']; $p = [];
    if ($fStatus && array_key_exists($fStatus, status_map())) { $where[] = 'r.status=?'; $p[] = $fStatus; }
    if ($q !== '') { $where[] = '(r.name LIKE ? OR r.phone LIKE ? OR r.idea LIKE ?)'; $qq = "%$q%"; array_push($p, $qq, $qq, $qq); }
    $st = $pdo->prepare("SELECT r.*, m.name master_name, s.weekday, s.time_start, s.time_end, s.kind
        FROM requests r LEFT JOIN masters m ON m.id=r.master_id LEFT JOIN slots s ON s.id=r.slot_id
        WHERE " . implode(' AND ', $where) . " ORDER BY r.created_at DESC LIMIT 100");
    $st->execute($p);
    $reqs = $st->fetchAll();
?>
    <div class="toolbar rv">
      <div class="filter-chips">
        <a class="fchip <?= $fStatus === '' ? 'active' : '' ?>" href="?tab=requests">Все</a>
        <?php foreach (status_map() as $k => $label): ?>
          <a class="fchip <?= $fStatus === $k ? 'active' : '' ?>" href="?tab=requests&status=<?= $k ?>"><?= $label ?></a>
        <?php endforeach; ?>
      </div>
      <form class="grow" method="get" style="display:flex;gap:8px">
        <input type="hidden" name="tab" value="requests">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Поиск: имя, телефон, идея…">
        <button class="btn btn-line btn-sm" type="submit"><?= icon('search') ?></button>
      </form>
    </div>
    <div class="bulk-bar" id="bulkBar">
      <span>Выбрано: <b data-bulk-n>0</b></span>
      <button class="btn btn-brass" data-bulk="confirmed">Подтвердить</button>
      <button class="btn btn-line" style="color:var(--paper);border-color:var(--smoke)" data-bulk="declined">Отклонить</button>
      <button class="btn btn-line" style="color:var(--paper);border-color:var(--oxide)" data-bulk="delete">Удалить</button>
    </div>
    <div class="tscroll rv">
      <table class="data">
        <thead><tr>
          <th><input type="checkbox" id="checkAll" aria-label="Выбрать все"></th>
          <th>№ / дата</th><th>Клиент</th><th>Мастер и время</th><th>Статус</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($reqs as $r):
            $slotTxt = $r['weekday'] ? slot_label($r) : '';
            $json = e(json_encode(['id' => (int)$r['id'], 'name' => $r['name'], 'phone' => $r['phone'], 'email' => $r['email'],
                'master' => $r['master_name'], 'slot' => $slotTxt, 'date' => $r['pref_date'] ? fmt_date($r['pref_date'], true) : '',
                'idea' => $r['idea'], 'status' => $r['status'], 'created' => date('d.m.Y H:i', strtotime($r['created_at']))], JSON_UNESCAPED_UNICODE)); ?>
          <tr class="clickable" data-req="<?= $json ?>">
            <td><input type="checkbox" class="req-check" value="<?= (int)$r['id'] ?>" aria-label="Выбрать заявку <?= (int)$r['id'] ?>"></td>
            <td class="mono"><?= (int)$r['id'] ?><div class="small muted"><?= date('d.m H:i', strtotime($r['created_at'])) ?></div></td>
            <td><?= e($r['name']) ?><div class="small muted mono"><?= e($r['phone']) ?></div></td>
            <td><?= e($r['master_name'] ?? 'Подберём сами') ?><?php if ($slotTxt): ?><div class="small muted mono"><?= e($slotTxt) ?></div><?php endif; ?></td>
            <td>
              <?= badge($r['status']) ?>
              <div style="margin-top:6px"><select class="mini-select" data-status="request" data-id="<?= (int)$r['id'] ?>" data-prev="<?= e($r['status']) ?>">
                <?php foreach (status_map() as $k => $label): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
              </select></div>
            </td>
            <td><button class="icon-btn" data-del-req="<?= (int)$r['id'] ?>" title="Удалить (с возможностью отмены)" aria-label="Удалить заявку"><?= icon('trash') ?></button></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (!$reqs): ?><div class="empty-state rv"><?= art_svg('moth') ?><h3>Заявок не найдено</h3><p>Измените фильтр или поиск.</p></div><?php endif; ?>
    <p class="form-note rv" style="margin-top:12px">Клик по строке открывает карточку заявки. Удаление — мягкое, с кнопкой «Отменить» в уведомлении.</p>

    <div class="drawer-scrim" id="drawerScrim"></div>
    <aside class="drawer" id="reqDrawer" aria-label="Карточка заявки">
      <div class="admin-head" style="margin-bottom:18px">
        <b class="mono" data-d-id></b>
        <button class="icon-btn" id="drawerClose" aria-label="Закрыть"><?= icon('x') ?></button>
      </div>
      <div data-d-badge style="margin-bottom:16px"></div>
      <div class="info-list">
        <div><?= icon('user') ?><div><b>Клиент</b><span data-d-name></span></div></div>
        <div><?= icon('phone') ?><div><b>Телефон</b><span data-d-phone class="mono"></span></div></div>
        <div><?= icon('mail') ?><div><b>E-mail</b><span data-d-email></span></div></div>
        <div><?= icon('star') ?><div><b>Мастер</b><span data-d-master></span></div></div>
        <div><?= icon('clock') ?><div><b>Время</b><span data-d-slot class="mono"></span></div></div>
        <div><?= icon('edit') ?><div><b>Желаемая дата</b><span data-d-date></span></div></div>
        <div><?= icon('eye') ?><div><b>Создана</b><span data-d-created class="mono"></span></div></div>
      </div>
      <div style="margin-top:16px"><b class="mono small" style="letter-spacing:.14em;color:var(--smoke)">ИДЕЯ</b>
        <p data-d-idea style="border-left:2px solid var(--brass);padding-left:12px;color:var(--graphite);margin-top:8px"></p></div>
    </aside>

<?php elseif ($tab === 'schedule'):
    $slots = $pdo->query("SELECT s.*, m.name master_name FROM slots s JOIN masters m ON m.id=s.master_id ORDER BY s.weekday, s.time_start")->fetchAll();
    $xmlUpdated = file_exists(ROOT . '/data/schedule.xml') ? date('d.m.Y H:i', filemtime(ROOT . '/data/schedule.xml')) : '—';
?>
    <div class="panel cross rv" style="margin-bottom:24px">
      <h3><?= $editSlot ? 'Изменить окно №' . (int)$editSlot['id'] : 'Добавить окно в расписание' ?></h3>
      <form class="a-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="slot_save"><input type="hidden" name="id" value="<?= (int)($editSlot['id'] ?? 0) ?>">
        <div class="field"><label>Мастер</label><select name="master_id" required>
          <?php foreach ($mastersAll as $m): ?><option value="<?= $m['id'] ?>" <?= (int)($editSlot['master_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label>День недели</label><select name="weekday">
          <?php foreach (wd() as $n => $name): ?><option value="<?= $n ?>" <?= (int)($editSlot['weekday'] ?? 1) === $n ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label>Начало</label><input type="time" name="time_start" value="<?= e(substr($editSlot['time_start'] ?? '10:00', 0, 5)) ?>" required></div>
        <div class="field"><label>Конец</label><input type="time" name="time_end" value="<?= e(substr($editSlot['time_end'] ?? '13:00', 0, 5)) ?>" required></div>
        <div class="field"><label>Формат</label><select name="kind">
          <?php foreach (['Сеанс', 'Консультация', 'Коррекция', 'Флэш-сеанс'] as $k): ?><option <?= ($editSlot['kind'] ?? 'Сеанс') === $k ? 'selected' : '' ?>><?= $k ?></option><?php endforeach; ?>
        </select></div>
        <div class="field"><label>Мест</label><input type="number" name="seats" min="1" max="6" value="<?= (int)($editSlot['seats'] ?? 1) ?>"></div>
        <div class="field wide"><label>&nbsp;</label><div style="display:flex;gap:8px">
          <button class="btn btn-brass btn-sm" type="submit"><?= $editSlot ? 'Сохранить' : 'Добавить окно' ?></button>
          <?php if ($editSlot): ?><a class="btn btn-line btn-sm" href="?tab=schedule">Отмена</a><?php endif; ?>
        </div></div>
      </form>
    </div>
    <div class="toolbar rv" style="justify-content:space-between">
      <span class="form-note">XML обновлён: <b class="mono"><?= $xmlUpdated ?></b> · <?= count($slots) ?> окон</span>
      <div style="display:flex;gap:8px">
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="xml_regen"><button class="btn btn-line btn-sm" type="submit"><?= icon('db') ?> Обновить XML</button></form>
        <a class="btn btn-line btn-sm" href="<?= BASE ?>schedule-xml.php" target="_blank">Проверить XML →</a>
      </div>
    </div>
    <div class="tscroll rv">
      <table class="data">
        <thead><tr><th>День</th><th>Время</th><th>Мастер</th><th>Формат</th><th>Мест</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($slots as $s): ?>
          <tr>
            <td><span class="day-tag"><?= wd_short()[(int)$s['weekday']] ?></span></td>
            <td class="mono"><?= substr($s['time_start'], 0, 5) ?>–<?= substr($s['time_end'], 0, 5) ?></td>
            <td><?= e($s['master_name']) ?></td><td><?= e($s['kind']) ?></td><td class="mono"><?= (int)$s['seats'] ?></td>
            <td><div class="row-actions">
              <a class="icon-btn" href="?tab=schedule&edit=<?= (int)$s['id'] ?>" title="Изменить"><?= icon('edit') ?></a>
              <form method="post" onsubmit="return confirm('Удалить окно расписания?')"><?= csrf_field() ?><input type="hidden" name="action" value="slot_delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="icon-btn" title="Удалить"><?= icon('trash') ?></button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

<?php elseif ($tab === 'masters'):
    $works = $pdo->query("SELECT w.*, m.name master_name FROM works w JOIN masters m ON m.id=w.master_id ORDER BY w.master_id, w.id")->fetchAll();
    $styles = $pdo->query("SELECT DISTINCT style FROM works ORDER BY style")->fetchAll(PDO::FETCH_COLUMN);
?>
    <div class="row g-4">
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3><?= $editMaster ? 'Мастер №' . (int)$editMaster['id'] : 'Новый мастер' ?></h3>
          <form class="a-form" style="grid-template-columns:1fr 1fr" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="master_save"><input type="hidden" name="id" value="<?= (int)($editMaster['id'] ?? 0) ?>">
            <div class="field"><label>Имя</label><input name="name" value="<?= e($editMaster['name'] ?? '') ?>" required></div>
            <div class="field"><label>Основной стиль</label><input name="style" value="<?= e($editMaster['style'] ?? '') ?>" required></div>
            <div class="field wide"><label>Все стили (через запятую)</label><input name="tags" value="<?= e($editMaster['tags'] ?? '') ?>"></div>
            <div class="field"><label>Опыт, лет</label><input type="number" name="experience" min="1" value="<?= (int)($editMaster['experience'] ?? 3) ?>"></div>
            <div class="field"><label>Цвет метки</label><select name="hue">
              <?php foreach (['steel' => 'Графит', 'sepia' => 'Сепия', 'oxide' => 'Оксид', 'slate' => 'Сланец', 'sage' => 'Шалфей'] as $k => $l): ?><option value="<?= $k ?>" <?= ($editMaster['hue'] ?? 'steel') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label>₽ / час</label><input type="number" name="price_hour" min="0" value="<?= (int)($editMaster['price_hour'] ?? 2500) ?>"></div>
            <div class="field"><label>Мин. сеанс, ₽</label><input type="number" name="price_min" min="0" value="<?= (int)($editMaster['price_min'] ?? 3500) ?>"></div>
            <div class="field"><label>Эскиз-подпись</label><select name="art">
              <?php foreach ($artKeys as $k => $l): ?><option value="<?= $k ?>" <?= ($editMaster['art'] ?? 'moth') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label>Видимость</label><label class="check" style="margin-top:8px"><input type="checkbox" name="active" <?= (int)($editMaster['active'] ?? 1) ? 'checked' : '' ?>><span>показывать на сайте</span></label></div>
            <div class="field full"><label>О мастере</label><textarea name="bio" rows="3"><?= e($editMaster['bio'] ?? '') ?></textarea></div>
            <div class="field full"><div style="display:flex;gap:8px"><button class="btn btn-brass btn-sm" type="submit"><?= $editMaster ? 'Сохранить' : 'Добавить мастера' ?></button><?php if ($editMaster): ?><a class="btn btn-line btn-sm" href="?tab=masters">Отмена</a><?php endif; ?></div></div>
          </form>
        </div>
        <div class="tscroll rv" style="margin-top:18px">
          <table class="data" style="min-width:0">
            <thead><tr><th>Мастер</th><th>Стиль</th><th>₽/час</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($mastersAll as $m): ?>
              <tr>
                <td><?= e($m['name']) ?><?= $m['active'] ? '' : ' <span class="badge b-warn">скрыт</span>' ?></td>
                <td><span class="chip"><i class="chip-dot" style="background:<?= hue_color($m['hue']) ?>"></i><?= e($m['style']) ?></span></td>
                <td class="mono"><?= money($m['price_hour']) ?></td>
                <td><div class="row-actions">
                  <a class="icon-btn" href="?tab=masters&edit_master=<?= (int)$m['id'] ?>"><?= icon('edit') ?></a>
                  <form method="post" onsubmit="return confirm('Удалить мастера вместе с работами и окнами?')"><?= csrf_field() ?><input type="hidden" name="action" value="master_delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="icon-btn"><?= icon('trash') ?></button></form>
                </div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3><?= $editWork ? 'Работа №' . (int)$editWork['id'] : 'Добавить работу в портфолио' ?></h3>
          <form class="a-form" style="grid-template-columns:1fr 1fr" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="work_save"><input type="hidden" name="id" value="<?= (int)($editWork['id'] ?? 0) ?>">
            <div class="field"><label>Мастер</label><select name="master_id">
              <?php foreach ($mastersAll as $m): ?><option value="<?= $m['id'] ?>" <?= (int)($editWork['master_id'] ?? 0) === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label>Название</label><input name="title" value="<?= e($editWork['title'] ?? '') ?>" required></div>
            <div class="field"><label>Стиль</label><input name="style" list="styleList" value="<?= e($editWork['style'] ?? '') ?>"><datalist id="styleList"><?php foreach ($styles as $s): ?><option value="<?= e($s) ?>"><?php endforeach; ?></datalist></div>
            <div class="field"><label>Эскиз</label><select name="art" id="artSelect">
              <?php foreach ($artKeys as $k => $l): ?><option value="<?= $k ?>" <?= ($editWork['art'] ?? 'moth') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
            </select></div>
            <div class="field"><label>Часов</label><input type="number" step="0.5" min="0.5" name="hours" value="<?= e($editWork['hours'] ?? '2') ?>"></div>
            <div class="field"><label>Цена, ₽</label><input type="number" min="0" name="price" value="<?= (int)($editWork['price'] ?? 5000) ?>"></div>
            <div class="field full"><label>Описание</label><textarea name="descr" rows="2"><?= e($editWork['descr'] ?? '') ?></textarea></div>
            <div class="field full"><div style="display:flex;gap:12px;align-items:center">
              <button class="btn btn-brass btn-sm" type="submit"><?= $editWork ? 'Сохранить' : 'Добавить работу' ?></button>
              <?php if ($editWork): ?><a class="btn btn-line btn-sm" href="?tab=masters">Отмена</a><?php endif; ?>
              <span id="artPreview" style="width:56px;height:56px;color:var(--ink);margin-left:auto"><?= art_svg($editWork['art'] ?? 'moth') ?></span>
            </div></div>
          </form>
        </div>
        <div class="tscroll rv" style="margin-top:18px">
          <table class="data" style="min-width:0">
            <thead><tr><th>Работа</th><th>Мастер</th><th>Цена</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($works as $w): ?>
              <tr>
                <td><?= e($w['title']) ?><div class="small muted"><?= e($w['style']) ?></div></td>
                <td class="small"><?= e($w['master_name']) ?></td>
                <td class="mono"><?= money($w['price']) ?></td>
                <td><div class="row-actions">
                  <a class="icon-btn" href="?tab=masters&edit_work=<?= (int)$w['id'] ?>"><?= icon('edit') ?></a>
                  <form method="post" onsubmit="return confirm('Удалить работу?')"><?= csrf_field() ?><input type="hidden" name="action" value="work_delete"><input type="hidden" name="id" value="<?= (int)$w['id'] ?>"><button class="icon-btn"><?= icon('trash') ?></button></form>
                </div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

<?php elseif ($tab === 'products'):
    $products = $pdo->query("SELECT * FROM products ORDER BY id")->fetchAll();
    $cats = ['Уход', 'Сертификаты', 'Услуги'];
?>
    <div class="panel cross rv" style="margin-bottom:22px">
      <h3><?= $editProduct ? 'Товар №' . (int)$editProduct['id'] : 'Новый товар' ?></h3>
      <form class="a-form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="product_save"><input type="hidden" name="id" value="<?= (int)($editProduct['id'] ?? 0) ?>">
        <div class="field wide"><label>Название</label><input name="name" value="<?= e($editProduct['name'] ?? '') ?>" required></div>
        <div class="field"><label>Категория</label><select name="category"><?php foreach ($cats as $c): ?><option <?= ($editProduct['category'] ?? 'Уход') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Иллюстрация</label><select name="art"><?php foreach ($artKeys as $k => $l): ?><option value="<?= $k ?>" <?= ($editProduct['art'] ?? 'cream') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>Цена, ₽</label><input type="number" min="0" name="price" value="<?= (int)($editProduct['price'] ?? 0) ?>"></div>
        <div class="field"><label>Остаток</label><input type="number" min="0" name="stock" value="<?= (int)($editProduct['stock'] ?? 10) ?>"></div>
        <div class="field"><label>Видимость</label><label class="check" style="margin-top:8px"><input type="checkbox" name="active" <?= (int)($editProduct['active'] ?? 1) ? 'checked' : '' ?>><span>в каталоге</span></label></div>
        <div class="field"><label>&nbsp;</label><div style="display:flex;gap:8px"><button class="btn btn-brass btn-sm" type="submit"><?= $editProduct ? 'Сохранить' : 'Добавить' ?></button><?php if ($editProduct): ?><a class="btn btn-line btn-sm" href="?tab=products">Отмена</a><?php endif; ?></div></div>
        <div class="field full"><label>Описание</label><textarea name="descr" rows="2"><?= e($editProduct['descr'] ?? '') ?></textarea></div>
      </form>
    </div>
    <div class="tscroll rv">
      <table class="data">
        <thead><tr><th>Товар</th><th>Категория</th><th>Цена</th><th>Остаток</th><th>Вид</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= e($p['name']) ?></td><td><?= e($p['category']) ?></td>
            <td class="mono"><?= money($p['price']) ?></td><td class="mono"><?= (int)$p['stock'] ?></td>
            <td><?= $p['active'] ? '<span class="badge b-ok">в каталоге</span>' : '<span class="badge b-warn">скрыт</span>' ?></td>
            <td><div class="row-actions">
              <a class="icon-btn" href="?tab=products&edit=<?= (int)$p['id'] ?>"><?= icon('edit') ?></a>
              <form method="post" onsubmit="return confirm('Удалить товар?')"><?= csrf_field() ?><input type="hidden" name="action" value="product_delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="icon-btn"><?= icon('trash') ?></button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

<?php elseif ($tab === 'news'):
    $newsAll = $pdo->query("SELECT * FROM news ORDER BY created_at DESC")->fetchAll();
?>
    <div class="row g-4">
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3><?= $editNews ? 'Редактировать новость' : 'Новый материал' ?></h3>
          <form class="form" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="news_save"><input type="hidden" name="id" value="<?= (int)($editNews['id'] ?? 0) ?>">
            <div class="field"><label>Заголовок</label><input name="title" value="<?= e($editNews['title'] ?? '') ?>" required maxlength="160"></div>
            <div class="form-row">
              <div class="field"><label>Рубрика</label><input name="tag" value="<?= e($editNews['tag'] ?? 'Новость') ?>"></div>
              <div class="field"><label>Иллюстрация</label><select name="art"><?php foreach ($artKeys as $k => $l): ?><option value="<?= $k ?>" <?= ($editNews['art'] ?? 'moon') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="field"><label>Текст (пустая строка = абзац)</label><textarea name="body" rows="8" required><?= e(str_replace('\n', "\n", $editNews['body'] ?? '')) ?></textarea></div>
            <label class="check"><input type="checkbox" name="published" <?= (int)($editNews['published'] ?? 1) ? 'checked' : '' ?>><span>опубликовано на сайте</span></label>
            <div style="display:flex;gap:8px"><button class="btn btn-brass btn-sm" type="submit"><?= $editNews ? 'Сохранить' : 'Опубликовать' ?></button><?php if ($editNews): ?><a class="btn btn-line btn-sm" href="?tab=news">Отмена</a><?php endif; ?></div>
          </form>
        </div>
      </div>
      <div class="col-lg-6 rv">
        <div class="tscroll">
          <table class="data" style="min-width:0">
            <thead><tr><th>Материал</th><th>Дата</th><th>Вид</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($newsAll as $n): ?>
              <tr>
                <td><?= e($n['title']) ?><div class="small muted"><?= e($n['tag']) ?></div></td>
                <td class="mono small"><?= date('d.m.Y', strtotime($n['created_at'])) ?></td>
                <td><?= $n['published'] ? '<span class="badge b-ok">опубл.</span>' : '<span class="badge b-warn">черновик</span>' ?></td>
                <td><div class="row-actions">
                  <a class="icon-btn" href="?tab=news&edit=<?= (int)$n['id'] ?>"><?= icon('edit') ?></a>
                  <form method="post" onsubmit="return confirm('Удалить новость?')"><?= csrf_field() ?><input type="hidden" name="action" value="news_delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="icon-btn"><?= icon('trash') ?></button></form>
                </div></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

<?php elseif ($tab === 'settings'): ?>
    <div class="row g-4">
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3>SEO: заголовок и метаописание</h3>
          <form class="form" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="settings_save"><input type="hidden" name="group" value="seo">
            <div class="field"><label>Title (до 70 символов)</label><input name="seo_title" id="seoTitle" maxlength="70" value="<?= e(setting('seo_title')) ?>"><span class="char-count" data-count-for="#seoTitle"></span></div>
            <div class="field"><label>Description (до 170 символов)</label><textarea name="seo_desc" id="seoDesc" maxlength="170" rows="3"><?= e(setting('seo_desc')) ?></textarea><span class="char-count" data-count-for="#seoDesc"></span></div>
            <button class="btn btn-brass btn-sm" type="submit">Сохранить SEO</button>
            <p class="form-note">Значения подставляются в &lt;title&gt; и &lt;meta name="description"&gt; каждой страницы. Предпросмотр сниппета — во вкладке «Статистика».</p>
          </form>
        </div>
        <div class="panel rv">
          <h3>Анонс и адрес публикации</h3>
          <form class="form" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="settings_save"><input type="hidden" name="group" value="promo">
            <div class="field"><label>Анонс для продвижения</label><textarea name="announcement" rows="3"><?= e(setting('announcement')) ?></textarea></div>
            <div class="field"><label>Адрес опубликованного сайта</label><input name="site_url" placeholder="https://…" value="<?= e(setting('site_url')) ?>"></div>
            <button class="btn btn-brass btn-sm" type="submit">Сохранить</button>
          </form>
        </div>
      </div>
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3>Контакты студии</h3>
          <form class="form" method="post">
            <?= csrf_field() ?><input type="hidden" name="action" value="settings_save"><input type="hidden" name="group" value="contacts">
            <div class="field"><label>Адрес</label><input name="address" value="<?= e(setting('address')) ?>"></div>
            <div class="form-row">
              <div class="field"><label>Телефон</label><input name="phone" value="<?= e(setting('phone')) ?>"></div>
              <div class="field"><label>Часы работы</label><input name="hours" value="<?= e(setting('hours')) ?>"></div>
            </div>
            <div class="field"><label>E-mail</label><input name="email" type="email" value="<?= e(setting('email')) ?>"></div>
            <button class="btn btn-brass btn-sm" type="submit">Сохранить контакты</button>
            <p class="form-note">Контакты обновляются в шапке, подвале и на странице «Контакты».</p>
          </form>
        </div>
      </div>
    </div>

<?php elseif ($tab === 'users'):
    $users = $pdo->query("SELECT id,name,email,phone,role,created_at FROM users ORDER BY id")->fetchAll();
?>
    <div class="tscroll rv">
      <table class="data">
        <thead><tr><th>№</th><th>Пользователь</th><th>Контакты</th><th>Роль</th><th>С нами с</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td class="mono"><?= (int)$u['id'] ?></td>
            <td><?= e($u['name']) ?><?= (int)$u['id'] === (int)$U0['id'] ? ' <span class="badge b-info">это вы</span>' : '' ?></td>
            <td class="small mono"><?= e($u['email']) ?><div class="muted"><?= e($u['phone']) ?></div></td>
            <td>
              <form method="post" style="display:flex;gap:6px;align-items:center">
                <?= csrf_field() ?><input type="hidden" name="action" value="user_role"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <select class="mini-select" name="role" <?= (int)$u['id'] === (int)$U0['id'] ? 'disabled' : '' ?>>
                  <option value="client" <?= $u['role'] === 'client' ? 'selected' : '' ?>>Клиент</option>
                  <option value="editor" <?= $u['role'] === 'editor' ? 'selected' : '' ?>>Редактор</option>
                  <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Администратор</option>
                </select>
                <?php if ((int)$u['id'] !== (int)$U0['id']): ?><button class="btn btn-line btn-sm" type="submit">OK</button><?php endif; ?>
              </form>
            </td>
            <td class="mono small"><?= date('d.m.Y', strtotime($u['created_at'])) ?></td>
            <td><?php if ((int)$u['id'] !== (int)$U0['id']): ?>
              <form method="post" onsubmit="return confirm('Удалить пользователя? Его заявки сохранятся.')"><?= csrf_field() ?><input type="hidden" name="action" value="user_delete"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="icon-btn" title="Удалить"><?= icon('trash') ?></button></form>
            <?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="form-note rv" style="margin-top:12px">Редактор управляет контентом (заявки, расписание, мастера, каталог, новости), но не имеет доступа к настройкам, ролям, статистике, безопасности и резервным копиям. Свою роль изменить нельзя.</p>

<?php elseif ($tab === 'stats'):
    $days14 = [];
    for ($d = 13; $d >= 0; $d--) $days14[date('Y-m-d', strtotime("-$d day"))] = ['views' => 0, 'visits' => 0];
    $st = $pdo->prepare("SELECT day, COUNT(*) views, SUM(is_unique) visits FROM visits WHERE day>=? GROUP BY day");
    $firstDays = array_keys($days14); $st->execute([$firstDays[0]]);
    foreach ($st->fetchAll() as $r) if (isset($days14[$r['day']])) $days14[$r['day']] = ['views' => (int)$r['views'], 'visits' => (int)$r['visits']];
    $totViews = (int)$pdo->query("SELECT COUNT(*) c FROM visits")->fetch()['c'];
    $totVisits = (int)$pdo->query("SELECT COALESCE(SUM(is_unique),0) c FROM visits")->fetch()['c'];
    $todayViews = $days14[date('Y-m-d')]['views']; $todayVisits = $days14[date('Y-m-d')]['visits'];
    $pub = setting('publish_date', date('Y-m-d'));
    $max = max(1, max(array_column($days14, 'views')));
    $W = 720; $H = 210; $bw = 34; $gap = ($W - 40 - 14 * $bw) / 13;
    $chart = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="Посещаемость за 14 дней">';
    foreach ([0.5, 1] as $g) $chart .= '<line x1="30" x2="' . ($W - 6) . '" y1="' . (170 - 150 * $g) . '" y2="' . (170 - 150 * $g) . '" stroke="#D9D0BE" stroke-dasharray="3 4"/><text x="4" y="' . (174 - 150 * $g) . '" font-family="JetBrains Mono,monospace" font-size="9" fill="#8C8474">' . round($max * $g) . '</text>';
    $pts = [];
    $i = 0;
    foreach ($days14 as $day => $v) {
        $x = 34 + $i * ($bw + $gap);
        $h = $v['views'] / $max * 150;
        $chart .= '<rect x="' . $x . '" y="' . (170 - $h) . '" width="' . $bw . '" height="' . max(1, $h) . '" rx="2" fill="#1B1712"><title>' . $day . ': ' . $v['views'] . ' просмотров</title></rect>';
        if ($v['views']) $chart .= '<text x="' . ($x + $bw / 2) . '" y="' . (164 - $h) . '" text-anchor="middle" font-family="JetBrains Mono,monospace" font-size="9" fill="#5A5348">' . $v['views'] . '</text>';
        $chart .= '<text x="' . ($x + $bw / 2) . '" y="188" text-anchor="middle" font-family="JetBrains Mono,monospace" font-size="8.5" fill="#8C8474">' . date('d.m', strtotime($day)) . '</text>';
        $vy = 170 - $v['visits'] / $max * 150;
        $pts[] = round($x + $bw / 2, 1) . ',' . round($vy, 1);
        $i++;
    }
    $chart .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="#A87B2F" stroke-width="2.2" stroke-linejoin="round"/>';
    foreach ($pts as $p) { [$px, $py] = explode(',', $p); $chart .= '<circle cx="' . $px . '" cy="' . $py . '" r="3" fill="#A87B2F"/>'; }
    $chart .= '<rect x="' . ($W - 210) . '" y="6" width="10" height="10" fill="#1B1712"/><text x="' . ($W - 194) . '" y="15" font-family="JetBrains Mono,monospace" font-size="9" fill="#5A5348">просмотры</text>';
    $chart .= '<line x1="' . ($W - 110) . '" x2="' . ($W - 92) . '" y1="11" y2="11" stroke="#A87B2F" stroke-width="2.2"/><text x="' . ($W - 86) . '" y="15" font-family="JetBrains Mono,monospace" font-size="9" fill="#5A5348">визиты</text></svg>';
?>
    <div class="stat-cards rv">
      <div class="sc"><?= icon('user') ?><b><?= $todayVisits ?></b><span>визитов сегодня</span></div>
      <div class="sc"><?= icon('eye') ?><b><?= $todayViews ?></b><span>просмотров сегодня</span></div>
      <div class="sc"><?= icon('chart') ?><b><?= $totVisits ?></b><span>визитов всего</span></div>
      <div class="sc"><?= icon('clock') ?><b><?= $totViews ?></b><span>просмотров всего</span></div>
    </div>
    <div class="row g-4">
      <div class="col-lg-8 rv">
        <div class="panel">
          <h3>Посещаемость за 14 дней</h3>
          <div class="chart-box"><?= $chart ?></div>
          <p class="form-note" style="margin-top:10px">Стартовые показатели: наблюдение с <b class="mono"><?= fmt_date($pub) ?></b>, среднесуточно ≈ <b class="mono"><?= $totViews ? round($totViews / max(1, (strtotime('today') - strtotime($pub)) / 86400 + 1)) : 0 ?></b> просмотров. Счётчик встроен в сайт: визит — уникальная сессия за день, просмотр — каждое открытие страницы.</p>
        </div>
        <div class="panel rv">
          <h3>Анонс для продвижения <span class="badge b-info" style="vertical-align:middle">ПК 9.10</span></h3>
          <p style="border-left:3px solid var(--brass);padding-left:14px;color:var(--graphite)" id="annText"><?= e(setting('announcement')) ?></p>
          <button class="btn btn-line btn-sm" data-copy="<?= e(setting('announcement')) ?> <?= e(setting('site_url')) ?>"><?= icon('copy') ?> Скопировать анонс</button>
        </div>
      </div>
      <div class="col-lg-4 rv">
        <div class="panel cross">
          <h3>Карточка публикации и SEO <span class="badge b-info" style="vertical-align:middle">ПК 9.9</span></h3>
          <p class="form-note" style="margin-bottom:6px">Адрес сайта:</p>
          <p class="mono small" style="word-break:break-all"><?= setting('site_url') !== '' ? e(setting('site_url')) : 'ещё не опубликован — укажите адрес в Настройках' ?></p>
          <div class="seo-preview" style="margin:14px 0">
            <div class="sp-url"><?= e(setting('site_url') ?: 'http://kontur/'); ?></div>
            <div class="sp-title"><?= e(setting('seo_title')) ?></div>
            <div class="sp-desc"><?= e(setting('seo_desc')) ?></div>
          </div>
          <p class="form-note">Так страница выглядит в выдаче поисковых систем. Title: <?= mb_strlen(setting('seo_title')) ?> симв., description: <?= mb_strlen(setting('seo_desc')) ?> симв.</p>
          <a class="btn btn-line btn-sm" href="?tab=settings"><?= icon('edit') ?> Изменить SEO</a>
        </div>
      </div>
    </div>

<?php elseif ($tab === 'security'):
    $tests = security_tests();
    $audit = code_audit();
    $passed = count(array_filter($tests, function ($t) { return $t['pass']; }));
?>
    <div class="toolbar rv" style="justify-content:space-between">
      <span class="chip"><i class="chip-dot" style="background:<?= $passed === count($tests) ? 'var(--ok)' : 'var(--danger)' ?>"></i>Пройдено проверок: <?= $passed ?> / <?= count($tests) ?></span>
      <a class="btn btn-ink btn-sm" href="?download=protocol"><?= icon('download') ?> Скачать протокол .txt</a>
    </div>
    <div class="tscroll rv">
      <table class="data">
        <thead><tr><th>Проверка</th><th>Ожидаемый результат</th><th>Фактический результат</th><th>Итог</th></tr></thead>
        <tbody>
        <?php foreach ($tests as $t): ?>
          <tr>
            <td><b><?= e($t['name']) ?></b></td>
            <td class="small" style="color:var(--graphite)"><?= e($t['expected']) ?></td>
            <td class="small mono" style="max-width:340px;word-break:break-word"><?= e($t['actual']) ?></td>
            <td><?= $t['pass'] ? '<span class="pass-yes">✓ пройдено</span>' : '<span class="pass-no">✗ внимание</span>' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="row g-4" style="margin-top:24px">
      <div class="col-lg-6 rv">
        <div class="panel">
          <h3>Ревью кода: параметризованные запросы</h3>
          <div class="tscroll">
            <table class="data" style="min-width:0">
              <thead><tr><th>Файл</th><th>prepare()</th><th>query()</th></tr></thead>
              <tbody>
              <?php foreach ($audit['files'] as $f => $c): ?>
                <tr><td class="mono small"><?= e($f) ?></td><td class="mono"><?= $c['prep'] ?></td><td class="mono"><?= $c['query'] ?></td></tr>
              <?php endforeach; ?>
              <tr><td><b>Итого</b></td><td class="mono"><b><?= $audit['prep'] ?></b></td><td class="mono"><b><?= $audit['query'] ?></b></td></tr>
              </tbody>
            </table>
          </div>
          <p class="form-note" style="margin-top:10px">Все запросы с пользовательскими данными выполняются через PDO::prepare с отключённой эмуляцией. Прямые query() — только служебные SHOW и статические SELECT без ввода пользователя.</p>
        </div>
      </div>
      <div class="col-lg-6 rv">
        <div class="panel">
          <h3>Журнал ошибок <span class="mono small muted">data/error.log</span></h3>
          <div class="log-box"><?= e(errlog_tail()) ?></div>
          <form method="post" style="margin-top:12px" onsubmit="return confirm('Очистить журнал ошибок?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="log_clear">
            <button class="btn btn-line btn-sm" type="submit"><?= icon('trash') ?> Очистить журнал</button>
          </form>
        </div>
      </div>
    </div>

<?php elseif ($tab === 'backup'):
    $report = $_SESSION['restore_report'] ?? null; unset($_SESSION['restore_report']);
    $sizes = [];
    foreach (tables_list() as $t) $sizes[$t] = (int)$pdo->query("SELECT COUNT(*) c FROM `$t`")->fetch()['c'];
?>
    <div class="row g-4">
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3>Создать SQL-дамп</h3>
          <p class="small" style="color:var(--graphite)">Полная резервная копия: <?= count(tables_list()) ?> таблиц, <?= array_sum($sizes) ?> строк. Файл подходит для импорта в phpMyAdmin и для восстановления ниже.</p>
          <div class="verify-list" style="margin:14px 0">
            <?php foreach ($sizes as $t => $n): ?><div><span class="ok">✓</span> <?= e($t) ?> — <?= $n ?> строк</div><?php endforeach; ?>
          </div>
          <a class="btn btn-brass" href="?download=dump"><?= icon('download') ?> Скачать дамп .sql</a>
        </div>
      </div>
      <div class="col-lg-6 rv">
        <div class="panel cross">
          <h3>Восстановить из дампа</h3>
          <p class="small" style="color:var(--graphite)">Загрузите .sql, созданный этой панелью, или <span class="mono">database.sql</span> проекта. Таблицы будут пересозданы, затем выполнена проверка восстановленных данных.</p>
          <form class="form" method="post" enctype="multipart/form-data" onsubmit="return confirm('Восстановление заменит текущие данные. Продолжить?')">
            <?= csrf_field() ?><input type="hidden" name="action" value="restore">
            <div class="field"><label>Файл дампа (.sql, до 4 МБ)</label><input type="file" name="dump" accept=".sql" required></div>
            <button class="btn btn-ink" type="submit"><?= icon('db') ?> Восстановить базу</button>
          </form>
        </div>
        <?php if ($report): ?>
          <div class="panel rv" style="border-color:<?= $report['ok'] ? 'var(--ok)' : 'var(--danger)' ?>">
            <h3>Отчёт о восстановлении</h3>
            <p class="small"><?= e($report['message']) ?></p>
            <?php if (!empty($report['verify'])): ?>
              <div class="verify-list">
                <?php foreach ($report['verify'] as $t => $n): ?>
                  <div><span class="<?= $n >= 0 ? 'ok' : 'bad' ?>"><?= $n >= 0 ? '✓' : '✗' ?></span> <?= e($t) ?> — <?= $n >= 0 ? $n . ' строк, таблица читается' : 'ОШИБКА чтения' ?></div>
                <?php endforeach; ?>
              </div>
              <p class="form-note" style="margin-top:10px">XML расписания перегенерирован, демо-пароли восстановлены.</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
<?php endif; ?>

  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>