<?php
/**
 * modules/usuarios/delete.php
 * ---------------------------
 * Borra un usuario por ID (GET id=?).
 * Redirige de vuelta a vista_user.php con un mensaje.
 */

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// 1) Helpers de sesión/rol
require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/require_role.php';
require_role('admin', '../../inicio.html'); // solo admin

// 2) Helper para calcular la base de la app (muy importante para redirigir bien)
require_once __DIR__ . '/_base_url.php';
$base = base_url_from_request(); // p.ej. /sistema_pulpas

// 3) Conexión a BD
require_once dirname(__DIR__, 2) . '/includes/conexion.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// 4) Función pequeña para redirigir de forma segura
function go_back(string $queryParam, string $msg) : void {
  global $base;
  header("Location: {$base}/modules/usuarios/vista_user.php?{$queryParam}=" . urlencode($msg));
  exit;
}

// 5) Validar id
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
  go_back('error', 'ID inválido.');
}

// (Opcional) impedir que un usuario se borre a sí mismo
// if (!empty($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === $id) {
//   go_back('error', 'No puedes eliminar tu propio usuario.');
// }

try {
  $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ? LIMIT 1");
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $stmt->close();

  go_back('msg', 'deleted'); // -> ?msg=deleted
} catch (Throwable $e) {
  go_back('error', 'Error eliminando: ' . $e->getMessage());
}
