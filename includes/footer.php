</main>
<footer class="site-foot"><div class="wrap">
  <div class="foot-brand" aria-hidden="true">KONTUR</div>
  <div class="foot-grid">
    <div class="foot-col"><h4>Студия</h4>
      <p><?= icon('pin') ?> <?= e($S['address'] ?? '') ?></p>
      <p><?= icon('clock') ?> <?= e($S['hours'] ?? '') ?></p>
      <p><?= icon('phone') ?> <a href="tel:<?= e(preg_replace('/\D/', '', $S['phone'] ?? '')) ?>"><?= e($S['phone'] ?? '') ?></a></p>
      <p><?= icon('mail') ?> <a href="mailto:<?= e($S['email'] ?? '') ?>"><?= e($S['email'] ?? '') ?></a></p>
    </div>
    <div class="foot-col"><h4>Разделы</h4>
      <a href="<?= BASE ?>masters.php">Мастера и стили</a>
      <a href="<?= BASE ?>portfolio.php">Работы</a>
      <a href="<?= BASE ?>schedule.php">Расписание</a>
      <a href="<?= BASE ?>shop.php">Уход и сертификаты</a>
      <a href="<?= BASE ?>booking.php">Запись на сеанс</a>
    </div>
    <div class="foot-col"><h4>Клиентам</h4>
      <a href="<?= BASE ?>news.php">Новости и акции</a>
      <a href="<?= BASE ?>news.php?id=2">Уход за татуировкой</a>
      <a href="<?= BASE ?>contacts.php">Вопросы и ответы</a>
      <a href="<?= BASE ?><?= $U ? 'account.php' : 'login.php' ?>">Личный кабинет</a>
      <a href="https://t.me/kontur_tattoo" target="_blank" rel="noopener">Telegram студии</a>
    </div>
    <div class="foot-col foot-cta"><h4>Первая линия — самая важная</h4><p class="small">Консультация и эскиз бесплатно. Обсудим идею и подберём мастера.</p><a class="btn btn-brass" href="<?= BASE ?>booking.php">Записаться <?= icon('arrow') ?></a></div>
  </div>
  <div class="foot-bottom mono"><span>© <?= date('Y') ?> KONTUR · Тюмень</span><span>Только 18+ · Одноразовый инструмент · Сертифицированные пигменты</span></div>
</div></footer>
<button class="backtop" id="backtop" aria-label="Наверх"><?= icon('up') ?></button>
<div class="toasts" id="toasts" aria-live="polite">
  <?php foreach (flashes() as $f): ?><div class="k-toast t-<?= e($f['t']) ?>"><span><?= e($f['m']) ?></span><button class="t-x" aria-label="Закрыть">✕</button></div><?php endforeach; ?>
</div>
</body></html>