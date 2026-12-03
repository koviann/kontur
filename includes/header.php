<?php
require_once __DIR__ . '/../config.php';
log_visit();
$U = user(); $S = settings_all(); $cartN = cart_count();
$cur = basename($_SERVER['SCRIPT_NAME']);
$navActive = ['masters.php' => 'masters', 'portfolio.php' => 'portfolio', 'schedule.php' => 'schedule', 'shop.php' => 'shop', 'cart.php' => 'shop', 'news.php' => 'news', 'contacts.php' => 'contacts', 'booking.php' => 'booking'];
$active = $navActive[$cur] ?? '';
$pageTitle = $page_title ?? setting('seo_title');
$pageDesc = $page_desc ?? setting('seo_desc');
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<?php if (!empty($page_noindex)): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="ru_RU">
<meta name="theme-color" content="#1B1712">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='8' fill='%231B1712'/%3E%3Ctext x='32' y='45' font-family='Georgia' font-size='38' fill='%23F4F0E8' text-anchor='middle'%3EK%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Prata&family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE ?>assets/style.css" rel="stylesheet">
<link href="<?= BASE ?>assets/fix.css" rel="stylesheet">
<script defer src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script defer src="<?= BASE ?>assets/app.js"></script>
</head>
<body data-page="<?= e($page ?? '') ?>" data-base="<?= e(BASE) ?>">
<a class="skip" href="#main">К содержимому</a>
<header class="site-head" id="siteHead"><div class="wrap head-in">
  <a class="logo" href="<?= BASE ?>index.php"><span class="logo-mark">K</span><span class="logo-word">KONTUR<span class="logo-sub">тату-студия · тюмень</span></span></a>
  <nav class="main-nav" aria-label="Основное меню">
    <?php foreach ([['masters', 'masters.php', 'Мастера'], ['portfolio', 'portfolio.php', 'Работы'], ['schedule', 'schedule.php', 'Расписание'], ['shop', 'shop.php', 'Магазин'], ['news', 'news.php', 'Новости'], ['contacts', 'contacts.php', 'Контакты']] as $l): ?>
      <a href="<?= BASE . $l[1] ?>" class="<?= $active === $l[0] ? 'active' : '' ?>"><?= $l[2] ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="head-actions">
    <a class="icon-btn" href="<?= BASE ?>cart.php" title="Корзина"><?= icon('cart') ?><span class="cart-badge <?= $cartN ? '' : 'zero' ?>" id="cartBadge"><?= $cartN ?></span></a>
    <?php if ($U): ?><?php if (is_staff()): ?><a class="icon-btn staff-link" href="<?= BASE ?>admin/index.php" title="Панель управления"><?= icon('shield') ?></a><?php endif; ?><a class="icon-btn" href="<?= BASE ?>account.php" title="Личный кабинет"><span class="avatar"><?= e(mb_substr($U['name'], 0, 1)) ?></span></a>
    <?php else: ?><a class="icon-btn" href="<?= BASE ?>login.php" title="Войти"><?= icon('user') ?></a><?php endif; ?>
    <a class="btn btn-brass btn-sm head-cta" href="<?= BASE ?>booking.php">Записаться</a>
    <button class="icon-btn burger" id="burger" aria-label="Меню" aria-expanded="false"><?= icon('menu') ?></button>
  </div>
</div></header>
<div class="mobile-menu" id="mobileMenu" aria-hidden="true"><div class="mm-links">
  <?php foreach ([['masters.php', 'Мастера'], ['portfolio.php', 'Работы'], ['schedule.php', 'Расписание'], ['shop.php', 'Магазин'], ['news.php', 'Новости'], ['contacts.php', 'Контакты'], ['account.php', $U ? 'Личный кабинет' : 'Войти']] as $i => $l): ?><a href="<?= BASE . $l[0] ?>" style="--i:<?= $i ?>"><?= $l[1] ?></a><?php endforeach; ?>
  <?php if (is_staff()): ?><a href="<?= BASE ?>admin/index.php" style="--i:7">Панель управления</a><?php endif; ?>
</div><div class="mm-foot"><a class="btn btn-brass btn-lg" href="<?= BASE ?>booking.php">Записаться на сеанс</a><p class="mono small"><?= e($S['phone'] ?? '') ?> · <?= e($S['address'] ?? '') ?></p></div></div>
<main id="main">