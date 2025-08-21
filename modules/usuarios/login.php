<?php
// Login con sesión en $_SESSION['user'] y redirección por rol
session_start();

$BASE_PATH = dirname(__DIR__, 2); // .../sistema_pulpas
require_once $BASE_PATH . '/includes/conexion.php';
require_once __DIR__ . '/_base_url.php';

$BASE = base_url_from_request();

// A dónde va cada rol
$DESTINOS = [
  'admin'    => $BASE . '/index.php',
  'operador' => $BASE . '/inicio.html',
  'empleado' => $BASE . '/inicio.html',
];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . $BASE . '/registro.html?e=proteccion');
  exit;
}

$identificador = trim($_POST['identificador'] ?? '');
$password      = $_POST['password'] ?? '';

if ($identificador === '' || $password === '') {
  header('Location: ' . $BASE . '/registro.html?e=login_campos');
  exit;
}

// 1) buscar por usuario
$stmt = $conn->prepare("SELECT id, nombre, correo, usuario, password_hash, rol, activo
                        FROM usuarios WHERE usuario = ? LIMIT 1");
$stmt->bind_param("s", $identificador);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// 2) si no, buscar por correo
if (!$user) {
  $stmt = $conn->prepare("SELECT id, nombre, correo, usuario, password_hash, rol, activo
                          FROM usuarios WHERE correo = ? LIMIT 1");
  $stmt->bind_param("s", $identificador);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();
  $stmt->close();
}

if (!$user) {
  header('Location: ' . $BASE . '/registro.html?e=login_no_user'); exit;
}
if (!(int)$user['activo']) {
  header('Location: ' . $BASE . '/registro.html?e=login_inactivo'); exit;
}
if (!password_verify($password, $user['password_hash'])) {
  header('Location: ' . $BASE . '/registro.html?e=login_pwd'); exit;
}

// ***** SESIÓN en $_SESSION['user'] (lo que esperan require_login/require_role) *****
session_regenerate_id(true);
$_SESSION['user'] = [
  'id'      => (int)$user['id'],
  'nombre'  => $user['nombre'],
  'usuario' => $user['usuario'],
  'correo'  => $user['correo'],
  'rol'     => $user['rol'],   // ← aquí queda el rol
];

// Redirigir por rol (default operador)
$rol = $user['rol'] ?: 'operador';
header('Location: ' . ($DESTINOS[$rol] ?? $DESTINOS['operador']));
exit;
