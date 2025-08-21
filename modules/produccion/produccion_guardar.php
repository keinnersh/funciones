<?php
session_start();
require_once __DIR__.'/../../includes/conexion.php';
require_once __DIR__.'/../../includes/inventario_helpers.php';

$conn->begin_transaction();
try {
  $idInvMP   = (int)($_POST['id_inventario_mp'] ?? 0);
  $kgUsados  = (float)($_POST['cantidad_usada_kg'] ?? 0);
  if ($idInvMP<=0 || $kgUsados<=0) throw new Exception("Datos MP inválidos");

  $stmt = $conn->prepare("SELECT cantidad_kg FROM inventario WHERE id=? FOR UPDATE");
  $stmt->bind_param("i", $idInvMP);
  $stmt->execute();
  $mp = $stmt->get_result()->fetch_assoc();
  if (!$mp || (float)$mp['cantidad_kg'] < $kgUsados) throw new Exception("Stock MP insuficiente");

  $stmt = $conn->prepare("INSERT INTO produccion (materia_prima, cantidad_usada_kg, materia_prima_id)
                          SELECT nombre, ?, id FROM inventario WHERE id=?");
  $stmt->bind_param("di", $kgUsados, $idInvMP);
  $stmt->execute();
  $idProd = $conn->insert_id;

  if (!mover_stock($conn, $idInvMP, -$kgUsados, 'produccion', $idProd, 'Consumo de MP')) {
    throw new Exception("No se pudo descontar MP");
  }

  foreach ($_POST['salidas'] as $s) {
    $nombre = trim($s['nombre'] ?? '');
    $presentacion = $s['presentacion'] ?? null;
    $kg = (float)($s['cantidad_kg'] ?? 0);
    $desperd = (float)($s['desperdicio_kg'] ?? 0);
    $destino = $s['destino'] ?? null;

    if ($nombre==='' || $kg<=0) { throw new Exception("Salida inválida"); }

    $stmt = $conn->prepare("INSERT INTO produccion_detalle (id_produccion, producto_generado, tipo_producto, presentacion, cantidad_kg, desperdicio_kg, destino)
                            VALUES (?,?,?,?,?,?,?)");
    $tipoProd = 'procesado';
    $stmt->bind_param("isssdds", $idProd, $nombre, $tipoProd, $presentacion, $kg, $desperd, $destino);
    $stmt->execute();

    $idInvSalida = get_or_create_inventario($conn, 'procesado', $nombre, $presentacion);
    if (!mover_stock($conn, $idInvSalida, +$kg, 'produccion', $idProd, 'Ingreso por producción')) {
      throw new Exception("No se pudo sumar producto generado");
    }
  }

  $conn->commit();
  header("Location: index.php?msg=produccion_ok&id=".$idProd);
  exit;
} catch (Throwable $e) {
  $conn->rollback();
  http_response_code(400);
  echo "Error en producción: ".$e->getMessage();
}
