<?php
require_once __DIR__ . '/config.php';
$page = 'news';
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $st = db()->prepare("SELECT * FROM news WHERE id=? AND published=1");
    $st->execute([$id]);
    $n = $st->fetch();
    if (!$n) redirect('news.php');
    $page = 'article';
    $page_title = $n['title'] . ' — новости KONTUR';
    include __DIR__ . '/includes/header.php';
    ?>
    <div class="page-head">
      <div class="wrap">
        <a class="kicker" href="<?= BASE ?>news.php">← Все новости</a>
        <h1 style="max-width:820px"><?= e($n['title']) ?></h1>
        <div class="tag-row"><span class="chip"><?= e($n['tag']) ?></span><span class="chip"><?= fmt_date($n['created_at']) ?></span></div>
      </div>
    </div>
    <section class="section">
      <div class="wrap article">
        <?= art_svg($n['art']) ?>
        <?php foreach (preg_split('/\\\\n|\n/', $n['body']) as $par): if (trim($par)): ?>
          <p><?= e(trim($par)) ?></p>
        <?php endif; endforeach; ?>
        <div class="toolbar" style="margin-top:26px">
          <button class="btn btn-line btn-sm" data-copy="<?= e($n['title']) ?> — читайте на сайте KONTUR"><?= icon('copy') ?> Скопировать анонс</button>
          <a class="btn btn-brass btn-sm" href="<?= BASE ?>booking.php">Записаться на сеанс</a>
        </div>
      </div>
    </section>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit;
}
$page_title = 'Новости тату-студии KONTUR';
$news = db()->query("SELECT * FROM news WHERE published=1 ORDER BY created_at DESC")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div class="wrap">
    <span class="kicker">Журнал студии</span>
    <h1>Новости</h1>
    <p class="lead">Новые мастера, флэш-дни, акции и памятки по уходу — всё, что происходит в студии.</p>
  </div>
</div>
<section class="section">
  <div class="wrap">
    <div class="row g-4 rv">
      <?php foreach ($news as $n): ?>
        <div class="col-md-6 col-lg-4">
          <a class="n-card" href="<?= BASE ?>news.php?id=<?= $n['id'] ?>">
            <div class="n-art"><?= art_svg($n['art']) ?></div>
            <div class="n-body">
              <div class="n-meta"><span class="n-tag"><?= e($n['tag']) ?></span><span><?= fmt_date($n['created_at']) ?></span></div>
              <h3 class="n-title"><?= e($n['title']) ?></h3>
              <span class="n-ex"><?= e(mb_substr(trim(preg_split('/\\\\n|\n/', $n['body'])[0]), 0, 120)) ?>…</span>
              <span class="sec-link" style="padding:0">Читать <?= icon('arrow') ?></span>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>