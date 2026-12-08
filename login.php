<?php
require 'includes/auth.php';
if (usuario()) ir('index.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = post('identificador');
    $pass = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if ($id === '' || $pass === '') {
        $error = 'Completa todos los campos.';
    } else {
        $u = q('SELECT * FROM usuarios WHERE email = ? OR matricula = ?', [$id, $id])->fetch();
        if ($u && password_verify($pass, $u['password_hash'])) {
            entrar($u['id']);
            ir('index.php');
        }
        sleep(1); // frena intentos repetidos
        $error = 'Correo, matrícula o contraseña incorrectos.';
    }
}
$titulo = 'Iniciar sesión';
require 'includes/header.php';
?>
<div class="acceso">
  <span class="logo grande"><?= icono('logo') ?></span>
  <h1>Bienvenido de nuevo</h1>
  <p class="sub">Inicia sesión en tu cuenta</p>
  <form method="post" class="card">
    <?= csrf() ?>
    <?php if ($error): ?><div class="aviso error"><?= e($error) ?></div><?php endif; ?>
    <label>Correo o matrícula <input name="identificador" required autocomplete="username" value="<?= e(post('identificador')) ?>"></label>
    <label>Contraseña <input type="password" name="password" required autocomplete="current-password"></label>
    <details><summary>¿Olvidaste tu contraseña?</summary><p>Pide al encargado del laboratorio que la restablezca.</p></details>
    <button class="btn primario ancho">Iniciar sesión</button>
    <p class="centro">¿No tienes una cuenta? <a href="registro.php">Crea una.</a></p>
  </form>
</div>
<?php require 'includes/footer.php';
