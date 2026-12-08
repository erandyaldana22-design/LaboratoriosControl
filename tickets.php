<?php
require 'includes/auth.php';
requiere_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('accion') === 'crear') {
    $x = equipo((int) post('equipo_id'));
    $tipo = post('tipo');
    $pri = post('prioridad');
    $desc = post('descripcion', 2000);
    if (!$x || !in_array($tipo, TIPOS_FALLA, true) || !array_key_exists($pri, PRIORIDADES) || $desc === '') {
        flash('Completa todos los datos del reporte.', 'error');
        ir('tickets.php');
    }
    q("INSERT INTO tickets (equipo_id, usuario_id, tipo, prioridad, descripcion, fuera_servicio, estado, creado_en) VALUES (?,?,?,?,?,?,'abierto',?)",
        [$x['id'], usuario()['id'], $tipo, $pri, $desc, post('fuera_servicio') === '1' ? 1 : 0, ahora()]);
    flash('Ticket creado para ' . $x['codigo'] . '.');
    ir('tickets.php');
}

$filtro = get('estado');
$where = '';
$p = [];
if (array_key_exists($filtro, ESTADOS_TICKET)) { $where = 'WHERE t.estado = ?'; $p[] = $filtro; }
elseif ($filtro === 'pendientes') $where = "WHERE t.estado <> 'resuelto'";
$filas = q('SELECT t.*, e.codigo, l.nombre AS laboratorio FROM tickets t JOIN equipos e ON e.id = t.equipo_id JOIN laboratorios l ON l.id = e.laboratorio_id ' . $where . ' ORDER BY t.creado_en DESC, t.id DESC', $p)->fetchAll();
$sin = q("SELECT COUNT(*) FROM tickets WHERE estado <> 'resuelto'")->fetchColumn();
$titulo = 'Incidencias';
$activo = 'ticket';
require 'includes/header.php';
?>
<p class="ante">Soporte técnico</p>
<h1>Tickets de incidencias</h1>
<p class="sub"><?= (int) $sin ?> tickets sin resolver</p>
<button type="button" class="btn primario" data-abrir="dlg-falla">⚠ Reportar error</button>
<div class="pestanas">
  <?php foreach (['' => 'Todos', 'abierto' => 'Abiertos', 'revision' => 'En revisión', 'resuelto' => 'Resueltos'] as $k => $v): ?>
    <a href="tickets.php<?= $k ? '?estado=' . $k : '' ?>"<?= $filtro === $k ? ' class="activo"' : '' ?>><?= $v ?></a>
  <?php endforeach; ?>
</div>
<?php if (!$filas): ?><div class="card vacio"><h3>Sin tickets en esta vista</h3><p class="sub">Reporta una falla cuando un equipo no funcione correctamente.</p></div><?php endif; ?>
<?php foreach ($filas as $t): ?>
  <a class="card item" href="ticket.php?id=<?= $t['id'] ?>">
    <b class="codigo"><?= e($t['codigo']) ?></b><small><?= e($t['laboratorio']) ?></small>
    <span><?= e($t['descripcion']) ?></span>
    <div class="chips"><?= pill('est-' . $t['estado'], ESTADOS_TICKET[$t['estado']]) . pill('pri-' . $t['prioridad'], PRIORIDADES[$t['prioridad']]) . pill('', $t['tipo']) ?><small><?= e(fecha($t['creado_en'])) ?></small></div>
  </a>
<?php endforeach; ?>
<?php require 'includes/footer.php';
