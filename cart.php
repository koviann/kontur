<?php
require_once __DIR__ . '/config.php';
$page = 'cart'; $page_title = 'Корзина — тату-студия KONTUR';
$currentUser = user();
$errors = []; $old = ['name' => $currentUser['name'] ?? '', 'phone' => $currentUser['phone'] ?? ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $act = $_POST['action'] ?? '';
    if ($act === 'update') { cart_set((int)($_POST['id'] ?? 0), (int)($_POST['qty'] ?? 1)); redirect('cart.php'); }
    if ($act === 'remove') { cart_set((int)($_POST['id'] ?? 0), 0); flash('Товар убран из корзины', 'info'); redirect('cart.php'); }
    if ($act === 'checkout') {
        $old = array_merge($old, $_POST);
        [$errors, $oid, $total, $name] = checkout_create($currentUser ? (int)$currentUser['id'] : null, $_POST);
        if (!$errors) redirect('cart.php?ok=' . $oid);
    }
}
$items = cart_items(); $total = array_sum(array_column($items, 'line')); $count = array_sum(array_column($items, 'qty'));
$okId = (int)($_GET['ok'] ?? 0); $okOrder = null;
if ($okId && (($_SESSION['last_order'] ?? 0) === $okId || is_staff())) { $st = db()->prepare("SELECT * FROM orders WHERE id=?"); $st->execute([$okId]); $okOrder = $st->fetch(); }
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Самовывоз</span><h1>Корзина</h1><p class="lead">Оплата при получении в студии. Мы отложим товары и позвоним, когда заказ будет готов к выдаче.</p></div></div>
<section class="section"><div class="wrap">
  <?php if ($okOrder): ?>
    <div class="success-panel"><div class="ok-ring"><?= icon('check') ?></div><h2>Заказ №<?= (int)$okOrder['id'] ?> собран</h2><p><?= e($okOrder['name']) ?>, сумма <b class="mono"><?= money($okOrder['total']) ?></b>. Заберите в студии.</p><div class="success-actions"><a class="btn btn-ink" href="<?= BASE ?>account.php">Мои заказы</a><a class="btn btn-line" href="<?= BASE ?>shop.php">В каталог</a></div></div>
  <?php elseif (!$items): ?>
    <div class="empty-state"><?= art_svg('cert') ?><h3>В корзине пока пусто</h3><a class="btn btn-brass" href="<?= BASE ?>shop.php">Открыть каталог</a></div>
  <?php else: ?>
    <div class="cart-layout">
      <div class="cart-items">
        <?php foreach ($items as $i): ?>
          <div class="c-row" data-id="<?= $i['id'] ?>">
            <div class="c-art"><?= art_svg($i['art']) ?></div>
            <div><div class="c-name"><?= e($i['name']) ?></div><div class="mono small muted"><?= money($i['price']) ?> / шт. · остаток <?= (int)$i['stock'] ?></div></div>
            <form class="qty" method="post" action="<?= BASE ?>cart.php"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= $i['id'] ?>"><button type="button" class="q-btn" data-dir="down"><?= icon('minus') ?></button><input type="number" name="qty" value="<?= (int)$i['qty'] ?>" min="1" max="<?= (int)$i['stock'] ?>"><button type="button" class="q-btn" data-dir="up"><?= icon('plus') ?></button></form>
            <span class="c-sum" data-line="<?= $i['id'] ?>"><?= money($i['line']) ?></span>
            <form method="post" action="<?= BASE ?>cart.php" style="display:contents"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= $i['id'] ?>"><button class="c-remove" aria-label="Убрать"><?= icon('trash') ?></button></form>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="panel summary cross">
        <h3>Итого</h3>
        <div class="sum-row"><span>Товары</span><span class="mono" id="sumCount"><?= $count ?> шт.</span></div>
        <div class="sum-row"><span>Стоимость</span><span class="mono" id="sumGoods"><?= money($total) ?></span></div>
        <div class="sum-row"><span>Самовывоз</span><span class="mono">0 ₽</span></div>
        <div class="sum-row total"><span>К оплате</span><span id="sumTotal"><?= money($total) ?></span></div>
        <?php if (isset($errors['form'])): ?><p class="small" style="color:var(--danger)"><?= e($errors['form']) ?></p><?php endif; ?>
        <form class="form" id="checkoutForm" method="post" action="<?= BASE ?>cart.php" style="margin-top:16px" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
          <div class="field<?= isset($errors['name']) ? ' invalid' : '' ?>"><label>Имя <b>*</b></label><input name="name" value="<?= e($old['name']) ?>" required maxlength="100"><span class="err"><?= e($errors['name'] ?? '') ?></span></div>
          <div class="field<?= isset($errors['phone']) ? ' invalid' : '' ?>"><label>Телефон <b>*</b></label><input name="phone" type="tel" value="<?= e($old['phone']) ?>" required maxlength="30"><span class="err"><?= e($errors['phone'] ?? '') ?></span></div>
          <button class="btn btn-brass btn-block" type="submit">Оформить заказ</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>