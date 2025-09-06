<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'estudiante') {
  header('Location: index.php');
  exit();
}

if (!isset($_GET['id'])) {
  header('Location: panelEstudiante.php');
  exit();
}

$idClase = $_GET['id'];
$usuario_id = $_SESSION['user_id'];
$nombre_usuario = $_SESSION['user_name'] ?? 'Usuario';

// Verificar que el estudiante está inscrito en esta clase
$stmt = $con->prepare('SELECT 1 FROM usuario_has_clases WHERE Usuario_idUsuario = ? AND Clases_idClases = ?');
$stmt->bind_param('ii', $usuario_id, $idClase);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  header('Location: panelEstudiante.php');
  exit();
}

// Procesar creación de publicación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_publicacion'])) {
    $titulo = trim($_POST['titulo']);
    $texto = trim($_POST['texto']);
    
    if (!empty($titulo) && !empty($texto)) {
        $stmt = $con->prepare('INSERT INTO publicaciones (titulo, texto, Clases_idClases, Usuario_idUsuario) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssii', $titulo, $texto, $idClase, $usuario_id);
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = 'Publicación creada correctamente';
            $_SESSION['mensaje_tipo'] = 'exito';
            header("Location: clase.php?id=$idClase");
            exit();
        } else {
            $_SESSION['mensaje'] = 'Error al crear la publicación';
            $_SESSION['mensaje_tipo'] = 'error';
        }
    } else {
        $_SESSION['mensaje'] = 'Título y texto son requeridos';
        $_SESSION['mensaje_tipo'] = 'error';
    }
}

// Procesar edición de publicación
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_publicacion'])) {
    $idPublicacion = $_POST['id_publicacion'];
    $titulo = trim($_POST['titulo']);
    $texto = trim($_POST['texto']);
    
    // Verificar que el usuario es el creador de la publicación
    $stmt = $con->prepare('SELECT Usuario_idUsuario FROM publicaciones WHERE idPublicacion = ?');
    $stmt->bind_param('i', $idPublicacion);
    $stmt->execute();
    $result = $stmt->get_result();
    $publicacion = $result->fetch_assoc();
    
    if ($publicacion && $publicacion['Usuario_idUsuario'] == $usuario_id) {
        // Actualizar con la nueva fecha de modificación
        $stmt = $con->prepare('UPDATE publicaciones SET titulo = ?, texto = ?, fecha_modificacion = CURRENT_TIMESTAMP WHERE idPublicacion = ?');
        $stmt->bind_param('ssi', $titulo, $texto, $idPublicacion);
        if ($stmt->execute()) {
            $_SESSION['mensaje'] = 'Publicación actualizada correctamente';
            $_SESSION['mensaje_tipo'] = 'exito';
            header("Location: clase.php?id=$idClase");
            exit();
        } else {
            $_SESSION['mensaje'] = 'Error al actualizar la publicación';
            $_SESSION['mensaje_tipo'] = 'error';
        }
    } else {
        $_SESSION['mensaje'] = 'No tienes permiso para editar esta publicación';
        $_SESSION['mensaje_tipo'] = 'error';
    }
}

// Obtener información de la clase
$stmt = $con->prepare('SELECT nombre, codigo, creador FROM clases WHERE idClases = ?');
$stmt->bind_param('i', $idClase);
$stmt->execute();
$result = $stmt->get_result();
$clase = $result->fetch_assoc();

// Obtener publicaciones de la clase con información del usuario
$publicaciones = [];
$stmt = $con->prepare('SELECT p.idPublicacion, p.titulo, p.texto, p.fecha_publicacion, p.fecha_modificacion, 
                      i.nombre as nombre_usuario, p.Usuario_idUsuario
                      FROM publicaciones p 
                      JOIN usuario u ON p.Usuario_idUsuario = u.idUsuario 
                      JOIN Informacion i ON u.Informacion_idInformacion = i.idInformacion
                      WHERE p.Clases_idClases = ? 
                      ORDER BY p.fecha_publicacion DESC');
$stmt->bind_param('i', $idClase);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $publicaciones[] = $row;
}

// Obtener tareas de la clase
$tareas = [];
$stmt = $con->prepare('SELECT * FROM tarea WHERE Clases_idClases = ?');
$stmt->bind_param('i', $idClase);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $tareas[] = $row;
}

// Procesar entrega de tarea
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entregar_tarea'])) {
    $idTarea = intval($_POST['id_tarea']);
    $comentario = trim($_POST['comentario']);
    $archivo_entrega = null;
    if (isset($_FILES['archivo_entrega']) && $_FILES['archivo_entrega']['error'] === UPLOAD_ERR_OK) {
        $archivo_tmp = $_FILES['archivo_entrega']['tmp_name'];
        $archivo_nombre = basename($_FILES['archivo_entrega']['name']);
        $destino = 'uploads/entregas/' . uniqid() . '_' . $archivo_nombre;
        if (!is_dir('uploads/entregas')) { mkdir('uploads/entregas', 0777, true); }
        move_uploaded_file($archivo_tmp, $destino);
        $archivo_entrega = $destino;
    }
    // Insertar entrega
    $stmt = $con->prepare('INSERT INTO entrega (nota_obtenida, fecha_entrega, archivo_entrega, comentario_profesor, Tarea_idTarea, Usuario_idUsuario, estado) VALUES (NULL, NOW(), ?, ?, ?, ?, "entregado")');
    $stmt->bind_param('ssii', $archivo_entrega, $comentario, $idTarea, $usuario_id);
    $stmt->execute();
    header("Location: clase.php?id=$idClase&tarea=$idTarea");
    exit();
}

// Si hay tarea seleccionada por GET
$idTareaSel = isset($_GET['tarea']) ? intval($_GET['tarea']) : (count($tareas) ? $tareas[0]['idTarea'] : null);
$tareaSel = null;
foreach ($tareas as $t) {
    if ($t['idTarea'] == $idTareaSel) $tareaSel = $t;
}

// Obtener entregas del usuario para la tarea seleccionada
$entregas = [];
if ($tareaSel) {
    $stmt = $con->prepare('SELECT * FROM entrega WHERE Tarea_idTarea = ? AND Usuario_idUsuario = ?');
    $stmt->bind_param('ii', $tareaSel['idTarea'], $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $entregas[] = $row;
    }
}

// Mostrar mensajes si existen
$mensaje = $_SESSION['mensaje'] ?? '';
$mensaje_tipo = $_SESSION['mensaje_tipo'] ?? '';
unset($_SESSION['mensaje']);
unset($_SESSION['mensaje_tipo']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($clase['nombre']) ?> - Classroom</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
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
      margin: 0;
      font-family: 'Roboto', Arial, sans-serif;
      background-color: var(--gris-fondo);
      color: var(--texto);
      animation: fadeInBody var(--anim-dur) ease;
    }
    @keyframes fadeInBody {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background-color: var(--gris-header);
      padding: 10px 32px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.08);
      border-bottom: 1px solid var(--gris-borde);
      position: sticky;
      top: 0;
      z-index: 10;
      animation: slideDownHeader var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: box-shadow var(--anim-fast);
    }
    @keyframes slideDownHeader {
      from { transform: translateY(-40px); opacity: 0; }
      to { transform: none; opacity: 1; }
    }
    .left-header {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .left-header img {
      height: 44px;
      margin-right: 8px;
      transition: transform var(--anim-fast);
    }
    .left-header img:hover {
      transform: scale(1.13) rotate(-7deg);
    }
    .left-header h1 {
      font-size: 24px;
      font-weight: 500;
      color: var(--azul-classroom);
      letter-spacing: 1px;
      margin: 0;
      transition: color var(--anim-fast), text-shadow var(--anim-fast);
      animation: fadeInText var(--anim-dur) ease;
    }
    .left-header h1:hover {
      color: var(--guinda-hover);
      text-shadow: 0 2px 8px var(--azul-classroom);
    }
    @keyframes fadeInText {
      from { opacity: 0; letter-spacing: 10px; }
      to { opacity: 1; letter-spacing: 1px; }
    }
    .right-header {
      display: flex;
      align-items: center;
      gap: 18px;
    }
    .profile {
      width: 40px;
      height: 40px;
      background: linear-gradient(135deg, var(--guinda-oscuro), var(--guinda-claro));
      color: var(--blanco);
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      font-weight: bold;
      font-size: 20px;
      box-shadow: 0 2px 6px rgba(88,2,9,0.12);
      border: 2px solid var(--blanco);
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
      animation: fadeInProfile var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .profile:hover {
      box-shadow: 0 4px 16px rgba(88,2,9,0.18);
      transform: scale(1.12) rotate(7deg);
    }
    @keyframes fadeInProfile {
      from { opacity: 0; transform: scale(0.7); }
      to { opacity: 1; transform: scale(1); }
    }
    .main-container {
      display: flex;
      max-width: 1400px;
      margin: 0 auto;
      padding: 24px;
      gap: 24px;
      animation: fadeInContainer var(--anim-dur) ease;
    }
    @keyframes fadeInContainer {
      from { opacity: 0; transform: translateY(40px); }
      to { opacity: 1; transform: none; }
    }
    .sidebar {
      width: 280px;
      background: var(--blanco);
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      height: fit-content;
      animation: popInCard var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    .sidebar:hover {
      box-shadow: 0 4px 16px rgba(66,133,244,0.18);
      transform: scale(1.03) translateY(-4px);
    }
    @keyframes popInCard {
      from { transform: scale(0.93); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .sidebar h2 {
      margin-top: 0;
      color: var(--azul-classroom);
      font-size: 20px;
      border-bottom: 1px solid var(--gris-borde);
      padding-bottom: 12px;
    }
    .sidebar-info {
      margin-bottom: 24px;
    }
    .sidebar-info p {
      margin: 8px 0;
      font-size: 14px;
    }
    .sidebar-info .codigo {
      background: var(--gris-fondo);
      padding: 6px 10px;
      border-radius: 6px;
      font-family: monospace;
      display: inline-block;
      margin-top: 4px;
    }
    .content {
      flex: 1;
    }
    .clase-header {
      background: var(--blanco);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 24px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      animation: fadeInText var(--anim-dur) ease;
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    .clase-header:hover {
      box-shadow: 0 4px 16px rgba(66,133,244,0.18);
      transform: scale(1.03) translateY(-4px);
    }
    .clase-header h1 {
      margin: 0;
      color: var(--azul-classroom);
      font-size: 28px;
    }
    .clase-header p {
      margin: 8px 0 0 0;
      color: #666;
    }
    .publicaciones {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }
    .publicacion {
      background: var(--blanco);
      border-radius: 12px;
      padding: 20px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      position: relative;
      animation: popInCard var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    .publicacion:hover {
      box-shadow: 0 4px 16px rgba(66,133,244,0.18);
      transform: scale(1.02) translateY(-2px);
    }
    .publicacion-header {
      display: flex;
      align-items: center;
      margin-bottom: 12px;
      justify-content: space-between;
    }
    .publicacion-user-info {
      display: flex;
      align-items: center;
    }
    .publicacion-avatar {
      width: 40px;
      height: 40px;
      background: linear-gradient(135deg, var(--azul-classroom), var(--verde-classroom));
      color: var(--blanco);
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      font-weight: bold;
      margin-right: 12px;
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
      animation: fadeInProfile var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .publicacion-avatar:hover {
      box-shadow: 0 4px 16px rgba(66,133,244,0.18);
      transform: scale(1.12) rotate(-7deg);
    }
    .publicacion-info h3 {
      margin: 0;
      font-size: 16px;
    }
    .publicacion-info p {
      margin: 2px 0 0 0;
      font-size: 12px;
      color: #666;
    }
    .publicacion-contenido {
      margin: 12px 0;
    }
    .publicacion-acciones {
      display: flex;
      gap: 8px;
    }
    .btn-editar, .btn-eliminar {
      background: none;
      border: none;
      cursor: pointer;
      font-size: 14px;
      color: #666;
      padding: 4px 8px;
      border-radius: 4px;
      transition: background var(--anim-fast), color var(--anim-fast), transform var(--anim-fast), box-shadow var(--anim-fast);
      box-shadow: 0 2px 8px rgba(66,133,244,0.10);
      animation: scaleInBtn var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .btn-editar {
      color: var(--azul-classroom);
      border: 1px solid var(--azul-classroom);
    }
    .btn-eliminar {
      color: var(--rojo-classroom);
      border: 1px solid var(--rojo-classroom);
    }
    .btn-editar:hover {
      background-color: rgba(66, 133, 244, 0.1);
      color: var(--guinda-hover);
      transform: scale(1.09) translateY(-2px);
      box-shadow: 0 4px 16px rgba(66,133,244,0.18);
    }
    .btn-eliminar:hover {
      background-color: rgba(234, 67, 53, 0.1);
      color: var(--guinda-hover);
      transform: scale(1.09) translateY(-2px);
      box-shadow: 0 4px 16px rgba(234,67,53,0.18);
    }
    @keyframes scaleInBtn {
      from { transform: scale(0.7); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .form-editar-publicacion {
      display: none;
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid var(--gris-borde);
      animation: fadeInForm var(--anim-dur) ease;
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    @keyframes fadeInForm {
      from { opacity: 0; transform: scale(0.97); }
      to { opacity: 1; transform: scale(1); }
    }
    .form-editar-publicacion input,
    .form-editar-publicacion textarea {
      width: 100%;
      padding: 10px;
      margin-bottom: 10px;
      border: 1px solid var(--gris-borde);
      border-radius: 6px;
      font-family: 'Roboto', sans-serif;
    }
    .form-editar-publicacion input {
      font-size: 16px;
    }
    .form-editar-publicacion textarea {
      resize: vertical;
      min-height: 80px;
    }
    .form-editar-publicacion .botones {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }
    .form-editar-publicacion button {
      padding: 8px 16px;
      border-radius: 6px;
      font-size: 14px;
      cursor: pointer;
      transition: background 0.2s;
    }
    .form-editar-publicacion button[type="submit"] {
      background: var(--azul-classroom);
      color: var(--blanco);
      border: none;
    }
    .form-editar-publicacion button[type="button"] {
      background: #f0f0f0;
      color: #333;
      border: none;
    }
    .crear-publicacion {
      background: var(--blanco);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 24px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      animation: popInCard var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    .crear-publicacion:hover {
      box-shadow: 0 4px 16px rgba(66,133,244,0.18);
      transform: scale(1.03) translateY(-4px);
    }
    .crear-publicacion input, .crear-publicacion textarea {
      width: 100%;
      padding: 12px;
      border: 1px solid var(--gris-borde);
      border-radius: 8px;
      margin-bottom: 12px;
      font-family: 'Roboto', sans-serif;
    }
    .crear-publicacion input {
      font-size: 16px;
    }
    .crear-publicacion textarea {
      resize: vertical;
      min-height: 80px;
    }
    .crear-publicacion button {
      background: var(--azul-classroom);
      color: var(--blanco);
      border: none;
      border-radius: 6px;
      padding: 8px 16px;
      font-size: 14px;
      font-weight: 500;
      cursor: pointer;
      transition: background var(--anim-fast), transform var(--anim-fast), box-shadow var(--anim-fast);
      box-shadow: 0 2px 8px rgba(66,133,244,0.10);
      animation: scaleInBtn var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .crear-publicacion button:hover {
      background: var(--guinda-claro);
      transform: scale(1.09) translateY(-2px);
      box-shadow: 0 4px 16px rgba(139,13,42,0.18);
    }
    .mensaje {
      background: #e6f9ed;
      color: #20734d;
      border: 1.5px solid #34a853;
      padding: 16px;
      border-radius: 8px;
      margin-bottom: 24px;
      text-align: center;
      font-size: 17px;
      font-weight: 500;
      animation: fadeInMsg var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: background var(--anim-fast), color var(--anim-fast), box-shadow var(--anim-fast);
      box-shadow: 0 2px 8px rgba(52,168,83,0.10);
    }
    .mensaje.error {
      background: #ffe6e6;
      color: #a94442;
      border-color: #ea4335;
      box-shadow: 0 2px 8px rgba(234,67,53,0.10);
    }
    @keyframes fadeInMsg {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: none; }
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
    .tareas-google-flex {
      display: flex;
      gap: 32px;
      flex-wrap: wrap;
    }
    .tareas-google-lista {
      min-width: 240px;
      background: #fff;
      border-radius: 14px;
      box-shadow: 0 2px 8px rgba(66,133,244,0.08);
      padding: 18px 10px 18px 10px;
      margin-bottom: 18px;
    }
    .tareas-google-lista h3 {
      margin-top: 0;
      font-size: 1.1rem;
      color: #4285f4;
      letter-spacing: 0.5px;
      margin-bottom: 12px;
    }
    .tareas-google-lista ul {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    .tareas-google-lista li {
      margin-bottom: 8px;
    }
    .tarea-google-link {
      color: #202124;
      text-decoration: none;
      font-weight: 500;
      border-radius: 7px;
      padding: 8px 12px;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: background 0.18s, color 0.18s;
      font-size: 1rem;
      border: 2px solid transparent;
    }
    .tarea-google-link.tarea-activa,
    .tarea-google-link:hover {
      background: #e8f0fe;
      color: #1967d2 !important;
      border: 2px solid #4285f4;
    }
    .tareas-google-detalle {
      flex: 1;
      min-width: 320px;
      max-width: 600px;
    }
    .tarea-google-card {
      border-left: 6px solid #4285f4;
      border-radius: 12px;
      background: #fff;
      box-shadow: 0 2px 8px rgba(66,133,244,0.08);
      padding: 26px 28px 18px 28px;
      margin-bottom: 24px;
      animation: fadeInTarea 0.5s;
    }
    @keyframes fadeInTarea {
      from { opacity: 0; transform: translateY(30px);}
      to { opacity: 1; transform: none;}
    }
    .tarea-google-card h3 {
      margin-top: 0;
      color: #4285f4;
      font-size: 1.35rem;
      margin-bottom: 10px;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .tarea-google-meta {
      display: flex;
      gap: 18px;
      font-size: 15px;
      color: #666;
      margin-bottom: 10px;
      flex-wrap: wrap;
    }
    .tarea-google-meta span {
      display: flex;
      align-items: center;
      gap: 3px;
    }
    .tarea-google-card p {
      margin: 8px 0;
    }
    .tarea-google-card a {
      color: #4285f4;
      text-decoration: underline;
    }
    .entrega-google-card {
      border-left: 6px solid #34a853;
      border-radius: 12px;
      background: #fff;
      box-shadow: 0 2px 8px rgba(52,168,83,0.08);
      padding: 20px 24px 14px 24px;
      margin-bottom: 18px;
    }
    .entrega-google-card h4 {
      margin: 0 0 12px 0;
      color: #34a853;
      font-size: 1.08rem;
      display: flex;
      align-items: center;
      gap: 7px;
    }
    .entrega-google-form-group {
      margin-bottom: 10px;
    }
    .btn-google-entregar {
      background: #4285f4;
      color: #fff;
      padding: 8px 18px;
      border: none;
      border-radius: 6px;
      font-weight: 500;
      cursor: pointer;
      transition: background 0.2s;
      font-size: 1rem;
    }
    .btn-google-entregar:hover {
      background: #1967d2;
    }
    .entregas-google-lista {
      padding-left: 18px;
      margin: 0;
    }
    .entregas-google-lista li {
      margin-bottom: 10px;
      background: #f3f3f3;
      border-radius: 6px;
      padding: 8px 12px;
      font-size: 15px;
    }
    /* NUEVO ESTILO PARA LA BARRA LATERAL Y SECCIÓN DE TAREAS */
    .sidebar-menu {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    .sidebar-menu li {
      margin-bottom: 6px;
    }
    .sidebar-link {
      display: flex;
      align-items: center;
      gap: 12px;
      color: #444;
      font-weight: 500;
      padding: 12px 20px;
      border-radius: 10px;
      background: transparent;
      transition: background 0.18s, color 0.18s;
      text-decoration: none;
      font-size: 1.09em;
      border: none;
      cursor: pointer;
      letter-spacing: 0.2px;
    }
    .sidebar-link.active,
    .sidebar-link:hover {
      background: #e8f0fe;
      color: #1967d2 !important;
    }
    .sidebar-link .material-symbols-outlined {
      font-size: 24px;
      color: #4285f4;
      transition: color 0.18s;
    }
    .sidebar-link.active .material-symbols-outlined,
    .sidebar-link:hover .material-symbols-outlined {
      color: #1967d2;
    }
    .tareas-classroom-flex {
      display: flex;
      gap: 40px;
      flex-wrap: wrap;
    }
    .tareas-classroom-lista {
      min-width: 260px;
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 2px 16px rgba(66,133,244,0.10);
      padding: 28px 14px 28px 14px;
      margin-bottom: 18px;
      border: 1.5px solid #e3ecfa;
    }
    .tareas-classroom-lista h3 {
      margin-top: 0;
      font-size: 1.15rem;
      color: #4285f4;
      letter-spacing: 0.5px;
      margin-bottom: 18px;
      font-weight: 700;
    }
    .tareas-classroom-lista ul {
      list-style: none;
      padding: 0;
      margin: 0;
    }
    .tareas-classroom-lista li {
      margin-bottom: 12px;
    }
    .tarea-classroom-link {
      color: #222;
      text-decoration: none;
      font-weight: 500;
      border-radius: 10px;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      gap: 12px;
      transition: background 0.18s, color 0.18s;
      font-size: 1.07rem;
      border: 2px solid transparent;
      background: transparent;
      cursor: pointer;
    }
    .tarea-classroom-link.tarea-activa,
    .tarea-classroom-link:hover {
      background: #e8f0fe;
      color: #1967d2 !important;
      border: 2px solid #4285f4;
    }
    .tarea-classroom-link .material-symbols-outlined {
      font-size: 24px;
      color: #4285f4;
      transition: color 0.18s;
    }
    .tarea-classroom-link.tarea-activa .material-symbols-outlined,
    .tarea-classroom-link:hover .material-symbols-outlined {
      color: #1967d2;
    }
    .tareas-classroom-detalle {
      flex: 1;
      min-width: 350px;
      max-width: 700px;
    }
    .tarea-classroom-card {
      border-left: 8px solid #4285f4;
      border-radius: 18px;
      background: #fff;
      box-shadow: 0 2px 16px rgba(66,133,244,0.10);
      padding: 38px 38px 28px 38px;
      margin-bottom: 32px;
      animation: fadeInTarea 0.5s;
    }
    @keyframes fadeInTarea {
      from { opacity: 0; transform: translateY(30px);}
      to { opacity: 1; transform: none;}
    }
    .tarea-classroom-card h3 {
      margin-top: 0;
      color: #4285f4;
      font-size: 1.55rem;
      margin-bottom: 14px;
      display: flex;
      align-items: center;
      gap: 12px;
      font-weight: 700;
    }
    .tarea-classroom-meta {
      display: flex;
      gap: 26px;
      font-size: 15px;
      color: #666;
      margin-bottom: 14px;
      flex-wrap: wrap;
    }
    .tarea-classroom-meta span {
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .tarea-classroom-card p {
      margin: 12px 0;
    }
    .tarea-classroom-card a {
      color: #4285f4;
      text-decoration: underline;
    }
    .entrega-classroom-card {
      border-left: 8px solid #34a853;
      border-radius: 18px;
      background: #f8fafc;
      box-shadow: 0 2px 16px rgba(52,168,83,0.10);
      padding: 28px 32px 18px 32px;
      margin-bottom: 26px;
    }
    .entrega-classroom-card h4 {
      margin: 0 0 16px 0;
      color: #34a853;
      font-size: 1.15rem;
      display: flex;
      align-items: center;
      gap: 11px;
      font-weight: 700;
    }
    .entrega-classroom-form-group {
      margin-bottom: 14px;
    }
    .btn-classroom-entregar {
      background: #4285f4;
      color: #fff;
      padding: 12px 26px;
      border: none;
      border-radius: 9px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
      font-size: 1.09rem;
      box-shadow: 0 2px 8px rgba(66,133,244,0.10);
      display: flex;
      align-items: center;
      gap: 9px;
    }
    .btn-classroom-entregar:hover {
      background: #1967d2;
    }
    .entregas-classroom-lista {
      padding-left: 18px;
      margin: 0;
    }
    .entregas-classroom-lista li {
      margin-bottom: 12px;
      background: #f3f3f3;
      border-radius: 9px;
      padding: 12px 16px;
      font-size: 15px;
    }
  </style>
</head>
<body>
  <header>
    <div class="left-header">
      <img src="https://ssl.gstatic.com/classroom/ic_product_classroom_48.png" alt="Google Classroom Logo">
      <h1>Classroom</h1>
    </div>
    <div class="right-header">
      <div class="profile" title="<?= htmlspecialchars($nombre_usuario) ?>"><?= substr($nombre_usuario, 0, 1) ?></div>
    </div>
  </header>
  
  <div class="main-container">
    <div class="sidebar">
      <div class="sidebar-info">
        <h2>Información de la clase</h2>
        <p><strong>Profesor:</strong> <?= htmlspecialchars($clase['creador']) ?></p>
        <p><strong>Código de clase:</strong></p>
        <p class="codigo"><?= htmlspecialchars($clase['codigo']) ?></p>
      </div>
      <div>
        <h2>Menú</h2>
        <ul class="sidebar-menu">
          <li><a href="#" class="sidebar-link active" id="sidebar-muro"><span class="material-symbols-outlined">forum</span> Muro</a></li>
          <li><a href="#" class="sidebar-link" id="sidebar-tareas"><span class="material-symbols-outlined">assignment</span> Tareas</a></li>
          <li><a href="#" class="sidebar-link"><span class="material-symbols-outlined">group</span> Personas</a></li>
          <li><a href="#" class="sidebar-link"><span class="material-symbols-outlined">grading</span> Calificaciones</a></li>
        </ul>
      </div>
    </div>
    
    <div class="content">
      <!-- MURO -->
      <div id="muro-section">
        <div class="clase-header">
          <h1><?= htmlspecialchars($clase['nombre']) ?></h1>
          <p>Muro de la clase</p>
        </div>
        <?php if ($mensaje): ?>
          <div class="mensaje <?= $mensaje_tipo === 'error' ? 'error' : '' ?>">
            <?= htmlspecialchars($mensaje) ?>
          </div>
        <?php endif; ?>
        <div class="crear-publicacion">
          <form method="post" action="">
            <input type="text" name="titulo" placeholder="Título de la publicación" required>
            <textarea name="texto" placeholder="Contenido de la publicación" required></textarea>
            <button type="submit" name="crear_publicacion">Publicar</button>
          </form>
        </div>
        <div class="publicaciones">
          <?php if (count($publicaciones) === 0): ?>
            <div class="publicacion">
              <p>No hay publicaciones en esta clase todavía.</p>
            </div>
          <?php else: ?>
            <?php foreach ($publicaciones as $publicacion): ?>
              <div class="publicacion" id="publicacion-<?= $publicacion['idPublicacion'] ?>">
                <div class="publicacion-header">
                  <div class="publicacion-user-info">
                    <div class="publicacion-avatar"><?= substr($publicacion['nombre_usuario'], 0, 1) ?></div>
                    <div class="publicacion-info">
                      <h3><?= htmlspecialchars($publicacion['nombre_usuario']) ?></h3>
                      <p>
                        <?= date('d/m/Y H:i', strtotime($publicacion['fecha_publicacion'])) ?>
                        <?php if ($publicacion['fecha_modificacion']): ?>
                          <span class="editado-badge" title="Editado el <?= date('d/m/Y H:i', strtotime($publicacion['fecha_modificacion'])) ?>">editado</span>
                        <?php endif; ?>
                      </p>
                    </div>
                  </div>
                  <?php if ($publicacion['Usuario_idUsuario'] == $usuario_id): ?>
                    <div class="publicacion-acciones">
                      <button class="btn-editar" onclick="mostrarFormEdicion(<?= $publicacion['idPublicacion'] ?>)">Editar</button>
                      <button class="btn-eliminar" onclick="confirmarEliminacion(<?= $publicacion['idPublicacion'] ?>)">Eliminar</button>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="publicacion-contenido">
                  <h4><?= htmlspecialchars($publicacion['titulo']) ?></h4>
                  <p><?= nl2br(htmlspecialchars($publicacion['texto'])) ?></p>
                </div>
                
                <?php if ($publicacion['Usuario_idUsuario'] == $usuario_id): ?>
                  <form class="form-editar-publicacion" id="form-editar-<?= $publicacion['idPublicacion'] ?>" method="post" action="">
                    <input type="hidden" name="id_publicacion" value="<?= $publicacion['idPublicacion'] ?>">
                    <input type="text" name="titulo" value="<?= htmlspecialchars($publicacion['titulo']) ?>" placeholder="Título de la publicación" required>
                    <textarea name="texto" placeholder="Contenido de la publicación" required><?= htmlspecialchars($publicacion['texto']) ?></textarea>
                    <div class="botones">
                      <button type="button" onclick="ocultarFormEdicion(<?= $publicacion['idPublicacion'] ?>)">Cancelar</button>
                      <button type="submit" name="editar_publicacion">Guardar Cambios</button>
                    </div>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- TAREAS -->
      <div id="tareas-section" style="display:none;">
        <div class="clase-header" style="background: linear-gradient(90deg,#e3ecfa 60%,#fff 100%); box-shadow: 0 2px 8px rgba(66,133,244,0.08); border-left: none;">
          <h1 style="display:flex;align-items:center;gap:14px;">
            <span class="material-symbols-outlined" style="color:#4285f4;font-size:36px;">assignment</span>
            <?= htmlspecialchars($clase['nombre']) ?>
          </h1>
          <p style="color:#5f6368;">Tareas de la clase</p>
        </div>
        <?php if (empty($tareas)): ?>
          <div class="publicacion">
            <p>No hay tareas asignadas en esta clase.</p>
          </div>
        <?php else: ?>
          <div class="tareas-classroom-flex" style="gap:28px;">
            <div class="tareas-classroom-lista" style="box-shadow:0 2px 8px rgba(66,133,244,0.06);border:none;">
              <h3 style="margin-bottom:10px;">Lista de Tareas</h3>
              <ul>
                <?php foreach ($tareas as $t): ?>
                  <li>
                    <a href="#" onclick="mostrarTarea(<?= $t['idTarea'] ?>);return false;" class="tarea-classroom-link<?= $t['idTarea']==$idTareaSel?' tarea-activa':'' ?>" id="tarea-link-<?= $t['idTarea'] ?>">
                      <span class="material-symbols-outlined">task</span>
                      <?= htmlspecialchars($t['titulo']) ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
            <?php if ($tareaSel): ?>
            <div class="tareas-classroom-detalle" id="detalle-tarea">
              <div class="tarea-classroom-card" style="border-left:none;box-shadow:0 2px 12px rgba(66,133,244,0.10);">
                <h3>
                  <span class="material-symbols-outlined" style="font-size:30px;vertical-align:middle;">description</span>
                  <?= htmlspecialchars($tareaSel['titulo']) ?>
                </h3>
                <div class="tarea-classroom-meta" style="gap:18px;">
                  <span><span class="material-symbols-outlined" style="font-size:18px;">label</span> <?= htmlspecialchars($tareaSel['tema']) ?></span>
                  <span><span class="material-symbols-outlined" style="font-size:18px;">calendar_today</span> <?= htmlspecialchars($tareaSel['fecha_limite']) ?></span>
                  <span><span class="material-symbols-outlined" style="font-size:18px;">grade</span> <?= htmlspecialchars($tareaSel['nota_maxima']) ?> pts</span>
                </div>
                <div style="margin-bottom:10px;">
                  <div style="color:#5f6368;font-size:1.11rem;"><strong>Descripción:</strong></div>
                  <div style="margin-top:2px;"><?= nl2br(htmlspecialchars($tareaSel['descripcion'])) ?></div>
                </div>
                <div style="color:#888;font-size:1.01rem;margin-bottom:10px;">
                  <span class="material-symbols-outlined" style="font-size:17px;vertical-align:middle;">calendar_month</span>
                  Creada: <?= htmlspecialchars($tareaSel['fecha_creacion']) ?>
                </div>
                <?php if ($tareaSel['archivo_tarea']): ?>
                  <div style="margin-top:10px;">
                    <span style="font-weight:500;">Archivo adjunto:</span>
                    <a href="<?= htmlspecialchars($tareaSel['archivo_tarea']) ?>" target="_blank" style="color:#4285f4;text-decoration:underline;display:inline-flex;align-items:center;gap:3px;">
                      <span class="material-symbols-outlined" style="vertical-align:middle;">attach_file</span> Ver archivo
                    </a>
                  </div>
                <?php endif; ?>
              </div>
              <div class="entrega-classroom-card" style="border-left:none;box-shadow:0 2px 8px rgba(52,168,83,0.08);">
                <h4>
                  <span class="material-symbols-outlined" style="vertical-align:middle;">upload_file</span> Entregar tarea
                </h4>
                <?php
                $entregaActiva = null;
                foreach ($entregas as $e) {
                  if ($e['estado'] === 'entregado') $entregaActiva = $e;
                }
                ?>
                <?php if (!$entregaActiva): ?>
                  <form method="post" enctype="multipart/form-data" style="margin-bottom:0;">
                    <input type="hidden" name="id_tarea" value="<?= $tareaSel['idTarea'] ?>">
                    <div class="entrega-classroom-form-group">
                      <label style="font-weight:500;">Archivo (opcional):</label>
                      <input type="file" name="archivo_entrega" accept=".pdf,.doc,.docx,.jpg,.png,.zip" style="margin-top:4px;">
                    </div>
                    <div class="entrega-classroom-form-group">
                      <label style="font-weight:500;">Comentario para el profesor (opcional):</label>
                      <div style="background:#fff;border-radius:10px;box-shadow:0 1px 6px #e0e0e0;padding:10px 14px;">
                        <textarea name="comentario" rows="2" style="width:100%;border:none;outline:none;resize:vertical;font-size:1.05rem;background:transparent;" placeholder="Agrega un comentario privado para tu profesor..."></textarea>
                      </div>
                    </div>
                    <button type="submit" name="entregar_tarea" class="btn-classroom-entregar" style="margin-top:10px;">
                      <span class="material-symbols-outlined" style="vertical-align:middle;font-size:22px;">send</span> Entregar
                    </button>
                  </form>
                <?php else: ?>
                  <div style="background:#fff;border-radius:14px;padding:20px 22px;margin-bottom:10px;box-shadow:0 1px 6px #e0e0e0;">
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
                      <span class="material-symbols-outlined" style="color:#34a853;">check_circle</span>
                      <span style="color:#34a853;font-weight:600;">¡Tarea entregada!</span>
                    </div>
                    <div style="font-size:15px;">
                      <strong>Archivo:</strong>
                      <?php if ($entregaActiva['archivo_entrega']): ?>
                        <a href="<?= htmlspecialchars($entregaActiva['archivo_entrega']) ?>" target="_blank" style="color:#4285f4;">Ver archivo</a>
                      <?php else: ?>
                        No adjunto
                      <?php endif; ?>
                      <br>
                      <strong>Comentario:</strong>
                      <?= $entregaActiva['comentario_profesor'] ? htmlspecialchars($entregaActiva['comentario_profesor']) : 'Sin comentario' ?>
                      <br>
                      <strong>Fecha de entrega:</strong> <?= htmlspecialchars($entregaActiva['fecha_entrega']) ?>
                    </div>
                    <form method="post" style="margin-top:18px;">
                      <input type="hidden" name="id_entrega_cancelar" value="<?= $entregaActiva['idEntrega'] ?>">
                      <button type="submit" name="cancelar_entrega" class="btn-classroom-entregar" style="background:#ea4335;">
                        <span class="material-symbols-outlined" style="vertical-align:middle;font-size:22px;">undo</span> Cancelar entrega
                      </button>
                    </form>
                  </div>
                <?php endif; ?>
              </div>
              <div class="publicacion" style="background:#f8fafc;box-shadow:none;">
                <h4 style="font-weight:600;"><span class="material-symbols-outlined" style="vertical-align:middle;">fact_check</span> Mis entregas</h4>
                <?php if (empty($entregas)): ?>
                  <p style="color:#888;">No has entregado esta tarea aún.</p>
                <?php else: ?>
                  <ul class="entregas-classroom-lista">
                    <?php foreach ($entregas as $e): ?>
                      <li>
                        <span class="material-symbols-outlined" style="font-size:18px;vertical-align:middle;color:#4285f4;">check_circle</span>
                        <strong>Fecha:</strong> <?= htmlspecialchars($e['fecha_entrega']) ?> |
                        <strong>Archivo:</strong>
                        <?php if ($e['archivo_entrega']): ?>
                          <a href="<?= htmlspecialchars($e['archivo_entrega']) ?>" target="_blank" style="color:#4285f4;">Ver archivo</a>
                        <?php else: ?>
                          No adjunto
                        <?php endif; ?>
                        <?php if ($e['nota_obtenida'] !== null): ?>
                          | <strong>Nota:</strong> <?= htmlspecialchars($e['nota_obtenida']) ?>
                        <?php endif; ?>
                        <?php if ($e['comentario_profesor']): ?>
                          <br><strong>Comentario del profesor:</strong> <?= htmlspecialchars($e['comentario_profesor']) ?>
                        <?php endif; ?>
                        <br><strong>Estado:</strong> <?= htmlspecialchars($e['estado']) ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>
            </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  
  <div style="width:100%;display:flex;justify-content:center;margin:32px 0 24px 0;">
    <a href="panelEstudiante.php" style="
      display:inline-block;
      padding:14px 32px;
      background:var(--guinda-oscuro);
      color:var(--blanco);
      border-radius:8px;
      font-size:18px;
      font-weight:600;
      text-decoration:none;
      box-shadow:0 4px 12px rgba(88,2,9,0.10);
      border:none;
      transition:background 0.2s,transform 0.2s;
    " onmouseover="this.style.background='var(--guinda-claro)';this.style.transform='translateY(-2px)';" onmouseout="this.style.background='var(--guinda-oscuro)';this.style.transform='none';">
      ← Volver al Panel de Estudiante
    </a>
  </div>
  
  <script>
    function mostrarFormEdicion(idPublicacion) {
      // Ocultar todos los formularios de edición primero
      document.querySelectorAll('.form-editar-publicacion').forEach(form => {
        form.style.display = 'none';
      });
      
      // Mostrar solo el formulario de la publicación seleccionada
      const form = document.getElementById(`form-editar-${idPublicacion}`);
      if (form) {
        form.style.display = 'block';
        
        // Desplazarse suavemente al formulario
        form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
    }
    
    function ocultarFormEdicion(idPublicacion) {
      const form = document.getElementById(`form-editar-${idPublicacion}`);
      if (form) {
        form.style.display = 'none';
      }
    }
    
    function confirmarEliminacion(idPublicacion) {
      if (confirm('¿Estás seguro de que quieres eliminar esta publicación?')) {
        // Aquí puedes agregar el código para eliminar la publicación
        alert('Función de eliminación aún no implementada');
      }
    }

    // Cambia entre Muro y Tareas
    const muroSection = document.getElementById('muro-section');
    const tareasSection = document.getElementById('tareas-section');
    const sidebarLinks = document.querySelectorAll('.sidebar ul li a');
    sidebarLinks[0].onclick = function() {
      muroSection.style.display = '';
      tareasSection.style.display = 'none';
      return false;
    };
    sidebarLinks[1].onclick = function() {
      muroSection.style.display = 'none';
      tareasSection.style.display = '';
      return false;
    };

    // Mostrar tarea seleccionada sin recargar
    function mostrarTarea(idTarea) {
      // Redirige con GET para recargar la tarea seleccionada
      window.location.href = "clase.php?id=<?= $idClase ?>&tarea=" + idTarea;
    }

    // Barra lateral: resalta sección activa y muestra solo la correspondiente
    document.querySelectorAll('.sidebar-link').forEach(function(link) {
      link.onclick = function() {
        document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
        this.classList.add('active');
        let id = this.id;
        document.getElementById('muro-section').style.display = (id === 'sidebar-muro') ? '' : 'none';
        document.getElementById('tareas-section').style.display = (id === 'sidebar-tareas') ? '' : 'none';
        return false;
      }
    });

    // Mantener la sección de tareas visible si se seleccionó una tarea por GET
    <?php if (isset($_GET['tarea'])): ?>
    document.addEventListener('DOMContentLoaded', function() {
      document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
      document.getElementById('sidebar-tareas').classList.add('active');
      document.getElementById('muro-section').style.display = 'none';
      document.getElementById('tareas-section').style.display = '';
    });
    <?php endif; ?>

    // Resalta la tarea activa al hacer click (sin recargar)
    document.querySelectorAll('.tarea-classroom-link').forEach(link => {
      link.addEventListener('click', function() {
        document.querySelectorAll('.tarea-classroom-link').forEach(l => l.classList.remove('tarea-activa'));
        this.classList.add('tarea-activa');
      });
    });
  </script>
</body>
</html>