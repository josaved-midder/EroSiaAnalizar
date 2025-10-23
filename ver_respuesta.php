<?php
require_once __DIR__ . '/database.php';
session_start();
// Solo administradores
if (empty($_SESSION['user_id']) || empty($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'administrador') {
  http_response_code(403);
  echo "Acceso denegado";
  exit;
}

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$correo = isset($_GET['correo']) ? trim($_GET['correo']) : '';
if (!in_array($tipo, ['ansiedad','sexualidad','psicologia','contacto'])) $tipo = 'psicologia';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Responder</title>
  <style>
    body{font-family:Segoe UI, Tahoma, sans-serif;padding:24px;background:#f7f7fb}
    .card{background:#fff;padding:18px;border-radius:10px;max-width:720px;margin:24px auto}
    textarea{width:100%;min-height:140px;padding:10px;border:1px solid #ddd;border-radius:8px}
    button{background:#2563eb;color:#fff;padding:10px 14px;border:0;border-radius:8px;cursor:pointer}
  </style>
</head>
<body>
  <div class="card">
    <h2>Enviar respuesta (<?php echo htmlspecialchars($tipo); ?>)</h2>
    <form method="post" action="procesar_respuesta.php">
      <input type="hidden" name="tipo" value="<?php echo htmlspecialchars($tipo); ?>">
      <input type="hidden" name="ref_id" value="<?php echo htmlspecialchars($id); ?>">
      <?php if ($tipo === 'contacto'): ?>
        <input type="hidden" name="ref_key" value="<?php echo htmlspecialchars($correo); ?>">
      <?php endif; ?>
      <label>Respuesta:</label>
      <textarea name="respuesta" required></textarea>
      <div style="margin-top:12px">
        <button type="submit">Enviar respuesta</button>
      </div>
    </form>
  </div>
</body>
</html>