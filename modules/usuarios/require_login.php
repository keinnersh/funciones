<?php
/**
 * require_login.php
 * -----------------
 * Protege cualquier página: si no hay sesión -> redirige al login.
 */

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

/* Evitar cache (opcional) */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

/* Cargar helper de rutas para construir URLs seguras */
require_once __DIR__ . '/_base_url.php';

/* Verificar sesión */
if (empty($_SESSION['user']) || !is_array($_SESSION['user'])) {
  // Redirige al formulario de login/registro
  header('Location: ' . base_url() . '/registro.html?e=proteccion');
  exit;
}

/* Compatibilidad: si en alguna parte vieja llaman base_url_from_request() */
if (!function_exists('base_url_from_request')) {
  function base_url_from_request(): string { return base_url(); }
}
