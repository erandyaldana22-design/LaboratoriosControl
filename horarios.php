<?php
require 'includes/auth.php';
require 'includes/horarios.php';
requiere_login();
$u = usuario();
$admin = es_encargado();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        http_response_code(403);
        exit('No tienes permiso para modificar horarios.');
    }
    if (post('accion') === 'borrar') {
        q('DELETE FROM horarios WHERE id = ?', [(int) post('id')]);
        flash('Clase eliminada del horario.');
        ir('horarios.php?lab=' . (int) post('lab'));
    }
    if (post('accion') === 'guardar') {
        $id = (int) post('id');
        $lab = (int) post('laboratorio_id');
        $dia = (int) post('dia');
        $ini = (int) post('hora_inicio');
        $fin = (int) post('hora_fin');
        $grupo = post('grupo', 30);
        $docente = post('docente', 100);
        $did = (int) post('docente_id');
        $volver = 'horarios.php?lab=' . $lab . ($id ? '&editar=' . $id : '');
        if ($did && !q("SELECT 1 FROM usuarios WHERE id = ? AND rol = 'docente'", [$did])->fetch()) $did = 0;

        if (!q('SELECT 1 FROM laboratorios WHERE id = ?', [$lab])->fetch() || !isset(DIAS[$dia]) || $grupo === '' || $docente === '') {
            flash('Completa laboratorio, día, grupo y docente.', 'error');
            ir($volver);
        }
        if ($ini < 7 || $fin > 20 || $fin <= $ini) {
            flash('El horario debe estar entre las 7:00 y las 20:00, y la hora final debe ser mayor que la inicial.', 'error');
            ir($volver);
        }
        $choque = q('SELECT grupo, docente FROM horarios WHERE laboratorio_id = ? AND dia = ? AND id <> ? AND hora_inicio < ? AND hora_fin > ? LIMIT 1',
            [$lab, $dia, $id, $fin, $ini])->fetch();
        if ($choque) {
            flash('Ese horario se empalma con la clase de ' . $choque['grupo'] . ' (' . $choque['docente'] . ') en el mismo laboratorio.', 'error');
            ir($volver);
        }
        if ($id) {
            q('UPDATE horarios SET laboratorio_id = ?, dia = ?, hora_inicio = ?, hora_fin = ?, grupo = ?, docente = ?, docente_id = ? WHERE id = ?',
                [$lab, $dia, $ini, $fin, $grupo, $docente, $did ?: null, $id]);
            flash('Clase actualizada.');
        } else {
            q('INSERT INTO horarios (laboratorio_id, dia, hora_inicio, hora_fin, grupo, docente, docente_id) VALUES (?,?,?,?,?,?,?)',
                [$lab, $dia, $ini, $fin, $grupo, $docente, $did ?: null]);
            flash('Clase agregada al horario.');
        }
        ir('horarios.php?lab=' . $lab);
    }
    ir('horarios.php');
}

$todas = horarios_cargar();
$labs = q('SELECT * FROM laboratorios ORDER BY id')->fetchAll();
$titulo = 'Horarios';
$activo = 'horarios';

if (!$admin) {
    // Docente: sus clases. Alumno: las clases de su grupo.
    if ($u['rol'] === 'docente') {
        $mias = array_values(array_filter($todas, function ($h) use ($u) { return es_clase_de_docente($h, $u); }));
    } else {
        $mias = array_values(array_filter($todas, function ($h) use ($u) { return es_clase_de_grupo($h, $u['grupo']); }));
    }
    require 'includes/header.php';
    $hoy = (int) date('N');
    ?>
<p class="ante">Semestre <?= e(SEMESTRE) ?></p>
<h1><?= $u['rol'] === 'docente' ? 'Mis clases' : 'Mi horario' ?></h1>
<p class="sub"><?= $u['rol'] === 'docente'
    ? 'Tus clases en los laboratorios, con su grupo.'
    : 'Clases de tu grupo' . ($u['grupo'] !== '' ? ' (' . e($u['grupo']) . ')' : '') . ' en los laboratorios, con su docente.' ?>
  <?php if ($mias): ?> · <?= horas_semana($mias) ?> h por semana<?php endif; ?></p>
<?php if (!$mias): ?>
  <div class="card vacio">
    <h3>No encontramos clases</h3>
    <?php if ($u['rol'] === 'docente'): ?>
      <p class="sub">No hay clases con tu nombre («<?= e($u['nombre']) ?>»). Pide al encargado que vincule tu cuenta a tus clases.</p>
    <?php elseif ($u['grupo'] === ''): ?>
      <p class="sub">Aún no tienes grupo en tu perfil. <a href="perfil.php">Agrégalo aquí</a> (por ejemplo, 5 AMP).</p>
    <?php else: ?>
      <p class="sub">Tu grupo «<?= e($u['grupo']) ?>» no tiene clases registradas todavía. Revisa que esté escrito igual que en el horario (por ejemplo, 5 AMP) en <a href="perfil.php">tu perfil</a>.</p>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php foreach (DIAS as $d => $nombre):
    $del = array_values(array_filter($mias, function ($h) use ($d) { return (int) $h['dia'] === $d; }));
    if (!$del) continue; ?>
  <section class="card">
    <div class="fila"><h2><?= e($nombre) ?></h2><?= $d === $hoy ? pill('disponible', 'Hoy') : '' ?></div>
    <?php foreach ($del as $h): ?>
      <div class="item">
        <b><?= e(rango_horas($h)) ?></b>
        <span><?= $u['rol'] === 'docente' ? 'Grupo ' . e($h['grupo']) : 'Docente: ' . e($h['docente']) ?></span>
        <small><?= e($h['laboratorio']) ?><?= $u['rol'] === 'docente' ? '' : ' · Grupo ' . e($h['grupo']) ?></small>
      </div>
    <?php endforeach; ?>
  </section>
<?php endforeach; ?>
<?php require 'includes/footer.php';
    return;
}

// ---- Vista del encargado: todos los horarios ----
$vista = get('vista');
$labId = (int) get('lab');
if ($vista !== 'docentes' && $vista !== 'grupos') {
    $vista = 'lab';
    if (!$labId && $labs) $labId = (int) $labs[0]['id'];
}
$editar = (int) get('editar');
$edit = null;
if ($editar) {
    foreach ($todas as $h) if ((int) $h['id'] === $editar) $edit = $h;
    if ($edit) $labId = (int) $edit['laboratorio_id'];
}
$docentesUsuarios = q("SELECT id, nombre FROM usuarios WHERE rol = 'docente' ORDER BY nombre")->fetchAll();
$nombresDocentes = array_values(array_unique(array_map(function ($h) { return $h['docente']; }, $todas)));
sort($nombresDocentes);
require 'includes/header.php';
?>
<p class="ante">Semestre <?= e(SEMESTRE) ?> · Administración</p>
<h1>Horarios de laboratorios</h1>
<p class="sub">Todas las clases, con su docente, grupo y laboratorio.</p>
<div class="pestanas">
  <?php foreach ($labs as $l): ?>
    <a href="horarios.php?lab=<?= $l['id'] ?>"<?= $vista === 'lab' && $labId === (int) $l['id'] ? ' class="activo"' : '' ?>><?= e($l['nombre']) ?></a>
  <?php endforeach; ?>
  <a href="horarios.php?vista=docentes"<?= $vista === 'docentes' ? ' class="activo"' : '' ?>>Por docente</a>
  <a href="horarios.php?vista=grupos"<?= $vista === 'grupos' ? ' class="activo"' : '' ?>>Por grupo</a>
</div>

<?php if ($vista === 'lab'):
    $deLab = array_values(array_filter($todas, function ($h) use ($labId) { return (int) $h['laboratorio_id'] === $labId; })); ?>
  <?php if (!$deLab): ?>
    <div class="card vacio"><h3>Sin clases en este laboratorio</h3><p class="sub">Agrega las clases con el formulario de abajo.</p></div>
  <?php else: ?>
    <?= rejilla($deLab) ?>
    <section class="card">
      <h2>Clases (<?= count($deLab) ?>)</h2>
      <?php foreach ($deLab as $h): ?>
        <div class="item fila">
          <div><b><?= e(DIAS[$h['dia']] . ' · ' . rango_horas($h)) ?></b><span class="sub"> <?= e($h['grupo']) ?> · <?= e($h['docente']) ?></span></div>
          <div class="acciones">
            <a class="btn" href="horarios.php?editar=<?= $h['id'] ?>#form">Editar</a>
            <form method="post" data-confirmar="¿Eliminar esta clase del horario?"><?= csrf() ?><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= $h['id'] ?>"><input type="hidden" name="lab" value="<?= $labId ?>"><button class="btn peligro">Eliminar</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <form method="post" class="card" id="form">
    <?= csrf() ?><input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
    <h2><?= $edit ? 'Editar clase' : 'Agregar clase' ?></h2>
    <label>Laboratorio
      <select name="laboratorio_id"><?php foreach ($labs as $l): ?><option value="<?= $l['id'] ?>"<?= (int) $l['id'] === $labId ? ' selected' : '' ?>><?= e($l['nombre']) ?></option><?php endforeach; ?></select></label>
    <label>Día
      <select name="dia"><?php foreach (DIAS as $k => $v): ?><option value="<?= $k ?>"<?= $edit && (int) $edit['dia'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Desde
      <select name="hora_inicio"><?php for ($i = 7; $i <= 19; $i++): ?><option value="<?= $i ?>"<?= $edit && (int) $edit['hora_inicio'] === $i ? ' selected' : '' ?>><?= sprintf('%02d:00', $i) ?></option><?php endfor; ?></select></label>
    <label>Hasta
      <select name="hora_fin"><?php for ($i = 8; $i <= 20; $i++): ?><option value="<?= $i ?>"<?= ($edit ? (int) $edit['hora_fin'] === $i : $i === 9) ? ' selected' : '' ?>><?= sprintf('%02d:00', $i) ?></option><?php endfor; ?></select></label>
    <label>Grupo <input name="grupo" maxlength="30" required placeholder="Ej. 5 AMP" value="<?= e($edit['grupo'] ?? '') ?>"></label>
    <label>Docente (como aparece en el horario) <input name="docente" maxlength="100" required list="lista-docentes" value="<?= e($edit['docente'] ?? '') ?>"></label>
    <datalist id="lista-docentes"><?php foreach ($nombresDocentes as $n): ?><option value="<?= e($n) ?>"><?php endforeach; ?></datalist>
    <label>Cuenta de docente vinculada
      <select name="docente_id">
        <option value="0">Detectar por nombre automáticamente</option>
        <?php foreach ($docentesUsuarios as $d): ?><option value="<?= $d['id'] ?>"<?= $edit && (int) $edit['docente_id'] === (int) $d['id'] ? ' selected' : '' ?>><?= e($d['nombre']) ?></option><?php endforeach; ?>
      </select></label>
    <p class="sub">Vincula la cuenta solo si el nombre registrado por el docente es muy distinto al del horario.</p>
    <div class="acciones"><button class="btn primario"><?= $edit ? 'Guardar cambios' : 'Agregar al horario' ?></button><?php if ($edit): ?><a class="btn" href="horarios.php?lab=<?= $labId ?>">Cancelar</a><?php endif; ?></div>
  </form>

<?php else:
    $porDocente = $vista === 'docentes';
    $grupos = [];
    foreach ($todas as $h) {
        $k = $porDocente ? clave_nombre($h['docente']) : clave_grupo($h['grupo']);
        $grupos[$k]['titulo'] = $porDocente ? $h['docente'] : $h['grupo'];
        $grupos[$k]['filas'][] = $h;
    }
    uasort($grupos, function ($a, $b) { return strcmp($a['titulo'], $b['titulo']); }); ?>
  <?php if (!$grupos): ?><div class="card vacio"><h3>Aún no hay horarios</h3></div><?php endif; ?>
  <?php foreach ($grupos as $g): ?>
    <section class="card">
      <div class="fila"><h2><?= e($g['titulo']) ?></h2><?= pill('', horas_semana($g['filas']) . ' h por semana') ?></div>
      <?php foreach ($g['filas'] as $h): ?>
        <div class="item">
          <b><?= e(DIAS[$h['dia']] . ' · ' . rango_horas($h)) ?></b>
          <span><?= $porDocente ? 'Grupo ' . e($h['grupo']) : 'Docente: ' . e($h['docente']) ?></span>
          <small><?= e($h['laboratorio']) ?></small>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
<?php require 'includes/footer.php';
