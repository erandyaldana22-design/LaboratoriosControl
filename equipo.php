<?php
require 'includes/auth.php';
requiere_login();
$x = equipo(get('id'));
if (!$x) { flash('Ese equipo no existe.', 'error'); ir('mapa.php'); }
$soft = q('SELECT s.* FROM software s JOIN equipo_software es ON es.software_id = s.id WHERE es.equipo_id = ? ORDER BY s.nombre', [$x['id']])->fetchAll();
// Alumnos y docentes solo ven sus propios registros.
$filtro = es_encargado() ? '' : ' AND usuario_id = ' . (int) usuario()['id'];
$usos = q('SELECT * FROM bitacora WHERE equipo_id = ?' . $filtro . ' ORDER BY entrada DESC LIMIT 10', [$x['id']])->fetchAll();
$tickets = q('SELECT * FROM tickets WHERE equipo_id = ? ORDER BY creado_en DESC', [$x['id']])->fetchAll();
$titulo = $x['codigo'];
$activo = 'mapa';
require 'includes/header.php';
$perif = [];
foreach (['monitor' => 'Monitor', 'teclado' => 'Teclado', 'raton' => 'Ratón', 'audio' => 'Audio'] as $k => $v) $perif[] = $v . ($x[$k] ? ' ✓' : ' ✗');
?>
<a href="mapa.php?lab=<?= $x['laboratorio_id'] ?>">← Volver al mapa</a>
<section class="card">
  <p class="ante">Ficha técnica</p>
  <h1 class="codigo"><?= e($x['codigo']) ?></h1>
  <p><?= pill($x['estado_actual'], ESTADOS[$x['estado_actual']]) ?> <?= e($x['laboratorio']) ?></p>
  <div class="acciones">
    <button type="button" class="btn" data-abrir="dlg-falla" data-equipo="<?= $x['id'] ?>">⚠ Reportar error</button>
    <?php if (es_encargado()): ?><a class="btn" href="equipo_form.php?id=<?= $x['id'] ?>">Editar equipo</a>
      <a class="btn" href="exportar.php?tipo=historial&amp;formato=xlsx&amp;equipo_id=<?= $x['id'] ?>">Historial en Excel</a>
      <a class="btn" href="exportar.php?tipo=historial&amp;formato=pdf&amp;equipo_id=<?= $x['id'] ?>" target="_blank">Historial en PDF</a><?php endif; ?>
  </div>
  <div class="specs">
    <div><small>Procesador</small><b><?= e($x['procesador']) ?></b></div><div><small>RAM</small><b><?= e($x['ram']) ?></b></div>
    <div><small>Almacenamiento</small><b><?= e($x['almacenamiento']) ?></b></div><div><small>Sistema operativo</small><b><?= e($x['sistema_operativo']) ?></b></div>
  </div>
  <h3>Datos del equipo</h3>
  <dl><dt>Número de serie</dt><dd class="codigo"><?= e($x['numero_serie']) ?></dd><dt>Periféricos</dt><dd><?= e(implode(' · ', $perif)) ?></dd><dt>Observaciones</dt><dd><?= e($x['observaciones'] ?: '—') ?></dd></dl>
  <h3>Software instalado (<?= count($soft) ?>)</h3>
  <div class="chips"><?php foreach ($soft as $s): ?><span class="pill"><?= e($s['nombre'] . ' ' . $s['version']) ?></span><?php endforeach; ?></div>
</section>
<section class="card">
  <h2><?= es_encargado() ? 'Últimos usos' : 'Mis últimos usos' ?></h2>
  <?php if (!$usos): ?><p class="sub">Sin registros de uso todavía.</p><?php endif; ?>
  <?php foreach ($usos as $b): ?><div class="item"><b><?= e($b['nombre']) ?></b><span><?= e($b['asignatura']) ?> · <?= e($b['docente']) ?></span><small><?= e(fecha($b['entrada'])) ?> → <?= $b['salida'] ? e(fecha($b['salida'])) : 'En uso' ?></small></div><?php endforeach; ?>
</section>
<section class="card">
  <h2>Historial de tickets</h2>
  <?php if (!$tickets): ?><p class="sub">Sin incidencias reportadas.</p><?php endif; ?>
  <?php foreach ($tickets as $t): ?><a class="item" href="ticket.php?id=<?= $t['id'] ?>"><b><?= e($t['tipo']) ?></b> <?= pill('est-' . $t['estado'], ESTADOS_TICKET[$t['estado']]) ?><span><?= e($t['descripcion']) ?></span><small><?= e(fecha($t['creado_en'])) ?></small></a><?php endforeach; ?>
</section>
<?php require 'includes/footer.php';
