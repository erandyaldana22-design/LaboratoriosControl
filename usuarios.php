<?php
require 'includes/auth.php';
requiere_encargado();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('id');
    if ($id === (int) usuario()['id']) {
        flash('Tu propia cuenta se administra desde Mi perfil.', 'error');
    } elseif (post('accion') === 'rol' && array_key_exists(post('rol'), ROLES)) {
        q('UPDATE usuarios SET rol = ? WHERE id = ?', [post('rol'), $id]);
        flash('Tipo de usuario actualizado.');
    } elseif (post('accion') === 'reset') {
        $temp = bin2hex(random_bytes(5));
        q('UPDATE usuarios SET password_hash = ?, debe_cambiar = 1 WHERE id = ?', [password_hash($temp, PASSWORD_DEFAULT), $id]);
        flash('Contraseña temporal: ' . $temp . ' (anótala, solo se muestra una vez).');
    }
    ir('usuarios.php');
}
$lista = q('SELECT * FROM usuarios ORDER BY nombre')->fetchAll();
$titulo = 'Usuarios';
$activo = 'usuarios';
require 'includes/header.php';
?>
<p class="ante">Administración</p>
<h1>Usuarios</h1>
<?php foreach ($lista as $r): ?>
  <article class="card fila">
    <div><b><?= e($r['nombre']) ?></b><br><span class="sub"><?= e($r['email'] . ' · ' . $r['matricula']) ?></span></div>
    <?php if ($r['id'] == usuario()['id']): ?><?= pill('', 'Tú') ?><?php else: ?>
    <div class="acciones">
      <a class="btn" href="exportar.php?tipo=historial&amp;formato=xlsx&amp;usuario_id=<?= $r['id'] ?>">Historial Excel</a>
      <a class="btn" href="exportar.php?tipo=historial&amp;formato=pdf&amp;usuario_id=<?= $r['id'] ?>" target="_blank">PDF</a>
      <form method="post" class="acciones"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="accion" value="rol">
        <select name="rol" aria-label="Tipo de usuario"><?php foreach (ROLES as $k => $v): ?><option value="<?= $k ?>"<?= $r['rol'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select><button class="btn">Guardar</button></form>
      <form method="post" data-confirmar="¿Restablecer la contraseña de este usuario?"><?= csrf() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="accion" value="reset"><button class="btn">Restablecer contraseña</button></form>
    </div>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php require 'includes/footer.php';
