<?php
// sistema_pulpas/modules/usuarios/registro_user.php
session_start();

$BASE_PATH = dirname(__DIR__, 2);
require_once $BASE_PATH . '/includes/conexion.php';

require_once __DIR__ . '/_base_url.php';
$BASE = base_url_from_request();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . $BASE . '/registro.html');
  exit;
}

$nombre     = trim($_POST['nombre']     ?? '');
$correo     = trim($_POST['correo']     ?? '');
$usuario    = trim($_POST['usuario']    ?? '');
$contrasena =        $_POST['contrasena'] ?? '';

if ($nombre === '' || $correo === '' || $usuario === '' || $contrasena === '') {
  header('Location: ' . $BASE . '/registro.html?e=reg_campos');
  exit;
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
  header('Location: ' . $BASE . '/registro.html?e=reg_campos');
  exit;
}

/* ====== Verificar duplicados ====== */
$check = $conn->prepare("SELECT 1 FROM usuarios WHERE correo = ? OR usuario = ? LIMIT 1");
$check->bind_param("ss", $correo, $usuario);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
  $check->close();
  header('Location: ' . $BASE . '/registro.html?e=reg_dup');
  exit;
}
$check->close();

/* ====== Insertar usuario ====== */
$hash = password_hash($contrasena, PASSWORD_DEFAULT);

// Cambia 'operador' si quieres otro rol por defecto
$ins = $conn->prepare(
  "INSERT INTO usuarios (nombre, correo, usuario, password_hash, rol, activo)
   VALUES (?, ?, ?, ?, 'operador', 1)"
);
$ins->bind_param("ssss", $nombre, $correo, $usuario, $hash);
$ins->execute();
$ins->close();

header('Location: ' . $BASE . '/registro.html?e=reg_ok');
exit;


