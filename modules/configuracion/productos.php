<?php
require_once '../../includes/conexion.php';

// Helper
function h($s){ return htmlspecialchars(trim((string)$s), ENT_QUOTES, 'UTF-8'); }

// -------------------------------
// Cargar en modo edición si viene ?id=
// -------------------------------
$editando = false;
$item = ['id'=>'','nombre'=>'','presentacion'=>'porcionada','cantidad_kg'=>'0.00'];

if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $editando = true;
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, nombre, presentacion, cantidad_kg
                            FROM inventario
                            WHERE id=? AND tipo_producto='procesado'
                            LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows === 1) {
        $row = $res->fetch_assoc();
        $item['id'] = $row['id'];
        $item['nombre'] = $row['nombre'];
        $item['presentacion'] = $row['presentacion'];
        $item['cantidad_kg'] = $row['cantidad_kg'];
    } else {
        $editando = false;
        echo "<p style='color:red;'>No se encontró el producto.</p>";
    }
}

// -------------------------------
// Eliminar si viene ?del=
// -------------------------------
if (isset($_GET['del']) && ctype_digit($_GET['del'])) {
    $del = (int)$_GET['del'];
    try {
        $stmt = $conn->prepare("DELETE FROM inventario WHERE id=? AND tipo_producto='procesado'");
        $stmt->bind_param("i", $del);
        $stmt->execute();
        header("Location: productos.php?msg=deleted");
        exit;
    } catch (Throwable $e) {
        echo "<p style='color:red;'>No se pudo eliminar. Puede estar referenciado en ventas/producción. Detalle: ".h($e->getMessage())."</p>";
    }
}

// -------------------------------
// Guardar (insert/update) con validación de duplicados (nombre + presentación)
// -------------------------------
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $nombre = h($_POST['nombre'] ?? '');
    $presentacion = $_POST['presentacion'] ?? 'porcionada';
    $cantidad_kg = isset($_POST['cantidad_kg']) ? (float)$_POST['cantidad_kg'] : 0;

    if ($nombre === '') {
        $msg = "El nombre es obligatorio.";
    } elseif (!in_array($presentacion, ['balde','porcionada','libra'], true)) {
        $msg = "Presentación inválida.";
    } elseif ($cantidad_kg < 0) {
        $msg = "La cantidad (kg) no puede ser negativa.";
    } else {
        // Validar duplicado nombre+presentacion (excluyendo el propio id si edita)
        if ($id) {
            $stmt = $conn->prepare("SELECT id FROM inventario 
                                    WHERE tipo_producto='procesado' AND nombre=? AND presentacion=? AND id<>?
                                    LIMIT 1");
            $stmt->bind_param("ssi", $nombre, $presentacion, $id);
        } else {
            $stmt = $conn->prepare("SELECT id FROM inventario 
                                    WHERE tipo_producto='procesado' AND nombre=? AND presentacion=?
                                    LIMIT 1");
            $stmt->bind_param("ss", $nombre, $presentacion);
        }
        $stmt->execute();
        $dup = $stmt->get_result();
        if ($dup && $dup->num_rows > 0) {
            $msg = "Ya existe un producto con ese nombre y presentación.";
        } else {
            if ($id) {
                // Update
                $stmt = $conn->prepare("UPDATE inventario 
                                        SET nombre=?, presentacion=?, cantidad_kg=? 
                                        WHERE id=? AND tipo_producto='procesado'");
                $stmt->bind_param("ssdi", $nombre, $presentacion, $cantidad_kg, $id);
                $ok = $stmt->execute();
                $msg = $ok ? "Producto actualizado correctamente." : "Error al actualizar.";
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO inventario (tipo_producto, nombre, presentacion, cantidad_kg)
                                        VALUES ('procesado', ?, ?, ?)");
                $stmt->bind_param("ssd", $nombre, $presentacion, $cantidad_kg);
                $ok = $stmt->execute();
                if ($ok) {
                    $msg = "Producto registrado correctamente.";
                    $item = ['id'=>'','nombre'=>'','presentacion'=>'porcionada','cantidad_kg'=>'0.00'];
                    $editando = false;
                } else {
                    $msg = "Error al registrar (¿índice único de nombre+presentación?).";
                }
            }
        }
    }
}

// -------------------------------
// Búsqueda + Listado
// -------------------------------
$q = h($_GET['q'] ?? '');
$whereSQL = "WHERE tipo_producto='procesado'";
$params = [];
$paramTypes = '';

if ($q !== '') {
    // Buscar por nombre o presentación
    $qLike = "%".$conn->real_escape_string($q)."%";
    $stmt = $conn->prepare("SELECT id, nombre, presentacion, cantidad_kg
                            FROM inventario
                            WHERE tipo_producto='procesado'
                              AND (nombre LIKE ? OR presentacion LIKE ?)
                            ORDER BY nombre ASC, FIELD(presentacion,'porcionada','libra','balde')");
    $stmt->bind_param("ss", $qLike, $qLike);
    $stmt->execute();
    $list = $stmt->get_result();
} else {
    $list = $conn->query("SELECT id, nombre, presentacion, cantidad_kg
                          FROM inventario
                          WHERE tipo_producto='procesado'
                          ORDER BY nombre ASC, FIELD(presentacion,'porcionada','libra','balde')");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración - Productos procesados</title>
    <link rel="stylesheet" href="../../assets/css/productos.css">
    <style>
        body { font-family: Arial, sans-serif; margin:18px; background:#f7f7f7; }
        h2 { margin-bottom: 8px; }
        .grid { display:grid; grid-template-columns: 1fr 2fr; gap:16px; align-items:start; }
        .panel { background:#fff; padding:14px; border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,.08); }
        label { display:block; margin-top:8px; font-weight:600; }
        input, select { width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px; }
        .row { display:grid; grid-template-columns: 2fr 1fr; gap:10px; }
        .actions { margin-top:12px; display:flex; gap:8px; }
        button, .btn { padding:8px 12px; border:none; border-radius:4px; cursor:pointer; font-weight:600; }
        .primary { background:#2d89ef; color:#fff; }
        .secondary { background:#e0e0e0; color:#333; text-decoration:none; display:inline-block; }
        .danger { background:#e74c3c; color:#fff; }
        .success { color:#2ecc71; margin-bottom:8px; }
        .error { color:#e74c3c; margin-bottom:8px; }
        table { width:100%; border-collapse:collapse; background:#fff; margin-top:10px; }
        th, td { border:1px solid #ddd; padding:8px; text-align:left; }
        th { background:#f0f3f8; }
        .tools { display:flex; gap:8px; align-items:center; margin-bottom:6px; }
        .search { padding:7px 10px; border:1px solid #ccc; border-radius:4px; width:60%; }
        .nowrap { white-space:nowrap; }
    </style>
</head>
<body>

<h2>Configuración → Productos procesados</h2>

<div class="grid">

    <!-- Formulario -->
    <div class="panel">
        <?php if ($msg): ?>
            <div class="<?= stripos($msg,'error')!==false ? 'error':'success' ?>"><?= $msg ?></div>
        <?php endif; ?>

        <h3><?= $editando ? 'Editar producto' : 'Registrar nuevo producto' ?></h3>
        <form method="POST">
            <input type="hidden" name="id" value="<?= h($item['id']) ?>">

            <label>Nombre *</label>
            <input type="text" name="nombre" value="<?= h($item['nombre']) ?>" placeholder="Ej: Mora, Limonada de coco" required>

            <div class="row">
                <div>
                    <label>Presentación *</label>
                    <select name="presentacion" required>
                        <option value="porcionada" <?= ($item['presentacion']==='porcionada')?'selected':'' ?>>Porcionada</option>
                        <option value="libra" <?= ($item['presentacion']==='libra')?'selected':'' ?>>Libra</option>
                        <option value="balde" <?= ($item['presentacion']==='balde')?'selected':'' ?>>Balde</option>
                    </select>
                </div>
                <div>
                    <label>Stock (kg)</label>
                    <input type="number" step="0.01" min="0" name="cantidad_kg" value="<?= h($item['cantidad_kg']) ?>" required>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="primary"><?= $editando ? 'Actualizar' : 'Guardar' ?></button>
                <?php if ($editando): ?>
                    <a class="secondary" href="productos.php">Cancelar</a>
                <?php else: ?>
                    <button type="reset" class="secondary">Limpiar</button>
                <?php endif; ?>
            </div>
        </form>
        <p style="color:#666;font-size:12px;margin-top:6px;">
            * La cantidad se expresa en <strong>kilogramos</strong>. Si manejas unidades (p. ej. “paquetes de 5×100ml”), 
            conviértelas al equivalente en kg al registrar la salida de producción.
        </p>
    </div>

    <!-- Listado + Búsqueda -->
    <div class="panel">
        <div class="tools">
            <form method="GET" style="display:flex; gap:8px; width:100%;">
                <input class="search" type="text" name="q" placeholder="Buscar por nombre o presentación..." value="<?= $q ?>">
                <button class="secondary" type="submit">Buscar</button>
                <a class="secondary" href="productos.php">Limpiar</a>
            </form>
        </div>

        <table>
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Presentación</th>
                <th>Stock (kg)</th>
                <th class="nowrap">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($list && $list->num_rows > 0): ?>
                <?php while ($p = $list->fetch_assoc()): ?>
                    <tr>
                        <td><?= h($p['nombre']) ?></td>
                        <td><?= h($p['presentacion']) ?></td>
                        <td><?= number_format((float)$p['cantidad_kg'], 2) ?></td>
                        <td class="nowrap">
                            <a class="secondary" href="productos.php?id=<?= (int)$p['id'] ?>">Editar</a>
                            <a class="danger" href="productos.php?del=<?= (int)$p['id'] ?>"
                               onclick="return confirm('¿Eliminar este producto? Verifica que no tenga ventas/producción asociadas.');">
                               Eliminar
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No hay productos registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
