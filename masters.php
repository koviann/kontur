<?php
require_once __DIR__ . '/config.php';
$page = 'masters';
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $st = db()->prepare("SELECT * FROM masters WHERE id=? AND active=1"); $st->execute([$id]); $m = $st->fetch();
    if (!$m) redirect('masters.php');
    $page = 'master'; $page_title = $m['name'] . ' — мастер KONTUR';
    $st = db()->prepare("SELECT * FROM works WHERE master_id=? ORDER BY id"); $st->execute([$id]); $works = $st->fetchAll();
    $slots = fetch_slots(['master_id' => $id])['rows'];
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="page-head"><div class="wrap"><a class="kicker" href="<?= BASE ?>masters.php">← Все мастера</a><h1><?= e($m['name']) ?></h1><div class="tag-row"><span class="chip"><i class="chip-dot" style="background:<?= hue_color($m['hue']) ?>"></i><?= e($m['style']) ?></span><span class="chip">опыт <?= (int)$m['experience'] ?> лет</span></div></div></div>
    <section class="section"><div class="wrap master-hero"><div class="master-portrait cross"><?= art_svg($m['art']) ?></div><div><p style="font-size:1.05rem;max-width:620px"><?= e($m['bio']) ?></p><div class="price-list" style="max-width:420px;margin:22px 0"><div><span>Консультация и эскиз</span><b>бесплатно</b></div><div><span>Час работы</span><b><?= money($m['price_hour']) ?></b></div><div><span>Минимальный сеанс</span><b><?= money($m['price_min']) ?></b></div></div><div class="hero-cta" style="margin-bottom:0"><a class="btn btn-brass" href="<?= BASE ?>booking.php?master=<?= $m['id'] ?>">Записаться</a><a class="btn btn-line" href="<?= BASE ?>portfolio.php?master=<?= $m['id'] ?>">Все работы</a></div></div></div></section>
    <section class="section tint"><div class="wrap"><div class="sec-head rv"><div><span class="sec-index">Портфолио</span><h2 class="sec-title">Работы мастера</h2></div></div><div class="w-grid rv"><?php foreach ($works as $w): ?><a class="w-tile" href="<?= BASE ?>portfolio.php?master=<?= $m['id'] ?>"><div class="w-art"><?= art_svg($w['art']) ?></div><div class="w-cap"><div><div class="w-title"><?= e($w['title']) ?></div><div class="w-meta"><?= e($w['style']) ?></div></div><span class="w-price"><?= money($w['price']) ?></span></div></a><?php endforeach; ?></div></div></section>
    <section class="section"><div class="wrap"><div class="sec-head rv"><div><span class="sec-index">Неделя</span><h2 class="sec-title">Свободное время</h2></div></div><div class="tscroll rv"><table class="data"><thead><tr><th>День</th><th>Ближайшая дата</th><th>Время</th><th>Формат</th><th>Свободно</th><th></th></tr></thead><tbody><?php foreach ($slots as $s): ?><tr><td><span class="day-tag"><?= wd_short()[(int)$s['weekday']] ?></span></td><td class="mono"><?= fmt_date($s['date'], true) ?></td><td class="mono"><?= substr($s['time_start'], 0, 5) ?>–<?= substr($s['time_end'], 0, 5) ?></td><td><?= e($s['kind']) ?></td><td class="mono"><?= $s['left'] > 0 ? (int)$s['left'] . ' / ' . (int)$s['seats'] : '<span class="badge b-declined">нет</span>' ?></td><td><?php if ($s['left'] > 0): ?><a class="btn btn-line btn-sm" href="<?= BASE ?>booking.php?master=<?= $m['id'] ?>&slot=<?= $s['id'] ?>">Записаться</a><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div></section>
    <?php include __DIR__ . '/includes/footer.php'; exit;
}
$page_title = 'Мастера тату-студии KONTUR';
$masters = db()->query("SELECT * FROM masters WHERE active=1 ORDER BY id")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Команда студии</span><h1><?= count($masters) ?> мастеров — <?= count($masters) ?> почерков</h1><p class="lead">Каждый мастер работает в своих стилях. Посмотрите портфолио и записывайтесь напрямую к человеку.</p></div></div>
<section class="section"><div class="wrap" style="display:flex;flex-direction:column;gap:26px">
  <?php foreach ($masters as $i => $m): $st = db()->prepare("SELECT COUNT(*) c FROM works WHERE master_id=?"); $st->execute([$m['id']]); $wc = (int)$st->fetch()['c']; ?>
    <article class="panel cross rv" style="display:grid;grid-template-columns:<?= $i % 2 ? '1fr 220px' : '220px 1fr' ?>;gap:30px;align-items:center">
      <?php $portrait = '<div class="master-portrait" style="padding:18px">' . art_svg($m['art']) . '</div>';
      $info = '<div><div class="tag-row" style="margin-bottom:10px"><span class="chip"><i class="chip-dot" style="background:' . hue_color($m['hue']) . '"></i>' . e($m['style']) . '</span><span class="chip">опыт ' . (int)$m['experience'] . ' лет</span><span class="chip">' . $wc . ' работ</span></div><h2 style="margin:0 0 10px;font-size:1.7rem">' . e($m['name']) . '</h2><p class="muted" style="max-width:560px;margin:0 0 14px">' . e($m['bio']) . '</p><p class="mono" style="font-weight:700;margin:0 0 16px">' . money($m['price_hour']) . '/час · от ' . money($m['price_min']) . '</p><div class="hero-cta" style="margin:0"><a class="btn btn-ink btn-sm" href="' . BASE . 'masters.php?id=' . $m['id'] . '">Профиль и работы</a><a class="btn btn-brass btn-sm" href="' . BASE . 'booking.php?master=' . $m['id'] . '">Записаться</a></div></div>';
      echo $i % 2 ? $info . $portrait : $portrait . $info; ?>
    </article>
  <?php endforeach; ?>
</div></section>
<style>@media(max-width:768px){.panel[style*="grid-template-columns"]{grid-template-columns:1fr!important}.panel .master-portrait{max-width:220px}}</style>
<?php include __DIR__ . '/includes/footer.php'; ?>