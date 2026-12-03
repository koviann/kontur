<?php
require_once __DIR__ . '/config.php';
$page = 'booking';
$page_title = 'Запись на сеанс — тату-студия KONTUR, Тюмень';
$currentUser = user();
if (!$currentUser) { flash('Войдите, чтобы записаться на сеанс', 'info'); redirect('login.php?next=booking'); }
$masters = db()->query("SELECT * FROM masters WHERE active=1 ORDER BY id")->fetchAll();
$allSlots = fetch_slots()['rows'];
$errors = [];
$old = ['name' => $currentUser['name'], 'phone' => $currentUser['phone'], 'email' => $currentUser['email'], 'idea' => '', 'pref_date' => '', 'master_id' => 0, 'slot_id' => 0];
$workId = (int)($_GET['work'] ?? 0);
if ($workId) {
    $st = db()->prepare("SELECT w.*, m.name master_name FROM works w JOIN masters m ON m.id=w.master_id WHERE w.id=?"); $st->execute([$workId]);
    if ($w = $st->fetch()) { $old['master_id'] = (int)$w['master_id']; $old['idea'] = 'Хочу работу в духе «' . $w['title'] . '» (' . $w['style'] . ', ' . $w['master_name'] . '). Моя идея: '; }
}
if (isset($_GET['master'])) $old['master_id'] = (int)$_GET['master'];
if (isset($_GET['slot'])) {
    $old['slot_id'] = (int)$_GET['slot'];
    foreach ($allSlots as $s) if ((int)$s['id'] === $old['slot_id']) { $old['master_id'] = (int)$s['master_id']; $old['pref_date'] = $s['date']; }
}
$nonce = bin2hex(random_bytes(12));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $errors['form'] = 'Сессия истекла — обновите страницу.';
    else {
        $old = array_merge($old, $_POST);
        [$errors, $rid] = booking_create((int)$currentUser['id'], $_POST);
        if (!$errors) redirect('booking.php?ok=' . $rid);
        $nonce = isset($_POST['nonce']) && is_string($_POST['nonce']) ? $_POST['nonce'] : $nonce;
    }
}
$okId = (int)($_GET['ok'] ?? 0); $okReq = null;
if ($okId && (($_SESSION['last_req'] ?? 0) === $okId || is_staff() || (int)$currentUser['id'] > 0)) {
    $st = db()->prepare("SELECT * FROM requests WHERE id=? AND (user_id=? OR ?=1)"); $st->execute([$okId, (int)$currentUser['id'], is_staff() ? 1 : 0]); $okReq = $st->fetch();
}
function field_err(array $errors, string $k): string { return isset($errors[$k]) ? ' invalid' : ''; }
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Бесплатная консультация</span><h1>Запись на сеанс</h1><p class="lead">Выберите мастера, удобное время и дату. Мы перезвоним и подтвердим запись. Обязательные поля отмечены <b style="color:var(--oxide)">*</b>.</p></div></div>
<section class="section"><div class="wrap"><div class="row g-4">
  <div class="col-lg-8" id="bookingWrap">
    <?php if ($okReq): ?>
      <div class="success-panel"><div class="ok-ring"><?= icon('check') ?></div><h2>Заявка №<?= (int)$okReq['id'] ?> принята</h2><p><?= e($okReq['name']) ?>, мы позвоним в течение дня и подтвердим время. Дата: <b class="mono"><?= fmt_date($okReq['pref_date'], true) ?></b>.</p><div class="success-actions"><a class="btn btn-ink" href="<?= BASE ?>account.php">В личный кабинет</a><a class="btn btn-line" href="<?= BASE ?>index.php">На главную</a></div></div>
    <?php else: ?>
      <div class="panel cross">
        <?php if (isset($errors['form'])): ?><div class="xml-note" style="border-color:var(--danger);color:var(--danger)"><?= icon('x') ?><span><?= e($errors['form']) ?></span></div><?php endif; ?>
        <form class="form" id="bookingForm" method="post" action="<?= BASE ?>booking.php" novalidate>
          <?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($nonce) ?>">
          <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="form-row">
            <div class="field<?= field_err($errors, 'name') ?>"><label for="bkName">Имя <b>*</b></label><input id="bkName" name="name" value="<?= e($old['name']) ?>" required maxlength="100"><span class="err"><?= e($errors['name'] ?? '') ?></span></div>
            <div class="field<?= field_err($errors, 'phone') ?>"><label for="bkPhone">Телефон <b>*</b></label><input id="bkPhone" name="phone" type="tel" value="<?= e($old['phone']) ?>" required maxlength="30"><span class="err"><?= e($errors['phone'] ?? '') ?></span></div>
          </div>
          <div class="form-row">
            <div class="field<?= field_err($errors, 'email') ?>"><label for="bkEmail">E-mail</label><input id="bkEmail" name="email" type="email" value="<?= e($old['email']) ?>" maxlength="120"><span class="err"><?= e($errors['email'] ?? '') ?></span></div>
            <div class="field<?= field_err($errors, 'pref_date') ?>"><label for="bkDate">Дата сеанса <b>*</b></label><input id="bkDate" name="pref_date" type="date" value="<?= e($old['pref_date']) ?>" min="<?= date('Y-m-d') ?>" required><span class="err"><?= e($errors['pref_date'] ?? '') ?></span></div>
          </div>
          <div class="form-row">
            <div class="field<?= field_err($errors, 'master_id') ?>"><label for="bkMaster">Мастер <b>*</b></label><select id="bkMaster" name="master_id" required><option value="">Выберите мастера</option><?php foreach ($masters as $m): ?><option value="<?= $m['id'] ?>" <?= (int)$old['master_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?> — <?= e($m['style']) ?></option><?php endforeach; ?></select><span class="err"><?= e($errors['master_id'] ?? '') ?></span></div>
            <div class="field<?= field_err($errors, 'slot_id') ?>"><label for="bkSlot">Время <b>*</b></label><select id="bkSlot" name="slot_id" required data-preselect="<?= (int)$old['slot_id'] ?>"><option value="">Выберите время</option><?php foreach ($masters as $m): $ms = array_filter($allSlots, function ($s) use ($m) { return (int)$s['master_id'] === (int)$m['id']; }); if (!$ms) continue; ?><optgroup label="<?= e($m['name']) ?>"><?php foreach ($ms as $s): ?><option value="<?= $s['id'] ?>" <?= (int)$old['slot_id'] === (int)$s['id'] ? 'selected' : '' ?>><?= e(slot_label($s)) ?> · <?= fmt_date($s['date']) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select><span class="err"><?= e($errors['slot_id'] ?? '') ?></span></div>
          </div>
          <div class="field<?= field_err($errors, 'idea') ?>"><label for="bkIdea">Идея, место и размер</label><textarea id="bkIdea" name="idea" maxlength="1000"><?= e($old['idea']) ?></textarea><span class="char-count" data-count-for="#bkIdea"></span><span class="err"><?= e($errors['idea'] ?? '') ?></span></div>
          <label class="check<?= field_err($errors, 'consent') ?>"><input type="checkbox" name="consent" value="1" required <?= !empty($_POST['consent']) ? 'checked' : '' ?>><span>Согласен(на) на обработку персональных данных. <b>*</b><br><span class="err"><?= e($errors['consent'] ?? '') ?></span></span></label>
          <button class="btn btn-brass btn-lg" type="submit">Отправить заявку <?= icon('arrow') ?></button>
        </form>
      </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-4">
    <div class="panel"><h3>Ориентиры по цене</h3><div class="price-list"><div><span>Консультация и эскиз</span><b>0 ₽</b></div><?php foreach ($masters as $m): ?><div><span><?= e($m['name']) ?></span><b><?= money($m['price_hour']) ?>/ч</b></div><?php endforeach; ?></div></div>
    <div class="panel"><h3>Что будет дальше</h3><p class="small" style="color:var(--graphite);margin:0">Мы перезвоним в течение дня, подтвердим время и обсудим идею. Эскиз мастер готовит к первому сеансу — консультация и правки бесплатны.</p></div>
  </div>
</div></div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>