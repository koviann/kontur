<?php
require_once __DIR__ . '/config.php';
$page = 'schedule';
$page_title = 'Расписание сеансов — тату-студия KONTUR, Тюмень';
$f = ['master_id' => (int)($_GET['master_id'] ?? 0), 'day' => (int)($_GET['day'] ?? 0),
      'kind' => trim($_GET['kind'] ?? ''), 'q' => trim($_GET['q'] ?? '')];
$data = fetch_slots($f);
$rows = $data['rows']; $days = $data['days'];
$masters = db()->query("SELECT id,name FROM masters WHERE active=1 ORDER BY id")->fetchAll();
$kinds = db()->query("SELECT DISTINCT kind FROM slots ORDER BY kind")->fetchAll(PDO::FETCH_COLUMN);
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div class="wrap">
    <span class="kicker">Неделя студии</span>
    <h1>Расписание сеансов</h1>
    <p class="lead">Выберите мастера и удобный день — свободное время обновляется сразу. Расписание действует еженедельно, место закрепляется за вами после подтверждения заявки.</p>
  </div>
</div>
<section class="section">
  <div class="wrap">
    <div class="week-strip rv" role="group" aria-label="Быстрый выбор дня">
      <?php foreach (wd_short() as $n => $short): ?>
        <button type="button" class="ws-cell <?= $f['day'] === $n ? 'active' : '' ?>" data-day="<?= $n ?>">
          <b><?= $short ?></b><span class="ws-n"><?= $days[$n] ?></span>
        </button>
      <?php endforeach; ?>
    </div>

    <form class="filters rv" id="sf" method="get" action="<?= BASE ?>schedule.php">
      <div class="f-field">
        <label for="fMaster">Мастер</label>
        <select name="master_id" id="fMaster">
          <option value="0">Все мастера</option>
          <?php foreach ($masters as $m): ?><option value="<?= $m['id'] ?>" <?= $f['master_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="f-field">
        <label for="fDay">День недели</label>
        <select name="day" id="fDay">
          <option value="0">Любой день</option>
          <?php foreach (wd() as $n => $name): ?><option value="<?= $n ?>" <?= $f['day'] === $n ? 'selected' : '' ?>><?= $name ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="f-field">
        <label for="fKind">Формат</label>
        <select name="kind" id="fKind">
          <option value="">Все форматы</option>
          <?php foreach ($kinds as $k): ?><option value="<?= e($k) ?>" <?= $f['kind'] === $k ? 'selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="f-field">
        <label for="fQ">Поиск</label>
        <input type="search" name="q" id="fQ" value="<?= e($f['q']) ?>" placeholder="Имя, стиль, формат…" autocomplete="off">
      </div>
      <button type="button" class="btn btn-line btn-sm" id="sfReset">Сбросить</button>
    </form>

    <p class="count-label" id="schedCount">Найдено: <?= count($rows) ?></p>

    <div class="tscroll rv" id="schedTable" <?= $rows ? '' : 'class="hide"' ?>>
      <table class="data">
        <thead><tr><th>День</th><th>Время</th><th>Мастер</th><th>Формат</th><th>Мест</th><th>Стоимость</th><th></th></tr></thead>
        <tbody id="schedBody">
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><span class="day-tag"><?= wd_short()[(int)$r['weekday']] ?></span></td>
            <td class="mono"><?= substr($r['time_start'], 0, 5) ?>–<?= substr($r['time_end'], 0, 5) ?></td>
            <td><span class="chip"><i class="chip-dot" style="background:<?= hue_color($r['hue']) ?>"></i><?= e($r['master_name']) ?></span>
              <div class="small muted" style="margin-top:4px"><?= e($r['master_style']) ?></div></td>
            <td><?= e($r['kind']) ?></td>
            <td class="mono"><?= $r['left'] > 0 ? (int)$r['left'] . ' / ' . (int)$r['seats'] : '<span class="badge b-declined">нет</span>' ?></td>
            <td class="mono">от <?= money($r['price_min']) ?></td>
            <td><?php if ($r['left'] > 0): ?><a class="btn btn-line btn-sm" href="<?= BASE ?>booking.php?master=<?= $r['master_id'] ?>&slot=<?= $r['id'] ?>">Записаться</a><?php else: ?><span class="small muted">—</span><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="empty-state <?= $rows ? 'hide' : '' ?>" id="schedEmpty">
      <?= art_svg('moth') ?>
      <h3>На этот день сеансов нет</h3>
      <p>Попробуйте другой день или сбросьте фильтры.</p>
      <button class="btn btn-line btn-sm" id="emptyReset" type="button">Сбросить фильтры</button>
    </div>
    <div class="empty-state hide" id="schedError">
      <?= art_svg('snake') ?>
      <h3>Не удалось загрузить расписание</h3>
      <p>Проверьте соединение и попробуйте ещё раз.</p>
      <button class="btn btn-ink btn-sm" id="schedRetry" type="button">Повторить запрос</button>
    </div>

    <div class="xml-note rv" style="margin-top:22px"><?= icon('clock') ?><span>Свободное время — ещё не бронь. Мы перезвоним и подтвердим запись в течение дня. Не нашли удобный день? Напишите нам — подберём индивидуальное время.</span></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>