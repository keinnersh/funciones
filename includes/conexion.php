<?php
// Conexión MySQL con mysqli para todo el sistema
// Ajusta $user, $pass y $db a tu entorno (en XAMPP por defecto root / "")

$host = "localhost";
$user = "root";
$pass = "";
$db   = "pulpas";

$conn = new mysqli($host, $user, $pass, $db);

// Si falla la conexión, detenemos todo con un mensaje claro
if ($conn->connect_error) {
    die("❌ Error de conexión: " . $conn->connect_error);
}

// Aseguramos codificación correcta (acentos, emojis, etc.)
$conn->set_charset("utf8mb4");
