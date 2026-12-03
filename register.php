<?php
require_once __DIR__ . '/config.php';
$page = 'register'; $page_title = 'Регистрация — KONTUR';
if (user()) redirect('account.php');
$errors = []; $old = ['name' => '', 'email' => '', 'phone' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$name, $eN] = str_field($_POST, 'name', 100, 2); if ($eN) $errors['name'] = $eN;
    [$email, $eE] = str_field($_POST, 'email', 120, 1); if ($eE) $errors['email'] = $eE; elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Укажите корректный e-mail.';
    [$phone, $eP] = str_field($_POST, 'phone', 30, 0); if ($eP) $errors['phone'] = $eP;
    $old = ['name' => $name, 'email' => $email, 'phone' => $phone];
    $pass = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    $pass2 = is_string($_POST['pass2'] ?? null) ? $_POST['pass2'] : '';
    if (!csrf_ok()) $errors['form'] = 'Сессия истекла.';
    if (mb_strlen($pass) < 6) $errors['pass'] = 'Пароль — минимум 6 символов.';
    if (mb_strlen($pass) > 72) $errors['pass'] = 'Пароль — до 72 символов.';
    if ($pass !== $pass2) $errors['pass2'] = 'Пароли не совпадают.';
    if (empty($_POST['consent'])) $errors['consent'] = 'Нужно согласие.';
    if (!$errors) { $st = db()->prepare("SELECT id FROM users WHERE email=?"); $st->execute([$email]); if ($st->fetch()) $errors['email'] = 'E-mail уже зарегистрирован.'; }
    if (!$errors) {
        db()->prepare("INSERT INTO users (name,email,phone,pass_hash,role,created_at) VALUES (?,?,?,?,'client',NOW())")->execute([$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
        session_regenerate_id(true); $_SESSION['uid'] = (int)db()->lastInsertId();
        flash('Добро пожаловать в KONTUR!'); redirect('account.php');
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Личный кабинет</span><h1>Создать аккаунт</h1></div></div>
<section class="section"><div class="wrap auth-grid">
  <div class="auth-art rv"><?= art_svg('moth') ?><div class="ha-cap"><span>личный кабинет</span><span>заявки · заказы</span></div></div>
  <div class="panel cross rv">
    <?php if (isset($errors['form'])): ?><p class="small" style="color:var(--danger)"><?= e($errors['form']) ?></p><?php endif; ?>
    <form class="form" method="post" novalidate><?= csrf_field() ?>
      <div class="field<?= isset($errors['name']) ? ' invalid' : '' ?>"><label>Имя <b>*</b></label><input name="name" value="<?= e($old['name']) ?>" required maxlength="100"><span class="err"><?= e($errors['name'] ?? '') ?></span></div>
      <div class="form-row">
        <div class="field<?= isset($errors['email']) ? ' invalid' : '' ?>"><label>E-mail <b>*</b></label><input name="email" type="email" value="<?= e($old['email']) ?>" required maxlength="120"><span class="err"><?= e($errors['email'] ?? '') ?></span></div>
        <div class="field<?= isset($errors['phone']) ? ' invalid' : '' ?>"><label>Телефон</label><input name="phone" type="tel" value="<?= e($old['phone']) ?>" maxlength="30"><span class="err"><?= e($errors['phone'] ?? '') ?></span></div>
      </div>
      <div class="form-row">
        <div class="field<?= isset($errors['pass']) ? ' invalid' : '' ?>"><label>Пароль <b>*</b></label><input name="pass" type="password" required minlength="6" maxlength="72"><span class="err"><?= e($errors['pass'] ?? '') ?></span></div>
        <div class="field<?= isset($errors['pass2']) ? ' invalid' : '' ?>"><label>Повторите <b>*</b></label><input name="pass2" type="password" required><span class="err"><?= e($errors['pass2'] ?? '') ?></span></div>
      </div>
      <label class="check<?= isset($errors['consent']) ? ' invalid' : '' ?>"><input type="checkbox" name="consent" value="1" required><span>Согласен(на) на обработку данных. <b>*</b></span></label>
      <button class="btn btn-brass btn-lg" type="submit">Зарегистрироваться</button>
      <p class="form-note">Уже есть аккаунт? <a href="<?= BASE ?>login.php">Войти</a></p>
    </form>
  </div>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>