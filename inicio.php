<?php
require_once __DIR__ . '/modules/usuarios/require_login.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inicio - NATUEXPRESS</title>
</head>
<body>
  <h1>Bienvenido, <?= htmlspecialchars($_SESSION['user']['nombre']) ?> 👋</h1>
  <p>Rol: <?= htmlspecialchars($_SESSION['user']['rol']) ?></p>

  <p><a href="/sistema_pulpas/modules/usuarios/cerrar_sesion.php">Cerrar sesión</a></p>
</body>
</html>


