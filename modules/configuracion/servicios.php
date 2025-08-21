<?php
require_once '../../includes/conexion.php';

// Helper
function limpiar($s){ return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8'); }

// --- Cargar en modo edición si viene ?id=
$editando = false;
$item = ['id'=>'','nombre'=>'','descripcion'=>''];

if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $editando = true;
    $id = intval($_GET['id']);
    $res = $conn->query("SELECT * FROM servicios WHERE id=$id LIMIT 1");
    if ($res && $res->num_rows === 1) {
        $item = $res->fetch_assoc();
    } else {
        $editando = false;
        echo "<p style='color:red;'>No se encontró el servicio.</p>";
    }
}

// --- Borrar si viene ?del=
if (isset($_GET['del']) && ctype_digit($_GET['del'])) {
    $del = intval($_GET['del']);
    // Si en tu sistema enlazas servicios con otros módulos, valida aquí antes de borrar
    $conn->query("DELETE FROM servicios WHERE id=$del");
    header("Location: servicios.php?msg=deleted");
    exit;
}

// --- Guardar (insert/update)
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? intval($_POST['id']) : null;
    $nombre = limpiar($_POST['nombre'] ?? '');
    $descripcion = limpiar($_POST['descripcion'] ?? '');

    if ($nombre) {
        if ($id) {
            $stmt = $conn->prepare("UPDATE servicios SET nombre=?, descripcion=? WHERE id=?");
            $stmt->bind_param("ssi", $nombre, $descripcion, $id);
            $ok = $stmt->execute();
            $msg = $ok ? "Servicio actualizado correctamente." : "Error al actualizar (¿nombre duplicado?).";
        } else {
            $stmt = $conn->prepare("INSERT INTO servicios (nombre, descripcion) VALUES (?, ?)");
            $stmt->bind_param("ss", $nombre, $descripcion);
            $ok = $stmt->execute();
            if ($ok) {
                $msg = "Servicio creado correctamente.";
                $item = ['id'=>'','nombre'=>'','descripcion'=>''];
                $editando = false;
            } else {
                $msg = "Error al crear (¿nombre duplicado?).";
            }
        }
    } else {
        $msg = "El nombre es obligatorio.";
    }
}

// --- Búsqueda + listado
$q = limpiar($_GET['q'] ?? '');
$where = "WHERE 1=1";
if ($q !== '') {
    $q_sql = $conn->real_escape_string($q);
    $where .= " AND (nombre LIKE '%$q_sql%' OR descripcion LIKE '%$q_sql%')";
}
$list = $conn->query("SELECT * FROM servicios $where ORDER BY nombre ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración - Servicios</title>
    <style>
        body { font-family: Arial, sans-serif; margin:18px; background:#f7f7f7; }
        h2 { margin-bottom: 8px; }
        .grid { display:grid; grid-template-columns: 1fr 2fr; gap:16px; align-items:start; }
        .panel { background:#fff; padding:14px; border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,.08); }
        label { display:block; margin-top:8px; font-weight:600; }
        input, textarea { width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px; }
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

<h2>Configuración → Servicios</h2>

<div class="grid">

    <!-- Formulario -->
    <div class="panel">
        <?php if ($msg): ?>
            <div class="<?= strpos($msg,'Error')!==false ? 'error':'success' ?>"><?= $msg ?></div>
        <?php endif; ?>

        <h3><?= $editando ? 'Editar servicio' : 'Registrar nuevo servicio' ?></h3>
        <form method="POST">
            <input type="hidden" name="id" value="<?= limpiar($item['id']) ?>">

            <label>Nombre *</label>
            <input type="text" name="nombre" value="<?= limpiar($item['nombre']) ?>" required>

            <label>Descripción</label>
            <textarea name="descripcion" rows="3"><?= limpiar($item['descripcion']) ?></textarea>

            <div class="actions">
                <button type="submit" class="primary"><?= $editando ? 'Actualizar' : 'Guardar' ?></button>
                <?php if ($editando): ?>
                    <a class="secondary" href="servicios.php">Cancelar</a>
                <?php else: ?>
                    <button type="reset" class="secondary">Limpiar</button>
                <?php endif; ?>
            </div>
        </form>
        <p style="font-size:12px;color:#666;margin-top:6px;">* Campo obligatorio</p>
    </div>

    <!-- Listado + Búsqueda -->
    <div class="panel">
        <div class="tools">
            <form method="GET" style="display:flex; gap:8px; width:100%;">
                <input class="search" type="text" name="q" placeholder="Buscar por nombre o descripción..." value="<?= $q ?>">
                <button class="secondary" type="submit">Buscar</button>
                <a class="secondary" href="servicios.php">Limpiar</a>
            </form>
        </div>

        <table>
            <thead>
            <tr>
                <th>Nombre</th>
                <th>Descripción</th>
                <th class="nowrap">Acciones</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($list && $list->num_rows > 0): ?>
                <?php while ($s = $list->fetch_assoc()): ?>
                    <tr>
                        <td class="nowrap"><?= limpiar($s['nombre']) ?></td>
                        <td><?= limpiar($s['descripcion']) ?></td>
                        <td class="nowrap">
                            <a class="secondary" href="servicios.php?id=<?= $s['id'] ?>">Editar</a>
                            <a class="danger" href="servicios.php?del=<?= $s['id'] ?>" onclick="return confirm('¿Eliminar este servicio?');">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="3">No hay servicios registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
