<?php
require_once __DIR__ . "/database.php";
session_start();


$db = new Database();
$conn = $db->connect();


if ($_SERVER["REQUEST_METHOD"]=="POST")
{

   $nombre = isset($_POST["nombreformsexualidad"]) ? trim($_POST["nombreformsexualidad"]) : '';
   $pregunta = isset($_POST["descripcionformsexualidad"]) ? trim($_POST["descripcionformsexualidad"]) : '';

   if (empty($nombre) && !empty($_SESSION['user_nombre'])) {
       $nombre = $_SESSION['user_nombre'];
   }


   $sql = "INSERT INTO formulario_sexualidad (nombre, descripcion)
        VALUES (:nombre, :pregunta)";
   $stmt = $conn->prepare($sql);
   $stmt->bindParam(':nombre', $nombre);
   $stmt->bindParam(':pregunta', $pregunta);

if ($stmt->execute()) {
    // Si está logueado, redirigir a correo.php para ver sus envíos
    if (!empty($_SESSION['user_id'])) {
        header('Location: correo.php');
        exit;
    }
    echo "✅ Usuario creado correctamente.";
    header("location: Sexualidad.html");

} else {
    echo "❌ Error al crear usuario.";
}
   
}
?>