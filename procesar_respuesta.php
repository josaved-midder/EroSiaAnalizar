<?php
require_once __DIR__ . '/database.php';
session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: admin.php');
  exit;
}
if (empty($_SESSION['user_id']) || empty($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'administrador') {
  http_response_code(403);
  echo 'Acceso denegado';
  exit;
}

$tipo = isset($_POST['tipo']) ? $_POST['tipo'] : '';
$ref_id = isset($_POST['ref_id']) ? intval($_POST['ref_id']) : 0;
$ref_key = isset($_POST['ref_key']) ? trim($_POST['ref_key']) : '';
$respuesta = isset($_POST['respuesta']) ? trim($_POST['respuesta']) : '';

if ($respuesta === '' || $ref_id <= 0) {
  echo 'Datos incompletos.';
  exit;
}

$db = new Database();
$conn = $db->connect();

try {
  // Crear tabla si no existe (incluir ref_key para casos como contacto)
  $conn->exec("CREATE TABLE IF NOT EXISTS admin_respuestas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(50) NOT NULL,
    ref_id INT DEFAULT NULL,
    ref_key VARCHAR(255) DEFAULT NULL,
    respuesta TEXT NOT NULL,
    admin_id INT NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  // Insertar soporte para ref_id o ref_key
  $stmt = $conn->prepare('INSERT INTO admin_respuestas (tipo, ref_id, ref_key, respuesta, admin_id) VALUES (:tipo, :ref_id, :ref_key, :respuesta, :admin_id)');
  $stmt->bindValue(':tipo', $tipo);
  if ($ref_id > 0) $stmt->bindValue(':ref_id', $ref_id, PDO::PARAM_INT); else $stmt->bindValue(':ref_id', null, PDO::PARAM_NULL);
  if ($ref_key !== '') $stmt->bindValue(':ref_key', $ref_key); else $stmt->bindValue(':ref_key', null, PDO::PARAM_NULL);
  $stmt->bindValue(':respuesta', $respuesta);
  $stmt->bindValue(':admin_id', $_SESSION['user_id'], PDO::PARAM_INT);
  $stmt->execute();

  // Redirigir de vuelta a admin con mensaje
  header('Location: admin.php?msg=' . urlencode('Respuesta enviada'));
  exit;
} catch (Exception $e) {
  echo 'Error: ' . $e->getMessage();
  exit;
}
?>