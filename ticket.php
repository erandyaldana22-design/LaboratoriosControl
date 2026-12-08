<?php
require 'includes/auth.php';
requiere_login();
$id = (int) get('id');
$sql = 'SELECT t.*, e.codigo, l.nombre AS laboratorio, u.nombre AS autor FROM tickets t JOIN equipos e ON e.id = t.equipo_id JOIN laboratorios l ON l.id = e.laboratorio_id JOIN usuarios u ON u.id = t.usuario_id WHERE t.id = ?';
$t = q($sql, [$id])->fetch();
if (!$t) { flash('Ese ticket no existe.', 'error'); ir('tickets.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requiere_encargado();
    $estado = post('estado');
    $obs = post('observacion', 2000);
    if (array_key_exists($estado, ESTADOS_TICKET)) {
        q('UPDATE tickets SET estado = ?, fuera_servicio = ? WHERE id = ?', [$estado, post('fuera_servicio') === '1' ? 1 : 0, $id]);
        if ($obs !== '') q('INSERT INTO observaciones_ticket (ticket_id, usuario_id, texto, creado_en) VALUES (?,?,?,?)', [$id, usuario()['id'], $obs, ahora()]);
        flash('Ticket actualizado.');
    }
    ir('ticket.php?id=' . $id);
}
$notas = q('SELECT o.*, u.nombre FROM observaciones_ticket o JOIN usuarios u ON u.id = o.usuario_id WHERE o.ticket_id = ? ORDER BY o.creado_en, o.id', [$id])->fetchAll();
$titulo = 'Ticket ' . $t['codigo'];
$activo = 'ticket';
require 'includes/header.php';
?>
<a href="tickets.php">← Todos los tickets</a>
<section class="card">
  <b class="codigo"><?= e($t['codigo']) ?></b>
  <h1><?= e($t['tipo']) ?></h1>
  <p class="sub"><?= e($t['laboratorio']) ?> · Reportado por <?= e($t['autor']) ?> el <?= e(fecha($t['creado_en'])) ?></p>
  <div class="chips"><?= pill('est-' . $t['estado'], ESTADOS_TICKET[$t['estado']]) . pill('pri-' . $t['prioridad'], 'Prioridad ' . strtolower(PRIORIDADES[$t['prioridad']])) ?>
    <?= $t['fuera_servicio'] && $t['estado'] !== 'resuelto' ? pill('fuera_servicio', 'Equipo fuera de servicio') : '' ?></div>
  <h3>Descripción</h3><p><?= nl2br(e($t['descripcion'])) ?></p>
  <a href="equipo.php?id=<?= $t['equipo_id'] ?>">Ver ficha técnica del equipo →</a>
</section>
<section class="card">
  <h2>Historial de atención</h2>
  <?php if (!$notas): ?><p class="sub">Todavía no hay observaciones registradas.</p><?php endif; ?>
  <?php foreach ($notas as $n): ?><div class="item"><span><?= nl2br(e($n['texto'])) ?></span><small><?= e($n['nombre'] . ' · ' . fecha($n['creado_en'])) ?></small></div><?php endforeach; ?>
</section>
<?php if (es_encargado()): ?>
<form method="post" class="card">
  <?= csrf() ?>
  <h2>Dar seguimiento</h2>
  <label>Estado <select name="estado"><?php foreach (ESTADOS_TICKET as $k => $v): ?><option value="<?= $k ?>"<?= $t['estado'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <label class="check"><input type="checkbox" name="fuera_servicio" value="1"<?= $t['fuera_servicio'] ? ' checked' : '' ?>> El equipo queda fuera de servicio (mientras no esté resuelto)</label>
  <label>Observación sobre la revisión o reparación <textarea name="observacion" rows="3" maxlength="2000"></textarea></label>
  <button class="btn primario">Guardar</button>
</form>
<?php endif; ?>
<?php require 'includes/footer.php';
