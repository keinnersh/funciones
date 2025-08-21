<?php
session_start();
require_once __DIR__ . '/../../includes/conexion.php';
require_once __DIR__ . '/../../includes/inventario_helpers.php';

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='guardar') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(403); exit('CSRF'); }

    $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : null;
    $tipo = $_POST['tipo_producto'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $presentacion = $_POST['presentacion'] ?? null;
    $cantidad = (float)($_POST['cantidad_kg'] ?? 0);

    if (!in_array($tipo, ['materia_prima','procesado'], true)) { exit('Tipo inválido'); }
    if ($tipo==='materia_prima') { $presentacion = null; }
    else { if (!in_array($presentacion, ['balde','porcionada','libra'], true)) exit('Presentación inválida'); }
    if ($nombre==='') { exit('Nombre requerido'); }
    if ($cantidad < 0) { exit('Cantidad inválida'); }

    if ($id) {
        $stmt = $conn->prepare("UPDATE inventario SET tipo_producto=?, nombre=?, presentacion=? WHERE id=?");
        $stmt->bind_param("sssi", $tipo, $nombre, $presentacion, $id);
        $stmt->execute();
        header("Location: index.php?msg=updated"); exit;
    } else {
        $stmt = $conn->prepare("INSERT INTO inventario (tipo_producto, nombre, presentacion, cantidad_kg) VALUES (?,?,?,0)");
        $stmt->bind_param("sss", $tipo, $nombre, $presentacion);
        $stmt->execute();
        $nuevoId = $conn->insert_id;
        if ($cantidad > 0) {
            mover_stock($conn, $nuevoId, +$cantidad, 'ajuste', null, 'Stock inicial');
        }
        header("Location: index.php?msg=created"); exit;
    }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='ajustar') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(403); exit('CSRF'); }
    $idInv = isset($_POST['id_inventario']) && ctype_digit($_POST['id_inventario']) ? (int)$_POST['id_inventario'] : 0;
    $delta = (float)($_POST['delta_kg'] ?? 0);
    $nota  = trim($_POST['nota'] ?? '');
    if ($idInv <= 0 || $delta == 0.0) { exit('Datos de ajuste incompletos'); }
    if (!mover_stock($conn, $idInv, $delta, 'ajuste', null, $nota)) {
        header("Location: index.php?msg=ajuste_error"); exit;
    }
    header("Location: index.php?msg=ajuste_ok"); exit;
}

if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion'] ?? '')==='borrar') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(403); exit('CSRF'); }
    $id = isset($_POST['id']) && ctype_digit($_POST['id']) ? (int)$_POST['id'] : 0;
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM inventario_movimientos WHERE id_inventario=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $c = (int)$stmt->get_result()->fetch_assoc()['c'];
    if ($c>0) { exit('No se puede borrar: tiene movimientos'); }
    $stmt = $conn->prepare("DELETE FROM inventario WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: index.php?msg=deleted"); exit;
}

$tipoFiltro = $_GET['tipo'] ?? '';
$buscar = trim($_GET['q'] ?? '');
$order = $_GET['o'] ?? 'nombre_asc';
$whitelistOrder = [
    'nombre_asc' => 'nombre ASC, presentacion ASC',
    'nombre_desc'=> 'nombre DESC, presentacion DESC',
    'stock_asc'  => 'cantidad_kg ASC',
    'stock_desc' => 'cantidad_kg DESC',
];
$ordenSQL = $whitelistOrder[$order] ?? $whitelistOrder['nombre_asc'];

$sql = "SELECT id, tipo_producto, nombre, presentacion, cantidad_kg FROM inventario WHERE 1";
$params = []; $types = '';
if (in_array($tipoFiltro, ['materia_prima','procesado'], true)) { $sql .= " AND tipo_producto=?"; $params[]=($tipoFiltro); $types.='s'; }
if ($buscar !== '') { $sql .= " AND nombre LIKE ?"; $params[] = "%".$buscar."%"; $types .= 's'; }
$sql .= " ORDER BY ".$ordenSQL;

$stmt = $conn->prepare($sql);
if ($types) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Inventario</title>
  <link rel="stylesheet" href="../../assets/css/inventario.css">
</head>
<body>
  <h2>Inventario</h2>

  <form method="get" style="max-width:800px">
    <label>Tipo
      <select name="tipo">
        <option value="">Todos</option>
        <option value="materia_prima" <?= $tipoFiltro==='materia_prima'?'selected':'' ?>>Materia prima</option>
        <option value="procesado" <?= $tipoFiltro==='procesado'?'selected':'' ?>>Procesado</option>
      </select>
    </label>
    <label>Búsqueda
      <input type="text" name="q" value="<?=h($buscar)?>" placeholder="Nombre...">
    </label>
    <label>Orden
      <select name="o">
        <option value="nombre_asc"  <?= $order==='nombre_asc'?'selected':'' ?>>Nombre ↑</option>
        <option value="nombre_desc" <?= $order==='nombre_desc'?'selected':'' ?>>Nombre ↓</option>
        <option value="stock_desc"  <?= $order==='stock_desc'?'selected':'' ?>>Stock ↑ a ↓</option>
        <option value="stock_asc"   <?= $order==='stock_asc'?'selected':'' ?>>Stock ↓ a ↑</option>
      </select>
    </label>
    <button type="submit">Aplicar</button>
  </form>

  <form method="post" style="max-width:600px">
    <h3>Nuevo ítem / editar</h3>
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
    <input type="hidden" name="id" value="<?= isset($_GET['edit']) ? (int)$_GET['edit'] : '' ?>">
    <input type="hidden" name="accion" value="guardar">
    <label>Tipo de producto
      <select name="tipo_producto" required>
        <option value="materia_prima">Materia prima</option>
        <option value="procesado">Procesado</option>
      </select>
    </label>
    <label>Nombre
      <input type="text" name="nombre" required>
    </label>
    <label>Presentación (solo procesado)
      <select name="presentacion">
        <option value="">—</option>
        <option value="balde">Balde</option>
        <option value="porcionada">Porcionada</option>
        <option value="libra">Libra</option>
      </select>
    </label>
    <label>Stock inicial (kg)
      <input type="number" step="0.01" min="0" name="cantidad_kg" value="0">
    </label>
    <button type="submit">Guardar</button>
  </form>

  <form method="post" style="max-width:600px">
    <h3>Ajuste de stock</h3>
    <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
    <input type="hidden" name="accion" value="ajustar">
    <label>Ítem
      <select name="id_inventario" required>
        <?php foreach ($items as $it): ?>
          <option value="<?= (int)$it['id'] ?>">
            [<?=h($it['tipo_producto'])?>] <?=h($it['nombre'])?><?= $it['presentacion']? ' - '.h($it['presentacion']):'' ?> (<?=h($it['cantidad_kg'])?> kg)
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Delta (kg) — (+) suma / (−) resta
      <input type="number" step="0.01" name="delta_kg" required>
    </label>
    <label>Nota
      <input type="text" name="nota" placeholder="Motivo del ajuste">
    </label>
    <button type="submit">Aplicar ajuste</button>
  </form>

  <table>
    <thead>
      <tr>
        <th>ID</th><th>Tipo</th><th>Nombre</th><th>Presentación</th><th>Stock (kg)</th><th>Acciones</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $it): ?>
      <tr>
        <td><?= (int)$it['id'] ?></td>
        <td><?= h($it['tipo_producto']) ?></td>
        <td><?= h($it['nombre']) ?></td>
        <td><?= h($it['presentacion'] ?? '—') ?></td>
        <td><?= h($it['cantidad_kg']) ?></td>
        <td>
          <form method="post" style="display:inline" onsubmit="return confirm('¿Borrar este ítem?');">
            <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
            <input type="hidden" name="accion" value="borrar">
            <input type="hidden" name="id" value="<?= (int)$it['id'] ?>">
            <button type="submit">Borrar</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
