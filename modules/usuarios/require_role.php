<?php
/**
 * require_role.php
 * ----------------
 * Verifica que el usuario de la sesión tenga cierto rol.
 * Si no tiene el rol, redirige a la página indicada.
 *
 * Uso:
 *   require_role('admin');                   // si no, manda a /index.php
 *   require_role('admin', 'inicio.html');    // si no, manda a /inicio.html
 */

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

/* Cargar helper de rutas */
require_once __DIR__ . '/_base_url.php';

/**
 * @param string $rolNecesario  Rol requerido (ej: 'admin')
 * @param string $fallbackRel   Ruta relativa dentro de la app para redirigir si NO cumple (por defecto index.php)
 */
function require_role(string $rolNecesario, string $fallbackRel = 'index.php'): void {
  $ok = isset($_SESSION['user']['rol']) && $_SESSION['user']['rol'] === $rolNecesario;

  if (!$ok) {
    header('Location: ' . base_url() . '/' . ltrim($fallbackRel, '/'));
    exit;
  }
}

/* Compatibilidad con código viejo */
if (!function_exists('base_url_from_request')) {
  function base_url_from_request(): string { return base_url(); }
}
