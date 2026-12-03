<?php
require_once __DIR__ . '/config.php';
$page = 'shop'; $page_title = 'Каталог — тату-студия KONTUR';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add' && csrf_ok()) {
    $id = (int)($_POST['id'] ?? 0); $qty = max(1, (int)($_POST['qty'] ?? 1));
    $q = cart_set($id, (cart()[$id] ?? 0) + $qty);
    if ($q > 0) flash('Товар добавлен в корзину'); else flash('Товара нет в наличии', 'danger');
    redirect('shop.php');
}
$products = db()->query("SELECT * FROM products WHERE active=1 ORDER BY id")->fetchAll();
$cats = db()->query("SELECT DISTINCT category FROM products WHERE active=1 ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Каталог студии</span><h1>Уход и сертификаты</h1><p class="lead">Самовывоз из студии, оплата при получении.</p></div></div>
<section class="section"><div class="wrap">
  <div class="shop-tools rv"><div class="filter-chips"><button class="fchip active" data-cat-filter="all">Все</button><?php foreach ($cats as $c): ?><button class="fchip" data-cat-filter="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?></div>
    <div class="f-field" style="max-width:220px"><label for="shopSort">Сортировка</label><select id="shopSort"><option value="default">По умолчанию</option><option value="price-asc">Сначала дешевле</option><option value="price-desc">Сначала дороже</option><option value="name">По названию</option></select></div></div>
  <div class="row g-4 rv" id="shopGrid">
    <?php foreach ($products as $p): ?>
      <div class="col-md-6 col-lg-4" data-cat="<?= e($p['category']) ?>" data-price="<?= (int)$p['price'] ?>" data-name="<?= e($p['name']) ?>" data-id="<?= $p['id'] ?>" data-product>
        <article class="p-card cross"><div class="p-art"><?= art_svg($p['art']) ?></div><div class="p-body">
          <span class="p-cat"><?= e($p['category']) ?></span><span class="p-name"><?= e($p['name']) ?></span><span class="p-desc"><?= e($p['descr']) ?></span>
          <div style="display:flex;justify-content:space-between;align-items:baseline"><span class="p-price"><?= money($p['price']) ?></span><span class="p-stock"><?= (int)$p['stock'] > 0 ? ((int)$p['stock'] > 5 ? 'в наличии' : 'осталось ' . (int)$p['stock']) : 'нет в наличии' ?></span></div>
          <?php if ((int)$p['stock'] > 0): ?>
          <form class="p-actions" method="post" action="<?= BASE ?>shop.php"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="<?= $p['id'] ?>"><div class="qty"><button type="button" class="q-btn" onclick="var i=this.parentNode.querySelector('input');i.value=Math.max(1,+i.value-1)"><?= icon('minus') ?></button><input type="number" name="qty" value="1" min="1" max="<?= (int)$p['stock'] ?>"><button type="button" class="q-btn" onclick="var i=this.parentNode.querySelector('input');i.value=Math.min(<?= (int)$p['stock'] ?>,+i.value+1)"><?= icon('plus') ?></button></div><button class="btn btn-ink btn-sm" style="flex:1" data-add="<?= $p['id'] ?>"><?= icon('cart') ?> В корзину</button></form>
          <?php else: ?><button class="btn btn-line btn-sm btn-block" disabled>Нет в наличии</button><?php endif; ?>
        </div></article>
      </div>
    <?php endforeach; ?>
  </div>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>