<?php
require 'includes/auth.php';
requiere_encargado();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('accion') === 'eliminar') {
    $id = (int) post('id');
    if (q('SELECT 1 FROM bitacora WHERE equipo_activo = ?', [$id])->fetch()) {
        flash('No se puede eliminar un equipo en uso. Registra primero la salida.', 'error');
    } else {
        // Baja lógica: se conserva el historial de uso y de reportes.
        q('UPDATE equipos SET activo = 0 WHERE id = ?', [$id]);
        flash('Equipo eliminado del inventario.');
    }
    ir('inventario.php');
}

$lab = (int) get('lab');
$buscar = get('buscar');
$where = '';
$p = [];
if ($lab) { $where .= ' AND e.laboratorio_id = ?'; $p[] = $lab; }
if ($buscar !== '') { $where .= ' AND (e.codigo LIKE ? OR e.numero_serie LIKE ?)'; array_push($p, "%$buscar%", "%$buscar%"); }
$lista = equipos($where, $p);
$labs = q('SELECT * FROM laboratorios ORDER BY id')->fetchAll();
$titulo = 'Inventario';
$activo = 'pc';
require 'includes/header.php';
?>
<p class="ante">Administración</p>
<h1>Inventario</h1>
<p class="sub"><?= count($lista) ?> equipos</p>
<a class="btn primario" href="equipo_form.php">＋ Nuevo equipo</a>
<form method="get" class="filtros">
  <select name="lab"><option value="">Todos los laboratorios</option><?php foreach ($labs as $l): ?><option value="<?= $l['id'] ?>"<?= $lab == $l['id'] ? ' selected' : '' ?>><?= e($l['nombre']) ?></option><?php endforeach; ?></select>
  <input name="buscar" placeholder="Identificador o número de serie" value="<?= e($buscar) ?>"><button class="btn">Buscar</button>
</form>
<div class="card tabla"><table>
  <thead><tr><th>Equipo</th><th>Número de serie</th><th>Procesador</th><th>RAM</th><th>Almacenamiento</th><th>Estado</th><th>Acciones</th></tr></thead>
  <tbody>
  <?php foreach ($lista as $x): ?>
    <tr><td><a class="codigo" href="equipo.php?id=<?= $x['id'] ?>"><?= e($x['codigo']) ?></a></td><td><?= e($x['numero_serie']) ?></td><td><?= e($x['procesador']) ?></td><td><?= e($x['ram']) ?></td><td><?= e($x['almacenamiento']) ?></td>
      <td><?= pill($x['estado_actual'], ESTADOS[$x['estado_actual']]) ?></td>
      <td class="acciones"><a class="btn" href="equipo_form.php?id=<?= $x['id'] ?>">Editar</a>
        <form method="post" data-confirmar="¿Eliminar <?= e($x['codigo']) ?>?"><?= csrf() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="btn peligro">Eliminar</button></form></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php require 'includes/footer.php';
