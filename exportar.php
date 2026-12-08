<?php
// Exporta usos, incidencias, historiales y horarios a Excel (.xlsx), CSV o PDF (vista de impresión).
require 'includes/auth.php';
require 'includes/horarios.php'; // clave_grupo(), DIAS, es_clase_de_grupo()
require 'includes/xlsx.php';
requiere_encargado();

$tipo = get('tipo');
if (!in_array($tipo, ['usos', 'incidencias', 'historial', 'horarios', 'equipos', 'personas', 'completo'], true)) {
    http_response_code(400);
    exit('Tipo de reporte no válido.');
}
$formato = get('formato');
if (!in_array($formato, ['xlsx', 'csv', 'pdf'], true)) $formato = Xlsx::disponible() ? 'xlsx' : 'csv';
if ($formato === 'xlsx' && !Xlsx::disponible()) $formato = 'csv';       // el hosting no tiene la extensión zip
if ($tipo === 'completo' && $formato === 'csv') $formato = Xlsx::disponible() ? 'xlsx' : 'pdf'; // un CSV no puede tener varias hojas

$lab = (int) get('lab');
$eq = (int) get('equipo_id');
$uid = (int) get('usuario_id');
$mat = get('matricula');
$grupo = get('grupo');
$estado = get('estado');
$desde = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('desde')) ? get('desde') : '';
$hasta = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('hasta')) ? get('hasta') : '';
$f = compact('lab', 'eq', 'uid', 'mat', 'grupo', 'estado', 'desde', 'hasta');

function celda($v)
{
    $v = (string) $v;
    // Evita que Excel interprete el texto de un CSV como fórmula.
    if ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) $v = "'" . $v;
    return $v;
}
function minutos($ini, $fin)
{
    return $fin ? (int) round((strtotime($fin) - strtotime($ini)) / 60) : '';
}

function consultar_usos($f)
{
    $w = []; $p = [];
    if ($f['lab']) { $w[] = 'e.laboratorio_id = ?'; $p[] = $f['lab']; }
    if ($f['eq']) { $w[] = 'b.equipo_id = ?'; $p[] = $f['eq']; }
    if ($f['uid']) { $w[] = 'b.usuario_id = ?'; $p[] = $f['uid']; }
    if ($f['mat'] !== '') { $w[] = 'b.matricula = ?'; $p[] = $f['mat']; }
    if ($f['grupo'] !== '') { $w[] = "UPPER(REPLACE(REPLACE(b.grupo, ' ', ''), '-', '')) = ?"; $p[] = clave_grupo($f['grupo']); }
    if ($f['desde'] !== '') { $w[] = 'b.entrada >= ?'; $p[] = $f['desde'] . ' 00:00:00'; }
    if ($f['hasta'] !== '') { $w[] = 'b.entrada <= ?'; $p[] = $f['hasta'] . ' 23:59:59'; }
    return q('SELECT b.*, e.codigo, l.nombre AS laboratorio FROM bitacora b
              JOIN equipos e ON e.id = b.equipo_id JOIN laboratorios l ON l.id = e.laboratorio_id'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY b.entrada, b.id', $p)->fetchAll();
}

function consultar_tickets($f)
{
    $w = []; $p = [];
    if ($f['lab']) { $w[] = 'e.laboratorio_id = ?'; $p[] = $f['lab']; }
    if ($f['eq']) { $w[] = 't.equipo_id = ?'; $p[] = $f['eq']; }
    if ($f['uid']) { $w[] = 't.usuario_id = ?'; $p[] = $f['uid']; }
    if ($f['mat'] !== '') { $w[] = 'us.matricula = ?'; $p[] = $f['mat']; }
    if ($f['grupo'] !== '') { $w[] = "UPPER(REPLACE(REPLACE(us.grupo, ' ', ''), '-', '')) = ?"; $p[] = clave_grupo($f['grupo']); }
    if (array_key_exists($f['estado'], ESTADOS_TICKET)) { $w[] = 't.estado = ?'; $p[] = $f['estado']; }
    if ($f['desde'] !== '') { $w[] = 't.creado_en >= ?'; $p[] = $f['desde'] . ' 00:00:00'; }
    if ($f['hasta'] !== '') { $w[] = 't.creado_en <= ?'; $p[] = $f['hasta'] . ' 23:59:59'; }
    $filas = q('SELECT t.*, e.codigo, l.nombre AS laboratorio, us.nombre AS reporta, us.matricula, us.grupo
                FROM tickets t JOIN equipos e ON e.id = t.equipo_id JOIN laboratorios l ON l.id = e.laboratorio_id
                JOIN usuarios us ON us.id = t.usuario_id'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY t.creado_en, t.id', $p)->fetchAll();
    $obs = [];
    if ($filas) {
        $ids = array_map(function ($t) { return (int) $t['id']; }, $filas);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $o = q('SELECT o.ticket_id, o.texto, o.creado_en, us.nombre FROM observaciones_ticket o
                JOIN usuarios us ON us.id = o.usuario_id WHERE o.ticket_id IN (' . $marcas . ') ORDER BY o.creado_en, o.id', $ids)->fetchAll();
        foreach ($o as $x) $obs[$x['ticket_id']][] = fecha($x['creado_en']) . ' · ' . $x['nombre'] . ': ' . $x['texto'];
    }
    foreach ($filas as &$t) $t['observaciones'] = isset($obs[$t['id']]) ? implode(' | ', $obs[$t['id']]) : '';
    unset($t);
    return $filas;
}

// ---- Conjuntos de datos: cada uno es [título, columnas, filas] ----
function ds_usos($f)
{
    $r = [];
    foreach (consultar_usos($f) as $b) {
        $r[] = [(int) $b['id'], $b['laboratorio'], $b['codigo'], $b['matricula'], $b['nombre'], $b['grupo'], $b['docente'], $b['asignatura'],
            $b['entrada'], $b['salida'] ?: 'En uso', minutos($b['entrada'], $b['salida'])];
    }
    return ['Usos', ['Registro', 'Laboratorio', 'Equipo', 'Matrícula', 'Nombre', 'Grupo', 'Docente', 'Asignatura', 'Entrada', 'Salida', 'Duración (min)'], $r];
}

function ds_incidencias($f)
{
    $r = [];
    foreach (consultar_tickets($f) as $t) {
        $r[] = [(int) $t['id'], $t['creado_en'], $t['laboratorio'], $t['codigo'], $t['reporta'], $t['matricula'], $t['grupo'], $t['tipo'],
            PRIORIDADES[$t['prioridad']] ?? $t['prioridad'], ESTADOS_TICKET[$t['estado']] ?? $t['estado'], $t['fuera_servicio'] ? 'Sí' : 'No',
            $t['descripcion'], $t['observaciones']];
    }
    return ['Incidencias', ['Folio', 'Fecha', 'Laboratorio', 'Equipo', 'Reportó', 'Matrícula', 'Grupo', 'Tipo', 'Prioridad', 'Estado', 'Fuera de servicio', 'Descripción', 'Seguimiento'], $r];
}

function ds_historial($f)
{
    $r = [];
    foreach (consultar_usos($f) as $b) {
        $r[] = [$b['entrada'], 'Uso', $b['laboratorio'], $b['codigo'], $b['nombre'], $b['matricula'], $b['grupo'],
            'Docente: ' . $b['docente'] . ' · Asignatura: ' . $b['asignatura'], $b['salida'] ?: 'En uso', minutos($b['entrada'], $b['salida'])];
    }
    foreach (consultar_tickets($f) as $t) {
        $r[] = [$t['creado_en'], 'Incidencia', $t['laboratorio'], $t['codigo'], $t['reporta'], $t['matricula'], $t['grupo'],
            $t['tipo'] . ' (' . (PRIORIDADES[$t['prioridad']] ?? $t['prioridad']) . '): ' . $t['descripcion'] . ($t['observaciones'] !== '' ? ' — Seguimiento: ' . $t['observaciones'] : ''),
            ESTADOS_TICKET[$t['estado']] ?? $t['estado'], ''];
    }
    usort($r, function ($a, $b) { return strcmp($a[0], $b[0]); });
    return ['Historial', ['Fecha y hora', 'Tipo', 'Laboratorio', 'Equipo', 'Persona', 'Matrícula', 'Grupo', 'Detalle', 'Salida / Estado', 'Duración (min)'], $r];
}

function ds_horarios($f)
{
    $r = [];
    foreach (horarios_cargar() as $h) {
        if ($f['lab'] && (int) $h['laboratorio_id'] !== $f['lab']) continue;
        if ($f['grupo'] !== '' && !es_clase_de_grupo($h, $f['grupo'])) continue;
        $r[] = [$h['laboratorio'], DIAS[$h['dia']], sprintf('%02d:00', $h['hora_inicio']), sprintf('%02d:00', $h['hora_fin']),
            (int) ($h['hora_fin'] - $h['hora_inicio']), $h['grupo'], $h['docente']];
    }
    usort($r, function ($a, $b) { return strcmp($a[5] . $a[6], $b[5] . $b[6]); });
    return ['Horarios', ['Laboratorio', 'Día', 'Desde', 'Hasta', 'Horas', 'Grupo', 'Docente'], $r];
}

/** Resumen por computadora: cuántas veces se usó, por cuánto tiempo y cuántas fallas tuvo. */
function ds_equipos($f)
{
    $on = ''; $pOn = []; $w = ['e.activo = 1']; $p = [];
    if ($f['desde'] !== '') { $on .= ' AND b.entrada >= ?'; $pOn[] = $f['desde'] . ' 00:00:00'; }
    if ($f['hasta'] !== '') { $on .= ' AND b.entrada <= ?'; $pOn[] = $f['hasta'] . ' 23:59:59'; }
    if ($f['lab']) { $w[] = 'e.laboratorio_id = ?'; $p[] = $f['lab']; }
    if ($f['eq']) { $w[] = 'e.id = ?'; $p[] = $f['eq']; }
    $filas = q("SELECT e.codigo, l.nombre AS laboratorio, COUNT(b.id) AS usos,
                COALESCE(SUM(CASE WHEN b.salida IS NULL THEN 0 ELSE TIMESTAMPDIFF(MINUTE, b.entrada, b.salida) END), 0) AS minutos,
                MAX(b.entrada) AS ultimo,
                (SELECT COUNT(*) FROM tickets t WHERE t.equipo_id = e.id) AS incidencias,
                (SELECT COUNT(*) FROM tickets t2 WHERE t2.equipo_id = e.id AND t2.estado <> 'resuelto') AS abiertas
                FROM equipos e JOIN laboratorios l ON l.id = e.laboratorio_id
                LEFT JOIN bitacora b ON b.equipo_id = e.id" . $on . '
                WHERE ' . implode(' AND ', $w) . '
                GROUP BY e.id, e.codigo, e.laboratorio_id, e.numero, l.nombre
                ORDER BY e.laboratorio_id, e.numero', array_merge($pOn, $p))->fetchAll();
    $r = [];
    foreach ($filas as $x) {
        $r[] = [$x['laboratorio'], $x['codigo'], (int) $x['usos'], (int) $x['minutos'], round($x['minutos'] / 60, 1),
            $x['ultimo'] ?: '', (int) $x['incidencias'], (int) $x['abiertas']];
    }
    return ['Por computadora', ['Laboratorio', 'Equipo', 'Usos', 'Minutos de uso', 'Horas de uso', 'Último uso', 'Incidencias', 'Incidencias abiertas'], $r];
}

/** Resumen por alumno/docente: usos, tiempo e incidencias reportadas. */
function ds_personas($f)
{
    $on = ''; $pOn = []; $w = ["us.rol <> 'encargado'"]; $p = [];
    if ($f['desde'] !== '') { $on .= ' AND b.entrada >= ?'; $pOn[] = $f['desde'] . ' 00:00:00'; }
    if ($f['hasta'] !== '') { $on .= ' AND b.entrada <= ?'; $pOn[] = $f['hasta'] . ' 23:59:59'; }
    if ($f['lab']) { $on .= ' AND b.equipo_id IN (SELECT id FROM equipos WHERE laboratorio_id = ?)'; $pOn[] = $f['lab']; }
    if ($f['uid']) { $w[] = 'us.id = ?'; $p[] = $f['uid']; }
    if ($f['mat'] !== '') { $w[] = 'us.matricula = ?'; $p[] = $f['mat']; }
    if ($f['grupo'] !== '') { $w[] = "UPPER(REPLACE(REPLACE(us.grupo, ' ', ''), '-', '')) = ?"; $p[] = clave_grupo($f['grupo']); }
    $filas = q("SELECT us.nombre, us.matricula, us.grupo, us.rol, COUNT(b.id) AS usos,
                COALESCE(SUM(CASE WHEN b.salida IS NULL THEN 0 ELSE TIMESTAMPDIFF(MINUTE, b.entrada, b.salida) END), 0) AS minutos,
                MAX(b.entrada) AS ultimo,
                (SELECT COUNT(*) FROM tickets t WHERE t.usuario_id = us.id) AS incidencias
                FROM usuarios us LEFT JOIN bitacora b ON b.usuario_id = us.id" . $on . '
                WHERE ' . implode(' AND ', $w) . '
                GROUP BY us.id, us.nombre, us.matricula, us.grupo, us.rol
                ORDER BY us.grupo, us.nombre', array_merge($pOn, $p))->fetchAll();
    $r = [];
    foreach ($filas as $x) {
        $r[] = [(string) $x['matricula'], $x['nombre'], $x['grupo'], ROLES[$x['rol']] ?? $x['rol'], (int) $x['usos'], (int) $x['minutos'],
            round($x['minutos'] / 60, 1), $x['ultimo'] ?: '', (int) $x['incidencias']];
    }
    return ['Por persona', ['Matrícula', 'Nombre', 'Grupo', 'Tipo', 'Usos', 'Minutos de uso', 'Horas de uso', 'Último uso', 'Incidencias reportadas'], $r];
}

$mapa = [
    'usos' => ['ds_usos'], 'incidencias' => ['ds_incidencias'], 'historial' => ['ds_historial'], 'horarios' => ['ds_horarios'],
    'equipos' => ['ds_equipos'], 'personas' => ['ds_personas'],
    'completo' => ['ds_equipos', 'ds_personas', 'ds_usos', 'ds_incidencias', 'ds_horarios'],
];
$conjuntos = [];
foreach ($mapa[$tipo] as $fn) $conjuntos[] = $fn($f);

// Texto con los filtros aplicados (para el encabezado del PDF).
$filtros = [];
if ($lab) $filtros[] = 'Laboratorio: ' . q('SELECT nombre FROM laboratorios WHERE id = ?', [$lab])->fetchColumn();
if ($eq) $filtros[] = 'Computadora: ' . q('SELECT codigo FROM equipos WHERE id = ?', [$eq])->fetchColumn();
if ($uid) $filtros[] = 'Persona: ' . q('SELECT nombre FROM usuarios WHERE id = ?', [$uid])->fetchColumn();
if ($mat !== '') $filtros[] = 'Matrícula: ' . $mat;
if ($grupo !== '') $filtros[] = 'Grupo: ' . $grupo;
if (array_key_exists($estado, ESTADOS_TICKET)) $filtros[] = 'Estado: ' . ESTADOS_TICKET[$estado];
if ($desde !== '') $filtros[] = 'Desde: ' . $desde;
if ($hasta !== '') $filtros[] = 'Hasta: ' . $hasta;

$nombreArchivo = 'labcontrol_' . $tipo . '_' . date('Ymd_His');

if ($formato === 'xlsx') {
    $x = new Xlsx();
    foreach ($conjuntos as $c) $x->hoja($c[0], $c[1], $c[2]);
    $x->enviar($nombreArchivo . '.xlsx');
}

if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // para que Excel respete los acentos
    fputcsv($out, $conjuntos[0][1], ',', '"', '');
    foreach ($conjuntos[0][2] as $fila) fputcsv($out, array_map('celda', $fila), ',', '"', '');
    fclose($out);
    exit;
}

// ---- PDF: página lista para imprimir (Ctrl+P → Guardar como PDF) ----
header('Cache-Control: no-store');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($nombreArchivo) ?></title>
<link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
<div class="reporte">
  <div class="barra-imp">
    <button type="button" class="btn primario" onclick="window.print()">Imprimir / Guardar como PDF</button>
    <a class="btn" href="reportes.php">← Volver</a>
  </div>
  <h1>LabControl · Reporte de laboratorios</h1>
  <p>Semestre <?= e(SEMESTRE) ?> · Generado el <?= e(fecha(ahora())) ?> por <?= e(usuario()['nombre']) ?></p>
  <p><?= $filtros ? e(implode(' · ', $filtros)) : 'Sin filtros (todos los registros)' ?></p>
  <?php foreach ($conjuntos as $c): ?>
    <h2><?= e($c[0]) ?> (<?= count($c[2]) ?> registros)</h2>
    <?php if (!$c[2]): ?>
      <p>Sin registros con estos filtros.</p>
    <?php else: ?>
      <table>
        <thead><tr><?php foreach ($c[1] as $col): ?><th><?= e($col) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($c[2] as $fila): ?>
            <tr><?php foreach ($fila as $v): ?><td><?= e($v) ?></td><?php endforeach; ?></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
</body>
</html>
