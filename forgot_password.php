<?php
// forgot_password.php - formulario para solicitar restablecimiento de contraseña
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Recuperar contraseña - Erosia</title>
</head>
<body>
  <h2>Recuperar contraseña</h2>
  <?php if(!empty($_GET['msg'])): ?>
    <p><?php echo htmlspecialchars($_GET['msg']); ?></p>
  <?php endif; ?>
  <form action="procesar_forgot.php" method="post">
    <label for="correo">Correo</label>
    <input type="email" id="correo" name="correo" required>
    <button type="submit">Enviar enlace de restablecimiento</button>
  </form>
</body>
</html>
