<?php
require_once __DIR__ . "/database.php";
session_start();


$db = new Database();
$conn = $db->connect();

if ($_SERVER["REQUEST_METHOD"]=="POST")
{
   $nombre = isset($_POST["nombreFormpsicologia"]) ? trim($_POST["nombreFormpsicologia"]) : '';
   $pregunta = isset($_POST["descripcionFormPregunta"]) ? trim($_POST["descripcionFormPregunta"]) : '';

   // Si no hay nombre en POST y hay sesión, usar nombre de sesión
   if (empty($nombre) && !empty($_SESSION['user_nombre'])) {
       $nombre = $_SESSION['user_nombre'];
   }

   $sql = "INSERT INTO formulario (nombre, pregunta)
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
    echo "✅ pregunta enviada.";
    header("location: psicologia.html");

} else {
    echo "❌ pregunta no enviada.";
}
   
}
?>