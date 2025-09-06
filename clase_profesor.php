<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'profesor') {
  header('Location: index.php');
  exit();
}
if (!isset($_GET['id'])) {
  header('Location: ver_clases_profesor.php');
  exit();
}
$idClase = $_GET['id'];
$usuario_id = $_SESSION['user_id'];
$nombre_profesor = $_SESSION['user_name'] ?? 'Profesor';
$correo_profesor = $_SESSION['user_email'] ?? '';

// Obtener datos de la clase
$stmt = $con->prepare('SELECT nombre, codigo, creador FROM clases WHERE idClases = ? AND Usuario_idUsuario = ?');
$stmt->bind_param('ii', $idClase, $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$clase = $result->fetch_assoc();
if (!$clase) {
  header('Location: ver_clases_profesor.php');
  exit();
}

// Obtener estudiantes de la clase
$estudiantes = [];
$stmt = $con->prepare('SELECT i.nombre as nombre_estudiante, i.apellido as apellido_estudiante FROM usuario_has_clases uhc JOIN usuario u ON uhc.Usuario_idUsuario = u.idUsuario JOIN Informacion i ON u.Informacion_idInformacion = i.idInformacion WHERE uhc.Clases_idClases = ?');
$stmt->bind_param('i', $idClase);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $estudiantes[] = $row;
}

// Obtener tareas de la clase
$tareas = [];
$stmt = $con->prepare('SELECT idTarea, titulo, descripcion, tema, nota_maxima, fecha_creacion, fecha_limite, archivo_tarea FROM tarea WHERE Clases_idClases = ?');
$stmt->bind_param('i', $idClase);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $tareas[] = $row;
}

// Procesar creación de nueva tarea
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_tarea'])) {
  $titulo = trim($_POST['titulo_tarea']);
  $descripcion = trim($_POST['descripcion']);
  $tema = trim($_POST['tema']);
  $nota_maxima = floatval($_POST['nota_maxima']);
  $fecha_limite = $_POST['fecha_limite'];
  $archivo_tarea = null;
  if (isset($_FILES['archivo_tarea']) && $_FILES['archivo_tarea']['error'] === UPLOAD_ERR_OK) {
    $archivo_tmp = $_FILES['archivo_tarea']['tmp_name'];
    $archivo_nombre = basename($_FILES['archivo_tarea']['name']);
    $destino = 'uploads/tareas/' . uniqid() . '_' . $archivo_nombre;
    if (!is_dir('uploads/tareas')) { mkdir('uploads/tareas', 0777, true); }
    move_uploaded_file($archivo_tmp, $destino);
    $archivo_tarea = $destino;
  }
  if (!empty($titulo) && !empty($descripcion) && !empty($tema) && $nota_maxima > 0 && !empty($fecha_limite)) {
    $stmt = $con->prepare('INSERT INTO tarea (titulo, descripcion, tema, nota_maxima, fecha_limite, Clases_idClases, Usuario_idUsuario, archivo_tarea) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssdsiss', $titulo, $descripcion, $tema, $nota_maxima, $fecha_limite, $idClase, $usuario_id, $archivo_tarea);
    if ($stmt->execute()) {
      header("Location: clase_profesor.php?id=$idClase&tab=tareas");
      exit();
    }
  }
}

// Procesar edición de tarea
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_tarea'])) {
  $id_tarea = intval($_POST['id_tarea']);
  $titulo = trim($_POST['titulo_tarea']);
  $descripcion = trim($_POST['descripcion']);
  $tema = trim($_POST['tema']);
  $nota_maxima = floatval($_POST['nota_maxima']);
  $fecha_limite = $_POST['fecha_limite'];
  $archivo_tarea = null;
  if (isset($_FILES['archivo_tarea']) && $_FILES['archivo_tarea']['error'] === UPLOAD_ERR_OK) {
    $archivo_tmp = $_FILES['archivo_tarea']['tmp_name'];
    $archivo_nombre = basename($_FILES['archivo_tarea']['name']);
    $destino = 'uploads/tareas/' . uniqid() . '_' . $archivo_nombre;
    if (!is_dir('uploads/tareas')) { mkdir('uploads/tareas', 0777, true); }
    move_uploaded_file($archivo_tmp, $destino);
    $archivo_tarea = $destino;
  }
  if ($archivo_tarea) {
    $stmt = $con->prepare('UPDATE tarea SET titulo=?, descripcion=?, tema=?, nota_maxima=?, fecha_limite=?, archivo_tarea=? WHERE idTarea=?');
    $stmt->bind_param('sssdssi', $titulo, $descripcion, $tema, $nota_maxima, $fecha_limite, $archivo_tarea, $id_tarea);
  } else {
    $stmt = $con->prepare('UPDATE tarea SET titulo=?, descripcion=?, tema=?, nota_maxima=?, fecha_limite=? WHERE idTarea=?');
    $stmt->bind_param('sssdsi', $titulo, $descripcion, $tema, $nota_maxima, $fecha_limite, $id_tarea);
  }
  $stmt->execute();
  header("Location: clase_profesor.php?id=$idClase&tab=tareas");
  exit();
}

// Procesar borrado de tarea
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['borrar_tarea'])) {
  $id_tarea = intval($_POST['id_tarea']);
  $stmt = $con->prepare('DELETE FROM tarea WHERE idTarea=?');
  $stmt->bind_param('i', $id_tarea);
  $stmt->execute();
  header("Location: clase_profesor.php?id=$idClase&tab=tareas");
  exit();
}

// Obtener publicaciones de la clase
$publicaciones = [];
$stmt = $con->prepare('SELECT idPublicacion, titulo, texto, fecha_publicacion, fecha_modificacion FROM publicaciones WHERE Clases_idClases = ? ORDER BY fecha_publicacion DESC');
$stmt->bind_param('i', $idClase);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $publicaciones[] = $row;
}

// Procesar creación de nueva publicación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_publicacion'])) {
  $titulo = trim($_POST['titulo']);
  $texto = trim($_POST['texto']);
  
  if (!empty($titulo) && !empty($texto)) {
    $stmt = $con->prepare('INSERT INTO publicaciones (titulo, texto, Clases_idClases) VALUES (?, ?, ?)');
    $stmt->bind_param('ssi', $titulo, $texto, $idClase);
    
    if ($stmt->execute()) {
      header("Location: clase_profesor.php?id=$idClase");
      exit();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($clase['nombre']) ?> - Clase (Profesor)</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --guinda-oscuro: #580209;
      --guinda-claro: #8b0d2a;
      --guinda-hover: #a13c53;
      --azul-classroom: #4285f4;
      --verde-classroom: #34a853;
      --amarillo-classroom: #fbbc04;
      --rojo-classroom: #ea4335;
      --gris-fondo: #f3f3f3;
      --gris-header: #fff;
      --gris-borde: #e0e0e0;
      --texto: #202124;
      --blanco: #fff;
      --anim-dur: 0.7s;
      --anim-fast: 0.25s;
    }

    body { 
      font-family: 'Roboto', Arial, sans-serif; 
      background: var(--gris-fondo); 
      margin: 0; 
      color: var(--texto); 
    }
    
    header { 
      display: flex; 
      justify-content: space-between; 
      align-items: center; 
      background: var(--blanco); 
      padding: 12px 24px; 
      box-shadow: 0 2px 10px rgba(0,0,0,0.1); 
      position: sticky; 
      top: 0; 
      z-index: 100; 
    }
    
    .left-header { 
      display: flex; 
      align-items: center; 
    }
    
    .left-header img { 
      width: 36px; 
      height: 36px; 
    }
    
    .brand-title { 
      font-size: 24px; 
      font-weight: 500; 
      color: var(--azul-classroom); 
      margin-left: 8px; 
    }
    
    .right-header { 
      display: flex; 
      align-items: center; 
    }
    
    .profile { 
      width: 40px; 
      height: 40px; 
      border-radius: 50%; 
      background: var(--azul-classroom); 
      color: var(--blanco); 
      display: flex; 
      align-items: center; 
      justify-content: center; 
      font-weight: bold; 
      font-size: 18px; 
    }
    
    .profile-info { 
      display: flex; 
      flex-direction: column; 
      align-items: flex-end; 
      margin-left: 12px; 
      color: var(--texto); 
      font-size: 1.05em; 
      font-weight: 500; 
      gap: 2px; 
    }
    
    .main-flex {
      display: flex;
      gap: 32px;
      max-width: 1200px;
      margin: 32px auto;
      align-items: flex-start;
      padding: 0 20px;
    }
    
    .sidebar {
      width: 270px;
      background: var(--blanco);
      border-radius: 16px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.06);
      padding: 24px 18px 18px 18px;
      min-height: 350px;
      position: sticky;
      top: 80px;
    }
    
    .sidebar h2 {
      margin-top: 0;
      color: var(--azul-classroom);
      font-size: 1.2rem;
      border-bottom: 1px solid var(--gris-borde);
      padding-bottom: 8px;
      margin-bottom: 18px;
    }
    
    .sidebar-menu {
      list-style: none;
      padding: 0;
      margin: 0 0 18px 0;
    }
    
    .sidebar-menu li {
      margin-bottom: 10px;
    }
    
    .sidebar-link {
      display: block;
      color: var(--guinda-oscuro);
      font-weight: 500;
      padding: 7px 12px;
      border-radius: 6px;
      background: var(--gris-fondo);
      cursor: pointer;
      transition: background 0.2s, color 0.2s;
      text-decoration: none;
    }
    
    .sidebar-link.active, .sidebar-link:hover {
      background: var(--azul-classroom);
      color: var(--blanco);
    }
    
    .sidebar-section h3 {
      font-size: 1.05rem;
      color: var(--guinda-oscuro);
      margin-bottom: 8px;
      margin-top: 18px;
    }
    
    .estudiantes-list {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    
    .estudiante-item {
      background: var(--gris-fondo);
      border-radius: 8px;
      padding: 12px 18px;
      margin-bottom: 10px;
      box-shadow: 0 2px 8px rgba(66,133,244,0.06);
    }
    
    .estudiante-nombre {
      font-weight: 500;
      color: var(--texto);
    }
    
    .main-content {
      flex: 1;
      background: var(--blanco);
      border-radius: 16px;
      box-shadow: 0 4px 16px rgba(66,133,244,0.08);
      padding: 32px 28px 28px 28px;
      min-width: 0;
    }
    
    .clase-header {
      border-bottom: 1.5px solid var(--gris-borde);
      margin-bottom: 24px;
      padding-bottom: 12px;
    }
    
    .clase-header h1 {
      margin: 0;
      color: var(--azul-classroom);
      font-size: 2rem;
    }
    
    .clase-header .codigo {
      font-size: 1.1rem;
      color: var(--guinda-claro);
      margin-top: 6px;
    }
    
    .clase-header .profesor {
      font-size: 1rem;
      color: #333;
      margin-top: 2px;
    }
    
    .tablon-publicaciones {
      margin-top: 32px;
    }
    
    .tablon-publicaciones h2 {
      color: var(--azul-classroom);
      font-size: 1.2rem;
      margin-bottom: 18px;
    }
    
    .publicacion {
      background: var(--gris-fondo);
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(66,133,244,0.06);
      margin-bottom: 18px;
      padding: 18px 20px 14px 20px;
    }
    
    .publicacion-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 8px;
      gap: 10px;
    }
    
    .publicacion-titulo {
      font-weight: 600;
      color: var(--guinda-oscuro);
      font-size: 1.08rem;
    }
    
    .publicacion-fecha {
      font-size: 0.97em;
      color: #666;
    }
    
    .editado-badge {
      display: inline-block;
      background-color: #f0f0f0;
      color: #666;
      font-size: 11px;
      padding: 2px 6px;
      border-radius: 10px;
      margin-left: 8px;
    }
    
    .publicacion-texto {
      color: var(--texto);
      font-size: 1.05rem;
      margin-top: 4px;
      white-space: pre-line;
    }
    
    .form-crear-publicacion {
      background: var(--gris-fondo);
      border-radius: 10px;
      padding: 20px;
      margin-bottom: 24px;
    }
    
    .form-crear-publicacion h3 {
      margin-top: 0;
      color: var(--azul-classroom);
    }
    
    .form-group {
      margin-bottom: 15px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 5px;
      font-weight: 500;
    }
    
    .form-group input,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid var(--gris-borde);
      border-radius: 6px;
      font-family: 'Roboto', sans-serif;
    }
    
    .form-group textarea {
      min-height: 100px;
      resize: vertical;
    }
    
    .btn-publicar {
      background: var(--azul-classroom);
      color: var(--blanco);
      border: none;
      padding: 10px 20px;
      border-radius: 6px;
      font-weight: 500;
      cursor: pointer;
      transition: background 0.2s;
    }
    
    .btn-publicar:hover {
      background: var(--guinda-claro);
    }
    
    .volver {
      display: inline-block;
      margin-top: 32px;
      background: var(--guinda-oscuro);
      color: var(--blanco);
      padding: 12px 28px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 600;
      font-size: 1.1rem;
      transition: background 0.2s, transform 0.2s;
    }
    
    .volver:hover {
      background: var(--guinda-claro);
      transform: translateY(-2px);
    }
    
    @media (max-width: 900px) {
      .main-flex {
        flex-direction: column;
        gap: 20px;
      }
      
      .sidebar {
        width: 100%;
        position: static;
      }
    }
  </style>
</head>
<body>
  <header>
    <div class="left-header">
      <img src="https://ssl.gstatic.com/classroom/ic_product_classroom_48.png" alt="Google Classroom Logo">
      <span class="brand-title">Classroom</span>
    </div>
    <div class="right-header">
      <a href="perfil_profesor.php?id=<?= $usuario_id ?>" style="text-decoration:none;display:flex;align-items:center;gap:8px;">
        <div class="profile" title="<?= htmlspecialchars($correo_profesor) ?>" style="cursor:pointer;">
          <?= strtoupper(mb_substr($nombre_profesor, 0, 1, 'UTF-8')) ?>
        </div>
        <div class="profile-info">
          <span><?= htmlspecialchars($nombre_profesor) ?></span>
          <?php if ($correo_profesor): ?>
            <span style="font-size:0.95em;opacity:0.7;">(<?= htmlspecialchars($correo_profesor) ?>)</span>
          <?php endif; ?>
        </div>
      </a>
    </div>
  </header>
  
  <div class="main-flex">
    <aside class="sidebar">
      <h2>Menú</h2>
      <ul class="sidebar-menu">
        <li><a href="#" class="sidebar-link" id="tab-estudiantes">Estudiantes</a></li>
        <li><a href="#" class="sidebar-link" id="tab-tareas">Tareas</a></li>
        <li><a href="#" class="sidebar-link">Calificaciones</a></li>
      </ul>
      <div id="sidebar-estudiantes">
        <div class="sidebar-section">
          <h3>Estudiantes (<?= count($estudiantes) ?>)</h3>
          <?php if (count($estudiantes) === 0): ?>
            <div style="color:#888;">No hay estudiantes inscritos.</div>
          <?php else: ?>
            <ul class="estudiantes-list">
              <?php foreach ($estudiantes as $est): ?>
                <li class="estudiante-item">
                  <span class="estudiante-nombre"><?= htmlspecialchars($est['nombre_estudiante'] . ' ' . $est['apellido_estudiante']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
      <div id="sidebar-tareas" style="display:none;">
        <div class="sidebar-section">
          <h3>Tareas (<?= count($tareas) ?>)</h3>
          <?php if (count($tareas) === 0): ?>
            <div style="color:#888;">No hay tareas registradas.</div>
          <?php else: ?>
            <ul class="estudiantes-list">
              <?php foreach ($tareas as $tarea): ?>
                <li class="estudiante-item">
                  <span class="estudiante-nombre"><?= htmlspecialchars($tarea['titulo']) ?> (<?= htmlspecialchars($tarea['tema']) ?>)</span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </aside>
    
    <section class="main-content">
      <div class="clase-header">
        <h1><?= htmlspecialchars($clase['nombre']) ?></h1>
        <div class="codigo">Código de clase: <?= htmlspecialchars($clase['codigo']) ?></div>
        <div class="profesor">Profesor: <?= htmlspecialchars($clase['creador']) ?></div>
      </div>
      <div id="contenido-publicaciones">
        <div class="form-crear-publicacion">
          <h3>Crear Nueva Publicación</h3>
          <form method="POST" action="">
            <div class="form-group">
              <label for="titulo">Título</label>
              <input type="text" id="titulo" name="titulo" required>
            </div>
            <div class="form-group">
              <label for="texto">Contenido</label>
              <textarea id="texto" name="texto" required></textarea>
            </div>
            <button type="submit" name="crear_publicacion" class="btn-publicar">Publicar</button>
          </form>
        </div>
        <div class="tablon-publicaciones">
          <h2>Tablón de Publicaciones</h2>
          <?php if (count($publicaciones) === 0): ?>
            <div style="color:#888;">No hay publicaciones en esta clase.</div>
          <?php else: ?>
            <?php foreach ($publicaciones as $pub): ?>
              <div class="publicacion">
                <div class="publicacion-header">
                  <span class="publicacion-titulo"><?= htmlspecialchars($pub['titulo']) ?></span>
                  <span class="publicacion-fecha">
                    <?= date('d/m/Y H:i', strtotime($pub['fecha_publicacion'])) ?>
                    <?php if ($pub['fecha_modificacion']): ?>
                      <span class="editado-badge" title="Editado el <?= date('d/m/Y H:i', strtotime($pub['fecha_modificacion'])) ?>">(editado)</span>
                    <?php endif; ?>
                  </span>
                </div>
                <div class="publicacion-texto"><?= nl2br(htmlspecialchars($pub['texto'])) ?></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div id="contenido-tareas" style="display:none;">
        <div class="form-crear-publicacion">
          <h3>Crear Nueva Tarea</h3>
          <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
              <label for="titulo_tarea">Título</label>
              <input type="text" id="titulo_tarea" name="titulo_tarea" required>
            </div>
            <div class="form-group">
              <label for="descripcion">Descripción</label>
              <textarea id="descripcion" name="descripcion" required></textarea>
            </div>
            <div class="form-group">
              <label for="tema">Tema</label>
              <input type="text" id="tema" name="tema" required>
            </div>
            <div class="form-group">
              <label for="nota_maxima">Nota máxima</label>
              <input type="number" id="nota_maxima" name="nota_maxima" min="1" step="0.01" required>
            </div>
            <div class="form-group">
              <label for="fecha_limite">Fecha límite</label>
              <input type="datetime-local" id="fecha_limite" name="fecha_limite" required>
            </div>
            <div class="form-group">
              <label for="archivo_tarea">Archivo (opcional)</label>
              <input type="file" id="archivo_tarea" name="archivo_tarea" accept="*/*">
            </div>
            <div class="form-group" style="margin-bottom: 8px;">
              <div style="display: flex; gap: 18px; align-items: center;">
                <button type="button" id="btn-drive" title="Adjuntar desde Google Drive" style="background:none;border:none;cursor:pointer;">
                  <img src="https://www.gstatic.com/images/branding/product/1x/drive_2020q4_48dp.png" alt="Drive" width="32" height="32">
                </button>
                <button type="button" id="btn-youtube" title="Adjuntar video de YouTube" style="background:none;border:none;cursor:pointer;">
                  <img src="https://www.gstatic.com/youtube/img/branding/favicon/favicon_48x48.png" alt="YouTube" width="32" height="32">
                </button>
                <button type="button" id="btn-link" title="Adjuntar enlace" style="background:none;border:none;cursor:pointer;">
                  <img src="https://img.icons8.com/material-outlined/48/000000/link--v1.png" alt="Enlace" width="32" height="32">
                </button>
                <button type="button" id="btn-upload" title="Subir archivo" style="background:none;border:none;cursor:pointer;">
                  <img src="https://img.icons8.com/material-outlined/48/000000/upload--v1.png" alt="Subir" width="32" height="32">
                </button>
              </div>
            </div>
            <div id="iconos-enlaces-preview" style="margin-bottom:10px;"></div>
            <button type="submit" name="crear_tarea" class="btn-publicar">Crear Tarea</button>
          </form>
        </div>
        <div class="tablon-publicaciones">
          <h2>Lista de Tareas</h2>
          <?php if (count($tareas) === 0): ?>
            <div style="color:#888;">No hay tareas en esta clase.</div>
          <?php else: ?>
            <?php foreach ($tareas as $tarea): ?>
              <div class="publicacion" id="tarea-<?= $tarea['idTarea'] ?>">
                <div class="publicacion-header">
                  <span class="publicacion-titulo"><?= htmlspecialchars($tarea['titulo']) ?></span>
                  <span class="publicacion-fecha">
                    <?= isset($tarea['fecha_creacion']) ? date('d/m/Y H:i', strtotime($tarea['fecha_creacion'])) : '' ?>
                  </span>
                  <span style="margin-left:auto;display:flex;gap:8px;">
                    <button class="btn-editar-tarea" data-id="<?= $tarea['idTarea'] ?>" style="background:none;border:none;cursor:pointer;" title="Editar tarea">
                      <img src="https://img.icons8.com/material-outlined/24/000000/edit--v1.png" alt="Editar">
                    </button>
                    <form method="post" action="" style="display:inline;" onsubmit="return confirm('¿Seguro que deseas borrar esta tarea?');">
                      <input type="hidden" name="borrar_tarea" value="1">
                      <input type="hidden" name="id_tarea" value="<?= $tarea['idTarea'] ?>">
                      <button type="submit" style="background:none;border:none;cursor:pointer;" title="Eliminar tarea">
                        <img src="https://img.icons8.com/material-outlined/24/000000/trash--v1.png" alt="Eliminar">
                      </button>
                    </form>
                  </span>
                </div>
                <div class="publicacion-texto" id="tarea-view-<?= $tarea['idTarea'] ?>">
                  <strong>Tema:</strong> <?= htmlspecialchars($tarea['tema']) ?><br>
                  <strong>Descripción:</strong> <?= nl2br(htmlspecialchars($tarea['descripcion'])) ?><br>
                  <strong>Nota máxima:</strong> <?= htmlspecialchars($tarea['nota_maxima']) ?><br>
                  <strong>Fecha límite:</strong> <?= htmlspecialchars($tarea['fecha_limite']) ?><br>
                  <?php if (!empty($tarea['archivo_tarea'])): ?>
                    <div style="margin-top:8px;">
                      <img src="https://img.icons8.com/material-outlined/24/000000/file--v1.png" alt="Archivo" style="vertical-align:middle;"> 
                      <a href="<?= htmlspecialchars($tarea['archivo_tarea']) ?>" target="_blank">Archivo adjunto</a>
                    </div>
                  <?php endif; ?>
                </div>
                <form method="post" action="" enctype="multipart/form-data" class="form-editar-tarea" id="form-editar-tarea-<?= $tarea['idTarea'] ?>" style="display:none;margin-top:10px;">
                  <input type="hidden" name="editar_tarea" value="1">
                  <input type="hidden" name="id_tarea" value="<?= $tarea['idTarea'] ?>">
                  <div class="form-group">
                    <label>Título</label>
                    <input type="text" name="titulo_tarea" value="<?= htmlspecialchars($tarea['titulo']) ?>" required>
                  </div>
                  <div class="form-group">
                    <label>Descripción</label>
                    <textarea name="descripcion" required><?= htmlspecialchars($tarea['descripcion']) ?></textarea>
                  </div>
                  <div class="form-group">
                    <label>Tema</label>
                    <input type="text" name="tema" value="<?= htmlspecialchars($tarea['tema']) ?>" required>
                  </div>
                  <div class="form-group">
                    <label>Nota máxima</label>
                    <input type="number" name="nota_maxima" min="1" step="0.01" value="<?= htmlspecialchars($tarea['nota_maxima']) ?>" required>
                  </div>
                  <div class="form-group">
                    <label>Fecha límite</label>
                    <input type="datetime-local" name="fecha_limite" value="<?= date('Y-m-d\TH:i', strtotime($tarea['fecha_limite'])) ?>" required>
                  </div>
                  <div class="form-group">
                    <label>Archivo (opcional, sube uno nuevo para reemplazar)</label>
                    <input type="file" name="archivo_tarea" accept="*/*">
                  </div>
                  <button type="submit" class="btn-publicar">Guardar Cambios</button>
                  <button type="button" class="btn-cancelar-edicion" data-id="<?= $tarea['idTarea'] ?>">Cancelar</button>
                </form>

                <!-- TAREAS ENTREGADAS DE ESTA TAREA -->
                <div class="entregas-tarea-profesor" style="margin-top:24px;">
                  <h3 style="color:#34a853;display:flex;align-items:center;gap:8px;">
                    <span class="material-symbols-outlined">fact_check</span>
                    Tareas Entregadas
                  </h3>
                  <?php
                  // Obtener entregas de ESTA tarea
                  $entregas = [];
                  $stmt = $con->prepare("
                    SELECT 
                      e.idEntrega, e.nota_obtenida, e.fecha_entrega, e.archivo_entrega, e.comentario_profesor, e.estado,
                      i.nombre, i.apellido, i.curso
                    FROM entrega e
                    INNER JOIN usuario u ON e.Usuario_idUsuario = u.idUsuario
                    INNER JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion
                    WHERE e.Tarea_idTarea = ?
                    ORDER BY e.fecha_entrega DESC
                  ");
                  $stmt->bind_param("i", $tarea['idTarea']);
                  $stmt->execute();
                  $result = $stmt->get_result();
                  while ($row = $result->fetch_assoc()) {
                    $entregas[] = $row;
                  }
                  $stmt->close();
                  ?>
                  <?php if (empty($entregas)): ?>
                    <p style="color:#888;">Nadie ha entregado esta tarea aún.</p>
                  <?php else: ?>
                    <div style="overflow-x:auto;">
                      <table style="width:100%;border-collapse:collapse;">
                        <thead>
                          <tr style="background:#f8fafc;">
                            <th style="padding:8px 6px;">Estudiante</th>
                            <th style="padding:8px 6px;">Curso</th>
                            <th style="padding:8px 6px;">Fecha Entrega</th>
                            <th style="padding:8px 6px;">Archivo</th>
                            <th style="padding:8px 6px;">Comentario</th>
                            <th style="padding:8px 6px;">Nota</th>
                            <th style="padding:8px 6px;">Estado</th>
                            <th style="padding:8px 6px;">Acción</th>
                          </tr>
                        </thead>
                        <tbody>
                          <?php foreach ($entregas as $ent): ?>
                            <tr style="border-bottom:1px solid #e0e0e0;">
                              <td><?= htmlspecialchars($ent['nombre'] . ' ' . $ent['apellido']) ?></td>
                              <td><?= htmlspecialchars($ent['curso']) ?></td>
                              <td><?= htmlspecialchars($ent['fecha_entrega']) ?></td>
                              <td>
                                <?php if ($ent['archivo_entrega']): ?>
                                  <a href="<?= htmlspecialchars($ent['archivo_entrega']) ?>" target="_blank" style="color:#4285f4;">Ver archivo</a>
                                <?php else: ?>
                                  No adjunto
                                <?php endif; ?>
                              </td>
                              <td><?= htmlspecialchars($ent['comentario_profesor']) ?></td>
                              <td>
                                <form method="post" style="display:flex;align-items:center;gap:4px;">
                                  <input type="hidden" name="id_entrega" value="<?= $ent['idEntrega'] ?>">
                                  <input type="number" name="nota_obtenida" value="<?= htmlspecialchars($ent['nota_obtenida']) ?>" min="0" max="<?= htmlspecialchars($tarea['nota_maxima']) ?>" step="0.01" style="width:60px;padding:3px 6px;border-radius:5px;border:1px solid #ccc;">
                              </td>
                              <td><?= htmlspecialchars($ent['estado']) ?></td>
                              <td>
                                  <input type="text" name="comentario_profesor" value="<?= htmlspecialchars($ent['comentario_profesor']) ?>" placeholder="Comentario" style="width:110px;padding:3px 6px;border-radius:5px;border:1px solid #ccc;">
                                  <button type="submit" name="devolver_nota" class="boton boton-secundario" style="padding:4px 12px;font-size:0.97em;">Guardar</button>
                                </form>
                              </td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="entregas-tarea-profesor" style="margin-top:32px;">
        <h3 style="color:#34a853;display:flex;align-items:center;gap:8px;">
          <span class="material-symbols-outlined">fact_check</span>
          Tareas Entregadas
        </h3>
        <?php
        // Obtener entregas de esta tarea con info del estudiante
        $entregas = [];
        $stmt = $con->prepare("
          SELECT 
            e.idEntrega, e.nota_obtenida, e.fecha_entrega, e.archivo_entrega, e.comentario_profesor, e.estado,
            i.nombre, i.apellido, i.curso
          FROM entrega e
          INNER JOIN usuario u ON e.Usuario_idUsuario = u.idUsuario
          INNER JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion
          WHERE e.Tarea_idTarea = ?
          ORDER BY e.fecha_entrega DESC
        ");
        $stmt->bind_param("i", $idTarea);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
          $entregas[] = $row;
        }
        $stmt->close();
        ?>
        <?php if (empty($entregas)): ?>
          <p style="color:#888;">Nadie ha entregado esta tarea aún.</p>
        <?php else: ?>
          <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;">
              <thead>
                <tr style="background:#f8fafc;">
                  <th style="padding:8px 6px;">Estudiante</th>
                  <th style="padding:8px 6px;">Curso</th>
                  <th style="padding:8px 6px;">Fecha Entrega</th>
                  <th style="padding:8px 6px;">Archivo</th>
                  <th style="padding:8px 6px;">Comentario</th>
                  <th style="padding:8px 6px;">Nota</th>
                  <th style="padding:8px 6px;">Estado</th>
                  <th style="padding:8px 6px;">Acción</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($entregas as $ent): ?>
                  <tr style="border-bottom:1px solid #e0e0e0;">
                    <td><?= htmlspecialchars($ent['nombre'] . ' ' . $ent['apellido']) ?></td>
                    <td><?= htmlspecialchars($ent['curso']) ?></td>
                    <td><?= htmlspecialchars($ent['fecha_entrega']) ?></td>
                    <td>
                      <?php if ($ent['archivo_entrega']): ?>
                        <a href="<?= htmlspecialchars($ent['archivo_entrega']) ?>" target="_blank" style="color:#4285f4;">Ver archivo</a>
                      <?php else: ?>
                        No adjunto
                      <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($ent['comentario_profesor']) ?></td>
                    <td>
                      <form method="post" style="display:flex;align-items:center;gap:4px;">
                        <input type="hidden" name="id_entrega" value="<?= $ent['idEntrega'] ?>">
                        <input type="number" name="nota_obtenida" value="<?= htmlspecialchars($ent['nota_obtenida']) ?>" min="0" max="<?= htmlspecialchars($tarea['nota_maxima']) ?>" step="0.01" style="width:60px;padding:3px 6px;border-radius:5px;border:1px solid #ccc;">
                    </td>
                    <td><?= htmlspecialchars($ent['estado']) ?></td>
                    <td>
                        <input type="text" name="comentario_profesor" value="<?= htmlspecialchars($ent['comentario_profesor']) ?>" placeholder="Comentario" style="width:110px;padding:3px 6px;border-radius:5px;border:1px solid #ccc;">
                        <button type="submit" name="devolver_nota" class="boton boton-secundario" style="padding:4px 12px;font-size:0.97em;">Guardar</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
      <a href="ver_clases_profesor.php" class="volver">← Volver a mis clases</a>
    </section>
  </div>
<script>
// CRUD tareas: mostrar/ocultar formularios de edición
document.querySelectorAll('.btn-editar-tarea').forEach(btn => {
  btn.onclick = function() {
    const id = btn.getAttribute('data-id');
    document.getElementById('tarea-view-' + id).style.display = 'none';
    document.getElementById('form-editar-tarea-' + id).style.display = '';
  };
});
document.querySelectorAll('.btn-cancelar-edicion').forEach(btn => {
  btn.onclick = function() {
    const id = btn.getAttribute('data-id');
    document.getElementById('tarea-view-' + id).style.display = '';
    document.getElementById('form-editar-tarea-' + id).style.display = 'none';
  };
});

// Sidebar tabs controlan el contenido principal
const tabEstudiantes = document.getElementById('tab-estudiantes');
const tabTareasSidebar = document.getElementById('tab-tareas');
const sidebarEstudiantes = document.getElementById('sidebar-estudiantes');
const sidebarTareas = document.getElementById('sidebar-tareas');
const contenidoPublicaciones = document.getElementById('contenido-publicaciones');
const contenidoTareas = document.getElementById('contenido-tareas');
tabEstudiantes.onclick = function(e) {
  e.preventDefault();
  sidebarEstudiantes.style.display = '';
  sidebarTareas.style.display = 'none';
  tabEstudiantes.classList.add('active');
  tabTareasSidebar.classList.remove('active');
  contenidoPublicaciones.style.display = '';
  contenidoTareas.style.display = 'none';
};
tabTareasSidebar.onclick = function(e) {
  e.preventDefault();
  sidebarEstudiantes.style.display = 'none';
  sidebarTareas.style.display = '';
  tabTareasSidebar.classList.add('active');
  tabEstudiantes.classList.remove('active');
  contenidoPublicaciones.style.display = 'none';
  contenidoTareas.style.display = '';
};
// Si hay ?tab=tareas en la URL, mostrar la pestaña de tareas
if (window.location.search.includes('tab=tareas')) {
  tabTareasSidebar.click();
}

// Funcionalidad iconos
const btnDrive = document.getElementById('btn-drive');
const btnYoutube = document.getElementById('btn-youtube');
const btnLink = document.getElementById('btn-link');
const btnUpload = document.getElementById('btn-upload');
const archivoInput = document.getElementById('archivo_tarea');
const preview = document.getElementById('iconos-enlaces-preview');

btnDrive.onclick = function() {
  window.open('https://drive.google.com/drive/my-drive', '_blank');
  setTimeout(function() {
    const url = prompt('Pega aquí el enlace de Google Drive que copiaste:');
    if (url) {
      const div = document.createElement('div');
      div.innerHTML = '<img src="https://www.gstatic.com/images/branding/product/1x/drive_2020q4_48dp.png" width="20" style="vertical-align:middle;"> <a href="'+url+'" target="_blank">Google Drive</a>';
      preview.appendChild(div);
    }
  }, 500);
};
btnYoutube.onclick = function() {
  const url = prompt('Pega el enlace de YouTube:');
  if (url) {
    const div = document.createElement('div');
    div.innerHTML = '<img src="https://www.gstatic.com/youtube/img/branding/favicon/favicon_48x48.png" width="20" style="vertical-align:middle;"> <a href="'+url+'" target="_blank">YouTube</a>';
    preview.appendChild(div);
  }
};
btnLink.onclick = function() {
  const url = prompt('Pega el enlace:');
  if (url) {
    const div = document.createElement('div');
    div.innerHTML = '<img src="https://img.icons8.com/material-outlined/24/000000/link--v1.png" width="20" style="vertical-align:middle;"> <a href="'+url+'" target="_blank">Enlace</a>';
    preview.appendChild(div);
  }
};
btnUpload.onclick = function() {
  archivoInput.click();
};
</script>
</body>
</html>