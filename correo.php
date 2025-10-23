<?php
require_once __DIR__ . '/database.php';
session_start();

if (empty($_SESSION['user_id']) || empty($_SESSION['user_correo'])) {
    header('Location: login.php');
    exit;
}

$db = new Database();
$conn = $db->connect();
$usuarioId = $_SESSION['user_id'];
$usuarioCorreo = $_SESSION['user_correo'];
$usuarioNombre = isset($_SESSION['user_nombre']) ? $_SESSION['user_nombre'] : '';

// Función para obtener respuestas relacionadas
function get_respuestas_for($conn, $tipo=null, $ref_id=null, $ref_key=null) {
    $sql = 'SELECT * FROM admin_respuestas WHERE 1=1';
    $params = [];
    if ($tipo !== null) { $sql .= ' AND tipo = :tipo'; $params[':tipo'] = $tipo; }
    if ($ref_id !== null) { $sql .= ' AND ref_id = :ref_id'; $params[':ref_id'] = $ref_id; }
    if ($ref_key !== null) { $sql .= ' AND ref_key = :ref_key'; $params[':ref_key'] = $ref_key; }
    $sql .= ' ORDER BY creado_en DESC';
    $stmt = $conn->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Recolectar Contactos del usuario (por correo)
$contactos = [];
try {
    $stmtC = $conn->prepare('SELECT nombre, correo, numero, asunto, mensaje, correo AS ref_key FROM contacto WHERE correo = :correo ORDER BY nombre ASC');
    $stmtC->bindValue(':correo', $usuarioCorreo);
    $stmtC->execute();
    $contactos = $stmtC->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $contactos = [];
}

// Recolectar Formularios (psicologia) enviados por el usuario (por nombre)
$formularios = [];
try {
    $stmtF = $conn->prepare('SELECT id, nombre, pregunta, fecha_creacion FROM formulario WHERE nombre = :nombre ORDER BY fecha_creacion DESC');
    $stmtF->bindValue(':nombre', $usuarioNombre);
    $stmtF->execute();
    $formularios = $stmtF->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $formularios = [];
}

// Recolectar Formularios sexualidad enviados por el usuario (por nombre)
$form_sex = [];
try {
  $stmtS = $conn->prepare('SELECT id, nombre, descripcion, fecha_creacion FROM formulario_sexualidad WHERE nombre = :nombre ORDER BY fecha_creacion DESC');
  $stmtS->bindValue(':nombre', $usuarioNombre);
  $stmtS->execute();
  $form_sex = $stmtS->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $form_sex = [];
}

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mis solicitudes - Erosia</title>
  <link rel="stylesheet" href="style.css" />
  <link rel="shortcut icon" href="home-images/erosia_logo_32x32_8bit.png" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css"/>
  <style>
    /* Small page-specific overrides to match existing admin/user cards */
    body{font-family:Segoe UI, Tahoma, sans-serif;padding:18px;background:#f7f7fb}
    .card{background:#fff;padding:18px;border-radius:10px;max-width:1000px;margin:18px auto}
    table{width:100%;border-collapse:collapse}
    th,td{padding:8px;border-bottom:1px solid #eee;text-align:left}
    .small{font-size:0.9rem;color:#666}
    .respuesta{background:#2b8a3e;color:#fff;padding:6px 10px;border-radius:6px;text-decoration:none}
    .no{color:#999}
  </style>
</head>
<body>
  <!-- Navigation (moved above header) -->
  <nav>
    <ul>
  <li><a href="index.html"><i class="fa fa-home"></i> Inicio</a></li>
  <li><a href="Psicologia.html"><i class="fa fa-brain"></i> Psicología</a></li>
  <li><a href="Sexualidad.html"><i class="fa fa-heart"></i> Sexualidad</a></li>
  <li><a href="contacto.html"><i class="fa fa-envelope"></i> Contacto</a></li>
      <?php if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_correo'])): ?>
  <li><a href="correo.php"><i class="fa fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_nombre'] ?: $_SESSION['user_correo']); ?></a></li>
  <li><a href="logout.php"><i class="fa fa-sign-out-alt"></i> Cerrar sesión</a></li>
      <?php else: ?>
  <li><a href="Registro.html"><i class="fa fa-user-plus"></i> Registrarse</a></li>
  <li><a href="login.php"><i class="fa fa-sign-in-alt"></i> Iniciar sesión</a></li>
      <?php endif; ?>
    </ul>
  </nav>
  <header>
    <h1>Erosia</h1>
    <p>Educación Sexual y Psicología</p>
  </header>

  <div class="card">
    <h2>Hola <?php echo htmlspecialchars($usuarioNombre ?: $usuarioCorreo); ?> — Tus solicitudes y respuestas</h2>

    <h3>Contactos enviados</h3>
    <?php if (empty($contactos)): ?>
      <p class="no">No has enviado mensajes desde el formulario de contacto con este correo.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>Asunto</th><th>Mensaje</th><th>Respuesta</th></tr></thead>
        <tbody>
        <?php foreach ($contactos as $c): ?>
          <tr>
            <td><?php echo htmlspecialchars($c['asunto']); ?></td>
            <td><?php echo htmlspecialchars($c['mensaje']); ?></td>
            <td>
              <?php $resps = get_respuestas_for($conn, 'contacto', null, $c['ref_key']); ?>
              <?php if (empty($resps)): ?>
                <span class="no">Sin respuesta</span>
              <?php else: ?>
                <?php foreach ($resps as $rs): ?>
                  <div class="small"><strong><?php echo htmlspecialchars($rs['creado_en']); ?>:</strong> <?php echo nl2br(htmlspecialchars($rs['respuesta'])); ?></div>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <h3 style="margin-top:18px">Preguntas enviadas (Psicología)</h3>
    <?php if (empty($formularios)): ?>
      <p class="no">No has enviado preguntas en Psicología con este nombre.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>Pregunta</th><th>Fecha</th><th>Respuesta</th></tr></thead>
        <tbody>
        <?php foreach ($formularios as $f): ?>
          <tr>
            <td><?php echo htmlspecialchars($f['pregunta']); ?></td>
            <td><?php echo htmlspecialchars($f['fecha_creacion']); ?></td>
            <td>
              <?php $resps = get_respuestas_for($conn, 'psicologia', $f['id'], null); ?>
              <?php if (empty($resps)): ?>
                <span class="no">Sin respuesta</span>
              <?php else: ?>
                <?php foreach ($resps as $rs): ?>
                  <div class="small"><strong><?php echo htmlspecialchars($rs['creado_en']); ?>:</strong> <?php echo nl2br(htmlspecialchars($rs['respuesta'])); ?></div>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <h3 style="margin-top:18px">Preguntas enviadas (Sexualidad)</h3>
    <?php if (empty($form_sex)): ?>
      <p class="no">No has enviado preguntas en Sexualidad con este nombre.</p>
    <?php else: ?>
      <table>
        <thead><tr><th>Pregunta</th><th>Fecha</th><th>Respuesta</th></tr></thead>
        <tbody>
        <?php foreach ($form_sex as $s): ?>
          <tr>
            <td><?php echo htmlspecialchars($s['descripcion']); ?></td>
            <td><?php echo htmlspecialchars(isset($s['fecha_creacion']) ? $s['fecha_creacion'] : ''); ?></td>
            <td>
              <?php $resps = get_respuestas_for($conn, 'sexualidad', $s['id'], null); ?>
              <?php if (empty($resps)): ?>
                <span class="no">Sin respuesta</span>
              <?php else: ?>
                <?php foreach ($resps as $rs): ?>
                  <div class="small"><strong><?php echo htmlspecialchars($rs['creado_en']); ?>:</strong> <?php echo nl2br(htmlspecialchars($rs['respuesta'])); ?></div>
                <?php endforeach; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

  </div>
</body>
</html>
