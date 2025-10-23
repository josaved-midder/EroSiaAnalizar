<?php
// procesar_reset.php - valida token y actualiza contraseña
require_once __DIR__ . '/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$uid = isset($_POST['uid']) ? intval($_POST['uid']) : 0;
$token = isset($_POST['token']) ? $_POST['token'] : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$password2 = isset($_POST['password2']) ? $_POST['password2'] : '';

if ($uid <= 0 || $token === '' || $password === '' || $password2 === '') {
    header('Location: login.php?error=' . urlencode('Datos incompletos'));
    exit;
}

if ($password !== $password2) {
    header('Location: reset_password.php?uid=' . $uid . '&token=' . urlencode($token) . '&msg=' . urlencode('Las contraseñas no coinciden'));
    exit;
}

if (strlen($password) < 6) {
    header('Location: reset_password.php?uid=' . $uid . '&token=' . urlencode($token) . '&msg=' . urlencode('La contraseña debe tener al menos 6 caracteres'));
    exit;
}

$db = new Database();
$conn = $db->connect();
if (!$conn) {
    header('Location: login.php?error=' . urlencode('Error de conexión'));
    exit;
}

try {
    // Obtener tokens activos para el usuario
    $stmt = $conn->prepare('SELECT id, token_hash, expires_at FROM password_resets WHERE user_id = :uid ORDER BY created_at DESC');
    $stmt->bindParam(':uid', $uid);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        header('Location: login.php?error=' . urlencode('Token inválido o expirado'));
        exit;
    }

    $valid = false;
    $rowIdToRemove = null;
    foreach ($rows as $row) {
        // Comprobar expiración
        $now = new DateTime();
        $exp = new DateTime($row['expires_at']);
        if ($now > $exp) continue;

        if (password_verify($token, $row['token_hash'])) {
            $valid = true;
            $rowIdToRemove = $row['id'];
            break;
        }
    }

    if (!$valid) {
        header('Location: login.php?error=' . urlencode('Token inválido o expirado'));
        exit;
    }

    // Actualizar contraseña
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $up = $conn->prepare('UPDATE usuarios SET contraseña = :pass WHERE id = :uid');
    $up->bindParam(':pass', $hash);
    $up->bindParam(':uid', $uid);
    $up->execute();

    // Eliminar tokens asociados al usuario
    $del = $conn->prepare('DELETE FROM password_resets WHERE user_id = :uid');
    $del->bindParam(':uid', $uid);
    $del->execute();

    header('Location: login.php?success=' . urlencode('Contraseña restablecida. Puedes iniciar sesión.'));
    exit;

} catch (Exception $e) {
    header('Location: login.php?error=' . urlencode('Error interno'));
    exit;
}
