<?php
/**
 * index.php — Panel principal (solo ADMIN)
 * ----------------------------------------
 * - Verifica sesión y rol (admin).
 * - Muestra el dashboard con el saludo y accesos.
 * - Enlace de "Usuarios" abre el CRUD en modules/usuarios/index.php
 */

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

/* Cabeceras para evitar cache del panel (opcional, pero útil) */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

/* Rutas base y protecciones */
$ROOT = realpath(__DIR__); // carpeta /sistema_pulpas
require_once $ROOT . '/modules/usuarios/require_login.php';
require_once $ROOT . '/modules/usuarios/require_role.php';

/* Solo ADMIN puede entrar aquí; si no, lo mandamos al login */
require_role('admin', 'inicio.html');

/* Datos del usuario para el saludo */
$nombreUsuario = htmlspecialchars($_SESSION['user']['nombre'] ?? '', ENT_QUOTES, 'UTF-8');
$rolUsuario    = htmlspecialchars($_SESSION['user']['rol'] ?? 'admin', ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>NatuExpress — Panel Principal</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- Estilos generales del panel -->
  <link rel="stylesheet" href="assets/css/index.css">

  <!-- Estilos pequeñitos locales (chip del usuario) -->
  <style>
    .user-chip{
      display:inline-flex;align-items:center;gap:.5rem;
      padding:.35rem .6rem;border:1px solid #e5e7eb;
      border-radius:999px;background:#fff
    }
  </style>
</head>
<body class="con-sidebar">

  <!-- ======================== SIDEBAR (menú lateral) ======================== -->
  <aside class="sidebar">
    <div class="sidebar__brand">
      <!-- ⛳ CAMBIA ESTA RUTA SI TU ARCHIVO DE LOGO TIENE OTRO NOMBRE -->
      <!-- Antes tenías "logo natuexpress.png" con espacio. En el CSS usabas "Logo-natuexpress.png". -->
      <img src="assets/img/logo natuexpress.png" alt="NatuExpress" class="brand__logo">
      <span class="brand__name">NatuExpress</span>
    </div>

    <div class="sidebar__scroll">
      <!-- Accesos rápidos -->
      <div class="sidebar__quick">
        <a class="quick-card" href="modules/configuracion/servicios.php"><span>⚙️</span><small>Config</small></a>
        <a class="quick-card" href="modules/ventas/ventas.php"><span>🛒</span><small>Ventas</small></a>
        <a class="quick-card" href="modules/produccion/index.php"><span>📊</span><small>Produccion</small></a>
        <a class="quick-card" href="modules/soporte.php"><span>🆘</span><small>Soporte</small></a>
      </div>

      <!-- Navegación lateral -->
      <nav class="sidebar__nav">
        <p class="nav-caption">Menú</p>
        <a class="nav-link active" href="index.php">Dashboard</a>
        <a class="nav-link" href="modules/ventas/ventas.php">Ventas</a>
        <a class="nav-link" href="modules/estadisticas.php">Estadísticas</a>

        <p class="nav-caption">Gastos</p>
        <a class="nav-link" href="modules/configuracion/empresas.php">Empresas</a>
        <a class="nav-link" href="modules/configuracion/categorias_gasto.php">Categorías de gasto</a>
        <a class="nav-link" href="modules/configuracion/materias_primas.php">Materias primas</a>
        <a class="nav-link" href="modules/configuracion/productos.php">Productos</a>
        <a class="nav-link" href="modules/configuracion/servicios.php">Servicios</a>

        <p class="nav-caption">Logística</p>
        <a class="nav-link" href="modules/vehiculos/vehiculos.php">Vehículos</a>
        <a class="nav-link" href="modules/vehiculos/agregar_vehiculo.php">Agregar vehículo</a>
        <a class="nav-link" href="modules/vehiculos/gastos_vehiculo.php">Gastos por vehículo</a>
        <a class="nav-link" href="modules/vehiculos/reporte_vehiculo.php">Reporte PDF</a>
      </nav>
    </div>
  </aside>

  <!-- ======================== CONTENIDO PRINCIPAL ======================== -->
  <div class="app">

    <!-- HERO con saludo -->
    <section class="hero">
      <div class="hero__row">
        <h1>Bienvenido <?= $rolUsuario ?>, <?= $nombreUsuario ?> 👋</h1>

        <div class="hero__actions" style="display:flex;align-items:center;gap:.75rem;">
          <span class="user-chip">👤 <?= $nombreUsuario ?></span>
          <a class="icon-btn icon-btn--light" href="notificaciones.php" title="Notificaciones">🔔</a>
          <a class="icon-btn icon-btn--light" href="ayuda.php" title="Ayuda">❓</a>
          <a class="btn btn-outline-light" href="modules/usuarios/cerrar_sesion.php">Salir</a>
        </div>
      </div>
    </section>

    <!-- Tarjetas de accesos rápidos del panel -->
    <main class="content">
      <div class="cards">
        <!-- USUARIOS → te lleva al CRUD completo (listar/buscar/crear/editar/eliminar) -->
        <a class="card" href="modules/usuarios/vista_user.php">
          <div class="card__icon">👤</div>
          <h3 class="card__title">Usuarios</h3>
          <p class="card__desc">Gestiona usuarios y permisos.</p>
        </a>

        <a class="card" href="modules/produccion/index.php">
          <div class="card__icon">📊</div>
          <h3 class="card__title">Producción</h3>
          <p class="card__desc">Control de procesos productivos.</p>
        </a>

        <a class="card" href="modules/ventas/ventas.php">
          <div class="card__icon">💼</div>
          <h3 class="card__title">Ventas</h3>
          <p class="card__desc">Listado y nueva venta.</p>
        </a>

        <a class="card" href="modules/inventario/index.php">
          <div class="card__icon">📦</div>
          <h3 class="card__title">Inventario</h3>
          <p class="card__desc">Consulta y movimientos.</p>
        </a>

        <a class="card" href="modules/configuracion/servicios.php">
          <div class="card__icon">⚙️</div>
          <h3 class="card__title">Servicios</h3>
          <p class="card__desc">Parámetros del sistema.</p>
        </a>


        <a class="card" href="modules/reportes/index.php">
          <div class="card__icon">📑</div>
          <h3 class="card__title">Reportes</h3>
          <p class="card__desc">KPIs y exportaciones.</p>
        </a>

        <a class="card" href="modules/vehiculos/vehiculos.php">
          <div class="card__icon">🚚</div>
          <h3 class="card__title">Vehículos</h3>
          <p class="card__desc">Flota y gastos.</p>
        </a>

        <a class="card" href="health_check.php" target="_blank" rel="noopener">
          <div class="card__icon">🩺</div>
          <h3 class="card__title">Health Check</h3>
          <p class="card__desc">Estado del sistema.</p>
        </a>
      </div>
    </main>

  </div><!-- /.app -->

</body>
</html>





