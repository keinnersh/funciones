<?php
require_once '../../includes/conexion.php';

// Helpers
function limpiar($s){ return htmlspecialchars(trim($s), ENT_QUOTES, 'UTF-8'); }

// --- Modo edición (cargar datos si viene ?id=)
$editando = false;
$empresa_edit = [
    'id' => '',
    'nit' => '',
    'nombre_empresa' => '',
    'direccion' => '',
    'telefono' => '',
    'email' => '',
    'contacto' => ''
];

if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $editando = true;
    $id = intval($_GET['id']);
    $res = $conn->query("SELECT * FROM empresas WHERE id=$id LIMIT 1");
    if ($res && $res->num_rows === 1) {
        $empresa_edit = $res->fetch_assoc();
    } else {
        $editando = false;
        echo "<p style='color:red;'>No se encontró la empresa solicitada.</p>";
    }
}

// --- Borrar (si viene ?del=)
if (isset($_GET['del']) && ctype_digit($_GET['del'])) {
    $del = intval($_GET['del']);
    // Nota: ventas(id_empresa) tiene ON DELETE SET NULL, así que se permite borrar
    $conn->query("DELETE FROM empresas WHERE id=$del");
    header("Location: empresas.php?msg=deleted");
    exit;
}

// --- Guardar (insert/update)
$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = !empty($_POST['id']) ? intval($_POST['id']) : null;
    $nit = limpiar($_POST['nit'] ?? '');
    $nombre_empresa = limpiar($_POST['nombre_empresa'] ?? '');
    $direccion = limpiar($_POST['direccion'] ?? '');
    $telefono = limpiar($_POST['telefono'] ?? '');
    $email = limpiar($_POST['email'] ?? '');
    $contacto = limpiar($_POST['contacto'] ?? '');

    if ($nit && $nombre_empresa) {
        if ($id) {
            $stmt = $conn->prepare("UPDATE empresas 
                SET nit=?, nombre_empresa=?, direccion=?, telefono=?, email=?, contacto=? 
                WHERE id=?");
            $stmt->bind_param("ssssssi", $nit, $nombre_empresa, $direccion, $telefono, $email, $contacto, $id);
            $ok = $stmt->execute();
            $mensaje = $ok ? "Empresa actualizada correctamente." : "Error al actualizar.";
        } else {
            $stmt = $conn->prepare("INSERT INTO empresas (nit, nombre_empresa, direccion, telefono, email, contacto) 
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $nit, $nombre_empresa, $direccion, $telefono, $email, $contacto);
            $ok = $stmt->execute();
            if ($ok) {
                $mensaje = "Empresa registrada correctamente.";
                // Limpiar form
                $empresa_edit = ['id'=>'','nit'=>'','nombre_empresa'=>'','direccion'=>'','telefono'=>'','email'=>'','contacto'=>''];
                $editando = false;
            } else {
                // Posible UNIQUE en nit
                $mensaje = "Error al registrar (¿NIT duplicado?).";
            }
        }
    } else {
        $mensaje = "Complete al menos NIT y Nombre de la empresa.";
    }
}

// --- Búsqueda y listado
$q = limpiar($_GET['q'] ?? '');
$where = "WHERE 1=1";
if ($q !== '') {
    $q_sql = $conn->real_escape_string($q);
    $where .= " AND (nit LIKE '%$q_sql%' OR nombre_empresa LIKE '%$q_sql%' OR contacto LIKE '%$q_sql%')";
}
$list = $conn->query("SELECT * FROM empresas $where ORDER BY nombre_empresa ASC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración - Empresas</title>
    <link rel="stylesheet" href="../../assets/css/empresas.css">
    <style>
        body { font-family: Arial, sans-serif; margin: 18px; background:#f7f7f7; }
        h2 { margin-bottom: 10px; }
        .grid { display: grid; grid-template-columns: 1fr 2fr; gap: 16px; align-items: start; }
        form { background:#fff; padding:14px; border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,.08); }
        label { display:block; margin-top:8px; font-weight:600; }
        input, textarea { width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px; }
        .row { display:grid; grid-template-columns: 1fr 1fr; gap:10px; }
        .actions { margin-top:12px; display:flex; gap:8px; }
        button, .btn { padding:8px 12px; border:none; border-radius:4px; cursor:pointer; font-weight:600; }
        .primary { background:#2d89ef; color:#fff; }
        .secondary { background:#e0e0e0; color:#333; text-decoration:none; display:inline-block; }
        .danger { background:#e74c3c; color:#fff; }
        .success { color:#2ecc71; margin-bottom:8px; }
        .error { color:#e74c3c; margin-bottom:8px; }
        .panel { background:#fff; padding:14px; border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,.08); }
        table { width:100%; border-collapse: collapse; margin-top:10px; background:#fff; }
        th, td { border:1px solid #ddd; padding:8px; }
        th { background:#f0f3f8; text-align:left; }
        .tools { display:flex; gap:8px; align-items:center; margin-bottom:6px; }
        .search { padding:7px 10px; border:1px solid #ccc; border-radius:4px; width:60%; }
        .badge { font-size:12px; color:#666; }
        .nowrap { white-space: nowrap; }
    </style>
</head>
<body>

<h2>Configuración → Empresas</h2>

<div class="grid">

    <!-- Formulario -->
    <div class="panel">
        <?php if ($mensaje): ?>
            <div class="<?= strpos($mensaje, 'Error')!==false ? 'error':'success' ?>"><?= $mensaje ?></div>
        <?php endif; ?>

        <h3><?= $editando ? 'Editar empresa' : 'Registrar nueva empresa' ?></h3>
        <form method="POST">
            <input type="hidden" name="id" value="<?= limpiar($empresa_edit['id']) ?>">

            <label>NIT *</label>
            <input type="text" name="nit" value="<?= limpiar($empresa_edit['nit']) ?>" required>

            <label>Nombre de la empresa *</label>
            <input type="text" name="nombre_empresa" value="<?= limpiar($empresa_edit['nombre_empresa']) ?>" required>

            <div class="row">
                <div>
                    <label>Teléfono</label>
                    <input type="text" name="telefono" value="<?= limpiar($empresa_edit['telefono']) ?>">
                </div>
                <div>
                    <label>Email</label>
                    <input type="email" name="email" value="<?= limpiar($empresa_edit['email']) ?>">
                </div>
            </div>

            <label>Dirección</label>
            <input type="text" name="direccion" value="<?= limpiar($empresa_edit['direccion']) ?>">

            <label>Persona de contacto</label>
            <input type="text" name="contacto" value="<?= limpiar($empresa_edit['contacto']) ?>">

            <div class="actions">
                <button type="submit" class="primary"><?= $editando ? 'Actualizar' : 'Guardar' ?></button>
                <?php if ($editando): ?>
                    <a class="secondary" href="empresas.php">Cancelar</a>
                <?php else: ?>
                    <button type="reset" class="secondary">Limpiar</button>
                <?php endif; ?>
            </div>
        </form>
        <p class="badge">* Campos obligatorios</p>
    </div>

    <!-- Listado + Búsqueda -->
    <div class="panel">
        <div class="tools">
            <form method="GET" style="display:flex; gap:8px; width:100%;">
                <input class="search" type="text" name="q" placeholder="Buscar por NIT, nombre o contacto..." value="<?= $q ?>">
                <button class="secondary" type="submit">Buscar</button>
                <a class="secondary" href="empresas.php">Limpiar</a>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="nowrap">NIT</th>
                    <th>Nombre</th>
                    <th>Contacto</th>
                    <th>Teléfono</th>
                    <th>Email</th>
                    <th>Dirección</th>
                    <th class="nowrap">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): ?>
                    <?php while($e = $list->fetch_assoc()): ?>
                        <tr>
                            <td class="nowrap"><?= limpiar($e['nit']) ?></td>
                            <td><?= limpiar($e['nombre_empresa']) ?></td>
                            <td><?= limpiar($e['contacto']) ?></td>
                            <td><?= limpiar($e['telefono']) ?></td>
                            <td><?= limpiar($e['email']) ?></td>
                            <td><?= limpiar($e['direccion']) ?></td>
                            <td class="nowrap">
                                <a class="secondary" href="empresas.php?id=<?= $e['id'] ?>">Editar</a>
                                <a class="danger" href="empresas.php?del=<?= $e['id'] ?>" onclick="return confirm('¿Eliminar esta empresa? Las ventas quedarán sin empresa (no se borran).');">Eliminar</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                        <tr><td colspan="7">No se encontraron empresas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


</body>
</html>
