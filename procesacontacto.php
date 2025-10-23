<?php
require_once __DIR__ . "/database.php";
session_start();

$db = new Database();
$conn = $db->connect();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Preferir valores del POST, pero si están vacíos y hay sesión usar esos datos
    $nombre = isset($_POST["nombre"]) ? trim($_POST["nombre"]) : '';
    $correo = isset($_POST["correo"]) ? trim($_POST["correo"]) : '';
    $numero = isset($_POST["numero"]) ? trim($_POST["numero"]) : '';
    $asunto = isset($_POST["asunto"]) ? trim($_POST["asunto"]) : '';
    $mensaje = isset($_POST["mensaje"]) ? trim($_POST["mensaje"]) : '';

    if (empty($nombre) && !empty($_SESSION['user_nombre'])) $nombre = $_SESSION['user_nombre'];
    if (empty($correo) && !empty($_SESSION['user_correo'])) $correo = $_SESSION['user_correo'];

    $sql = "INSERT INTO contacto (nombre, correo, numero, asunto, mensaje)
             VALUES (:nombre, :correo, :numero, :asunto, :mensaje)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nombre', $nombre);
    $stmt->bindParam(':correo', $correo);
    $stmt->bindParam(':numero', $numero);
    $stmt->bindParam(':asunto', $asunto);
    $stmt->bindParam(':mensaje', $mensaje);

    if ($stmt->execute()) {
        // Si el usuario está logueado, redirigimos a correo.php para que vea su mensaje
        if (!empty($_SESSION['user_id'])) {
            header('Location: correo.php');
            exit;
        }
        echo "✅ tu mensaje fue enviado con exito.";
    } else {
        echo "❌ mensaje no resivido.";
    }
}
?>