<?php
// reset_password.php - formulario para ingresar nueva contraseña
require_once __DIR__ . '/database.php';

$uid = isset($_GET['uid']) ? intval($_GET['uid']) : 0;
$token = isset($_GET['token']) ? $_GET['token'] : '';

if ($uid <= 0 || $token === '') {
    echo 'Enlace inválido.';
    exit;
}

// No validamos aquí el token contra la DB para evitar exponer información en la URL
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Restablecer contraseña</title>
</head>
<body>
  <h2>Restablecer contraseña</h2>
  <form action="procesar_reset.php" method="post">
    <input type="hidden" name="uid" value="<?php echo htmlspecialchars($uid); ?>">
    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
    <label for="password">Nueva contraseña</label>
    <input type="password" id="password" name="password" required>
    <label for="password2">Confirmar contraseña</label>
    <input type="password" id="password2" name="password2" required>
    <button type="submit">Restablecer contraseña</button>
  </form>
</body>
</html>
