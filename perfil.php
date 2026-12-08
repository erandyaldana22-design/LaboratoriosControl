<?php
require 'includes/auth.php';
requiere_login();
$u = usuario();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('accion') === 'datos') {
        $nombre = post('nombre', 100); $mat = post('matricula', 30); $grupo = post('grupo', 30);
        if ($nombre === '' || $mat === '') flash('Nombre y matrícula son obligatorios.', 'error');
        elseif (q('SELECT 1 FROM usuarios WHERE (matricula = ? OR email = ?) AND id <> ?', [$mat, $mat, $u['id']])->fetch()) flash('Esa matrícula ya está registrada.', 'error');
        else {
            q('UPDATE usuarios SET nombre = ?, matricula = ?, grupo = ? WHERE id = ?', [$nombre, $mat, $grupo, $u['id']]);
            flash('Cambios guardados.');
        }
    } elseif (post('accion') === 'password') {
        $actual = isset($_POST['actual']) && is_string($_POST['actual']) ? $_POST['actual'] : '';
        $nueva = isset($_POST['nueva']) && is_string($_POST['nueva']) ? $_POST['nueva'] : '';
        if (!password_verify($actual, $u['password_hash'])) flash('La contraseña actual no es correcta.', 'error');
        elseif (strlen($nueva) < 8 || $nueva === $actual) flash('La nueva contraseña debe ser distinta y tener al menos 8 caracteres.', 'error');
        else {
            q('UPDATE usuarios SET password_hash = ?, debe_cambiar = 0 WHERE id = ?', [password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('Contraseña actualizada.');
        }
    }
    ir('perfil.php');
}
$titulo = 'Mi perfil';
require 'includes/header.php';
?>
<p class="ante">Cuenta</p>
<h1>Mi perfil</h1>
<p class="sub">Tus datos se usan al registrar el uso de un equipo en la bitácora.</p>
<div class="card fila"><div><b><?= e($u['nombre']) ?></b><br><span class="sub"><?= e($u['email']) ?></span></div><?= pill('', ROLES[$u['rol']]) ?></div>
<form method="post" class="card">
  <?= csrf() ?><input type="hidden" name="accion" value="datos">
  <label>Nombre <input name="nombre" maxlength="100" required value="<?= e($u['nombre']) ?>"></label>
  <label>Matrícula <input name="matricula" maxlength="30" required value="<?= e($u['matricula']) ?>"></label>
  <label>Grupo <input name="grupo" maxlength="30" value="<?= e($u['grupo']) ?>"></label>
  <p class="sub">El tipo de usuario solo lo puede cambiar el encargado.</p>
  <button class="btn primario">Guardar cambios</button>
</form>
<form method="post" class="card">
  <?= csrf() ?><input type="hidden" name="accion" value="password">
  <h2>Cambiar contraseña</h2>
  <label>Contraseña actual <input type="password" name="actual" required autocomplete="current-password"></label>
  <label>Nueva contraseña <input type="password" name="nueva" minlength="8" required autocomplete="new-password"></label>
  <button class="btn primario">Actualizar contraseña</button>
</form>
<?php require 'includes/footer.php';
