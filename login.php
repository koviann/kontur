<?php
require_once __DIR__ . '/config.php';
$page = 'login'; $page_title = 'Вход в личный кабинет — KONTUR';
if (user()) redirect('account.php');
$errors = []; $email = '';
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
if (!in_array($next, ['booking', 'account', 'admin'], true)) $next = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    $key = 'login:' . mb_strtolower($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'local');
    if (rate_blocked($key)) $errors['form'] = 'Слишком много попыток. Подождите минуту.';
    elseif (!csrf_ok()) $errors['form'] = 'Сессия истекла — обновите страницу.';
    else {
        $st = db()->prepare("SELECT id,pass_hash,role FROM users WHERE email=?"); $st->execute([$email]); $u = $st->fetch();
        if ($u && password_verify($pass, $u['pass_hash'])) {
            rate_clear($key); session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id'];
            flash('С возвращением!');
            if ($next === 'booking') redirect('booking.php');
            redirect(in_array($u['role'], ['admin', 'editor'], true) ? 'admin/index.php' : 'account.php');
        }
        rate_hit($key); $errors['form'] = 'Неверный e-mail или пароль.';
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Личный кабинет</span><h1>Вход</h1><p class="lead">Войдите, чтобы видеть свои записи на сеансы и заказы из каталога.</p></div></div>
<section class="section"><div class="wrap auth-grid">
  <div class="auth-art rv"><?= art_svg('snake') ?><div class="ha-cap"><span>KONTUR</span><span>тюмень · республики, 142</span></div></div>
  <div class="panel cross rv">
    <?php if (isset($errors['form'])): ?><div class="xml-note" style="border-color:var(--danger);color:var(--danger);margin-bottom:16px"><?= icon('x') ?><span><?= e($errors['form']) ?></span></div><?php endif; ?>
    <form class="form" method="post" novalidate><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="field"><label for="lgEmail">E-mail</label><input id="lgEmail" name="email" type="email" value="<?= e($email) ?>" required autocomplete="username"></div>
      <div class="field"><label for="lgPass">Пароль</label><input id="lgPass" name="pass" type="password" required autocomplete="current-password"></div>
      <button class="btn btn-brass btn-lg" type="submit">Войти <?= icon('arrow') ?></button>
      <p class="form-note">Нет аккаунта? <a href="<?= BASE ?>register.php" style="border-bottom:1px dotted var(--brass)">Зарегистрироваться</a> — это займёт минуту.</p>
    </form>
  </div>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>