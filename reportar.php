<?php
require 'includes/init.php';
$u = exigir_login();
$eqs = equipos();
$sel = (int)($_POST['equipo'] ?? $_GET['equipo'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $desc = mb_substr(post('descripcion'), 0, 2000);
    $fuera = isset($_POST['fuera']) ? 1 : 0;
    if (!isset($eqs[$sel]) || !in_array(post('tipo'), TIPOS, true) || !in_array(post('prioridad'), PRIORIDADES, true) || $desc === '') {
        $error = 'Completa todos los campos.';
    } else {
        q('INSERT INTO tickets (equipo_id,usuario_id,tipo,prioridad,descripcion,fuera_servicio,creado) VALUES (?,?,?,?,?,?,?)',
          [$sel, $u['id'], post('tipo'), post('prioridad'), $desc, $fuera, ahora()]);
        if ($fuera) q("UPDATE equipos SET estado='fuera' WHERE id=?", [$sel]);
        aviso('Ticket creado.');
        ir('tickets.php');
    }
}
cabecera('Reportar una falla', 'tickets'); ?>
<h1>Reportar una falla</h1>
<p class="sub">Describe el problema y el encargado dará seguimiento.</p>
<form method="post" class="tarjeta">
  <?= csrf() ?>
  <?php if ($error): ?><p class="aviso error"><?= e($error) ?></p><?php endif; ?>
  <label>Equipo afectado<select name="equipo"><?php foreach ($eqs as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $sel === (int)$x['id'] ? 'selected' : '' ?>><?= e(codigo($x) . ' · ' . $x['lab']) ?></option><?php endforeach; ?></select></label>
  <label>Tipo de falla<select name="tipo"><?php foreach (TIPOS as $t): ?><option <?= post('tipo') === $t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></label>
  <label>Prioridad<select name="prioridad"><?php foreach (PRIORIDADES as $p): ?><option <?= (post('prioridad') ?: 'Media') === $p ? 'selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></label>
  <label>Descripción del problema<textarea name="descripcion" rows="5" maxlength="2000" placeholder="Describe qué está fallando en el equipo…" required><?= e(post('descripcion')) ?></textarea></label>
  <label class="casilla"><input type="checkbox" name="fuera"> El equipo queda fuera de servicio</label>
  <button class="btn ancho">Crear ticket</button>
  <a class="btn sec ancho" href="tickets.php">Cancelar</a>
</form>
<?php pie();
