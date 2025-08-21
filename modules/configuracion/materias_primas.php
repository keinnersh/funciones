<?php
require_once '../../includes/conexion.php';

// Helper simple
function h($s){ return htmlspecialchars(trim((string)$s), ENT_QUOTES, 'UTF-8'); }

// -------------------------------
// Cargar en modo edición si viene ?id=
// -------------------------------
$editando = false;
$item = ['id'=>'','nombre'=>'','presentacion'=>'','cantidad_kg'=>'0.00'];

if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $editando = true;
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT id, nombre, presentacion, cantidad_kg 
                            FROM inventario 
                            WHERE id=? AND tipo_producto='materia_prima' LIMIT 1");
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
        echo "<p style='color:red;'>No se encontró la materia prima.</p>";
    }
}

// -------------------------------
/* Borrar si viene ?del= 
   Nota: si existen referencias (p.ej. producción/desperdicios con FK),
   MySQL podría bloquear el borrado. En ese caso mostramos el error. */
if (isset($_GET['del']) && ctype_digit($_GET['del'])) {
    $del = (int)$_GET['del'];
    try {
        $stmt = $conn->prepare("DELETE FROM inventario WHERE id=? AND tipo_producto='materia_prima'");
        $stmt->bind_param("i", $del);
        $stmt->execute();
        header("Location: materias_primas.php?msg=deleted");
        exit;
    } catch (Throwable $e) {
        echo "<p style='color:red;'>No se pudo eliminar. Puede estar referenciada en producción/reportes. Detalle: ".
             h($e->getMessage())."</p>";
    }
}

// -------------------------------
// Guardar (insert/update)
// -------------------------------
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $nombre = h($_POST['nombre'] ?? '');
    $presentacion_in = $_POST['presentacion'] ?? '';
    $presentacion = ($presentacion_in === 'NULL' || $presentacion_in === '') ? null : $presentacion_in;
    $cantidad_kg = isset($_POST['cantidad_kg']) ? (float)$_POST['cantidad_kg'] : 0;

    if ($nombre === '') {
        $msg = "El nombre es obligatorio.";
    } elseif ($cantidad_kg < 0) {
        $msg = "La cantidad (kg) no puede ser negativa.";
    } else {
        if ($id) {
            // Actualizar
            if ($presentacion === null) {
                $stmt = $conn->prepare("UPDATE inventario 
                                        SET nombre=?, presentacion=NULL, cantidad_kg=? 
                                        WHERE id=? AND tipo_producto='materia_prima'");
                $stmt->bind_param("sdi", $nombre, $cantidad_kg, $id);
            } else {
                $stmt = $conn->prepare("UPDATE inventario 
                                        SET nombre=?, presentacion=?, cantidad_kg=? 
                                        WHERE id=? AND tipo_producto='materia_prima'");
                $stmt->bind_param("ssdi", $nombre, $presentacion, $cantidad_kg, $id);
            }
            $ok = $stmt->execute();
            $msg = $ok ? "Materia prima actualizada correctamente." : "Error al actualizar.";
        } else {
            // Insertar
            if ($presentacion === null) {
                $stmt = $conn->prepare("INSERT INTO inventario (tipo_producto, nombre, presentacion, cantidad_kg)
                                        VALUES ('materia_prima', ?, NULL, ?)");
                $stmt->bind_param("sd", $nombre, $cantidad_kg);
            } else {
                $stmt = $conn->prepare("INSERT INTO inventario (tipo_producto, nombre, presentacion, cantidad_kg)
                                        VALUES ('materia_prima', ?, ?, ?)");
                $stmt->bind_param("ssd", $nombre, $presentacion, $cantidad_kg);
            }
            $ok = $stmt->execute();
            if ($ok) {
                $msg = "Materia prima registrada correctamente.";
                $item = ['id'=>'','nombre'=>'','presentacion'=>'','cantidad_kg'=>'0.00'];
                $editando = false;
            } else {
                $msg = "Error al registrar (¿duplicado de nombre/presentación?).";
            }
        }
    }
}

// -------------------------------
// Búsqueda y listado
// -------------------------------
$q = h($_GET['q'] ?? '');
$where = "WHERE tipo_producto='materia_prima'";
if ($q !== '') {
    $q_sql = "%".$conn->real_escape_string($q)."%";
    $stmt = $conn->prepare("SELECT id, nombre, presentacion, cantidad_kg
                            FROM inventario
                            WHERE tipo_producto='materia_prima'
                              AND (nombre LIKE ? OR presentacion LIKE ?)
                            ORDER BY nombre ASC, presentacion ASC");
    $stmt->bind_param("ss", $q_sql, $q_sql);
    $stmt->execute();
    $list = $stmt->get_result();
} else {
    $list = $conn->query("SELECT id, nombre, presentacion, cantidad_kg
                          FROM inventario
                          WHERE tipo_producto='materia_prima'
                          ORDER BY nombre ASC, presentacion ASC");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración - Materias primas</title>
    <link rel="stylesheet" href="../../assets/css/materias_primas.css">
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
        .muted { color:#666; font-size:12px; }
    </style>
</head>
<body>

<h2>Configuración → Materias primas</h2>

<div class="grid">

    <!-- Formulario -->
    <div class="panel">
        <?php if ($msg): ?>
            <div class="<?= (stripos($msg,'error')!==false) ? 'error':'success' ?>"><?= $msg ?></div>
        <?php endif; ?>

        <h3><?= $editando ? 'Editar materia prima' : 'Registrar nueva materia prima' ?></h3>
        <form method="POST">
            <input type="hidden" name="id" value="<?= h($item['id']) ?>">

            <label>Nombre *</label>
            <input type="text" name="nombre" value="<?= h($item['nombre']) ?>" placeholder="Ej: Mora, Fresa, Mango" required>

            <div class="row">
                <div>
                    <label>Presentación (opcional)</label>
                    <select name="presentacion">
                        <option value="NULL" <?= ($item['presentacion']==='' || $item['presentacion']===null) ? 'selected':'' ?>>
                            — Sin presentación —
                        </option>
                        <option value="balde" <?= ($item['presentacion']==='balde') ? 'selected':'' ?>>Balde</option>
                    </select>
                    <p class="muted">Para materia prima normalmente se usa “Sin presentación” o “Balde”.</p>
                </div>
                <div>
                    <label>Cantidad (kg)</label>
                    <input type="number" step="0.01" min="0" name="cantidad_kg" value="<?= h($item['cantidad_kg']) ?>" required>
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="primary"><?= $editando ? 'Actualizar' : 'Guardar' ?></button>
                <?php if ($editando): ?>
                    <a class="secondary" href="materias_primas.php">Cancelar</a>
                <?php else: ?>
                    <button type="reset" class="secondary">Limpiar</button>
                <?php endif; ?>
            </div>
        </form>
        <p class="muted">* El stock se expresa siempre en kilogramos.</p>
    </div>

    <!-- Listado + Búsqueda -->
    <div class="panel">
        <div class="tools">
            <form method="GET" style="display:flex; gap:8px; width:100%;">
                <input class="search" type="text" name="q" placeholder="Buscar por nombre o presentación..." value="<?= $q ?>">
                <button class="secondary" type="submit">Buscar</button>
                <a class="secondary" href="materias_primas.php">Limpiar</a>
            </form>
        </div>

        <table>
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Presentación</th>
                <th>Cantidad (kg)</th>
                <th class="nowrap">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($list && $list->num_rows > 0): ?>
                <?php while ($m = $list->fetch_assoc()): ?>
                    <tr>
                        <td><?= h($m['nombre']) ?></td>
                        <td><?= $m['presentacion'] ? h($m['presentacion']) : '—' ?></td>
                        <td><?= number_format((float)$m['cantidad_kg'], 2) ?></td>
                        <td class="nowrap">
                            <a class="secondary" href="materias_primas.php?id=<?= (int)$m['id'] ?>">Editar</a>
                            <a class="danger" href="materias_primas.php?del=<?= (int)$m['id'] ?>"
                               onclick="return confirm('¿Eliminar esta materia prima? Si está referenciada en producción, puede fallar.');">
                               Eliminar
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="4">No hay materias primas registradas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
