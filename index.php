<?php
require 'includes/auth.php';
require 'includes/planos.php';
requiere_login();
$u = usuario();
$todos = equipos();
$c = contar($todos);
$labs = q('SELECT * FROM laboratorios ORDER BY id')->fetchAll();
$recientes = q('SELECT t.*, e.codigo FROM tickets t JOIN equipos e ON e.id = t.equipo_id ORDER BY t.creado_en DESC, t.id DESC LIMIT 4')->fetchAll();
$titulo = 'Panel';
$activo = 'panel';
require 'includes/header.php';
?>
<p class="ante">Semestre <?= e(SEMESTRE) ?></p>
<h1>Hola, <?= e(explode(' ', $u['nombre'])[0]) ?></h1>
<p class="sub">Estado de los laboratorios de cómputo en tiempo real · <?= e(ROLES[$u['rol']]) ?></p>
<a class="btn primario" href="mapa.php">Abrir mapa interactivo →</a>

<section class="cifras">
  <div class="card"><small>Equipos</small><b data-total><?= count($todos) ?></b><span><?= count($labs) ?> laboratorios</span></div>
  <?php foreach (['disponible' => 'Disponibles', 'ocupado' => 'Ocupados', 'observacion' => 'Observación', 'fuera_servicio' => 'Fuera de servicio'] as $k => $v): ?>
    <div class="card t-<?= $k ?>"><small><?= $v ?></small><b data-cuenta="<?= $k ?>"><?= $c[$k] ?></b></div>
  <?php endforeach; ?>
</section>

<?php if (es_encargado()):
    $pend = q("SELECT COUNT(*) FROM tickets WHERE estado <> 'resuelto'")->fetchColumn();
    $res = q("SELECT COUNT(*) FROM tickets WHERE estado = 'resuelto'")->fetchColumn();
    $usos = q('SELECT COUNT(*) FROM bitacora')->fetchColumn(); ?>
<h2>Seguimiento del encargado</h2>
<section class="cifras">
  <a class="card" href="tickets.php?estado=pendientes"><small>Reportes pendientes</small><b><?= $pend ?></b></a>
  <a class="card" href="tickets.php?estado=resuelto"><small>Reportes resueltos</small><b><?= $res ?></b></a>
  <a class="card" href="bitacora.php?vista=historial"><small>Registros de uso</small><b><?= $usos ?></b></a>
  <a class="card" href="inventario.php"><small>Inventario</small><b>→</b></a>
</section>
<?php endif; ?>

<h2>Laboratorios</h2>
<p class="sub">Cada cuadro representa una computadora.</p>
<div class="leyenda"><?php foreach (ESTADOS as $k => $v): ?><span class="punto <?= $k ?>"><?= $v ?></span><?php endforeach; ?></div>
<div class="labs">
<?php foreach ($labs as $l):
    $suyos = array_values(array_filter($todos, function ($x) use ($l) { return $x['laboratorio_id'] == $l['id']; }));
    $n = contar($suyos); ?>
  <article class="card" data-lab="<?= $l['id'] ?>">
    <div class="fila"><div><h3><?= e($l['nombre']) ?></h3><span class="sub"><?= e($l['ubicacion']) ?></span></div>
      <div class="num"><b data-cuenta="disponible"><?= $n['disponible'] ?></b><small>Libres</small></div></div>
    <div class="mini"><?php foreach ($suyos as $x): ?><a class="pc <?= e($x['estado_actual']) ?>" data-id="<?= $x['id'] ?>" href="equipo.php?id=<?= $x['id'] ?>" title="<?= e($x['codigo']) ?>"><?= $x['numero'] ?></a><?php endforeach; ?></div>
    <div class="fila"><div class="leyenda"><?php foreach ($n as $k => $v): ?><span class="punto <?= $k ?>" data-cuenta="<?= $k ?>"><?= $v ?></span><?php endforeach; ?></div>
      <a href="mapa.php?lab=<?= $l['id'] ?>">Ver mapa ↗</a></div>
  </article>
<?php endforeach; ?>
</div>

<div class="dos">
  <section class="card">
    <div class="fila"><h2>Incidencias recientes</h2><a href="tickets.php">Ver todas</a></div>
    <?php if (!$recientes): ?><p class="sub">Sin incidencias reportadas.</p><?php endif; ?>
    <?php foreach ($recientes as $t): ?>
      <a class="item" href="ticket.php?id=<?= $t['id'] ?>">
        <b class="codigo"><?= e($t['codigo']) ?></b> <?= pill('est-' . $t['estado'], ESTADOS_TICKET[$t['estado']]) ?> <?= pill('pri-' . $t['prioridad'], PRIORIDADES[$t['prioridad']]) ?>
        <span><?= e($t['descripcion']) ?></span><small><?= e(fecha($t['creado_en'])) ?></small>
      </a>
    <?php endforeach; ?>
  </section>
  <section class="card">
    <h2>Accesos rápidos</h2>
    <p class="sub">Registra tu entrada y reporta fallas.</p>
    <button type="button" class="btn ancho" data-abrir="dlg-entrada">Registrar uso de equipo →</button>
    <button type="button" class="btn ancho" data-abrir="dlg-falla">Reportar una falla →</button>
    <a class="btn ancho" href="mapa.php">Consultar disponibilidad →</a>
  </section>
</div>
<?php require 'includes/footer.php';
