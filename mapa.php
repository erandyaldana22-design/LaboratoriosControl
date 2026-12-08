<?php
require 'includes/auth.php';
require 'includes/planos.php';
requiere_login();
$fLab = (int) get('lab');
$fEstado = array_key_exists(get('estado'), ESTADOS) ? get('estado') : '';
$fSoft = (int) get('software');

$labs = q('SELECT * FROM laboratorios ORDER BY id')->fetchAll();
$software = q('SELECT * FROM software ORDER BY nombre')->fetchAll();
$todos = equipos();
$conSoft = $fSoft ? array_flip(q('SELECT equipo_id FROM equipo_software WHERE software_id = ?', [$fSoft])->fetchAll(PDO::FETCH_COLUMN)) : [];

// Datos para la ventana de cada computadora.
$datos = [];
foreach ($todos as $x) {
    $datos[$x['id']] = [
        'codigo' => $x['codigo'], 'lab' => $x['laboratorio'], 'estado' => $x['estado_actual'],
        'procesador' => $x['procesador'], 'ram' => $x['ram'], 'almacenamiento' => $x['almacenamiento'], 'so' => $x['sistema_operativo'],
    ];
}
$titulo = 'Mapa interactivo';
$activo = 'mapa';
require 'includes/header.php';
?>
<p class="ante">Disponibilidad en vivo</p>
<h1>Mapa interactivo</h1>
<p class="sub">Toca una computadora para registrar el uso o reportar una falla.</p>
<button type="button" class="btn" data-abrir="dlg-falla">⚠ Reportar error</button>

<form method="get" class="filtros card">
  <label>Laboratorio <select name="lab"><option value="">Todos</option><?php foreach ($labs as $l): ?><option value="<?= $l['id'] ?>"<?= $fLab == $l['id'] ? ' selected' : '' ?>><?= e($l['nombre']) ?></option><?php endforeach; ?></select></label>
  <label>Estado <select name="estado"><option value="">Todos</option><?php foreach (ESTADOS as $k => $v): ?><option value="<?= $k ?>"<?= $fEstado === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <label>Programa instalado <select name="software"><option value="">Cualquiera</option><?php foreach ($software as $s): ?><option value="<?= $s['id'] ?>"<?= $fSoft == $s['id'] ? ' selected' : '' ?>><?= e($s['nombre'] . ' ' . $s['version']) ?></option><?php endforeach; ?></select></label>
  <button class="btn primario">Filtrar</button>
  <a class="btn" href="mapa.php">Limpiar</a>
</form>
<div class="selector"><button type="button" data-vista="plano">Plano</button><button type="button" data-vista="lista">Cuadrícula</button></div>

<?php foreach ($labs as $l):
    if ($fLab && $fLab != $l['id']) continue;
    $suyos = [];
    foreach ($todos as $x) if ($x['laboratorio_id'] == $l['id']) $suyos[$x['numero']] = $x;
    $n = contar($suyos);
    // Los equipos que no cumplen el filtro se atenúan, sin mover la distribución.
    $boton = function ($x) use ($fEstado, $fSoft, $conSoft) {
        $fuera = ($fSoft && !isset($conSoft[$x['id']]));
        $html = boton_pc($x);
        if ($fEstado) $html = str_replace('<button ', '<button data-filtro="' . $fEstado . '" ', $html);
        if ($fuera || ($fEstado && $x['estado_actual'] !== $fEstado)) $html = str_replace('class="pc ', 'class="pc atenuado ', $html);
        if ($fuera) $html = str_replace('<button ', '<button data-sinprograma="1" ', $html);
        return $html;
    };
    $pendientes = $suyos; ?>
<section class="card lab" data-lab="<?= $l['id'] ?>">
  <div class="fila">
    <div><h2><?= e($l['nombre']) ?></h2><span class="sub"><?= e($l['ubicacion']) ?> · <?= count($suyos) ?> equipos</span></div>
    <div class="fila"><div class="num t-disponible"><b data-cuenta="disponible"><?= $n['disponible'] ?></b><small>Libres</small></div>
      <div class="num t-ocupado"><b data-cuenta="ocupado"><?= $n['ocupado'] ?></b><small>En uso</small></div></div>
  </div>
  <div class="desliza">
    <div class="plano plano-<?= $l['id'] ?>">
      <?php foreach (plano($l['id']) as $z): ?>
        <div class="zona <?= $z[0] ?>">
          <?php if ($z[1]): ?><h4><?= e($z[1]) ?></h4><?php endif; ?>
          <?php if ($z[2]): ?><div class="puestos">
            <?php foreach ($z[2] as $num):
                if (isset($suyos[$num])) { echo $boton($suyos[$num]); unset($pendientes[$num]); }
                else echo '<span class="hueco"></span>';
            endforeach; ?>
          </div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if ($pendientes): ?><h4>Otros equipos</h4><div class="rejilla extra"><?php foreach ($pendientes as $x) echo $boton($x); ?></div><?php endif; ?>
  <div class="rejilla vista-lista"><?php foreach ($suyos as $x) echo $boton($x); ?></div>
  <div class="leyenda"><?php foreach (ESTADOS as $k => $v): ?><span class="punto <?= $k ?>"><?= $v ?> <b data-cuenta="<?= $k ?>"><?= $n[$k] ?></b></span><?php endforeach; ?></div>
</section>
<?php endforeach; ?>

<dialog id="dlg-pc">
  <div class="dlg-cab"><h2 class="codigo" data-campo="codigo"></h2><p><span class="pill" data-campo="estado"></span> <span data-campo="lab"></span></p><button type="button" class="cerrar" aria-label="Cerrar">×</button></div>
  <div class="specs">
    <div><small>Procesador</small><b data-campo="procesador"></b></div><div><small>RAM</small><b data-campo="ram"></b></div>
    <div><small>Almacenamiento</small><b data-campo="almacenamiento"></b></div><div><small>Sistema operativo</small><b data-campo="so"></b></div>
  </div>
  <button type="button" class="btn primario ancho" id="pc-entrada">Registrar entrada</button>
  <div class="acciones"><button type="button" class="btn" id="pc-falla">⚠ Reportar falla</button><a class="btn" id="pc-ficha">Ficha técnica ↗</a></div>
</dialog>
<script>
window.PCS = <?= json_encode($datos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.ESTADOS = <?= json_encode(ESTADOS) ?>;
</script>
<?php require 'includes/footer.php';
