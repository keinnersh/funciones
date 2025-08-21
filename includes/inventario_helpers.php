<?php
function mover_stock(mysqli $conn, int $idInventario, float $deltaKg, string $origen, ?int $refId = null, ?string $nota = null): bool {
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO inventario_movimientos (id_inventario, origen, referencia_id, delta_kg, nota) VALUES (?,?,?,?,?)");
        $stmt->bind_param("isids", $idInventario, $origen, $refId, $deltaKg, $nota);
        $stmt->execute();

        $stmt = $conn->prepare("UPDATE inventario SET cantidad_kg = cantidad_kg + ? WHERE id = ?");
        $stmt->bind_param("di", $deltaKg, $idInventario);
        $stmt->execute();

        $stmt = $conn->prepare("SELECT cantidad_kg FROM inventario WHERE id=? FOR UPDATE");
        $stmt->bind_param("i", $idInventario);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if ($res && (float)$res['cantidad_kg'] < 0) {
            throw new Exception("Stock negativo");
        }

        $conn->commit();
        return true;
    } catch (Throwable $e) {
        $conn->rollback();
        return false;
    }
}

function get_or_create_inventario(mysqli $conn, string $tipo, string $nombre, ?string $presentacion): int {
    if (!in_array($tipo, ['materia_prima','procesado'], true)) throw new Exception("Tipo inválido");
    if ($tipo==='materia_prima') { $presentacion = null; }

    if ($presentacion!==null && $presentacion!=='') {
        $stmt = $conn->prepare("SELECT id FROM inventario WHERE tipo_producto=? AND nombre=? AND presentacion=? LIMIT 1");
        $stmt->bind_param("sss", $tipo, $nombre, $presentacion);
    } else {
        $stmt = $conn->prepare("SELECT id FROM inventario WHERE tipo_producto=? AND nombre=? AND presentacion IS NULL LIMIT 1");
        $stmt->bind_param("ss", $tipo, $nombre);
    }
    $stmt->execute();
    if ($row = $stmt->get_result()->fetch_assoc()) return (int)$row['id'];

    $stmt = $conn->prepare("INSERT INTO inventario (tipo_producto, nombre, presentacion, cantidad_kg) VALUES (?,?,?,0)");
    $stmt->bind_param("sss", $tipo, $nombre, $presentacion);
    $stmt->execute();
    return (int)$conn->insert_id;
}

function obtener_items_inventario(mysqli $conn, ?string $tipo = null): array {
    if ($tipo && !in_array($tipo, ['materia_prima','procesado'], true)) $tipo = null;
    if ($tipo) {
        $stmt = $conn->prepare("SELECT id, tipo_producto, nombre, presentacion, cantidad_kg FROM inventario WHERE tipo_producto=? ORDER BY nombre, presentacion");
        $stmt->bind_param("s", $tipo);
    } else {
        $stmt = $conn->prepare("SELECT id, tipo_producto, nombre, presentacion, cantidad_kg FROM inventario ORDER BY tipo_producto, nombre, presentacion");
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
