<?php
require 'includes/auth.php';
requiere_encargado();
$resumen = q('SELECT l.id, l.nombre,
    (SELECT COUNT(*) FROM bitacora b JOIN equipos e ON e.id = b.equipo_id WHERE e.laboratorio_id = l.id) AS usos,
    (SELECT COUNT(*) FROM tickets t JOIN equipos e ON e.id = t.equipo_id WHERE e.laboratorio_id = l.id) AS incidencias
    FROM laboratorios l ORDER BY l.id')->fetchAll();
$labs = $resumen;
$equipos = equipos();
$personas = q("SELECT id, nombre, matricula, grupo FROM usuarios WHERE rol <> 'encargado' ORDER BY nombre")->fetchAll();
$titulo = 'Exportar datos';
$activo = 'reportes';
require 'includes/header.php';
?>
<p class="ante">Administración</p>
<h1>Exportar datos</h1>
<p class="sub">Descarga en Excel (.xlsx) o en PDF: usos de las computadoras, incidencias, historiales y horarios.</p>

<section class="card">
  <h2>Por laboratorio</h2>
  <?php foreach ($resumen as $r): ?>
    <div class="item fila">
      <div><b><?= e($r['nombre']) ?></b><span class="sub"> · <?= (int) $r['usos'] ?> usos · <?= (int) $r['incidencias'] ?> incidencias</span></div>
      <div class="acciones">
        <a class="btn" href="exportar.php?tipo=completo&amp;formato=xlsx&amp;lab=<?= $r['id'] ?>">Excel completo</a>
        <a class="btn" href="exportar.php?tipo=historial&amp;formato=pdf&amp;lab=<?= $r['id'] ?>" target="_blank">PDF historial</a>
        <a class="btn" href="exportar.php?tipo=equipos&amp;formato=pdf&amp;lab=<?= $r['id'] ?>" target="_blank">PDF por computadora</a>
      </div>
    </div>
  <?php endforeach; ?>
  <div class="item fila">
    <div><b>Todos los laboratorios</b><span class="sub"> · incluye horarios</span></div>
    <div class="acciones"><a class="btn primario" href="exportar.php?tipo=completo&amp;formato=xlsx">Excel completo</a></div>
  </div>
</section>

<form method="get" action="exportar.php" class="card">
  <h2>Reporte personalizado</h2>
  <p class="sub">Todos los filtros son opcionales. Para el historial de una computadora o de un alumno, elígelo aquí.</p>
  <div class="filtros-rep">
    <label>Qué descargar
      <select name="tipo">
        <option value="completo">Libro completo de Excel (varias hojas)</option>
        <option value="usos">Usos de computadoras (bitácora)</option>
        <option value="incidencias">Incidencias (tickets)</option>
        <option value="historial">Historial completo (usos + incidencias)</option>
        <option value="equipos">Resumen por computadora</option>
        <option value="personas">Resumen por alumno / docente</option>
        <option value="horarios">Horarios de laboratorio</option>
      </select></label>
    <label>Formato
      <select name="formato"><option value="xlsx">Excel (.xlsx)</option><option value="pdf">PDF (imprimir / guardar)</option><option value="csv">CSV</option></select></label>
    <label>Laboratorio
      <select name="lab"><option value="0">Todos</option><?php foreach ($labs as $l): ?><option value="<?= $l['id'] ?>"><?= e($l['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Computadora
      <select name="equipo_id"><option value="0">Todas</option><?php foreach ($equipos as $x): ?><option value="<?= $x['id'] ?>"><?= e($x['codigo'] . ' · ' . $x['laboratorio']) ?></option><?php endforeach; ?></select></label>
    <label>Alumno o docente
      <select name="usuario_id"><option value="0">Todos</option><?php foreach ($personas as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nombre'] . ' · ' . $p['matricula']) ?></option><?php endforeach; ?></select></label>
    <label>Grupo <input name="grupo" maxlength="30" placeholder="Ej. 5 AMP"></label>
    <label>Estado (incidencias)
      <select name="estado"><option value="">Todos</option><?php foreach (ESTADOS_TICKET as $k => $v): ?><option value="<?= $k ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Desde <input type="date" name="desde"></label>
    <label>Hasta <input type="date" name="hasta"></label>
  </div>
  <button class="btn primario">Descargar</button>
</form>
<?php require 'includes/footer.php';
