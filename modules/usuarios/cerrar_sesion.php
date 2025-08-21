<?php
session_start();
require_once __DIR__ . '/_base_url.php';
$BASE = base_url_from_request();

$_SESSION = [];
if (ini_get('session.use_cookies')) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time()-42000, $p['path'],$p['domain'],$p['secure'],$p['httponly']);
}
session_destroy();

header('Location: ' . $BASE . '/registro.html?e=sesion_cerrada');
exit;

