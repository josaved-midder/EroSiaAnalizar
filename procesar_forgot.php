<?php
// procesar_forgot.php - genera token seguro y guarda su hash en DB
require_once __DIR__ . '/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}

$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    header('Location: forgot_password.php?msg=' . urlencode('Correo no válido'));
    exit;
}

$db = new Database();
$conn = $db->connect();
if (!$conn) {
    header('Location: forgot_password.php?msg=' . urlencode('Error de conexión'));
    exit;
}

try {
    // Verificar usuario
    $stmt = $conn->prepare('SELECT id FROM usuarios WHERE correo = :correo LIMIT 1');
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        // No revelar si existe o no el correo — devolver mensaje genérico
        header('Location: forgot_password.php?msg=' . urlencode('Si el correo existe, se ha enviado un enlace'));
        exit;
    }

    // Crear tabla password_resets si no existe
    $conn->exec("CREATE TABLE IF NOT EXISTS password_resets (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Generar token seguro (enviar por email en producción)
    $token = bin2hex(random_bytes(32)); // 64 hex chars
    $token_hash = password_hash($token, PASSWORD_DEFAULT);
    $expires = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');

    // Guardar hash del token
    $ins = $conn->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:uid, :th, :exp)');
    $ins->bindParam(':uid', $user['id']);
    $ins->bindParam(':th', $token_hash);
    $ins->bindParam(':exp', $expires);
    $ins->execute();

    // Enlace de restablecimiento; en producción enviarlo por email
    $resetLink = sprintf('%s/reset_password.php?uid=%d&token=%s',
        dirname((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']),
        $user['id'],
        $token
    );

    // Mostrar el enlace (solo para pruebas locales)
    header('Location: forgot_password.php?msg=' . urlencode('Enlace de restablecimiento (pruebas): ' . $resetLink));
    exit;

} catch (Exception $e) {
    header('Location: forgot_password.php?msg=' . urlencode('Error interno'));
    exit;
}
