<?php
require_once __DIR__ . '/config.php';
if (!is_staff()) redirect('index.php');
$page_noindex = true;
$page = 'docs';
$page_title = 'Техническое задание и карта сайта — проект тату-студии KONTUR';
include __DIR__ . '/includes/header.php';
$schema = [
    'users' => [['id', 'PK'], ['name', 'имя'], ['email', 'уникальный'], ['phone', 'телефон'], ['pass_hash', 'хэш bcrypt'], ['role', 'client / editor / admin'], ['created_at', 'дата']],
    'masters' => [['id', 'PK'], ['name', 'имя'], ['style', 'основной стиль'], ['tags', 'все стили'], ['experience', 'лет опыта'], ['price_hour / price_min', 'цены'], ['hue / art', 'цвет и эскиз'], ['active', 'видимость']],
    'works' => [['id', 'PK'], ['master_id', 'FK → masters.id'], ['title / style', 'работа'], ['art', 'SVG-эскиз'], ['hours / price', 'сеанс и цена'], ['descr', 'описание']],
    'slots' => [['id', 'PK'], ['master_id', 'FK → masters.id'], ['weekday', 'день 1–7'], ['time_start / time_end', 'окно'], ['kind', 'формат'], ['seats', 'мест']],
    'requests' => [['id', 'PK'], ['user_id', 'FK → users.id'], ['master_id', 'FK → masters.id'], ['slot_id', 'FK → slots.id'], ['name / phone / email', 'контакты'], ['idea / pref_date', 'идея и дата'], ['status', '5 статусов'], ['deleted', 'мягкое удаление']],
    'products' => [['id', 'PK'], ['name / category', 'товар'], ['price / stock', 'цена и остаток'], ['art / descr', 'вид и описание'], ['active', 'видимость']],
    'orders' => [['id', 'PK'], ['user_id', 'FK → users.id'], ['name / phone', 'получатель'], ['total / status', 'сумма и статус']],
    'order_items' => [['id', 'PK'], ['order_id', 'FK → orders.id'], ['product_id', 'FK → products.id'], ['product_name', 'снимок названия'], ['qty / price', 'позиция']],
    'news' => [['id', 'PK'], ['title / tag', 'заголовок'], ['art / body', 'материал'], ['published', 'публикация']],
    'settings' => [['k', 'PK — ключ'], ['v', 'значение (SEO, контакты, анонс)']],
    'visits' => [['id', 'PK'], ['day / path', 'день и страница'], ['is_unique', 'визит или просмотр'], ['ts', 'время']],
];
$pk = [
    ['ПК 9.1', 'Техническое задание по требованиям заказчика', 'Эта страница: назначение, роли, карта сайта', 'docs.php'],
    ['ПК 9.2', 'Разработка веб-приложения по ТЗ', 'PHP-сценарии: мастера, расписание, запись, магазин, кабинет', 'index.php'],
    ['ПК 9.3', 'Интерфейс пользователя по ТЗ', 'Адаптивная вёрстка на Bootstrap + собственная дизайн-система', 'masters.php'],
    ['ПК 9.4', 'Техническое сопровождение и восстановление', 'Панель: обновление расписания, SQL-дамп и восстановление', 'admin/index.php?tab=backup'],
    ['ПК 9.5', 'Тестирование веб-приложения', 'Проверка полей записи, вход/выход, AJAX-ошибки, протокол проверок', 'admin/index.php?tab=security'],
    ['ПК 9.6', 'Размещение приложения в сети', 'Учебный сервер + форма регистрации; адрес публикации в настройках', 'register.php'],
    ['ПК 9.7', 'Сбор статистики о работе приложения', 'Встроенный счётчик визитов и просмотров, график за 14 дней', 'admin/index.php?tab=stats'],
    ['ПК 9.8', 'Аудит безопасности по регламентам', 'Протокол: права доступа, XSS, SQL-инъекции, CSRF, хэши, журнал ошибок', 'admin/index.php?tab=security'],
    ['ПК 9.9', 'Модернизация с учётом требований поисковых систем', 'Редактируемые title и description, SEO-предпросмотр сниппета', 'admin/index.php?tab=settings'],
    ['ПК 9.10', 'Продвижение приложения в сети', 'Анонс сайта с копированием, новости и стартовые показатели', 'admin/index.php?tab=stats'],
];
?>
<div class="page-head">
  <div class="wrap">
    <span class="kicker">Учебный проект · ПМ.09 · Приложение А</span>
    <h1>Техническое задание и карта сайта</h1>
    <p class="lead">Проектирование, разработка и оптимизация веб-приложения «Сайт тату-студии KONTUR». Заказчик — студия KONTUR, Тюмень. Исполнитель — студентка группы ИС-23-1, специальность 09.02.07.</p>
  </div>
</div>
<section class="section">
  <div class="wrap">
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="panel cross rv">
          <h3>1. Назначение</h3>
          <p style="color:var(--graphite)">Сайт информирует о мастерах и их стилях, показывает портфолио с ценами, публикует расписание и принимает заявки на сеансы. Дополнительно — каталог ухода и сертификатов с корзиной, новости и личный кабинет клиента.</p>
          <h3 style="margin-top:22px">2. Роли пользователей</h3>
          <div class="price-list">
            <div><span><b>Гость</b> — смотрит работы, расписание, подаёт заявку без входа</span></div>
            <div><span><b>Клиент</b> — отслеживает заявки и заказы, редактирует профиль</span></div>
            <div><span><b>Редактор</b> — заявки, расписание, мастера, каталог, новости</span></div>
            <div><span><b>Администратор</b> — всё + настройки, роли, статистика, безопасность, резервные копии</span></div>
          </div>
          <h3 style="margin-top:22px">3. Основные функции</h3>
          <ul style="color:var(--graphite);padding-left:18px;line-height:2;margin:0">
            <li>Каталог мастеров со стилями, ценами и портфолио</li>
            <li>Расписание с AJAX-фильтрами (jQuery) и XML/XSLT-версией</li>
            <li>Форма записи с серверной проверкой обязательных полей</li>
            <li>Регистрация, вход/выход на PHP-сессиях, личный кабинет</li>
            <li>Каталог товаров, корзина в сессии, оформление заказа</li>
            <li>CMS-разделы: новости, мастера, контакты — через панель</li>
            <li>SEO-настройки, счётчик посещаемости, анонс для продвижения</li>
            <li>SQL-дамп, восстановление, протокол защитной проверки</li>
          </ul>
          <h3 style="margin-top:22px">4. Технологии</h3>
          <div class="tag-row">
            <span class="chip">PHP 8 · PDO</span><span class="chip">MySQL · utf8mb4</span><span class="chip">HTML5 / CSS3</span>
            <span class="chip">JavaScript · jQuery · AJAX</span><span class="chip">Bootstrap 5</span><span class="chip">XML · XSLT</span><span class="chip">SVG-графика</span>
          </div>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="panel cross rv">
          <h3>Карта сайта</h3>
          <div class="sitemap">
            <ul>
              <li><a href="<?= BASE ?>index.php">Главная</a>
                <ul>
                  <li><a href="<?= BASE ?>masters.php">Мастера</a>
                    <ul><li>Профиль мастера → работы → запись</li></ul></li>
                  <li><a href="<?= BASE ?>portfolio.php">Работы</a></li>
                  <li><a href="<?= BASE ?>schedule.php">Расписание</a>
                    <ul><li><a href="<?= BASE ?>schedule-xml.php">XML / XSLT-версия</a></li></ul></li>
                  <li><a href="<?= BASE ?>booking.php">Запись на сеанс</a></li>
                </ul></li>
              <li><a href="<?= BASE ?>shop.php">Каталог</a>
                <ul><li><a href="<?= BASE ?>cart.php">Корзина → заказ</a></li></ul></li>
              <li><a href="<?= BASE ?>news.php">Новости</a></li>
              <li><a href="<?= BASE ?>contacts.php">Контакты и FAQ</a></li>
              <li><a href="<?= BASE ?>register.php">Регистрация</a> / <a href="<?= BASE ?>login.php">Вход</a>
                <ul><li><a href="<?= BASE ?>account.php">Личный кабинет</a></li></ul></li>
              <li><a href="<?= BASE ?>admin/index.php">Панель администратора</a>
                <ul><li>Заявки · Расписание · Мастера · Каталог · Новости</li><li>Настройки · Пользователи · Статистика</li><li>Безопасность · Резервная копия</li></ul></li>
            </ul>
          </div>
        </div>
        <div class="panel rv">
          <h3>Нефункциональные требования</h3>
          <div class="price-list">
            <div><span>Адаптивность</span><b>360–1920 px</b></div>
            <div><span>Пароли</span><b>bcrypt</b></div>
            <div><span>Запросы к БД</span><b>параметризованные</b></div>
            <div><span>Вывод данных</span><b>экранирование</b></div>
            <div><span>Формы</span><b>CSRF-токен</b></div>
          </div>
        </div>
      </div>
    </div>

    <div class="sec-head rv" style="margin-top:56px"><div><span class="sec-index">Приложение В</span><h2 class="sec-title">Схема базы данных</h2></div>
      <span class="sec-link">11 таблиц · MySQL · InnoDB</span></div>
    <div class="schema-grid rv">
      <?php foreach ($schema as $table => $cols): ?>
        <div class="sch-card">
          <h4><?= e($table) ?></h4>
          <ul>
            <?php foreach ($cols as $c): ?>
              <li class="<?= strpos($c[1], 'FK') === 0 ? 'fk' : '' ?>"><b><?= e($c[0]) ?></b> · <?= e($c[1]) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="form-note rv" style="margin-top:14px">Каждая заявка связана с пользователем (необязательно), мастером и окном расписания. Полный SQL-файл — <span class="mono">database.sql</span> в корне проекта; дамп создаётся в панели → «Резервная копия».</p>

    <div class="sec-head rv" style="margin-top:56px"><div><span class="sec-index">Компетенции</span><h2 class="sec-title">Где реализован каждый ПК</h2></div></div>
    <div class="tscroll rv">
      <table class="data">
        <thead><tr><th>Код</th><th>Компетенция</th><th>Реализация в проекте</th><th>Страница</th></tr></thead>
        <tbody>
        <?php foreach ($pk as $r): ?>
          <tr><td class="mono" style="white-space:nowrap;color:var(--brass);font-weight:700"><?= e($r[0]) ?></td><td><?= e($r[1]) ?></td><td class="small" style="color:var(--graphite)"><?= e($r[2]) ?></td><td><a class="btn btn-line btn-sm" href="<?= BASE . e($r[3]) ?>">Открыть</a></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>