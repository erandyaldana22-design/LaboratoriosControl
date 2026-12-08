<?php
require 'includes/auth.php';
if (usuario()) ir('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = post('nombre', 100);
    $email = post('email', 150);
    $mat = post('matricula', 30);
    $rol = post('rol') === 'docente' ? 'docente' : 'alumno'; // nunca "encargado" desde aquí
    $grupo = post('grupo', 30);
    $pass = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if ($nombre === '' || $mat === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Completa nombre, matrícula y un correo válido.';
    } elseif (strlen($pass) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif (q('SELECT 1 FROM usuarios WHERE email IN (?, ?) OR matricula IN (?, ?)', [$email, $mat, $email, $mat])->fetch()) {
        $error = 'Ya existe una cuenta con ese correo o matrícula.';
    } else {
        q('INSERT INTO usuarios (nombre, email, matricula, grupo, password_hash, rol) VALUES (?,?,?,?,?,?)',
            [$nombre, $email, $mat, $grupo, password_hash($pass, PASSWORD_DEFAULT), $rol]);
        entrar(db()->lastInsertId());
        ir('index.php');
    }
}
$titulo = 'Crear cuenta';
require 'includes/header.php';
?>
<div class="acceso">
  <span class="logo grande"><?= icono('logo') ?></span>
  <h1>Crear cuenta</h1>
  <p class="sub">Para alumnos y docentes</p>
  <form method="post" class="card">
    <?= csrf() ?>
    <?php if ($error): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
    <label>Nombre completo <input name="nombre" maxlength="100" required value="<?= e(post('nombre')) ?>"></label>
    <label>Correo electrónico <input type="email" name="email" maxlength="150" required value="<?= e(post('email')) ?>"></label>
    <label>Tipo de usuario <select name="rol"><option value="alumno">Alumno</option><option value="docente"<?= post('rol') === 'docente' ? ' selected' : '' ?>>Docente</option></select></label>
    <label>Matrícula o identificación <input name="matricula" maxlength="30" required value="<?= e(post('matricula')) ?>"></label>
    <label>Grupo (alumnos) <input name="grupo" maxlength="30" value="<?= e(post('grupo')) ?>"></label>
    <label>Contraseña (mínimo 8 caracteres) <input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
    <button class="btn primario ancho">Crear cuenta</button>
    <p class="centro"><a href="login.php">Ya tengo cuenta</a></p>
  </form>
</div>
<?php require 'includes/footer.php';
