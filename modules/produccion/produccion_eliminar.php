<?php
require_once __DIR__.'/../../includes/conexion.php';
require_once __DIR__.'/../../includes/inventario_helpers.php';

$idProd = isset($_POST['id']) ? (int)$_POST['id'] : 0;

$conn->begin_transaction();
try {
  $stmt = $conn->prepare("SELECT producto_generado, presentacion, cantidad_kg FROM produccion_detalle WHERE id_produccion=? FOR UPDATE");
  $stmt->bind_param("i", $idProd);
  $stmt->execute();
  $dets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

  foreach ($dets as $d) {
    $idInvSalida = get_or_create_inventario($conn, 'procesado', $d['producto_generado'], $d['presentacion']);
    if (!mover_stock($conn, $idInvSalida, - (float)$d['cantidad_kg'], 'produccion', $idProd, 'Reverso por anulación')) {
      throw new Exception("No se pudo revertir salida");
    }
  }

  $stmt = $conn->prepare("SELECT materia_prima_id, cantidad_usada_kg FROM produccion WHERE id=? FOR UPDATE");
  $stmt->bind_param("i", $idProd);
  $stmt->execute();
  $enc = $stmt->get_result()->fetch_assoc();
  if ($enc && !empty($enc['materia_prima_id'])) {
    if (!mover_stock($conn, (int)$enc['materia_prima_id'], + (float)$enc['cantidad_usada_kg'], 'produccion', $idProd, 'Reverso consumo MP')) {
      throw new Exception("No se pudo reponer MP");
    }
  }

  $stmt = $conn->prepare("DELETE FROM produccion_detalle WHERE id_produccion=?");
  $stmt->bind_param("i", $idProd);
  $stmt->execute();

  $stmt = $conn->prepare("DELETE FROM produccion WHERE id=?");
  $stmt->bind_param("i", $idProd);
  $stmt->execute();

  $conn->commit();
  header("Location: index.php?msg=produccion_deleted");
  exit;
} catch (Throwable $e) {
  $conn->rollback();
  http_response_code(400);
  echo "Error al eliminar producción: ".$e->getMessage();
}
