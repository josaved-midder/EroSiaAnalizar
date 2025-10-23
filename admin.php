<?php
session_start();
require_once __DIR__ . '/database.php';

// Verificar sesión y rol
if (empty($_SESSION['user_id']) || empty($_SESSION['user_rol']) || $_SESSION['user_rol'] !== 'administrador') {
    header('Location: login.php?error=' . urlencode('Acceso restringido'));
    exit;
}

$db = new Database();
$conn = $db->connect();

// Mapeo común para respuestas (0..3) -> etiquetas legibles
function map_choice($v) {
  $map = [
    '0' => 'Nunca',
    '1' => 'A veces',
    '2' => 'Frecuentemente',
    '3' => 'Siempre'
  ];
  if ($v === null) return '';
  $s = (string)$v;
  if (isset($map[$s])) return $map[$s];
  // Si ya es una etiqueta (por ejemplo 'Nunca'), devolverla
  return $s;
}
// Etiquetas de preguntas para q1..q6 (ajusta los textos aquí según el formulario)
$q_labels = [
  'q1' => '¿Te sientes nervioso o inquieto con frecuencia?',
  'q2' => '¿Experimentas palpitaciones, sudoración o temblores?',
  'q3' => '¿Tienes dificultad para concentrarte debido a la ansiedad?',
  'q4' => '¿Sueles preocuparte excesivamente por cosas pequeñas?',
  'q5' => '¿Evitas situaciones sociales por temor o incomodidad?',
  'q6' => '¿Tienes problemas para conciliar el sueño por pensamientos ansiosos?'
];

// Obtener estadísticas simples
$totalUsers = 0;
$users = [];

// Parámetros de búsqueda y paginación
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = isset($_GET['per_page']) ? max(5, intval($_GET['per_page'])) : 10;
$offset = ($page - 1) * $perPage;

if ($conn) {
  try {
    // Total de usuarios (sin filtrar) para estadísticas
    $stmt = $conn->query('SELECT COUNT(*) AS total FROM usuarios');
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalUsers = $row ? intval($row['total']) : 0;

    // Consulta con búsqueda (nombre o correo)
    if ($q !== '') {
      $like = '%' . $q . '%';
      $countStmt = $conn->prepare('SELECT COUNT(*) AS total FROM usuarios WHERE nombre LIKE :like OR correo LIKE :like');
      $countStmt->bindParam(':like', $like);
      $countStmt->execute();
      $totalFiltered = $countStmt->fetch(PDO::FETCH_ASSOC);
      $totalFiltered = $totalFiltered ? intval($totalFiltered['total']) : 0;

      $dataStmt = $conn->prepare('SELECT id, nombre, correo, rol, creado_en FROM usuarios WHERE nombre LIKE :like OR correo LIKE :like ORDER BY creado_en DESC LIMIT :limit OFFSET :offset');
      $dataStmt->bindParam(':like', $like);
      $dataStmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
      $dataStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
      $dataStmt->execute();
      $users = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
      // Sin búsqueda
      $totalFiltered = $totalUsers;
      $dataStmt = $conn->prepare('SELECT id, nombre, correo, rol, creado_en FROM usuarios ORDER BY creado_en DESC LIMIT :limit OFFSET :offset');
      $dataStmt->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
      $dataStmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
      $dataStmt->execute();
      $users = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    $totalPages = max(1, (int)ceil($totalFiltered / $perPage));

  } catch (Exception $e) {
    // ignore, mostrar información mínima
    $totalFiltered = 0;
    $totalPages = 1;
  }
}

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel Administrador</title>
  <style>
    :root {
      --naranja: #f59e0b;
      --morado: #6b21a8;
      --claro: #fff7f1;
      --oscuro: #2d0c3a;
    }
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;background:var(--claro);color:#000;padding:0;margin:0}
    nav{background:linear-gradient(120deg,var(--oscuro),var(--morado));padding:12px 20px;box-shadow:0 4px 10px rgba(0,0,0,0.15)}
    nav ul{list-style:none;display:flex;justify-content:center;gap:25px;margin:0;padding:0}
    nav a{color:#f5f8c6;text-decoration:none;font-weight:600;padding:6px 12px;border-radius:8px}
    nav a:hover{background:#f7fdc1;color:#eec7bd}
    .container{max-width:1100px;margin:24px auto;padding:0 16px}
    .top{display:flex;justify-content:space-between;align-items:center;margin-top:18px}
    .top h1{font-size:2rem;color:#2d0c3a}
    .actions{display:flex;gap:12px;align-items:center}
    .actions a{background:#fff;padding:8px 12px;border-radius:8px;text-decoration:none;color:#2d0c3a;box-shadow:0 2px 6px rgba(0,0,0,0.06)}
    .card{background:#fff;padding:18px;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,0.08);margin-top:18px}
    .card h2{color:var(--morado);margin-bottom:8px}
    table{width:100%;border-collapse:collapse;margin-top:12px}
    th,td{padding:12px;border-bottom:1px solid #eee;text-align:left}
    th{background:#faf5ff;color:var(--morado);font-weight:600}
    tr:hover td{background:#fffaf0}
    form input[type="text"], form select{padding:8px;border:1px solid #ddd;border-radius:8px;margin-right:8px}
    form button{padding:8px 12px;background:var(--naranja);border:0;color:#fff;border-radius:8px;cursor:pointer}
    .pagination a{margin-right:8px;text-decoration:none;color:var(--morado)}
    .pagination strong{margin-right:8px;color:var(--morado)}
    @media (max-width:700px){
      .top{flex-direction:column;gap:12px;align-items:flex-start}
      nav ul{flex-wrap:wrap}
    }
  </style>
  <div class="container">
    <div class="top">
      <h1>Panel Administrador</h1>
      <div class="actions">
        <span>Hola, <?php echo htmlspecialchars($_SESSION['user_nombre'] ?? ''); ?></span>
        <a href="logout.php">Cerrar sesión</a>
      </div>
    </div>
    
    <!-- formulario_sexualidad: movido al final del panel -->
    
    <!-- formulario_sexualidad movido abajo -->
    
    <!-- Contactos (movido) -->

    <div class="card">
    <h2>Estadísticas</h2>
    <p>Total usuarios: <?php echo $totalUsers; ?></p>
    <h3>Usuarios</h3>
    <form method="get" action="admin.php" style="margin-top:12px">
      <input type="text" name="q" placeholder="Buscar por nombre o correo" value="<?php echo htmlspecialchars($q); ?>">
      <select name="per_page">
        <option value="5"<?php if($perPage==5) echo ' selected'; ?>>5</option>
        <option value="10"<?php if($perPage==10) echo ' selected'; ?>>10</option>
        <option value="25"<?php if($perPage==25) echo ' selected'; ?>>25</option>
      </select>
      <button type="submit">Buscar</button>
    </form>

    <p>Mostrando <?php echo count($users); ?> de <?php echo isset($totalFiltered) ? $totalFiltered : $totalUsers; ?> resultados</p>

    <h3>Usuarios</h3>
    <table>
      <thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Rol</th><th>Creado</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?php echo htmlspecialchars($u['id']); ?></td>
            <td><?php echo htmlspecialchars($u['nombre']); ?></td>
            <td><?php echo htmlspecialchars($u['correo']); ?></td>
            <td><?php echo htmlspecialchars($u['rol']); ?></td>
            <td><?php echo htmlspecialchars($u['creado_en']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="margin-top:12px">
      <?php if ($totalPages > 1): ?>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php
            $params = $_GET;
            $params['page'] = $p;
            $link = 'admin.php?' . http_build_query($params);
          ?>
          <?php if ($p == $page): ?>
            <strong><?php echo $p; ?></strong>
          <?php else: ?>
            <a href="<?php echo $link; ?>"><?php echo $p; ?></a>
          <?php endif; ?>
        <?php endfor; ?>
      <?php endif; ?>
    </div>
    
    <!-- Sección: contacto (ubicada después de formulario_ansiedad) -->
    <?php
    // Reutilizamos parámetros y lógica de búsqueda/paginación para contactos
    $q_contact = isset($_GET['q_contact']) ? trim($_GET['q_contact']) : '';
    $page_contact = isset($_GET['page_contact']) ? max(1, intval($_GET['page_contact'])) : 1;
    $perPageContact = isset($_GET['per_page_contact']) ? max(5, intval($_GET['per_page_contact'])) : 10;
    $offset_contact = ($page_contact - 1) * $perPageContact;

    $contact_total = 0;
    $contact_filtered = 0;
    $rows_contact = [];
    $totalPagesContact = 1;

    if ($conn) {
        try {
            $stmtC = $conn->query('SELECT COUNT(*) AS total FROM contacto');
            $contact_total = (int) ($stmtC->fetchColumn() ?: 0);

            $wherePartsC = [];
            $bindsC = [];
            if ($q_contact !== '') {
                $wherePartsC[] = '(nombre LIKE :likeC OR correo LIKE :likeC OR numero LIKE :likeC OR asunto LIKE :likeC OR mensaje LIKE :likeC)';
                $bindsC[':likeC'] = '%' . $q_contact . '%';
            }

            $whereSQLC = '';
            if (count($wherePartsC) > 0) $whereSQLC = 'WHERE ' . implode(' AND ', $wherePartsC);

            // Exportar CSV si se solicita
            if (isset($_GET['export_contact']) && $_GET['export_contact'] == '1') {
                $exportSqlC = 'SELECT nombre, correo, numero, asunto, mensaje FROM contacto ' . $whereSQLC . ' ORDER BY nombre ASC';
                $expStmtC = $conn->prepare($exportSqlC);
                foreach ($bindsC as $k => $v) $expStmtC->bindValue($k, $v);
                $expStmtC->execute();
                $rowsAll = $expStmtC->fetchAll(PDO::FETCH_ASSOC);
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="contacto_export.csv"');
                $out = fopen('php://output','w');
                fputcsv($out, ['nombre','correo','numero','asunto','mensaje']);
                foreach ($rowsAll as $rw) fputcsv($out, [$rw['nombre'],$rw['correo'],$rw['numero'],$rw['asunto'],$rw['mensaje']]);
                fclose($out);
                exit;
            }

            $countSqlC = 'SELECT COUNT(*) AS total FROM contacto ' . $whereSQLC;
            $countStmtC = $conn->prepare($countSqlC);
            foreach ($bindsC as $k => $v) $countStmtC->bindValue($k, $v);
            $countStmtC->execute();
            $contact_filtered = (int) ($countStmtC->fetchColumn() ?: 0);

            $dataSqlC = 'SELECT nombre, correo, numero, asunto, mensaje FROM contacto ' . $whereSQLC . ' ORDER BY nombre ASC LIMIT :limit OFFSET :offset';
            $dataStmtC = $conn->prepare($dataSqlC);
            foreach ($bindsC as $k => $v) $dataStmtC->bindValue($k, $v);
            $dataStmtC->bindValue(':limit', (int)$perPageContact, PDO::PARAM_INT);
            $dataStmtC->bindValue(':offset', (int)$offset_contact, PDO::PARAM_INT);
            $dataStmtC->execute();
            $rows_contact = $dataStmtC->fetchAll(PDO::FETCH_ASSOC);

            $totalPagesContact = max(1, (int)ceil($contact_filtered / $perPageContact));
        } catch (Exception $e) {
            $contact_total = 0; $contact_filtered = 0; $rows_contact = []; $totalPagesContact = 1;
        }
    }
    ?>

    <div class="card" style="margin-top:20px">
      <h2>Comentarios <small style="font-weight:400;color:#666">(<?php echo $contact_filtered; ?> encontrados / <?php echo $contact_total; ?> totales)</small></h2>
      <form method="get" action="admin.php" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <input type="text" name="q_contact" placeholder="Buscar en contactos (nombre, correo, asunto)" value="<?php echo htmlspecialchars($q_contact); ?>">
        <select name="per_page_contact">
          <option value="5"<?php if($perPageContact==5) echo ' selected'; ?>>5</option>
          <option value="10"<?php if($perPageContact==10) echo ' selected'; ?>>10</option>
          <option value="25"<?php if($perPageContact==25) echo ' selected'; ?>>25</option>
        </select>
        <button type="submit">Buscar</button>
        <?php $paramsExpC = $_GET; $paramsExpC['export_contact'] = 1; $paramsExpC['page_contact'] = 1; $exportLinkC = 'admin.php?' . http_build_query($paramsExpC); ?>
        <a href="<?php echo $exportLinkC; ?>" style="background:#2b8a3e;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none">Exportar CSV</a>
      </form>

      <?php if ($contact_filtered === 0): ?>
        <p>No hay registros que coincidan.</p>
      <?php else: ?>
        <div style="overflow-x:auto;margin-top:12px">
          <table>
            <thead><tr><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Asunto</th><th>Mensaje</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach ($rows_contact as $c): ?>
                <tr>
                  <td><?php echo htmlspecialchars($c['nombre']); ?></td>
                  <td><?php echo htmlspecialchars($c['correo']); ?></td>
                  <td><?php echo htmlspecialchars($c['numero']); ?></td>
                  <td><?php echo htmlspecialchars($c['asunto']); ?></td>
                  <td><?php echo htmlspecialchars($c['mensaje']); ?></td>
                  <td>
                    <a href="ver_respuesta.php?tipo=contacto&correo=<?php echo urlencode($c['correo']); ?>" style="background:#2b8a3e;color:#fff;padding:6px 10px;border-radius:6px;text-decoration:none">Respuesta</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px" class="pagination">
          <?php if ($totalPagesContact > 1): ?>
            <?php for ($p = 1; $p <= $totalPagesContact; $p++): ?>
              <?php $params = $_GET; $params['page_contact'] = $p; $link = 'admin.php?' . http_build_query($params); ?>
              <?php if ($p == $page_contact): ?><strong><?php echo $p; ?></strong><?php else: ?><a href="<?php echo $link; ?>"><?php echo $p; ?></a><?php endif; ?>
            <?php endfor; ?>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Sección: formulario (tabla `formulario`) -->
    <?php
  $q_form = isset($_GET['q_form']) ? trim($_GET['q_form']) : '';
  $page_form = isset($_GET['page_form']) ? max(1, intval($_GET['page_form'])) : 1;
  $perPageForm = isset($_GET['per_page_form']) ? max(5, intval($_GET['per_page_form'])) : 10;
  $offset_form = ($page_form - 1) * $perPageForm;
  $date_from_form = isset($_GET['date_from_form']) ? trim($_GET['date_from_form']) : '';
  $date_to_form = isset($_GET['date_to_form']) ? trim($_GET['date_to_form']) : '';

    $form_total = 0;
    $form_filtered = 0;
    $rows_form = [];
    $totalPagesForm = 1;

    if ($conn) {
        try {
            $sF = $conn->query('SELECT COUNT(*) AS total FROM formulario');
            $form_total = (int) ($sF->fetchColumn() ?: 0);

            $wherePartsF = [];
            $bindsF = [];
      if ($q_form !== '') {
        $wherePartsF[] = '(nombre LIKE :likeF OR pregunta LIKE :likeF)';
        $bindsF[':likeF'] = '%' . $q_form . '%';
      }
      if ($date_from_form !== '') {
        $wherePartsF[] = 'fecha_creacion >= :dfF';
        $bindsF[':dfF'] = $date_from_form . ' 00:00:00';
      }
      if ($date_to_form !== '') {
        $wherePartsF[] = 'fecha_creacion <= :dtF';
        $bindsF[':dtF'] = $date_to_form . ' 23:59:59';
      }

            $whereSQLF = '';
            if (count($wherePartsF) > 0) $whereSQLF = 'WHERE ' . implode(' AND ', $wherePartsF);

            // Exportar CSV
            if (isset($_GET['export_form']) && $_GET['export_form'] == '1') {
                $exportSqlF = 'SELECT id, nombre, pregunta, fecha_creacion FROM formulario ' . $whereSQLF . ' ORDER BY fecha_creacion DESC';
                $expStmtF = $conn->prepare($exportSqlF);
                foreach ($bindsF as $k => $v) $expStmtF->bindValue($k, $v);
                $expStmtF->execute();
                $rowsAllF = $expStmtF->fetchAll(PDO::FETCH_ASSOC);
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="formulario_export.csv"');
                $outF = fopen('php://output','w');
                fputcsv($outF, ['id','nombre','pregunta','fecha_creacion']);
                foreach ($rowsAllF as $rw) fputcsv($outF, [$rw['id'],$rw['nombre'],$rw['pregunta'],$rw['fecha_creacion']]);
                fclose($outF);
                exit;
            }

            $countSqlF = 'SELECT COUNT(*) AS total FROM formulario ' . $whereSQLF;
            $countStmtF = $conn->prepare($countSqlF);
            foreach ($bindsF as $k => $v) $countStmtF->bindValue($k, $v);
            $countStmtF->execute();
            $form_filtered = (int) ($countStmtF->fetchColumn() ?: 0);

            $dataSqlF = 'SELECT id, nombre, pregunta, fecha_creacion FROM formulario ' . $whereSQLF . ' ORDER BY fecha_creacion DESC LIMIT :limit OFFSET :offset';
            $dataStmtF = $conn->prepare($dataSqlF);
            foreach ($bindsF as $k => $v) $dataStmtF->bindValue($k, $v);
            $dataStmtF->bindValue(':limit', (int)$perPageForm, PDO::PARAM_INT);
            $dataStmtF->bindValue(':offset', (int)$offset_form, PDO::PARAM_INT);
            $dataStmtF->execute();
            $rows_form = $dataStmtF->fetchAll(PDO::FETCH_ASSOC);

            $totalPagesForm = max(1, (int)ceil($form_filtered / $perPageForm));
        } catch (Exception $e) {
            $form_total = 0; $form_filtered = 0; $rows_form = []; $totalPagesForm = 1;
        }
    }
    ?>

    <div class="card" style="margin-top:20px">
      <h2>Formularios - Psicología <small style="font-weight:400;color:#666">(<?php echo $form_filtered; ?> encontrados / <?php echo $form_total; ?> totales)</small></h2>
      <form method="get" action="admin.php" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <input type="text" name="q_form" placeholder="Buscar en formularios (nombre, pregunta)" value="<?php echo htmlspecialchars($q_form); ?>">
        <label style="font-size:0.9rem">Desde: <input type="date" name="date_from_form" value="<?php echo htmlspecialchars(isset($_GET['date_from_form'])?$_GET['date_from_form']:''); ?>"></label>
        <label style="font-size:0.9rem">Hasta: <input type="date" name="date_to_form" value="<?php echo htmlspecialchars(isset($_GET['date_to_form'])?$_GET['date_to_form']:''); ?>"></label>
        <select name="per_page_form">
          <option value="5"<?php if($perPageForm==5) echo ' selected'; ?>>5</option>
          <option value="10"<?php if($perPageForm==10) echo ' selected'; ?>>10</option>
          <option value="25"<?php if($perPageForm==25) echo ' selected'; ?>>25</option>
        </select>
        <button type="submit">Buscar</button>
        <?php $paramsExpF = $_GET; $paramsExpF['export_form'] = 1; $paramsExpF['page_form'] = 1; $exportLinkF = 'admin.php?' . http_build_query($paramsExpF); ?>
        <a href="<?php echo $exportLinkF; ?>" style="background:#2b8a3e;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none">Exportar CSV</a>
      </form>

      <?php if ($form_filtered === 0): ?>
        <p>No hay registros que coincidan.</p>
      <?php else: ?>
        <div style="overflow-x:auto;margin-top:12px">
          <table>
            <thead><tr><th>ID</th><th>Nombre</th><th>Pregunta</th><th>Fecha</th><th>Acciones</th></tr></thead>
            <tbody>
              <?php foreach ($rows_form as $f): ?>
                <tr>
                  <td><?php echo htmlspecialchars($f['id']); ?></td>
                  <td><?php echo htmlspecialchars($f['nombre']); ?></td>
                  <td><?php echo htmlspecialchars($f['pregunta']); ?></td>
                  <td><?php echo htmlspecialchars($f['fecha_creacion']); ?></td>
                  <td>
                    <a href="ver_respuesta.php?tipo=psicologia&id=<?php echo urlencode($f['id']); ?>" style="background:#2b8a3e;color:#fff;padding:6px 10px;border-radius:6px;text-decoration:none">Respuesta</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px" class="pagination">
          <?php if ($totalPagesForm > 1): ?>
            <?php for ($p = 1; $p <= $totalPagesForm; $p++): ?>
              <?php $params = $_GET; $params['page_form'] = $p; $link = 'admin.php?' . http_build_query($params); ?>
              <?php if ($p == $page_form): ?><strong><?php echo $p; ?></strong><?php else: ?><a href="<?php echo $link; ?>"><?php echo $p; ?></a><?php endif; ?>
            <?php endfor; ?>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
    
    <!-- Sección: formulario_ansiedad (con búsqueda, filtro de fechas y paginación) -->
    <?php
    // Parámetros para buscar/paginar formularios de ansiedad
    $q_ans = isset($_GET['q_ans']) ? trim($_GET['q_ans']) : '';
    $page_ans = isset($_GET['page_ans']) ? max(1, intval($_GET['page_ans'])) : 1;
    $perPageAns = isset($_GET['per_page_ans']) ? max(5, intval($_GET['per_page_ans'])) : 10;
    $offset_ans = ($page_ans - 1) * $perPageAns;
    $date_from_ans = isset($_GET['date_from_ans']) ? trim($_GET['date_from_ans']) : '';
    $date_to_ans = isset($_GET['date_to_ans']) ? trim($_GET['date_to_ans']) : '';

    $ansiedad_total = 0;
    $ansiedad_filtered = 0;
    $form_ans = [];
    $totalPagesAns = 1;

    if ($conn) {
        try {
            // total general
            $stmtA = $conn->query('SELECT COUNT(*) AS total FROM formulario_ansiedad');
            $ansiedad_total = (int) ($stmtA->fetchColumn() ?: 0);

            // Construir WHERE dinámico
            $whereParts = [];
            $binds = [];
            if ($q_ans !== '') {
                $whereParts[] = '(q1 LIKE :like OR q2 LIKE :like OR q3 LIKE :like OR q4 LIKE :like OR q5 LIKE :like OR q6 LIKE :like OR descripcionFormPregunta LIKE :like)';
                $binds[':like'] = '%' . $q_ans . '%';
            }
            if ($date_from_ans !== '') {
                // esperar formato YYYY-MM-DD
                $whereParts[] = 'fecha_registro >= :df';
                $binds[':df'] = $date_from_ans . ' 00:00:00';
            }
            if ($date_to_ans !== '') {
                $whereParts[] = 'fecha_registro <= :dt';
                $binds[':dt'] = $date_to_ans . ' 23:59:59';
            }

            $whereSQL = '';
            if (count($whereParts) > 0) {
                $whereSQL = 'WHERE ' . implode(' AND ', $whereParts);
            }

            // Conteo filtrado
            $countSql = 'SELECT COUNT(*) AS total FROM formulario_ansiedad ' . $whereSQL;
            $countStmt = $conn->prepare($countSql);
            foreach ($binds as $k => $v) $countStmt->bindValue($k, $v);
            $countStmt->execute();
            $ansiedad_filtered = (int) ($countStmt->fetchColumn() ?: 0);

            // Si se solicita exportar (export_ans=1) devolver CSV con TODOS los registros filtrados
            if (isset($_GET['export_ans']) && $_GET['export_ans'] == '1') {
                $exportSql = 'SELECT id, q1, q2, q3, q4, q5, q6, descripcionFormPregunta, fecha_registro FROM formulario_ansiedad ' . $whereSQL . ' ORDER BY fecha_registro DESC';
                $exportStmt = $conn->prepare($exportSql);
                foreach ($binds as $k => $v) $exportStmt->bindValue($k, $v);
                $exportStmt->execute();
                $rows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);

        // Enviar CSV con encabezados legibles
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="formulario_ansiedad_export.csv"');
        $output = fopen('php://output', 'w');
        // Cabecera usando preguntas legibles
        $header = ['id', $q_labels['q1'], $q_labels['q2'], $q_labels['q3'], $q_labels['q4'], $q_labels['q5'], $q_labels['q6'], 'descripcion', 'fecha_registro'];
        fputcsv($output, $header);
        foreach ($rows as $rw) {
          fputcsv($output, [
            $rw['id'],
            map_choice($rw['q1']),
            map_choice($rw['q2']),
            map_choice($rw['q3']),
            map_choice($rw['q4']),
            map_choice($rw['q5']),
            map_choice($rw['q6']),
            $rw['descripcionFormPregunta'],
            $rw['fecha_registro']
          ]);
        }
        fclose($output);
        exit;
            }

            // Consulta paginada
            $dataSql = 'SELECT id, q1, q2, q3, q4, q5, q6, descripcionFormPregunta, fecha_registro FROM formulario_ansiedad ' . $whereSQL . ' ORDER BY fecha_registro DESC LIMIT :limit OFFSET :offset';
            $dataStmt = $conn->prepare($dataSql);
            foreach ($binds as $k => $v) $dataStmt->bindValue($k, $v);
            $dataStmt->bindValue(':limit', (int)$perPageAns, PDO::PARAM_INT);
            $dataStmt->bindValue(':offset', (int)$offset_ans, PDO::PARAM_INT);
            $dataStmt->execute();
            $form_ans = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

            $totalPagesAns = max(1, (int)ceil($ansiedad_filtered / $perPageAns));
        } catch (Exception $e) {
            $ansiedad_total = 0;
            $ansiedad_filtered = 0;
            $form_ans = [];
            $totalPagesAns = 1;
        }
    }
    ?>

    <div class="card" style="margin-top:20px">
      <h2>Formularios - Ansiedad <small style="font-weight:400;color:#666">(<?php echo $ansiedad_filtered; ?> encontrados / <?php echo $ansiedad_total; ?> totales)</small></h2>

      <form method="get" action="admin.php" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <input type="text" name="q_ans" placeholder="Buscar en formularios de ansiedad" value="<?php echo htmlspecialchars($q_ans); ?>">
        <label style="font-size:0.9rem">Desde: <input type="date" name="date_from_ans" value="<?php echo htmlspecialchars($date_from_ans); ?>"></label>
        <label style="font-size:0.9rem">Hasta: <input type="date" name="date_to_ans" value="<?php echo htmlspecialchars($date_to_ans); ?>"></label>
        <select name="per_page_ans">
          <option value="5"<?php if($perPageAns==5) echo ' selected'; ?>>5</option>
          <option value="10"<?php if($perPageAns==10) echo ' selected'; ?>>10</option>
          <option value="25"<?php if($perPageAns==25) echo ' selected'; ?>>25</option>
        </select>
        <button type="submit">Buscar</button>
        <?php
          // enlace para exportar CSV conservando parámetros actuales
          $paramsExport = $_GET;
          $paramsExport['export_ans'] = 1;
          $paramsExport['page_ans'] = 1; // al exportar no necesitamos paginar
          $exportLink = 'admin.php?' . http_build_query($paramsExport);
        ?>
        <a href="<?php echo $exportLink; ?>" style="background:#2b8a3e;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none">Exportar CSV</a>
      </form>

      <?php if ($ansiedad_filtered === 0): ?>
        <p>No hay registros que coincidan.</p>
      <?php else: ?>
        <div style="overflow-x:auto;margin-top:12px">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th><?php echo htmlspecialchars($q_labels['q1']); ?></th>
                <th><?php echo htmlspecialchars($q_labels['q2']); ?></th>
                <th><?php echo htmlspecialchars($q_labels['q3']); ?></th>
                <th><?php echo htmlspecialchars($q_labels['q4']); ?></th>
                <th><?php echo htmlspecialchars($q_labels['q5']); ?></th>
                <th><?php echo htmlspecialchars($q_labels['q6']); ?></th>
                <th>Descripción</th>
                <th>Fecha</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($form_ans as $r): ?>
                <tr>
                  <td><?php echo htmlspecialchars($r['id']); ?></td>
                  <td><?php echo htmlspecialchars(map_choice($r['q1'] ?? null)); ?></td>
                  <td><?php echo htmlspecialchars(map_choice($r['q2'] ?? null)); ?></td>
                  <td><?php echo htmlspecialchars(map_choice($r['q3'] ?? null)); ?></td>
                  <td><?php echo htmlspecialchars(map_choice($r['q4'] ?? null)); ?></td>
                  <td><?php echo htmlspecialchars(map_choice($r['q5'] ?? null)); ?></td>
                  <td><?php echo htmlspecialchars(map_choice($r['q6'] ?? null)); ?></td>
                  <td><?php echo htmlspecialchars($r['descripcionFormPregunta']); ?></td>
                  <td><?php echo htmlspecialchars($r['fecha_registro']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px" class="pagination">
          <?php if ($totalPagesAns > 1): ?>
            <?php for ($p = 1; $p <= $totalPagesAns; $p++): ?>
              <?php
                $params = $_GET;
                $params['page_ans'] = $p;
                $link = 'admin.php?' . http_build_query($params);
              ?>
              <?php if ($p == $page_ans): ?>
                <strong><?php echo $p; ?></strong>
              <?php else: ?>
                <a href="<?php echo $link; ?>"><?php echo $p; ?></a>
              <?php endif; ?>
            <?php endfor; ?>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  
  <!-- Sección final: formulario_sexualidad (ubicada al final) -->
  <?php
  $q_sex = isset($_GET['q_sex']) ? trim($_GET['q_sex']) : '';
  $page_sex = isset($_GET['page_sex']) ? max(1, intval($_GET['page_sex'])) : 1;
  $perPageSex = isset($_GET['per_page_sex']) ? max(5, intval($_GET['per_page_sex'])) : 10;
  $offset_sex = ($page_sex - 1) * $perPageSex;
  $date_from_sex = isset($_GET['date_from_sex']) ? trim($_GET['date_from_sex']) : '';
  $date_to_sex = isset($_GET['date_to_sex']) ? trim($_GET['date_to_sex']) : '';

  $sex_total = 0;
  $sex_filtered = 0;
  $rows_sex = [];
  $totalPagesSex = 1;

  if ($conn) {
      try {
          $sS = $conn->query('SELECT COUNT(*) AS total FROM formulario_sexualidad');
          $sex_total = (int) ($sS->fetchColumn() ?: 0);

          $wherePartsS = [];
          $bindsS = [];
          if ($q_sex !== '') {
              $wherePartsS[] = '(nombre LIKE :likeS OR descripcion LIKE :likeS)';
              $bindsS[':likeS'] = '%' . $q_sex . '%';
          }
          if ($date_from_sex !== '') {
              $wherePartsS[] = 'fecha_creacion >= :dfS';
              $bindsS[':dfS'] = $date_from_sex . ' 00:00:00';
          }
          if ($date_to_sex !== '') {
              $wherePartsS[] = 'fecha_creacion <= :dtS';
              $bindsS[':dtS'] = $date_to_sex . ' 23:59:59';
          }

          $whereSQLS = '';
          if (count($wherePartsS) > 0) $whereSQLS = 'WHERE ' . implode(' AND ', $wherePartsS);

          if (isset($_GET['export_sex']) && $_GET['export_sex'] == '1') {
              $exportSqlS = 'SELECT id, nombre, descripcion, fecha_creacion FROM formulario_sexualidad ' . $whereSQLS . ' ORDER BY fecha_creacion DESC';
              $expStmtS = $conn->prepare($exportSqlS);
              foreach ($bindsS as $k => $v) $expStmtS->bindValue($k, $v);
              $expStmtS->execute();
              $rowsAllS = $expStmtS->fetchAll(PDO::FETCH_ASSOC);
              header('Content-Type: text/csv; charset=utf-8');
              header('Content-Disposition: attachment; filename="formulario_sexualidad_export.csv"');
              $outS = fopen('php://output','w');
              fputcsv($outS, ['id','nombre','descripcion','fecha_creacion']);
              foreach ($rowsAllS as $rw) fputcsv($outS, [$rw['id'],$rw['nombre'],$rw['descripcion'],$rw['fecha_creacion']]);
              fclose($outS);
              exit;
          }

          $countSqlS = 'SELECT COUNT(*) AS total FROM formulario_sexualidad ' . $whereSQLS;
          $countStmtS = $conn->prepare($countSqlS);
          foreach ($bindsS as $k => $v) $countStmtS->bindValue($k, $v);
          $countStmtS->execute();
          $sex_filtered = (int) ($countStmtS->fetchColumn() ?: 0);

          $dataSqlS = 'SELECT id, nombre, descripcion, fecha_creacion FROM formulario_sexualidad ' . $whereSQLS . ' ORDER BY fecha_creacion DESC LIMIT :limit OFFSET :offset';
          $dataStmtS = $conn->prepare($dataSqlS);
          foreach ($bindsS as $k => $v) $dataStmtS->bindValue($k, $v);
          $dataStmtS->bindValue(':limit', (int)$perPageSex, PDO::PARAM_INT);
          $dataStmtS->bindValue(':offset', (int)$offset_sex, PDO::PARAM_INT);
          $dataStmtS->execute();
          $rows_sex = $dataStmtS->fetchAll(PDO::FETCH_ASSOC);

          $totalPagesSex = max(1, (int)ceil($sex_filtered / $perPageSex));
      } catch (Exception $e) {
          $sex_total = 0; $sex_filtered = 0; $rows_sex = []; $totalPagesSex = 1;
      }
  }
  ?>

  <div class="card" style="margin-top:20px">
    <h2>Formularios - Sexualidad <small style="font-weight:400;color:#666">(<?php echo $sex_filtered; ?> encontrados / <?php echo $sex_total; ?> totales)</small></h2>
    <form method="get" action="admin.php" style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <input type="text" name="q_sex" placeholder="Buscar en formularios sexualidad (nombre, descripción)" value="<?php echo htmlspecialchars($q_sex); ?>">
      <label style="font-size:0.9rem">Desde: <input type="date" name="date_from_sex" value="<?php echo htmlspecialchars($date_from_sex); ?>"></label>
      <label style="font-size:0.9rem">Hasta: <input type="date" name="date_to_sex" value="<?php echo htmlspecialchars($date_to_sex); ?>"></label>
      <select name="per_page_sex">
        <option value="5"<?php if($perPageSex==5) echo ' selected'; ?>>5</option>
        <option value="10"<?php if($perPageSex==10) echo ' selected'; ?>>10</option>
        <option value="25"<?php if($perPageSex==25) echo ' selected'; ?>>25</option>
      </select>
      <button type="submit">Buscar</button>
      <?php $paramsExpS = $_GET; $paramsExpS['export_sex'] = 1; $paramsExpS['page_sex'] = 1; $exportLinkS = 'admin.php?' . http_build_query($paramsExpS); ?>
      <a href="<?php echo $exportLinkS; ?>" style="background:#2b8a3e;color:#fff;padding:8px 12px;border-radius:8px;text-decoration:none">Exportar CSV</a>
    </form>

    <?php if ($sex_filtered === 0): ?>
      <p>No hay registros que coincidan.</p>
    <?php else: ?>
      <div style="overflow-x:auto;margin-top:12px">
        <table>
            <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th>Fecha</th><th>Acciones</th></tr></thead>
          <tbody>
            <?php foreach ($rows_sex as $s): ?>
              <tr>
                <td><?php echo htmlspecialchars($s['id']); ?></td>
                <td><?php echo htmlspecialchars($s['nombre']); ?></td>
                <td><?php echo htmlspecialchars($s['descripcion']); ?></td>
                  <td><?php echo htmlspecialchars($s['fecha_creacion']); ?></td>
                  <td>
                    <a href="ver_respuesta.php?tipo=sexualidad&id=<?php echo urlencode($s['id']); ?>" target="_blank" style="background:#2563eb;color:#fff;padding:6px 10px;border-radius:8px;text-decoration:none">Respuesta</a>
                  </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div style="margin-top:12px" class="pagination">
        <?php if ($totalPagesSex > 1): ?>
          <?php for ($p = 1; $p <= $totalPagesSex; $p++): ?>
            <?php $params = $_GET; $params['page_sex'] = $p; $link = 'admin.php?' . http_build_query($params); ?>
            <?php if ($p == $page_sex): ?><strong><?php echo $p; ?></strong><?php else: ?><a href="<?php echo $link; ?>"><?php echo $p; ?></a><?php endif; ?>
          <?php endfor; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</body>
</html>
