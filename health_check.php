<?php
header('Content-Type: application/json; charset=utf-8');
$status = ['app' => 'ok', 'db' => 'unknown'];
try {
    require __DIR__ . '/includes/conexion.php';
    if (isset($conn) && $conn instanceof mysqli) {
        $status['db'] = @mysqli_ping($conn) ? 'ok' : 'error';
    } else {
        $status['db'] = 'no-connection';
    }
} catch (Throwable $e) {
    $status['db'] = 'error';
    $status['error'] = $e->getMessage();
}
echo json_encode($status, JSON_UNESCAPED_UNICODE);
