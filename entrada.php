<?php
require 'includes/init.php';
$u = exigir_login();
$libres = array_filter(equipos(), fn($x) => in_array($x['actual'], ['disponible','observacion'], true));
$sel = (int)($_POST['equipo'] ?? $_GET['equipo'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $materia = mb_substr(post('materia'), 0, 100);
    $docente = mb_substr(post('docente'), 0, 100);
    if (!isset($libres[$sel])) $error = 'Ese equipo ya no está disponible.';
    elseif ($materia === '' || $docente === '') $error = 'Escribe la materia y el docente.';
    elseif (q('SELECT id FROM bitacora WHERE usuario_activo=?', [$u['id']])->fetch()) $error = 'Ya tienes un equipo en uso. Registra tu salida primero.';
    else {
        try {
            q('INSERT INTO bitacora (equipo_id,usuario_id,materia,docente,entrada,equipo_activo,usuario_activo) VALUES (?,?,?,?,?,?,?)',
              [$sel, $u['id'], $materia, $docente, ahora(), $sel, $u['id']]);
            aviso('Entrada registrada.');
            ir('bitacora.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $error = 'Alguien acaba de ocupar ese equipo. Elige otro.';
        }
    }
}
cabecera('Registrar entrada', 'bitacora');
titulo('Bitácora', 'Registrar entrada', $u['nombre'] . ($u['matricula'] ? ' · ' . $u['matricula'] : '')); ?>
<form method="post" class="tarjeta">
  <?= csrf() ?>
  <?php if ($error): ?><p class="aviso error"><?= e($error) ?></p><?php endif; ?>
  <label>Equipo<select name="equipo" required>
    <?php foreach ($libres as $x): ?><option value="<?= (int)$x['id'] ?>" <?= $sel === (int)$x['id'] ? 'selected' : '' ?>><?= e(codigo($x) . ' · ' . $x['lab']) ?></option><?php endforeach; ?>
  </select></label>
  <label>Materia<input name="materia" maxlength="100" value="<?= e(post('materia')) ?>" required></label>
  <label>Docente<input name="docente" maxlength="100" value="<?= e(post('docente') ?: ($u['rol'] === 'docente' ? $u['nombre'] : '')) ?>" required></label>
  <button class="btn ancho"><?= icono('entrar') ?>Registrar entrada</button>
  <a class="btn sec ancho" href="bitacora.php">Cancelar</a>
</form>
<?php pie();
