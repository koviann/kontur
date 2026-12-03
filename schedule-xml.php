<?php
require_once __DIR__ . '/config.php';
if (!is_staff()) redirect('index.php');
$page_noindex = true;
$page = 'schedule-xml'; $page_title = 'XML и XSLT: расписание KONTUR';
$xmlPath = ROOT . '/data/schedule.xml'; $xslPath = ROOT . '/data/schedule.xsl';
if (!file_exists($xmlPath)) generate_xml();
$view = ($_GET['view'] ?? 'table') === 'list' ? 'list' : 'table';
libxml_use_internal_errors(true);
$xmlDom = new DOMDocument('1.0', 'UTF-8');
$xmlOk = $xmlDom->load($xmlPath);
$xmlErrors = libxml_get_errors(); libxml_clear_errors();
$simple = $xmlOk ? simplexml_load_file($xmlPath) : false;
$issues = []; $count = 0; $rootOk = false;
if (!$xmlOk || !$simple) $issues[] = 'XML-документ не читается (синтаксис).';
else {
    $rootOk = ($xmlDom->documentElement && $xmlDom->documentElement->nodeName === 'schedule');
    if (!$rootOk) $issues[] = 'Неверный корневой элемент: ожидался <schedule>, получен <' . $xmlDom->documentElement->nodeName . '>.';
    else {
        $required = ['master', 'style', 'kind', 'start', 'end', 'seats', 'price'];
        foreach ($simple->session as $s) {
            $count++;
            $day = (int)$s['day'];
            if ($day < 1 || $day > 7) $issues[] = 'Запись id=' . $s['id'] . ': day вне 1–7';
            foreach ($required as $f) if (!isset($s->$f) || trim((string)$s->$f) === '') $issues[] = 'Запись id=' . $s['id'] . ': нет поля ' . $f;
            if (!preg_match('/^\d{2}:\d{2}$/', (string)$s->start) || !preg_match('/^\d{2}:\d{2}$/', (string)$s->end)) $issues[] = 'Запись id=' . $s['id'] . ': время не ЧЧ:ММ';
        }
    }
}
$valid = $xmlOk && $rootOk && !$issues;
$xslAvailable = class_exists('XSLTProcessor');
$transformed = ''; $xslError = '';
if ($valid && $xslAvailable && file_exists($xslPath)) {
    $xslDom = new DOMDocument('1.0', 'UTF-8');
    if (!$xslDom->load($xslPath)) $xslError = 'XSL-файл не читается.';
    else {
        $proc = new XSLTProcessor();
        if (!@$proc->importStylesheet($xslDom)) $xslError = 'XSL не является таблицей стилей XSLT.';
        else { $transformed = (string)@$proc->transformToXML($xmlDom); if ($transformed === '') $xslError = 'Преобразование XSLT не удалось.'; }
    }
    if ($xslError) { foreach (libxml_get_errors() as $e) $xslError .= ' ' . trim($e->message); libxml_clear_errors(); log_write('XSLT: ' . $xslError); }
}
$xmlContent = file_get_contents($xmlPath);
$fs = strpos($xmlContent, '<session'); $fe = strpos($xmlContent, '</session>');
$xmlFragment = $fs !== false ? substr($xmlContent, $fs, $fe - $fs + 10) : '';
$xslContent = file_get_contents($xslPath);
$xs = strpos($xslContent, '<xsl:for-each'); $xe = strpos($xslContent, '</xsl:for-each>');
$xslFragment = $xs !== false ? substr($xslContent, $xs, $xe - $xs + 15) : '';
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><span class="kicker">Учебный модуль · ПМ.09</span><h1>Расписание: XML → XSLT → HTML</h1><p class="lead">Проверка структуры выполняется до преобразования. Пустое расписание допустимо, чужой формат — нет.</p></div></div>
<section class="section"><div class="wrap">
  <div class="toolbar rv" style="justify-content:space-between"><div class="filter-chips"><a class="fchip <?= $view === 'table' ? 'active' : '' ?>" href="<?= BASE ?>schedule-xml.php">Таблица (XSLT)</a><a class="fchip <?= $view === 'list' ? 'active' : '' ?>" href="<?= BASE ?>schedule-xml.php?view=list">Список (PHP)</a></div>
    <div style="display:flex;gap:8px"><a class="btn btn-line btn-sm" href="<?= BASE ?>data/schedule.xml" target="_blank">XML</a><a class="btn btn-line btn-sm" href="<?= BASE ?>data/schedule.xsl" target="_blank">XSL</a><a class="btn btn-line btn-sm" href="<?= BASE ?>schedule.php">← Живое расписание</a></div></div>
  <?php if ($valid): ?><div class="xml-note rv"><?= icon('check') ?><span><b>Структура XML корректна:</b> <?= $count ?> записей, корень &lt;schedule&gt;, обязательные поля и диапазоны проверены. Обновлено: <?= e((string)$simple['updated']) ?>.</span></div>
  <?php else: ?><div class="xml-note rv" style="border-color:var(--danger);color:var(--danger)"><?= icon('x') ?><span><?= e(implode('; ', $issues)) ?> Преобразование остановлено.</span></div><?php endif; ?>
  <?php if ($valid && $view === 'table'): ?>
    <?php if ($transformed !== ''): ?><div class="tscroll rv"><?= $transformed ?></div>
    <?php elseif ($xslError): ?><div class="xml-note rv" style="border-color:var(--danger);color:var(--danger)"><?= icon('x') ?><span><?= e($xslError) ?></span></div>
    <?php else: ?><div class="xml-note rv"><?= icon('shield') ?><span>Модуль XSL PHP не включён — включите extension=xsl. Список средствами PHP доступен по вкладке выше.</span></div><?php endif; ?>
  <?php elseif ($valid && $view === 'list'): ?>
    <div class="panel rv"><h3>Список занятий — обход XML средствами PHP</h3>
      <?php $byDay = []; foreach ($simple->session as $s) { $d = (int)$s['day']; if (isset(wd()[$d])) $byDay[$d][] = $s; } ksort($byDay); ?>
      <?php foreach ($byDay as $day => $list): ?><p class="mono" style="margin:18px 0 6px;color:var(--brass)"><?= wd()[$day] ?></p><ul style="list-style:none;padding:0;margin:0"><?php foreach ($list as $s): ?><li style="padding:8px 0;border-bottom:1px dashed var(--line2);display:flex;gap:14px;flex-wrap:wrap"><span class="mono"><?= e($s->start) ?>–<?= e($s->end) ?></span><b><?= e($s->master) ?></b><span class="muted"><?= e($s->style) ?> · <?= e($s->kind) ?></span></li><?php endforeach; ?></ul><?php endforeach; ?>
      <?php if (!$count): ?><p class="muted">Расписание пусто — это допустимо.</p><?php endif; ?>
    </div>
  <?php endif; ?>
  <div class="row g-4" style="margin-top:34px">
    <div class="col-lg-6 rv"><h3 style="font-size:1.2rem">Фрагмент XML</h3><div class="code-box"><button class="copy-btn" data-copy="<?= e($xmlFragment) ?>"><?= icon('copy') ?> копировать</button><pre style="margin:0;white-space:pre-wrap"><?= e($xmlFragment) ?></pre></div></div>
    <div class="col-lg-6 rv"><h3 style="font-size:1.2rem">Фрагмент XSLT</h3><div class="code-box"><button class="copy-btn" data-copy="<?= e($xslFragment) ?>"><?= icon('copy') ?> копировать</button><pre style="margin:0;white-space:pre-wrap"><?= e($xslFragment) ?></pre></div></div>
  </div>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>