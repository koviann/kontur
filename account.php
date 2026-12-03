<?php
require_once __DIR__ . '/config.php';
if (!user()) redirect('login.php');
$page = 'account'; $page_title = 'Личный кабинет — KONTUR';
$currentUser = user();
$errors = []; $pErrors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'profile') {
        [$name, $eN] = str_field($_POST, 'name', 100, 2); if ($eN) $errors['name'] = $eN;
        [$phone, $eP] = str_field($_POST, 'phone', 30, 0); if ($eP) $errors['phone'] = $eP;
        if (!$errors) { db()->prepare("UPDATE users SET name=?, phone=? WHERE id=?")->execute([$name, $phone, $currentUser['id']]); flash('Профиль сохранён'); redirect('account.php'); }
    }
    if ($act === 'password') {
        $cur = is_string($_POST['cur'] ?? null) ? $_POST['cur'] : '';
        $new = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        $new2 = is_string($_POST['new2'] ?? null) ? $_POST['new2'] : '';
        $st = db()->prepare("SELECT pass_hash FROM users WHERE id=?"); $st->execute([$currentUser['id']]); $hash = $st->fetch()['pass_hash'];
        if (!password_verify($cur, $hash)) $pErrors['cur'] = 'Текущий пароль неверен.';
        if (mb_strlen($new) < 6 || mb_strlen($new) > 72) $pErrors['new'] = 'Пароль 6–72 символа.';
        if ($new !== $new2) $pErrors['new2'] = 'Пароли не совпадают.';
        if (!$pErrors) { db()->prepare("UPDATE users SET pass_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $currentUser['id']]); flash('Пароль обновлён'); redirect('account.php'); }
    }
}
$st = db()->prepare("SELECT r.*, m.name master_name, m.hue, s.weekday, s.time_start, s.time_end, s.kind FROM requests r JOIN masters m ON m.id=r.master_id JOIN slots s ON s.id=r.slot_id WHERE r.user_id=? AND r.deleted=0 ORDER BY r.created_at DESC");
$st->execute([$currentUser['id']]); $reqs = $st->fetchAll();
$st = db()->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC"); $st->execute([$currentUser['id']]); $orders = $st->fetchAll();
$oi = db()->prepare("SELECT * FROM order_items WHERE order_id=?");
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap admin-head"><div><span class="kicker">Личный кабинет</span><h1>Привет, <?= e(explode(' ', $currentUser['name'])[0]) ?></h1></div>
  <div class="toolbar"><?php if (is_staff()): ?><a class="btn btn-ink btn-sm" href="<?= BASE ?>admin/index.php">Панель студии</a><?php endif; ?><a class="btn btn-brass btn-sm" href="<?= BASE ?>booking.php">Новая заявка</a>
    <form method="post" action="<?= BASE ?>logout.php" style="display:inline"><?= csrf_field() ?><button class="btn btn-line btn-sm" type="submit"><?= icon('logout') ?> Выйти</button></form></div></div></div>
<section class="section"><div class="wrap acc-grid"><div>
  <div class="sec-head rv" style="margin-bottom:20px"><div><span class="sec-index">Сеансы</span><h2 class="sec-title" style="font-size:1.6rem">Мои заявки</h2></div></div>
  <?php if (!$reqs): ?><div class="empty-state rv"><?= art_svg('moth') ?><h3>Заявок пока нет</h3><a class="btn btn-brass btn-sm" href="<?= BASE ?>booking.php">Записаться</a></div><?php endif; ?>
  <?php foreach ($reqs as $r): ?>
    <article class="req-card rv"><div class="rc-head"><b>Заявка №<?= (int)$r['id'] ?> · <?= fmt_date($r['created_at']) ?></b><?= badge($r['status']) ?></div>
      <div class="rc-meta"><span class="chip"><i class="chip-dot" style="background:<?= hue_color($r['hue']) ?>"></i><?= e($r['master_name']) ?></span><span class="mono small"><?= e(slot_label($r)) ?></span><span class="small">Дата: <b class="mono"><?= fmt_date($r['pref_date'], true) ?></b></span></div>
      <?php if ($r['idea']): ?><div class="rc-idea"><?= e(mb_substr($r['idea'], 0, 160)) ?></div><?php endif; ?>
      <?php if (in_array($r['status'], ['new', 'confirmed'], true)): ?><div style="margin-top:12px"><button class="btn btn-line btn-sm" data-cancel="<?= (int)$r['id'] ?>"><?= icon('x') ?> Отменить заявку</button></div><?php endif; ?>
    </article>
  <?php endforeach; ?>
  <div class="sec-head rv" style="margin:36px 0 20px"><div><span class="sec-index">Каталог</span><h2 class="sec-title" style="font-size:1.6rem">Мои заказы</h2></div></div>
  <?php foreach ($orders as $o): $oi->execute([$o['id']]); $items = $oi->fetchAll(); ?>
    <article class="req-card rv"><div class="rc-head"><b>Заказ №<?= (int)$o['id'] ?></b><span class="badge <?= $o['status'] === 'done' ? 'b-done' : 'b-new' ?>"><?= $o['status'] === 'done' ? 'Выдан' : 'Собирается' ?></span></div>
      <div class="rc-meta"><?php foreach ($items as $i): ?><span class="small"><?= e($i['product_name']) ?> × <?= (int)$i['qty'] ?></span><?php endforeach; ?><span class="mono" style="font-weight:700">Итого: <?= money($o['total']) ?></span></div></article>
  <?php endforeach; ?>
</div><div>
  <div class="panel cross rv"><h3>Профиль</h3><form class="form" method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="field<?= isset($errors['name']) ? ' invalid' : '' ?>"><label>Имя</label><input name="name" value="<?= e($currentUser['name']) ?>" required maxlength="100"><span class="err"><?= e($errors['name'] ?? '') ?></span></div>
    <div class="field<?= isset($errors['phone']) ? ' invalid' : '' ?>"><label>Телефон</label><input name="phone" type="tel" value="<?= e($currentUser['phone']) ?>" maxlength="30"><span class="err"><?= e($errors['phone'] ?? '') ?></span></div>
    <div class="field"><label>E-mail</label><input value="<?= e($currentUser['email']) ?>" disabled></div>
    <button class="btn btn-ink btn-sm" type="submit">Сохранить</button></form></div>
  <div class="panel rv"><h3>Смена пароля</h3><form class="form" method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div class="field<?= isset($pErrors['cur']) ? ' invalid' : '' ?>"><label>Текущий пароль</label><input name="cur" type="password" required><span class="err"><?= e($pErrors['cur'] ?? '') ?></span></div>
    <div class="field<?= isset($pErrors['new']) ? ' invalid' : '' ?>"><label>Новый пароль</label><input name="new" type="password" required minlength="6" maxlength="72"><span class="err"><?= e($pErrors['new'] ?? '') ?></span></div>
    <div class="field<?= isset($pErrors['new2']) ? ' invalid' : '' ?>"><label>Повторите новый</label><input name="new2" type="password" required><span class="err"><?= e($pErrors['new2'] ?? '') ?></span></div>
    <button class="btn btn-line btn-sm" type="submit">Обновить пароль</button></form></div>
</div></div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>