<?php
require 'includes/auth.php';
requiere_encargado();
$categorias = ['Sistema operativo', 'Entorno de desarrollo', 'Editor de código', 'Compilador / intérprete', 'Gestor de base de datos', 'Navegador', 'Ofimática', 'Otro'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = post('accion');
    $id = (int) post('id');
    if ($accion === 'crear') {
        $nombre = post('nombre', 80);
        $cat = in_array(post('categoria'), $categorias, true) ? post('categoria') : 'Otro';
        if ($nombre !== '') {
            q('INSERT INTO software (nombre, version, categoria) VALUES (?,?,?)', [$nombre, post('version', 30), $cat]);
            flash('Programa agregado al catálogo.');
        }
    } elseif ($accion === 'eliminar') {
        q('DELETE FROM equipo_software WHERE software_id = ?', [$id]);
        q('DELETE FROM software WHERE id = ?', [$id]);
        flash('Programa eliminado.');
    } elseif ($accion === 'instalar' || $accion === 'quitar') {
        $lab = (int) post('laboratorio_id');
        q('DELETE FROM equipo_software WHERE software_id = ? AND equipo_id IN (SELECT id FROM equipos WHERE laboratorio_id = ?)', [$id, $lab]);
        if ($accion === 'instalar') q('INSERT INTO equipo_software (equipo_id, software_id) SELECT e.id, s.id FROM equipos e CROSS JOIN software s WHERE s.id = ? AND e.laboratorio_id = ? AND e.activo = 1', [$id, $lab]);
        flash('Laboratorio actualizado.');
    }
    ir('software.php');
}
$lista = q('SELECT s.*, (SELECT COUNT(*) FROM equipo_software es JOIN equipos e ON e.id = es.equipo_id WHERE es.software_id = s.id AND e.activo = 1) AS instalados FROM software s ORDER BY s.nombre')->fetchAll();
$labs = q('SELECT * FROM laboratorios ORDER BY id')->fetchAll();
$titulo = 'Programas';
$activo = 'software';
require 'includes/header.php';
?>
<p class="ante">Administración</p>
<h1>Programas</h1>
<p class="sub">Para cambiar un solo equipo, edítalo desde Inventario.</p>
<form method="post" class="card filtros">
  <?= csrf() ?><input type="hidden" name="accion" value="crear">
  <label>Nombre <input name="nombre" maxlength="80" required></label>
  <label>Versión <input name="version" maxlength="30"></label>
  <label>Categoría <select name="categoria"><?php foreach ($categorias as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
  <button class="btn primario">Agregar</button>
</form>
<?php foreach ($lista as $s): ?>
  <article class="card fila">
    <div><b><?= e($s['nombre'] . ' ' . $s['version']) ?></b><br><span class="sub"><?= e($s['categoria']) ?> · en <?= (int) $s['instalados'] ?> equipos</span></div>
    <div class="acciones">
      <form method="post" class="acciones"><?= csrf() ?><input type="hidden" name="id" value="<?= $s['id'] ?>">
        <select name="laboratorio_id" aria-label="Laboratorio"><?php foreach ($labs as $l): ?><option value="<?= $l['id'] ?>"><?= e($l['nombre']) ?></option><?php endforeach; ?></select>
        <button class="btn" name="accion" value="instalar">Instalar en todos</button><button class="btn" name="accion" value="quitar">Quitar de todos</button></form>
      <form method="post" data-confirmar="¿Eliminar este programa del catálogo?"><?= csrf() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button class="btn peligro">Eliminar</button></form>
    </div>
  </article>
<?php endforeach; ?>
<?php require 'includes/footer.php';
