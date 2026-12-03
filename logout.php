<?php
require_once __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) { http_response_code(405); header('Allow: POST'); exit('Выход выполняется кнопкой (POST).'); }
$cart = cart(); // корзину сохраняем отдельно, сессию входа очищаем
$_SESSION = [];
if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
session_destroy();
session_start(); session_regenerate_id(true);
$_SESSION['cart'] = $cart;
flash('Вы вышли из аккаунта', 'info');
header('Location: ' . BASE . 'index.php');
exit;