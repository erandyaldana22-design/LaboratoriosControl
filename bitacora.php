<?php
require 'includes/auth.php';
requiere_login();
$u = usuario();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('accion') === 'entrada') {
        $x = equipo((int) post('equipo_id'));
        $mat = post('matricula', 30); $nombre = post('nombre', 100); $grupo = post('grupo', 30);
        $docente = post('docente', 100); $asig = post('asignatura', 100);
        if (!$x || $mat === '' || $nombre === '' || $docente === '' || $asig === '' || ($u['rol'] === 'alumno' && $grupo === '')) {
            flash('Completa todos los campos para registrar la entrada.', 'error');
        } elseif (!in_array($x['estado_actual'], ['disponible', 'observacion'], true)) {
            flash($x['codigo'] . ' no está disponible en este momento.', 'error');
        } else {
            try {
                q('INSERT INTO bitacora (equipo_id, usuario_id, matricula, nombre, grupo, docente, asignatura, entrada, equipo_activo, usuario_activo) VALUES (?,?,?,?,?,?,?,?,?,?)',
                    [$x['id'], $u['id'], $mat, $nombre, $grupo, $docente, $asig, ahora(), $x['id'], $u['id']]);
                flash('Entrada registrada en ' . $x['codigo'] . '.');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') throw $ex;
                flash('Ese equipo se acaba de ocupar o ya tienes otro en uso.', 'error');
            }
        }
    } elseif (post('accion') === 'salida') {
        // Solo el dueño del registro o el encargado pueden cerrarlo.
        $sql = 'UPDATE bitacora SET salida = ?, equipo_activo = NULL, usuario_activo = NULL WHERE id = ? AND salida IS NULL';
        $p = [ahora(), (int) post('id')];
        if (!es_encargado()) { $sql .= ' AND usuario_id = ?'; $p[] = $u['id']; }
        $ok = q($sql, $p)->rowCount();
        flash($ok ? 'Salida registrada.' : 'No se pudo registrar la salida.', $ok ? 'ok' : 'error');
    }
    ir('bitacora.php');
}

$historial = get('vista') === 'historial';
$cond = [];
$p = [];
if (!$historial) $cond[] = 'b.salida IS NULL';
if (!es_encargado()) { $cond[] = 'b.usuario_id = ?'; $p[] = $u['id']; }
$buscar = es_encargado() ? get('buscar') : '';
if ($buscar !== '') {
    $cond[] = '(b.nombre LIKE ? OR b.matricula LIKE ? OR e.codigo LIKE ?)';
    array_push($p, "%$buscar%", "%$buscar%", "%$buscar%");
}
$filas = q('SELECT b.*, e.codigo, l.nombre AS laboratorio FROM bitacora b JOIN equipos e ON e.id = b.equipo_id JOIN laboratorios l ON l.id = e.laboratorio_id '
    . ($cond ? 'WHERE ' . implode(' AND ', $cond) : '') . ' ORDER BY b.entrada DESC, b.id DESC LIMIT 300', $p)->fetchAll();
$enUso = q('SELECT COUNT(*) FROM bitacora WHERE salida IS NULL')->fetchColumn();
$titulo = 'Bitácora';
$activo = 'bitacora';
require 'includes/header.php';
?>
<p class="ante">Historial de utilización</p>
<h1>Bitácora de uso</h1>
<p class="sub"><?= (int) $enUso ?> equipos en uso en este momento</p>
<button type="button" class="btn primario" data-abrir="dlg-entrada">＋ Registrar entrada</button>
<div class="pestanas">
  <a href="bitacora.php"<?= !$historial ? ' class="activo"' : '' ?>>En uso</a>
  <a href="bitacora.php?vista=historial"<?= $historial ? ' class="activo"' : '' ?>><?= es_encargado() ? 'Historial completo' : 'Mi historial' ?></a>
</div>
<?php if (es_encargado()): ?>
<form method="get" class="filtros">
  <?php if ($historial): ?><input type="hidden" name="vista" value="historial"><?php endif; ?>
  <input name="buscar" placeholder="Nombre, matrícula o equipo" value="<?= e($buscar) ?>"><button class="btn">Buscar</button>
</form>
<?php endif; ?>
<?php if (!$filas): ?>
  <div class="card vacio"><h3><?= $historial ? 'Sin registros' : 'Ningún equipo en uso' ?></h3><p class="sub">Cuando se registre una entrada, aparecerá aquí.</p></div>
<?php endif; ?>
<?php foreach ($filas as $b): ?>
  <article class="card registro">
    <div><b class="codigo"><?= e($b['codigo']) ?></b><span><?= e($b['laboratorio']) ?></span></div>
    <div><b><?= e($b['nombre']) ?></b><?= $b['usuario_id'] == $u['id'] ? ' <em>Tú</em>' : '' ?><span><?= e($b['matricula'] . ($b['grupo'] !== '' ? ' · ' . $b['grupo'] : '')) ?></span></div>
    <div><b><?= e($b['asignatura']) ?></b><span><?= e($b['docente']) ?></span></div>
    <div><span>Entrada: <?= e(fecha($b['entrada'])) ?></span>
      <?php if ($b['salida']): ?><span>Salida: <?= e(fecha($b['salida'])) ?> · <?= duracion($b['entrada'], $b['salida']) ?></span><?= pill('', 'Finalizada') ?>
      <?php else: ?><form method="post"><?= csrf() ?><input type="hidden" name="accion" value="salida"><input type="hidden" name="id" value="<?= $b['id'] ?>"><button class="btn primario">Registrar salida</button></form><?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
<?php require 'includes/footer.php';
