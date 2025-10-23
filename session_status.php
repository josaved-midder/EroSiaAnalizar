<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
$resp = ['logged' => false];
if (!empty($_SESSION['user_id'])) {
    $resp['logged'] = true;
    $resp['nombre'] = isset($_SESSION['user_nombre']) ? $_SESSION['user_nombre'] : null;
    $resp['correo'] = isset($_SESSION['user_correo']) ? $_SESSION['user_correo'] : null;
}
echo json_encode($resp);
