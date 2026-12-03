<?php
require_once __DIR__ . '/config.php';
$page = 'contacts';
$page_title = 'Контакты и вопросы — тату-студия KONTUR, Тюмень';
include __DIR__ . '/includes/header.php';
$faq = [
    ['Больно ли делать татуировку?', 'Ощущения зависят от места: костные участки чувствительнее мягких. Большинство клиентов описывают процесс как терпимое царапанье. На длинных сеансах делаем паузы, а тонкие работы у Софии занимают меньше часа.'],
    ['Как подготовиться к сеансу?', 'Выспитесь, плотно поешьте за час до визита, не пейте алкоголь за сутки. Возьмите паспорт (работаем строго с 18 лет) и одежду, которая не давит на место будущей работы.'],
    ['Сколько заживает татуировка?', 'Верхний слой — 10–14 дней, полностью кожа восстанавливается за месяц. Первые дни носите плёнку, затем промывайте мягким мылом и наносите пантенол-крем. Памятку выдаём после сеанса, средства есть в каталоге.'],
    ['Можно ли перекрыть старую работу?', 'Да. Пришлите фото в заявке или приходите на консультацию: Артём и Дамир оценят, что можно перекрыть полностью, а что — осветлить лазером перед новой работой. Консультация бесплатна.'],
    ['Делаете ли цветные тату?', 'Ксения работает в традиционной палитре олдскула: красный, охра, зелёный. Остальные мастера — в чёрном и оттенках серого. Цвет обсуждаем на этапе эскиза.'],
    ['Как ухаживать зимой?', 'Зима — хорошее время для тату: нет солнца и жары. Главное — не распаривать кожу в горячей ванне и не надевать шерсть на свежую работу. Подробная памятка — в новостях студии.'],
];
?>
<div class="page-head">
  <div class="wrap">
    <span class="kicker">Мы рядом</span>
    <h1>Контакты и вопросы</h1>
    <p class="lead">Вход со стороны Республики, второй этаж, направо по коридору — до двери с контурной линией.</p>
  </div>
</div>
<section class="section">
  <div class="wrap">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="panel cross rv">
          <h3>Студия KONTUR</h3>
          <div class="info-list">
            <div><?= icon('pin') ?><div><b>Адрес</b><?= e($S['address']) ?></div></div>
            <div><?= icon('clock') ?><div><b>Часы работы</b><?= e($S['hours']) ?></div></div>
            <div><?= icon('phone') ?><div><b>Телефон</b><a href="tel:<?= e(preg_replace('/\D/', '', $S['phone'])) ?>"><?= e($S['phone']) ?></a></div></div>
            <div><?= icon('mail') ?><div><b>Почта</b><a href="mailto:<?= e($S['email']) ?>"><?= e($S['email']) ?></a></div></div>
          </div>
          <div class="toolbar" style="margin-top:18px">
            <a class="btn btn-brass btn-sm" href="<?= BASE ?>booking.php">Записаться <?= icon('arrow') ?></a>
            <a class="btn btn-line btn-sm" href="https://t.me/kontur_tattoo" target="_blank" rel="noopener">Telegram</a>
            <a class="btn btn-line btn-sm" href="https://vk.com/kontur_tattoo" target="_blank" rel="noopener">ВКонтакте</a>
          </div>
        </div>
        <div class="map-box rv" style="margin-top:20px">
          <svg viewBox="0 0 460 300" role="img" aria-label="Схема расположения студии">
            <rect width="460" height="300" fill="#EAE4D7"/>
            <g stroke="#D9D0BE" stroke-width="14" stroke-linecap="round">
              <path d="M-10 90 H470"/><path d="M-10 210 H470"/><path d="M120 -10 V310"/><path d="M330 -10 V310"/>
            </g>
            <g stroke="#C6BBA4" stroke-width="2" stroke-dasharray="6 6"><path d="M-10 150 H470"/><path d="M225 -10 V310"/></g>
            <g font-family="JetBrains Mono, Consolas, monospace" font-size="10" fill="#8C8474" letter-spacing="2">
              <text x="16" y="80">УЛ. РЕСПУБЛИКИ</text><text x="16" y="200">УЛ. МАЛЫГИНА</text>
              <text x="128" y="24" transform="rotate(90 128 24)">ПЕР. ГАЗОВЫЙ</text>
            </g>
            <circle cx="225" cy="90" r="26" fill="none" stroke="#A87B2F" stroke-width="1.5" stroke-dasharray="3 4"/>
            <circle cx="225" cy="90" r="9" fill="#1B1712"/>
            <path d="M225 90 L225 46" stroke="#1B1712" stroke-width="1.5"/>
            <rect x="168" y="24" width="114" height="26" rx="3" fill="#1B1712"/>
            <text x="225" y="41" text-anchor="middle" font-family="Georgia, serif" font-size="13" fill="#F4F0E8">KONTUR · 142</text>
            <text x="352" y="286" font-family="JetBrains Mono, monospace" font-size="9" fill="#8C8474" letter-spacing="1">СХЕМА · НЕ В МАСШТАБЕ</text>
          </svg>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="sec-head rv" style="margin-bottom:22px"><div><span class="sec-index">FAQ</span><h2 class="sec-title" style="font-size:1.7rem">Частые вопросы</h2></div></div>
        <div class="faq rv">
          <?php foreach ($faq as $i => $f): ?>
            <details <?= $i === 0 ? 'open' : '' ?>>
              <summary><?= e($f[0]) ?></summary>
              <div class="faq-a"><?= e($f[1]) ?></div>
            </details>
          <?php endforeach; ?>
        </div>
        <div class="cta-band rv" style="margin-top:26px;padding:34px 30px">
          <div><h2 style="font-size:1.4rem">Остались вопросы?</h2><p class="small">Позвоните или оставьте заявку — ответим в течение дня.</p></div>
          <a class="btn btn-brass" href="<?= BASE ?>booking.php">Задать вопрос <?= icon('arrow') ?></a>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>