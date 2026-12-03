<?php
require_once __DIR__ . '/config.php';
$page = 'portfolio'; $page_title = 'Работы мастеров — KONTUR';
$works = db()->query("SELECT w.*, m.name master_name, m.hue FROM works w JOIN masters m ON m.id=w.master_id WHERE m.active=1 ORDER BY w.id")->fetchAll();
$masters = db()->query("SELECT id,name FROM masters WHERE active=1 ORDER BY id")->fetchAll();
$styles = db()->query("SELECT DISTINCT style FROM works ORDER BY style")->fetchAll(PDO::FETCH_COLUMN);
$fMaster = (int)($_GET['master'] ?? 0); $fStyle = trim((string)($_GET['style'] ?? 'all'));
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Портфолио</span><h1>Работы студии</h1><p class="lead">Нажмите на эскиз, чтобы рассмотреть и записаться с похожей идеей.</p></div></div>
<section class="section"><div class="wrap">
  <div class="shop-tools rv"><div class="filter-chips"><button class="fchip <?= $fStyle === 'all' ? 'active' : '' ?>" data-style-filter="all">Все стили</button><?php foreach ($styles as $s): ?><button class="fchip <?= $fStyle === $s ? 'active' : '' ?>" data-style-filter="<?= e($s) ?>"><?= e($s) ?></button><?php endforeach; ?></div>
    <div class="f-field" style="max-width:230px"><label for="pfMaster">Мастер</label><select id="pfMaster"><option value="0">Все мастера</option><?php foreach ($masters as $m): ?><option value="<?= $m['id'] ?>" <?= $fMaster === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select></div></div>
  <p class="count-label" id="pfCount">Показано работ: <?= count($works) ?></p>
  <div class="w-grid rv">
    <?php foreach ($works as $w): ?>
      <article class="w-tile" tabindex="0" role="button" data-id="<?= $w['id'] ?>" data-master="<?= $w['master_id'] ?>" data-style="<?= e($w['style']) ?>" data-title="<?= e($w['title']) ?>" data-master-name="<?= e($w['master_name']) ?>" data-hue="<?= hue_color($w['hue']) ?>" data-hours="<?= e(str_replace('.', ',', (string)$w['hours'])) ?>" data-price="<?= (int)$w['price'] ?>" data-desc="<?= e($w['descr']) ?>">
        <div class="w-art"><?= art_svg($w['art']) ?><span class="w-hover"><?= icon('eye') ?> рассмотреть</span></div>
        <div class="w-cap"><div><div class="w-title"><?= e($w['title']) ?></div><div class="w-meta"><?= e($w['style']) ?> · <?= e($w['master_name']) ?></div></div><span class="w-price"><?= money($w['price']) ?></span></div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
<div class="modal" id="workModal" role="dialog" aria-modal="true"><div class="scrim"></div><div class="modal-box"><button class="modal-close" aria-label="Закрыть"><?= icon('x') ?></button><div class="modal-art"></div><div class="modal-info"><span class="chip" data-m-chip></span><h3 data-m-title></h3><p class="mono small muted" data-m-meta></p><p data-m-desc style="color:var(--graphite)"></p><div class="price-list"><div><span>Стоимость работы</span><b data-m-price></b></div></div><a class="btn btn-brass" data-m-cta href="#">Хочу похожую</a></div></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>