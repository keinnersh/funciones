<?php
require_once '../../includes/conexion.php';
function h($s){ return htmlspecialchars(trim((string)$s), ENT_QUOTES, 'UTF-8'); }

$editando = false;
$item = ['id'=>'','nombre'=>'','tipo'=>'variable','descripcion'=>''];

if (isset($_GET['id']) && ctype_digit($_GET['id'])) {
    $editando = true;
    $id = (int)$_GET['id'];
    $r = $conn->query("SELECT * FROM categorias_gasto WHERE id=$id LIMIT 1");
    if ($r && $r->num_rows===1) $item = $r->fetch_assoc(); else $editando=false;
}

if (isset($_GET['del']) && ctype_digit($_GET['del'])) {
    $del=(int)$_GET['del'];
    // ON DELETE SET NULL en gastos, así que podemos borrar
    $conn->query("DELETE FROM categorias_gasto WHERE id=$del");
    header("Location: categorias_gasto.php?msg=deleted"); exit;
}

$msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $nombre = h($_POST['nombre'] ?? '');
    $tipo = $_POST['tipo'] ?? 'variable';
    $descripcion = h($_POST['descripcion'] ?? '');

    if (!$nombre) $msg="El nombre es obligatorio.";
    elseif (!in_array($tipo,['fijo','variable'],true)) $msg="Tipo inválido.";
    else {
        if ($id) {
            $stmt=$conn->prepare("UPDATE categorias_gasto SET nombre=?, tipo=?, descripcion=? WHERE id=?");
            $stmt->bind_param("sssi",$nombre,$tipo,$descripcion,$id);
            $ok=$stmt->execute();
            $msg=$ok?"Categoría actualizada.":"Error al actualizar (¿nombre duplicado?).";
        } else {
            $stmt=$conn->prepare("INSERT INTO categorias_gasto (nombre,tipo,descripcion) VALUES (?,?,?)");
            $stmt->bind_param("sss",$nombre,$tipo,$descripcion);
            $ok=$stmt->execute();
            $msg=$ok?"Categoría creada.":"Error al crear (¿nombre duplicado?).";
            if ($ok){ $item=['id'=>'','nombre'=>'','tipo'=>'variable','descripcion'=>'']; $editando=false; }
        }
    }
}

$q = h($_GET['q'] ?? '');
if ($q!=='') {
    $qLike = "%".$conn->real_escape_string($q)."%";
    $stmt=$conn->prepare("SELECT * FROM categorias_gasto WHERE nombre LIKE ? OR descripcion LIKE ? ORDER BY nombre ASC");
    $stmt->bind_param("ss",$qLike,$qLike); $stmt->execute(); $list=$stmt->get_result();
} else {
    $list=$conn->query("SELECT * FROM categorias_gasto ORDER BY nombre ASC");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Configuración - Categorías de gasto</title>
<style>
body{font-family:Arial,sans-serif;margin:18px;background:#f7f7f7}
.grid{display:grid;grid-template-columns:1fr 2fr;gap:16px}
.panel{background:#fff;padding:14px;border-radius:6px;box-shadow:0 2px 6px rgba(0,0,0,.08)}
label{display:block;margin-top:8px;font-weight:600}
input,textarea,select{width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;margin-top:4px}
.actions{margin-top:12px;display:flex;gap:8px}
button,.btn{padding:8px 12px;border:none;border-radius:4px;cursor:pointer;font-weight:600}
.primary{background:#2d89ef;color:#fff}.secondary{background:#e0e0e0;color:#333;text-decoration:none}
.danger{background:#e74c3c;color:#fff}.success{color:#2ecc71}.error{color:#e74c3c}
table{width:100%;border-collapse:collapse;background:#fff;margin-top:10px}
th,td{border:1px solid #ddd;padding:8px;text-align:left} th{background:#f0f3f8}
.tools{display:flex;gap:8px;align-items:center;margin-bottom:6px}
.search{padding:7px 10px;border:1px solid #ccc;border-radius:4px;width:60%}
.nowrap{white-space:nowrap}
</style>
</head>
<body>
<h2>Configuración → Categorías de gasto</h2>

<div class="grid">
  <div class="panel">
    <?php if ($msg): ?><div class="<?= stripos($msg,'error')!==false ? 'error':'success' ?>"><?= $msg ?></div><?php endif; ?>
    <h3><?= $editando?'Editar':'Nueva' ?> categoría</h3>
    <form method="POST">
      <input type="hidden" name="id" value="<?= h($item['id']) ?>">
      <label>Nombre *</label>
      <input type="text" name="nombre" value="<?= h($item['nombre']) ?>" required>
      <label>Tipo *</label>
      <select name="tipo" required>
        <option value="fijo" <?= $item['tipo']==='fijo'?'selected':'' ?>>Fijo</option>
        <option value="variable" <?= $item['tipo']==='variable'?'selected':'' ?>>Variable</option>
      </select>
      <label>Descripción</label>
      <textarea name="descripcion" rows="3"><?= h($item['descripcion']) ?></textarea>
      <div class="actions">
        <button type="submit" class="primary"><?= $editando?'Actualizar':'Guardar' ?></button>
        <?php if ($editando): ?><a class="secondary" href="categorias_gasto.php">Cancelar</a><?php else: ?>
        <button type="reset" class="secondary">Limpiar</button><?php endif; ?>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="tools">
      <form method="GET" style="display:flex;gap:8px;width:100%;">
        <input class="search" type="text" name="q" placeholder="Buscar por nombre o descripción..." value="<?= $q ?>">
        <button class="secondary" type="submit">Buscar</button>
        <a class="secondary" href="categorias_gasto.php">Limpiar</a>
      </form>
    </div>
    <table>
      <thead><tr>
        <th>Nombre</th><th>Tipo</th><th>Descripción</th><th class="nowrap">Acciones</th>
      </tr></thead>
      <tbody>
        <?php if ($list && $list->num_rows>0): while($c=$list->fetch_assoc()): ?>
        <tr>
          <td><?= h($c['nombre']) ?></td>
          <td><?= h(ucfirst($c['tipo'])) ?></td>
          <td><?= h($c['descripcion']) ?></td>
          <td class="nowrap">
            <a class="secondary" href="categorias_gasto.php?id=<?= (int)$c['id'] ?>">Editar</a>
            <a class="danger" href="categorias_gasto.php?del=<?= (int)$c['id'] ?>" onclick="return confirm('¿Eliminar esta categoría? Los gastos quedarán sin categoría.');">Eliminar</a>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="4">No hay categorías registradas.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
