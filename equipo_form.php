<?php
require 'includes/auth.php';
requiere_encargado();
$id = (int) get('id');
$x = $id ? equipo($id) : null;
if ($id && !$x) ir('inventario.php');
$labs = q('SELECT * FROM laboratorios ORDER BY id')->fetchAll();
$campos = ['numero_serie' => 'Número de serie', 'procesador' => 'Procesador', 'ram' => 'Memoria RAM', 'almacenamiento' => 'Almacenamiento', 'sistema_operativo' => 'Sistema operativo'];
$perif = ['monitor' => 'Monitor', 'teclado' => 'Teclado', 'raton' => 'Ratón', 'audio' => 'Audio'];
$bases = ['disponible' => 'Operativo', 'observacion' => 'Con observación', 'fuera_servicio' => 'Fuera de servicio'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lab = (int) post('laboratorio_id');
    $num = (int) post('numero');
    $datos = [];
    foreach ($campos as $k => $v) $datos[$k] = post($k, $k === 'ram' || $k === 'almacenamiento' ? 30 : 60);
    foreach ($perif as $k => $v) $datos[$k] = post($k) === '1' ? 1 : 0;
    $datos['estado'] = array_key_exists(post('estado'), $bases) ? post('estado') : 'disponible';
    $datos['observaciones'] = post('observaciones', 1000);
    $datos['laboratorio_id'] = $lab;
    $datos['numero'] = $num;
    $datos['codigo'] = sprintf('LAB%d-PC%02d', $lab, $num);
    $datos['activo'] = 1;
    $existe = q('SELECT id, activo FROM equipos WHERE codigo = ? AND id <> ?', [$datos['codigo'], $id])->fetch();

    if (!in_array($lab, array_map('intval', array_column($labs, 'id')), true) || $num < 1 || $num > 999) {
        $error = 'Selecciona un laboratorio y un número entre 1 y 999.';
    } elseif ($existe && ($existe['activo'] || $id)) {
        $error = 'Ya existe un equipo con el identificador ' . $datos['codigo'] . '.';
    } else {
        $destino = $existe ? (int) $existe['id'] : $id; // reutiliza un equipo dado de baja
        $cols = array_keys($datos);
        if ($destino) {
            q('UPDATE equipos SET ' . implode(' = ?, ', $cols) . ' = ? WHERE id = ?', array_merge(array_values($datos), [$destino]));
        } else {
            q('INSERT INTO equipos (' . implode(', ', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($datos));
            $destino = (int) db()->lastInsertId();
        }
        q('DELETE FROM equipo_software WHERE equipo_id = ?', [$destino]);
        $marcados = isset($_POST['software']) && is_array($_POST['software']) ? array_unique(array_map('intval', $_POST['software'])) : [];
        foreach ($marcados as $s) q('INSERT INTO equipo_software (equipo_id, software_id) SELECT ?, id FROM software WHERE id = ?', [$destino, $s]);
        flash('Equipo ' . $datos['codigo'] . ' guardado.');
        ir('equipo.php?id=' . $destino);
    }
}

$software = q('SELECT * FROM software ORDER BY categoria, nombre')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') $tiene = isset($_POST['software']) && is_array($_POST['software']) ? array_map('intval', $_POST['software']) : [];
else $tiene = $id ? q('SELECT software_id FROM equipo_software WHERE equipo_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN) : [];
$val = function ($k, $def = '') use ($x) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') return post($k, 1000);
    return $x ? $x[$k] : $def;
};
$titulo = $x ? 'Editar ' . $x['codigo'] : 'Nuevo equipo';
$activo = 'pc';
require 'includes/header.php';
?>
<a href="inventario.php">← Inventario</a>
<h1><?= e($titulo) ?></h1>
<form method="post" class="card">
  <?= csrf() ?>
  <?php if ($error): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
  <label>Laboratorio <select name="laboratorio_id"><?php foreach ($labs as $l): ?><option value="<?= $l['id'] ?>"<?= $val('laboratorio_id') == $l['id'] ? ' selected' : '' ?>><?= e($l['nombre']) ?></option><?php endforeach; ?></select></label>
  <label>Número de computadora <input type="number" name="numero" min="1" max="999" required value="<?= e($val('numero')) ?>"></label>
  <?php foreach ($campos as $k => $v): ?><label><?= $v ?> <input name="<?= $k ?>" maxlength="<?= $k === 'ram' || $k === 'almacenamiento' ? 30 : 60 ?>" value="<?= e($val($k)) ?>"></label><?php endforeach; ?>
  <fieldset><legend>Periféricos en buen estado</legend><?php foreach ($perif as $k => $v): ?><label class="check"><input type="checkbox" name="<?= $k ?>" value="1"<?= $val($k, $x ? '' : '1') ? ' checked' : '' ?>> <?= $v ?></label><?php endforeach; ?></fieldset>
  <label>Estado del equipo <select name="estado"><?php foreach ($bases as $k => $v): ?><option value="<?= $k ?>"<?= $val('estado') === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <p class="sub">“En uso” se marca solo con la bitácora. Un ticket sin resolver también cambia el color en el mapa.</p>
  <label>Observaciones <textarea name="observaciones" rows="3" maxlength="1000"><?= e($val('observaciones')) ?></textarea></label>
  <fieldset><legend>Programas instalados</legend><?php foreach ($software as $s): ?><label class="check"><input type="checkbox" name="software[]" value="<?= $s['id'] ?>"<?= in_array($s['id'], $tiene) ? ' checked' : '' ?>> <?= e($s['nombre'] . ' ' . $s['version']) ?> <small><?= e($s['categoria']) ?></small></label><?php endforeach; ?></fieldset>
  <button class="btn primario">Guardar equipo</button>
</form>
<?php require 'includes/footer.php';
