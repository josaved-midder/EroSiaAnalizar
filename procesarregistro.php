<?php
require_once __DIR__ . "/database.php";

$db = new Database();
$conn = $db->connect();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Recoger y sanear entradas
    $nombre = isset($_POST["nombre"]) ? trim($_POST["nombre"]) : '';
    $correo = isset($_POST["correo"]) ? trim($_POST["correo"]) : '';
    $numero = isset($_POST["numero"]) ? trim($_POST["numero"]) : '';
    // El formulario usa los campos 'contraseña' y 'confirmarcontraseña'
    $password = isset($_POST["contraseña"]) ? $_POST["contraseña"] : '';
    $password2 = isset($_POST["confirmarcontraseña"]) ? $_POST["confirmarcontraseña"] : '';
    $tipodedocumento = isset($_POST["tipodedocumento"]) ? trim($_POST["tipodedocumento"]) : '';
    $documento = isset($_POST["documento"]) ? trim($_POST["documento"]) : '';

    // Validaciones básicas
    if ($nombre === '' || $correo === '' || $password === '') {
        header('Location: Registro.html?error=' . urlencode('Nombre, correo y contraseña son requeridos'));
        exit;
    }

    if ($password !== $password2) {
        header('Location: Registro.html?error=' . urlencode('Las contraseñas no coinciden'));
        exit;
    }

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        header('Location: Registro.html?error=' . urlencode('Correo no válido'));
        exit;
    }

    if (strlen($password) < 6) {
        header('Location: Registro.html?error=' . urlencode('La contraseña debe tener al menos 6 caracteres'));
        exit;
    }

    // Verificar conexión
    if (!$conn) {
        header('Location: Registro.html?error=' . urlencode('Error de conexión a la base de datos'));
        exit;
    }

    try {
        // Comprobar si el correo ya existe
        $check = $conn->prepare('SELECT id FROM usuarios WHERE correo = :correo LIMIT 1');
        $check->bindParam(':correo', $correo);
        $check->execute();
        if ($check->fetch(PDO::FETCH_ASSOC)) {
            header('Location: Registro.html?error=' . urlencode('El correo ya está registrado'));
            exit;
        }

        // Hashear la contraseña proveniente del formulario
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Usar rol válido según la definición de la tabla (administrador|usuario)
        $rol = 'usuario';

        $sql = "INSERT INTO usuarios (nombre, correo, contraseña, rol)\n                VALUES (:nombre, :correo, :pass, :rol)";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':pass', $hash);
        $stmt->bindParam(':rol', $rol);

        if ($stmt->execute()) {
            // Redirigir a login con mensaje de éxito
            header('Location: login.php?success=' . urlencode('Usuario creado, por favor inicia sesión'));
            exit;
        } else {
            header('Location: Registro.html?error=' . urlencode('Error al crear usuario'));
            exit;
        }

    } catch (Exception $e) {
        // Loguear error en un archivo (opcional) y redirigir
        // error_log($e->getMessage());
        header('Location: Registro.html?error=' . urlencode('Error interno'));
        exit;
    }

} else {
    // Si no es POST, redirigir al formulario
    header('Location: Registro.html');
    exit;
}
?>

