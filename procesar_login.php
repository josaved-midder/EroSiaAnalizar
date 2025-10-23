<?php
// procesar_login.php - procesa el formulario de login
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/database.php';

$correo = isset($_POST['correo']) ? trim($_POST['correo']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';

if ($correo === '' || $password === '') {
    header('Location: login.php?error=' . urlencode('Correo y contraseña son requeridos'));
    exit;
}

$db = new Database();
$conn = $db->connect();
if (!$conn) {
    header('Location: login.php?error=' . urlencode('Error en la conexión a la base de datos'));
    exit;
}

try {
    $stmt = $conn->prepare('SELECT id, nombre, correo, contraseña, rol FROM usuarios WHERE correo = :correo LIMIT 1');
    $stmt->bindParam(':correo', $correo);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        header('Location: login.php?error=' . urlencode('Credenciales incorrectas'));
        exit;
    }

    // Verificar contraseña (hash bcrypt en la base de datos)
    if (!password_verify($password, $user['contraseña'])) {
        header('Location: login.php?error=' . urlencode('Credenciales incorrectas'));
        exit;
    }

    // Login exitoso: setear sesión (datos mínimos)
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nombre'] = $user['nombre'];
    $_SESSION['user_correo'] = $user['correo'];
    $_SESSION['user_rol'] = $user['rol'];

    // Redirigir según rol
    if ($user['rol'] === 'administrador') {
        header('Location: admin.php');
        exit;
    } else {
        // Usuarios normales van a su bandeja de solicitudes
        header('Location: correo.php');
        exit;
    }

} catch (Exception $e) {
    header('Location: login.php?error=' . urlencode('Error interno'));
    exit;
}
