<?php
// login.php - formulario de inicio de sesión
session_start();
// Si ya hay sesión iniciada, redirigir según rol
if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_rol'])) {
  if ($_SESSION['user_rol'] === 'administrador') {
    header('Location: admin.php');
    exit;
  } else {
    header('Location: index.html');
    exit;
  }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión - Erosia</title>
  <style>
    * {box-sizing: border-box;margin:0;padding:0;font-family: 'Segoe UI', sans-serif}
    body {background: linear-gradient(120deg, #89f7fe, #66a6ff);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background-image:url('home-images/Login IMAGEN.jpg');background-position:center;background-size:cover}
    .login-container {background:#fff;padding:3rem;border-radius:20px;box-shadow:0 15px 30px rgba(0,0,0,0.1);width:100%;max-width:420px;text-align:center}
    .login-container h2{margin-bottom:1.5rem;color:#333}
    .login-container input{width:100%;padding:0.75rem;margin-bottom:1rem;border:1px solid #ccc;border-radius:10px}
    .login-container button{width:100%;padding:0.75rem;background:#66a6ff;border:0;color:#fff;font-weight:bold;border-radius:10px;cursor:pointer}
    .login-container button:hover{background:#558de8}
    .register-link{margin-top:1rem;font-size:0.9rem}
    .register-link a{color:#0077ff;text-decoration:none;font-weight:bold}
    .back-button{margin-top:20px;text-align:center}
    .back-button a{display:inline-block;background-color:#a3c7d6;color:#fff;padding:10px 20px;border-radius:25px;text-decoration:none;font-weight:bold}
  </style>
</head>
<body>
  <div class="login-container">
    <h2>Iniciar Sesión</h2>
    <?php if(!empty($_GET['error'])): ?>
      <div style="background:#ffe6e6;color:#9b1c1c;padding:8px;border-radius:8px;margin-bottom:12px"><?php echo htmlspecialchars($_GET['error']); ?></div>
    <?php endif; ?>

    <form action="procesar_login.php" method="post">
      <input type="email" id="correo" name="correo" required placeholder="tu@correo.com">
      <input type="password" id="password" name="password" required placeholder="Contraseña">
      <button type="submit">Entrar</button>
    </form>

    <div class="register-link">¿No tienes cuenta? <a href="Registro.html">Regístrate</a></div>

    <div class="back-button">
      <a href="index.html">← Volver al inicio</a>
    </div>
  </div>
</body>
</html>
