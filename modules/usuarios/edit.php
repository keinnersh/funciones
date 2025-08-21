<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/_base_url.php';
$base = base_url_from_request();

require_once __DIR__ . '/require_login.php';
require_once __DIR__ . '/require_role.php';
require_role('admin', '../../inicio.html');

require_once __DIR__ . '/../../includes/conexion.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  header("Location: {$base}/modules/usuarios/vista_user.php");
  exit;
}

// Cargar usuario
$stmt = $conn->prepare("SELECT id, nombre, correo, usuario, rol, activo FROM usuarios WHERE id=? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

if (!$user) {
  header("Location: {$base}/modules/usuarios/vista_user.php");
  exit;
}

$error = '';

// Si viene POST: actualizar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nombre     = trim($_POST['nombre'] ?? '');
  $correo     = trim($_POST['correo'] ?? '');
  $usuario    = trim($_POST['usuario'] ?? '');
  $rol        = trim($_POST['rol'] ?? 'operador');
  $contrasena = $_POST['contrasena'] ?? ''; // opcional
  $activo     = isset($_POST['activo']) ? (int)$_POST['activo'] : 1;

  if ($nombre === '' || $correo === '' || $usuario === '') {
    $error = 'Completa todos los campos obligatorios.';
  } else {
    // Verificar duplicados (que no sea él mismo)
    $chk = $conn->prepare("SELECT id FROM usuarios WHERE (correo=? OR usuario=?) AND id<>? LIMIT 1");
    $chk->bind_param("ssi", $correo, $usuario, $id);
    $chk->execute();
    $dup = $chk->get_result()->fetch_assoc();
    $chk->close();

    if ($dup) {
      $error = 'Ya existe otro usuario con ese correo o usuario.';
    }
  }

  if (empty($error)) {
    if ($contrasena !== '') {
      $hash = password_hash($contrasena, PASSWORD_DEFAULT);
      $upd = $conn->prepare("UPDATE usuarios
                             SET nombre=?, correo=?, usuario=?, rol=?, activo=?, password_hash=?
                             WHERE id=?");
      $upd->bind_param("ssssi si", $nombre, $correo, $usuario, $rol, $activo, $hash, $id);
      // ojo al espacio, lo corregimos:
      $upd->bind_param("ssssisi", $nombre, $correo, $usuario, $rol, $activo, $hash, $id);
    } else {
      $upd = $conn->prepare("UPDATE usuarios
                             SET nombre=?, correo=?, usuario=?, rol=?, activo=?
                             WHERE id=?");
      $upd->bind_param("ssssii", $nombre, $correo, $usuario, $rol, $activo, $id);
    }
    $upd->execute();
    $upd->close();

    header("Location: {$base}/modules/usuarios/vista_user.php?msg=updated");
    exit;
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Editar usuario</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="<?= $base ?>/assets/css/vista_user.css">
</head>
<body>
  <div class="page">
    <div class="card form-card">
      <h1>Editar usuario</h1>

      <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" action="">
        <div class="grid">
          <label>Nombre
            <input type="text" name="nombre" value="<?= htmlspecialchars($user['nombre']) ?>" required>
          </label>

          <label>Correo
            <input type="email" name="correo" value="<?= htmlspecialchars($user['correo']) ?>" required>
          </label>

          <label>Usuario
            <input type="text" name="usuario" value="<?= htmlspecialchars($user['usuario']) ?>" required>
          </label>

          <label>Rol
            <select name="rol">
              <option value="operador"   <?= $user['rol']==='operador'   ? 'selected':'' ?>>Operador</option>
              <option value="empleado"   <?= $user['rol']==='empleado'   ? 'selected':'' ?>>Empleado</option>
              <option value="admin"      <?= $user['rol']==='admin'      ? 'selected':'' ?>>Administrador</option>
            </select>
          </label>

          <label>Contraseña <small>(dejar vacío para NO cambiar)</small>
            <input type="password" name="contrasena" placeholder="•••••••">
          </label>

          <label>Estado
            <select name="activo">
              <option value="1" <?= (int)$user['activo']===1 ? 'selected':'' ?>>Activo</option>
              <option value="0" <?= (int)$user['activo']===0 ? 'selected':'' ?>>Inactivo</option>
            </select>
          </label>
        </div>

        <div class="form-actions">
          <button class="btn btn-primary" type="submit">Guardar</button>
          <a class="btn btn-light" href="<?= $base ?>/modules/usuarios/vista_user.php">Cancelar</a>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
