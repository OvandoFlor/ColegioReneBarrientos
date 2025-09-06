<?php
session_start();
require_once 'db.php';

$error = '';
$success = '';
$formulario_activo = 'login';

function generarID($rol) {
    $prefix = ($rol == 'profesor') ? 'PROF' : 'EST';
    return $prefix . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Procesar Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $formulario_activo = 'login';
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $contrasena = $_POST['contrasena'];
    if (empty($nombre) || empty($apellido) || empty($contrasena)) {
        $error = "Por favor ingrese su nombre, apellido y contraseña";
    } else {
    
        $stmt = $con->prepare("SELECT idInformacion, nombre, apellido FROM informacion WHERE nombre = ? AND apellido = ?");
        $stmt->bind_param("ss", $nombre, $apellido);
        $stmt->execute();
        $infoResult = $stmt->get_result();
        $stmt->close();
        $login_ok = false;
        $rol_usuario = '';
        if ($infoResult->num_rows > 0) {
            while ($info = $infoResult->fetch_assoc()) {
                $idInformacion = $info['idInformacion'];
  
                $stmt = $con->prepare("SELECT idUsuario, contrasena, rol, bloqueado, curso FROM usuario u JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion WHERE u.Informacion_idInformacion = ?");
                $stmt->bind_param("i", $idInformacion);
                $stmt->execute();
                $userResult = $stmt->get_result();
                while ($user = $userResult->fetch_assoc()) {
                    if (trim($contrasena) === trim($user['contrasena'])) {
                        if ($user['bloqueado'] == 1) {
                            $error = "Su cuenta está bloqueada. Contacte al administrador.";
                        } else {
                            $_SESSION['user_id'] = $user['idUsuario'];
                            $_SESSION['user_name'] = $info['nombre'] . ' ' . $info['apellido'];
                            $_SESSION['user_role'] = $user['rol'];
                            $_SESSION['user_curso'] = $user['curso'];
                            $rol_usuario = $user['rol'];
                            $login_ok = true;

                            if ($rol_usuario == 'profesor') {
                                header("Location: panelProfesor.php");
                            } elseif ($rol_usuario == 'estudiante') {
                                header("Location: panelEstudiante.php");
                            } else {
                                header("Location: index.php");
                            }
                            exit();
                        }
                    }
                }
                $stmt->close();
            }
            if (!$login_ok && empty($error)) {
                $error = "Contraseña incorrecta para el usuario ingresado.";
            }
        } else {
            $error = "Usuario no encontrado. Verifique nombre y apellido.";
        }
    }
}
?>
<script>
<?php if (!empty($success)): ?>
alert("<?= addslashes($success) ?>");
<?php if (isset($rol_usuario) && $rol_usuario == 'profesor'): ?>
window.location.href = 'panelProfesor.php';
<?php elseif (isset($rol_usuario) && $rol_usuario == 'estudiante'): ?>
window.location.href = 'panelEstudiante.php';
<?php endif; ?>
<?php endif; ?>
<?php if (!empty($error) && $error !== 'Nombre o contraseña incorrectos'): ?>
alert("<?= addslashes($error) ?>");
<?php endif; ?>
</script>

<?php

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $formulario_activo = 'register';
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $ci = trim($_POST['ci']);
    $rude = trim($_POST['rude'] ?? '');
    $fecha_nacimiento = $_POST['fecha_nacimiento'] ?? '';
    $direccion = trim($_POST['direccion'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $curso = ($_POST['rol'] == 'estudiante') ? trim($_POST['curso'] ?? '') : '';
    $contrasena = $_POST['contrasena'];
    $confirm_contrasena = $_POST['confirm_contrasena'];
    $rol = ($_POST['rol'] == 'profesor') ? 'profesor' : 'estudiante';
    if (empty($nombre) || empty($apellido) || empty($ci) || empty($contrasena)) {
        $error = "Todos los campos marcados con * son obligatorios";
    } elseif ($contrasena !== $confirm_contrasena) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($contrasena) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres";
    } else {
        $con->begin_transaction();
        try {
            $stmt = $con->prepare("SELECT idInformacion FROM informacion WHERE CI = ?");
            $stmt->bind_param("s", $ci);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                throw new Exception("El número de CI ya está registrado");
            }
            $stmt = $con->prepare("INSERT INTO informacion (nombre, apellido, direccion, telefono, curso, CI, Rude, Fecha_Nacimiento) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $nombre, $apellido, $direccion, $telefono, $curso, $ci, $rude, $fecha_nacimiento);
            if (!$stmt->execute()) {
                throw new Exception("Error al registrar la información personal: " . $con->error);
            }
            $idInformacion = $con->insert_id;
            $idUsuario = generarID($rol);
  
            $contrasena_guardar = $contrasena;
            $stmt = $con->prepare("INSERT INTO usuario (idUsuario, contrasena, rol, bloqueado, Informacion_idInformacion) VALUES (?, ?, ?, 0, ?)");
            $stmt->bind_param("sssi", $idUsuario, $contrasena_guardar, $rol, $idInformacion);
            if (!$stmt->execute()) {
                throw new Exception("Error al crear el usuario: " . $con->error);
            }
            if ($con->affected_rows === 0) {
                throw new Exception("No se pudo crear el usuario (ninguna fila afectada)");
            }
            $con->commit();
            $success = "¡Registro exitoso! Ya puedes iniciar sesión.";
            $formulario_activo = 'login';
        } catch (Exception $e) {
            $con->rollback();
            $error = $e->getMessage();
        }
        if ($stmt) $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Colegio Rene Barrientos Ortuño - Portal Educativo</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --guinda-oscuro: #002147;     /* Azul oscuro */
      --guinda-claro: #daa520;      /* Dorado */
      --guinda-hover: #ffd700;      /* Amarillo */
      --fondo: #f4f4f4;             /* Gris claro para fondo */
      --blanco: #fff;
      --negro: #222;
      --gris: #d3d3d3;              /* Gris neutro */
      --gris-oscuro: #808080;       /* Gris más oscuro */
      --borde: #b8860b;             /* Dorado más fuerte para bordes */
      --error: #dc3545;
      --exito: #28a745;
      --info: #17a2b8;
    }

    
    body {
      margin: 0;
      font-family: 'Roboto', Arial, sans-serif;
      background: var(--fondo);
      color: var(--negro);
      line-height: 1.6;
    }
    
    header {
      background: linear-gradient(135deg, var(--guinda-oscuro), var(--guinda-claro));
      color: var(--blanco);
      padding: 30px 0 20px 0;
      text-align: center;
      box-shadow: 0 4px 12px rgba(88,2,9,0.1);
    }
    
    .logo-container {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 20px;
      margin-bottom: 15px;
    }
    
    .logo-img {
      width: 80px;
      height: 80px;
      object-fit: cover;
      border-radius: 50%;
      border: 3px solid var(--blanco);
      background: var(--blanco);
    }
    
    .logo-text {
      text-align: left;
    }
    
    h1 {
      margin: 0;
      font-size: 2.2rem;
      font-weight: 700;
      letter-spacing: 0.5px;
    }
    
    h2 {
      margin: 5px 0 0 0;
      font-size: 1.1rem;
      font-weight: 400;
      color: rgba(255,255,255,0.9);
    }
    
    .auth-container {
      display: flex;
      justify-content: center;
      align-items: flex-start;
      gap: 40px;
      padding: 40px 20px;
      max-width: 1200px;
      margin: 0 auto;
    }
    
    .welcome-section {
      background: var(--blanco);
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(88,2,9,0.08);
      padding: 30px;
      max-width: 500px;
      flex: 1;
      border: 1px solid var(--gris);
    }
    
    .welcome-section h3 {
      color: var(--guinda-oscuro);
      margin-top: 0;
      font-size: 1.5rem;
      border-bottom: 2px solid var(--guinda-claro);
      padding-bottom: 10px;
      display: inline-block;
    }
    
    .welcome-section p {
      margin-bottom: 20px;
    }
    
    .features {
      margin-top: 25px;
    }
    
    .feature {
      display: flex;
      align-items: flex-start;
      gap: 15px;
      margin-bottom: 20px;
    }
    
    .feature-icon {
      color: var(--guinda-claro);
      font-size: 1.5rem;
      margin-top: 3px;
    }
    
    .feature-text h4 {
      margin: 0 0 5px 0;
      color: var(--guinda-oscuro);
    }
    
    .feature-text p {
      margin: 0;
      color: var(--negro);
    }
    
    .auth-box {
      background: var(--blanco);
      border-radius: 12px;
      box-shadow: 0 4px 16px rgba(88,2,9,0.1);
      padding: 30px;
      width: 100%;
      max-width: 450px;
      border: 1px solid var(--gris);
      opacity: 0;
      transform: translateY(30px) scale(0.98);
      animation: fadeInBox 0.8s cubic-bezier(.4,0,.2,1) forwards;
      transition: box-shadow 0.3s, transform 0.3s;
    }
    @keyframes fadeInBox {
      from { opacity: 0; transform: translateY(30px) scale(0.98); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .auth-box:hover {
      box-shadow: 0 8px 32px rgba(88,2,9,0.18);
      transform: scale(1.02);
    }
    .auth-btn {
      width: 100%;
      padding: 14px;
      background-color: var(--guinda-oscuro);
      color: var(--blanco);
      border: none;
      border-radius: 8px;
      font-size: 1.1rem;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.3s, transform 0.2s, box-shadow 0.3s;
      margin-top: 10px;
      box-shadow: 0 2px 8px rgba(88,2,9,0.08);
    }
    .auth-btn:hover {
      background-color: var(--guinda-claro);
      transform: translateY(-2px) scale(1.04);
      box-shadow: 0 8px 24px rgba(88,2,9,0.18);
    }
    .auth-btn:active {
      background-color: var(--guinda-hover);
      transform: scale(0.98);
    }
    .auth-tab {
      transition: color 0.3s, background 0.3s;
    }
    .auth-tab.active {
      animation: tabPulse 0.5s;
    }
    @keyframes tabPulse {
      0% { background: var(--guinda-hover); }
      100% { background: none; }
    }
    .message {
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 500;
      opacity: 0;
      animation: fadeInMsg 0.7s forwards;
      transition: box-shadow 0.3s;
    }
    @keyframes fadeInMsg {
      from { opacity: 0; transform: translateY(-10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .message.error-message {
      box-shadow: 0 2px 12px rgba(220,53,69,0.08);
      transition: box-shadow 0.3s;
    }
    .message.success-message {
      box-shadow: 0 2px 12px rgba(40,167,69,0.08);
      transition: box-shadow 0.3s;
    }
    .form-group input,
    .form-group select {
      transition: border 0.3s, box-shadow 0.3s, background 0.3s;
    }
    .form-group input:focus,
    .form-group select:focus {
      border-color: var(--guinda-claro);
      box-shadow: 0 0 0 3px rgba(139, 13, 42, 0.12);
      background: #fffbe6;
    }
    .auth-form {
      opacity: 0;
      transform: translateY(20px);
      animation: fadeInForm 0.7s cubic-bezier(.4,0,.2,1) forwards;
    }
    @keyframes fadeInForm {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .auth-form.active {
      animation: fadeInForm 0.7s cubic-bezier(.4,0,.2,1) forwards;
    }
    .auth-tabs {
      display: flex;
      margin-bottom: 25px;
      border-bottom: 2px solid var(--gris);
    }
    
    .auth-tab {
      padding: 12px 20px;
      background: none;
      border: none;
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--gris-oscuro);
      cursor: pointer;
      position: relative;
      transition: all 0.3s;
    }
    
    .auth-tab.active {
      color: var(--guinda-oscuro);
    }
    
    .auth-tab.active::after {
      content: '';
      position: absolute;
      bottom: -2px;
      left: 0;
      width: 100%;
      height: 2px;
      background: var(--guinda-claro);
    }
    
    .auth-form {
      display: none;
    }
    
    .auth-form.active {
      display: block;
    }
    
    .form-group {
      margin-bottom: 20px;
    }
    
    label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: var(--guinda-oscuro);
    }
    
    label.required::after {
      content: ' *';
      color: var(--error);
    }
    
    input[type="text"],
    input[type="password"],
    input[type="email"],
    input[type="date"],
    input[type="tel"],
    select {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid var(--gris);
      border-radius: 8px;
      font-size: 1rem;
      transition: border 0.3s, box-shadow 0.3s;
    }
    
    input:focus,
    select:focus {
      border-color: var(--guinda-claro);
      box-shadow: 0 0 0 3px rgba(139, 13, 42, 0.1);
      outline: none;
    }
    
    .form-row {
      display: flex;
      gap: 15px;
    }
    
    .form-row .form-group {
      flex: 1;
    }
    
    .auth-btn {
      width: 100%;
      padding: 14px;
      background-color: var(--guinda-oscuro);
      color: var(--blanco);
      border: none;
      border-radius: 8px;
      font-size: 1.1rem;
      font-weight: 600;
      cursor: pointer;
      transition: background-color 0.3s, transform 0.2s;
      margin-top: 10px;
    }
    
    .auth-btn:hover {
      background-color: var(--guinda-claro);
      transform: translateY(-2px);
    }
    
    .auth-btn:active {
      transform: translateY(0);
    }
    
    .message {
      padding: 15px;
      border-radius: 8px;
      margin-bottom: 20px;
      font-weight: 500;
    }
    
    .error-message {
      background-color: rgba(220, 53, 69, 0.1);
      color: var(--error);
      border-left: 4px solid var(--error);
    }
    
    .success-message {
      background-color: rgba(40, 167, 69, 0.1);
      color: var(--exito);
      border-left: 4px solid var(--exito);
    }
    
    .info-message {
      background-color: rgba(23, 162, 184, 0.1);
      color: var(--info);
      border-left: 4px solid var(--info);
    }
    
    .gallery-section {
      margin-top: 30px;
    }
    .gallery-images {
      display: flex;
      gap: 18px;
      margin-top: 12px;
      flex-wrap: wrap;
      justify-content: center;
    }
    .gallery-img {
      width: 120px;
      height: 80px;
      object-fit: cover;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(88,2,9,0.10);
      border: 2px solid var(--gris);
      background: #fff;
    }
    .about-section {
      background: var(--blanco);
      max-width: 1200px;
      margin: 60px auto 0 auto;
      border-radius: 16px;
      box-shadow: 0 2px 12px rgba(66,133,244,0.08);
      padding: 48px 32px 32px 32px;
      text-align: left;
    }
    .about-section h2 {
      color: var(--azul-classroom);
      font-size: 2rem;
      margin-top: 0;
      margin-bottom: 18px;
      font-weight: 700;
    }
    .about-gallery {
      display: flex;
      gap: 18px;
      margin-top: 18px;
      flex-wrap: wrap;
    }
    .about-img {
      width: 180px;
      height: 120px;
      object-fit: cover;
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(88,2,9,0.10);
      border: 2px solid var(--gris);
      background: #fff;
    }
    footer {
      background: linear-gradient(90deg, var(--guinda-oscuro), var(--guinda-claro));
      color: var(--blanco);
      text-align: center;
      padding: 32px 0 18px 0;
      font-size: 1rem;
      margin-top: 60px;
    }
    .footer-content {
      max-width: 900px;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
    }
    .footer-links {
      margin: 8px 0 0 0;
    }
    .valores-section {
      background: #fff;
      padding: 48px 0 32px 0;
      margin-top: 60px;
    }
    .valores-content {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }
    .valores-content h2 {
      color: var(--guinda-oscuro);
      font-size: 2rem;
      margin-bottom: 32px;
      font-weight: 700;
    }
    .valores-list {
      display: flex;
      gap: 32px;
      flex-wrap: wrap;
      justify-content: center;
    }
    .valor-item {
      background: var(--fondo);
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(88,2,9,0.07);
      padding: 24px 18px 18px 18px;
      max-width: 240px;
      min-width: 180px;
      flex: 1 1 180px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    .valor-img {
      width: 70px;
      height: 70px;
      object-fit: cover;
      border-radius: 50%;
      margin-bottom: 12px;
      border: 2px solid var(--guinda-claro);
      background: #fff;
    }
    .valor-item h4 {
      color: var(--guinda-claro);
      margin: 8px 0 6px 0;
      font-size: 1.1rem;
    }
    .valor-item p {
      font-size: 0.98rem;
      color: var(--negro);
    }
    .noticias-section {
      background: var(--gris);
      padding: 48px 0 32px 0;
      margin-top: 60px;
    }
    .noticias-content {
      max-width: 1200px;
      margin: 0 auto;
      text-align: center;
    }
    .noticias-content h2 {
      color: var(--guinda-oscuro);
      font-size: 2rem;
      margin-bottom: 32px;
      font-weight: 700;
    }
    .noticias-list {
      display: flex;
      gap: 32px;
      flex-wrap: wrap;
      justify-content: center;
    }
    .noticia-item {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(88,2,9,0.07);
      padding: 18px 16px 16px 16px;
      max-width: 320px;
      min-width: 220px;
      flex: 1 1 220px;
      display: flex;
      gap: 16px;
      align-items: flex-start;
    }
    .noticia-img {
      width: 70px;
      height: 70px;
      object-fit: cover;
      border-radius: 10px;
      margin-right: 8px;
      border: 2px solid var(--guinda-claro);
      background: #fff;
    }
    .noticia-item h4 {
      color: var(--guinda-claro);
      margin: 0 0 6px 0;
      font-size: 1.08rem;
    }
    .noticia-item p {
      font-size: 0.97rem;
      color: var(--negro);
      margin: 0;
    }
    .contacto-section {
      background: var(--blanco);
      padding: 48px 0 32px 0;
      margin-top: 60px;
    }
    .contacto-content {
      max-width: 700px;
      margin: 0 auto;
      text-align: center;
    }
    .contacto-content h2 {
      color: var(--guinda-oscuro);
      font-size: 2rem;
      margin-bottom: 24px;
      font-weight: 700;
    }
    .contacto-info {
      margin-bottom: 24px;
      color: var(--guinda-claro);
      font-size: 1.08rem;
      display: flex;
      flex-direction: column;
      gap: 8px;
      align-items: center;
    }
    .contacto-info i {
      margin-right: 8px;
    }
    .horarios-box {
      margin: 28px 0 18px 0;
      text-align: center;
    }
    .horarios-table {
      margin: 0 auto;
      border-collapse: collapse;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(88,2,9,0.07);
      overflow: hidden;
    }
    .horarios-table th, .horarios-table td {
      padding: 10px 18px;
      border-bottom: 1px solid #eee;
      font-size: 1.05rem;
    }
    .horarios-table th {
      background: var(--guinda-claro);
      color: #fff;
      font-weight: 600;
    }
    .horarios-table tr:last-child td {
      border-bottom: none;
    }
    .mapa-box {
      margin-top: 28px;
      text-align: center;
    }
    .mapa-box iframe {
      width: 100%;
      max-width: 500px;
      height: 220px;
      border: none;
      border-radius: 10px;
      margin: 0 auto;
      display: block;
    }
    @media (max-width: 900px) {
      .auth-container {
        flex-direction: column;
        align-items: center;
      }
      
      .welcome-section,
      .auth-box {
        max-width: 100%;
      }
      .about-section { padding: 24px 8vw; }
      .about-gallery { flex-direction: column; align-items: center; }
      .about-img { width: 90vw; max-width: 320px; height: 120px; }
      .gallery-images { flex-direction: column; align-items: center; }
      .gallery-img { width: 90vw; max-width: 180px; height: 80px; }
      .valores-list, .noticias-list { flex-direction: column; align-items: center; }
      .valor-item, .noticia-item { max-width: 95vw; min-width: 0; }
    }
      .enlaces-section {
    padding: 40px 0;
    background-color: #f5f5f5;
  }
  
  .enlaces-content {
    max-width: 1200px;
    margin: 0 auto;
    text-align: center;
  }
  
  .enlaces-content h2 {
    color: #0056b3;
    margin-bottom: 30px;
    font-size: 28px;
  }
  
  .enlaces-botones {
    display: flex;
    justify-content: center;
    gap: 20px;
    flex-wrap: wrap;
  }
  
  .enlace-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 15px 25px;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    font-size: 18px;
    transition: all 0.3s ease;
    width: 200px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  }
  
  .enlace-btn:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 12px rgba(0,0,0,0.15);
  }
  
  .enlace-btn i {
    margin-right: 10px;
    font-size: 20px;
  }
  
  @media (max-width: 768px) {
    .enlaces-botones {
      flex-direction: column;
      align-items: center;
    }
    
    .enlace-btn {
      width: 80%;
    }
  }

     .comentarios-section {
      background: var(--fondo);
      padding: 48px 0 32px 0;
      margin-top: 60px;
    }
    .comentarios-content {
      max-width: 700px;
      margin: 0 auto;
      text-align: center;
    }
    .comentarios-content h2 {
      color: var(--guinda-oscuro);
      font-size: 2rem;
      margin-bottom: 18px;
      font-weight: 700;
    }
    .comentarios-form label {
      color: var(--guinda-oscuro);
      font-weight: 500;
    }
    .comentarios-form input[type="text"],
    .comentarios-form input[type="email"],
    .comentarios-form textarea {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid var(--gris);
      border-radius: 8px;
      font-size: 1rem;
      margin-bottom: 10px;
      transition: border 0.3s, box-shadow 0.3s;
    }
    .comentarios-form input:focus,
    .comentarios-form textarea:focus {
      border-color: var(--guinda-claro);
      box-shadow: 0 0 0 3px rgba(139, 13, 42, 0.1);
      outline: none;
    }
    @media (max-width: 900px) {
      .comentarios-content { padding: 0 4vw; }
      .comentarios-form { padding: 18px 4vw 12px 4vw; }
    }
  </style>
</head>
<body>
  <header>
    <div class="logo-container">
      <img src="images/logo2.jpg" alt="Logo Colegio" class="logo-img">
      <div class="logo-text">
        <h1>Colegio Rene Barrientos Ortuño</h1>
        <h2>Excelencia educativa con valores humanos</h2>
      </div>
    </div>
  </header>
  
  <div class="auth-container">
    <section class="welcome-section">
      <h3>Bienvenido a nuestro portal educativo</h3>
      <p>Accede a recursos, tareas y herramientas diseñadas para potenciar tu experiencia de aprendizaje. Nuestra plataforma conecta a estudiantes, profesores y administradores en un entorno seguro y colaborativo.</p>
      <div class="features">
        <div class="feature">
          <div class="feature-icon">
            <i class="fas fa-graduation-cap"></i>
          </div>
          <div class="feature-text">
            <h4>Para Estudiantes</h4>
            <p>Accede a tus clases, entrega tareas, revisa calificaciones y comunícate con tus profesores desde cualquier lugar.</p>
          </div>
        </div>
        <div class="feature">
          <div class="feature-icon">
            <i class="fas fa-chalkboard-teacher"></i>
          </div>
          <div class="feature-text">
            <h4>Para Profesores</h4>
            <p>Gestiona tus cursos, comparte materiales, evalúa trabajos y mantén contacto con tus estudiantes de manera eficiente.</p>
          </div>
        </div>
        <div class="feature">
          <div class="feature-icon">
            <i class="fas fa-shield-alt"></i>
          </div>
          <div class="feature-text">
            <h4>Ambiente Seguro</h4>
            <p>Plataforma con altos estándares de seguridad para proteger tu información y privacidad.</p>
          </div>
        </div>
      </div>
      <div class="gallery-section">
        <h4 style="color:var(--guinda-oscuro);margin-top:32px;">Galería Institucional</h4>
        <div class="gallery-images">
          <img src="images/galeria1.webp" alt="Aula moderna" class="gallery-img">
          <img src="images/galeria2.jpg" alt="Estudiantes en clase" class="gallery-img">
          <img src="images/galeria3.jpg" alt="Evento escolar" class="gallery-img">
        </div>
      </div>
    </section>
    <section class="auth-box">
      <div class="auth-tabs">
        <button class="auth-tab <?= $formulario_activo == 'login' ? 'active' : '' ?>" id="loginTab" type="button">
          Iniciar Sesión
        </button>
        <button class="auth-tab <?= $formulario_activo == 'register' ? 'active' : '' ?>" id="registerTab" type="button">
          Crear Cuenta
        </button>
      </div>
      
      <?php if (!empty($error)): ?>
        <div class="message error-message">
          <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        </div>
        <?php $error = ''; ?>
      <?php endif; ?>
      
      <?php if (!empty($success)): ?>
        <div class="message success-message">
          <i class="fas fa-check-circle"></i> <?= $success ?>
        </div>
        <?php $success = ''; ?>
      <?php endif; ?>
      
      <!-- Formulario de Login -->
      <form class="auth-form <?= $formulario_activo == 'login' ? 'active' : '' ?>" id="loginForm" method="POST" autocomplete="off">
        <div class="form-row">
          <div class="form-group">
            <label for="nombre" class="required">Nombre</label>
            <input type="text" id="nombre" name="nombre" required placeholder="Ingresa tu nombre">
          </div>
          <div class="form-group">
            <label for="apellido" class="required">Apellido</label>
            <input type="text" id="apellido" name="apellido" required placeholder="Ingresa tu apellido">
          </div>
        </div>
        <div class="form-group">
          <label for="contrasena" class="required">Contraseña</label>
          <input type="password" id="contrasena" name="contrasena" required placeholder="Ingresa tu contraseña">
        </div>
        
        <button type="submit" name="login" class="auth-btn">
          <i class="fas fa-sign-in-alt"></i> Ingresar
        </button>
      </form>
      
      <!-- Formulario de Registro -->
      <form class="auth-form <?= $formulario_activo == 'register' ? 'active' : '' ?>" id="registerForm" method="POST" autocomplete="off">
        <div class="form-group">
          <label class="required">Tipo de Usuario</label>
          <div style="display: flex; gap: 15px;">
            <label style="display: flex; align-items: center; gap: 5px;">
              <input type="radio" name="rol" value="estudiante" checked> Estudiante
            </label>
            <label style="display: flex; align-items: center; gap: 5px;">
              <input type="radio" name="rol" value="profesor"> Profesor
            </label>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="nombre" class="required">Nombre</label>
            <input type="text" id="nombre" name="nombre" required>
          </div>
          <div class="form-group">
            <label for="apellido" class="required">Apellido</label>
            <input type="text" id="apellido" name="apellido" required>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="ci" class="required">Carnet de Identidad</label>
            <input type="text" id="ci" name="ci" required>
          </div>
          <div class="form-group">
            <label for="rude">RUDE</label>
            <input type="text" id="rude" name="rude">
          </div>
        </div>
        
        <div class="form-group">
          <label for="fecha_nacimiento">Fecha de Nacimiento</label>
          <input type="date" id="fecha_nacimiento" name="fecha_nacimiento">
        </div>
        
        <div class="form-group">
          <label for="direccion">Dirección</label>
          <input type="text" id="direccion" name="direccion">
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="telefono">Teléfono</label>
            <input type="tel" id="telefono" name="telefono">
          </div>
          <div class="form-group">
            <label for="curso">Curso</label>
            <select id="curso" name="curso">
              <option value="">Seleccione...</option>
              <option value="1ro A">1ro A</option>
              <option value="1ro B">1ro B</option>
              <option value="2do A">2do A</option>
              <option value="2do B">2do B</option>
              <option value="3ro A">3ro A</option>
              <option value="3ro B">3ro B</option>
              <option value="4to A">4to A</option>
              <option value="4to B">4to B</option>
              <option value="5to A">5to A</option>
              <option value="5to B">5to B</option>
              <option value="6to A">6to A</option>
              <option value="6to B">6to B</option>
            </select>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label for="contrasena" class="required">Contraseña</label>
            <input type="password" id="contrasena" name="contrasena" required>
          </div>
          <div class="form-group">
            <label for="confirm_contrasena" class="required">Confirmar Contraseña</label>
            <input type="password" id="confirm_contrasena" name="confirm_contrasena" required>
          </div>
        </div>
        
        <button type="submit" name="register" class="auth-btn">
          <i class="fas fa-user-plus"></i> Registrarse
        </button>
      </form>
    </section>
  </div>
  <section class="about-section">
    <div class="about-content">
      <h2>Sobre el Colegio</h2>
      <p>El Colegio Gualberto Villarroel es una institución comprometida con la excelencia académica y la formación integral de sus estudiantes. Nuestro objetivo es brindar una educación de calidad, fomentando valores humanos y el desarrollo de habilidades para la vida.</p>
      <div class="about-gallery">
        <img src="images/vision.jpg" alt="Visión" class="about-img">
        <img src="images/mision.png" alt="Misión" class="about-img">
        <img src="images/infraestructura.jpg" alt="Infraestructura" class="about-img">
      </div>
    </div>
  </section>
  <section class="valores-section">
    <div class="valores-content">
      <h2>Nuestros Valores</h2>
      <div class="valores-list">
        <div class="valor-item">
          <img src="images/respeto.avif" alt="Respeto" class="valor-img">
          <h4>Respeto</h4>
          <p>Fomentamos el respeto mutuo entre estudiantes, docentes y comunidad, creando un ambiente de armonía y confianza.</p>
        </div>
        <div class="valor-item">
          <img src="images/responsabilidad.jpg" alt="Responsabilidad" class="valor-img">
          <h4>Responsabilidad</h4>
          <p>Promovemos la responsabilidad en el aprendizaje, el trabajo y la convivencia diaria.</p>
        </div>
        <div class="valor-item">
          <img src="images/solidaridad.jpg" alt="Solidaridad" class="valor-img">
          <h4>Solidaridad</h4>
          <p>Impulsamos la colaboración y el apoyo entre todos los miembros de nuestra comunidad educativa.</p>
        </div>
        <div class="valor-item">
          <img src="images/innovacion.jpg" alt="Innovación" class="valor-img">
          <h4>Innovación</h4>
          <p>Incorporamos nuevas tecnologías y metodologías para mejorar la calidad educativa.</p>
        </div>
      </div>
    </div>
  </section>
  <section class="enlaces-section">
    <div class="enlaces-content">
      <h2>Explora Nuestro Colegio</h2>
      <div class="enlaces-botones">
        <a href="Ambiente.html" class="enlace-btn" style="background-color: #0056b3; border-bottom: 4px solid #D4AF37;">
          <i class="fas fa-leaf"></i>
          Ambiente
        </a>
        <a href="Plantel.html" class="enlace-btn" style="background-color: #D4AF37; border-bottom: 4px solid #0056b3;">
          <i class="fas fa-chalkboard-teacher"></i>
          Plantel Docente
        </a>
        <a href="Actividades.html" class="enlace-btn" style="background-color: #FFD700; border-bottom: 4px solid #808080; color: #333;">
          <i class="fas fa-running"></i>
          Actividades
        </a>
      </div>
    </div>
  </section>
  <section class="noticias-section">
    <div class="noticias-content">
      <h2>Noticias y Eventos</h2>
      <div class="noticias-list">
        <div class="noticia-item">
          <img src="images/noticia1.jpg" alt="Feria Científica" class="noticia-img">
          <div>
            <h4>Feria Científica 2025</h4>
            <p>¡Participa en nuestra feria anual donde los estudiantes presentan sus proyectos de ciencia y tecnología!</p>
          </div>
        </div>
        <div class="noticia-item">
          <img src="images/noticia2.webp" alt="Día del Estudiante" class="noticia-img">
          <div>
            <h4>Día del Estudiante</h4>
            <p>Celebramos el esfuerzo y dedicación de nuestros estudiantes con actividades recreativas y culturales.</p>
          </div>
        </div>
        <div class="noticia-item">
          <img src="images/noticia3.jpg" alt="Capacitación Docente" class="noticia-img">
          <div>
            <h4>Capacitación Docente</h4>
            <p>Nuestro equipo docente se actualiza constantemente para brindar la mejor educación.</p>
          </div>
        </div>
      </div>
    </div>
  </section>
  <section class="contacto-section">
    <div class="contacto-content">
      <h2>Ubicación y Horarios</h2>
      <div class="contacto-info">
        <div>
          <i class="fas fa-map-marker-alt"></i> Dirección: Calle Principal #123, Ciudad
        </div>
        <div>
          <i class="fas fa-phone"></i> Teléfono: (2) 123-4567
        </div>
        <div>
          <i class="fas fa-envelope"></i> Email: info@colegiogv.edu.bo
        </div>
      </div>
      <div class="horarios-box">
        <h3 style="color:var(--guinda-claro);margin-bottom:10px;">Horarios de Atención</h3>
        <table class="horarios-table">
          <tr><th>Día</th><th>Horario</th></tr>
          <tr><td>Lunes a Viernes</td><td>08:00 - 16:00</td></tr>
          <tr><td>Sábados</td><td>08:00 - 12:00</td></tr>
          <tr><td>Domingos</td><td colspan="2">Cerrado</td></tr>
        </table>
      </div>
      <div class="mapa-box">
        <h3 style="color:var(--guinda-claro);margin-bottom:10px;">¿Dónde estamos?</h3>
       <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3807.4642817523245!2d-66.14561962564629!3d-17.38949276425!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x93e373ff8cd40307%3A0xc3319b38f677f902!2sU.E.%20Gualberto%20Villarroel!5e0!3m2!1ses!2sbo!4v1750885269641!5m2!1ses!2sbo" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
      </div>
    </div>
  </section>
  <!-- Sección de Comentarios/Dudas -->
  <section class="comentarios-section">
    <div class="comentarios-content">
      <h2>¿Tienes dudas o comentarios?</h2>
      <p style="margin-bottom:22px; color:var(--guinda-oscuro); font-size:1.08rem;">Envíanos tus preguntas, sugerencias o inquietudes. ¡Queremos escucharte!</p>
      <form class="comentarios-form" style="max-width:500px;margin:0 auto;text-align:left;background:#fff;padding:28px 22px 18px 22px;border-radius:12px;box-shadow:0 2px 8px rgba(88,2,9,0.07);border:1px solid var(--gris);">
        <div class="form-group">
          <label for="comentario-nombre" class="required">Nombre</label>
          <input type="text" id="comentario-nombre" name="comentario-nombre" required placeholder="Tu nombre" style="margin-bottom:12px;">
        </div>
        <div class="form-group">
          <label for="comentario-email">Correo electrónico</label>
          <input type="email" id="comentario-email" name="comentario-email" placeholder="Tu correo (opcional)" style="margin-bottom:12px;">
        </div>
        <div class="form-group">
          <label for="comentario-mensaje" class="required">Mensaje</label>
          <textarea id="comentario-mensaje" name="comentario-mensaje" rows="4" required placeholder="Escribe tu duda o comentario aquí..." style="width:100%;padding:12px 15px;border:1px solid var(--gris);border-radius:8px;font-size:1rem;resize:vertical;"></textarea>
        </div>
        <button type="submit" class="auth-btn" style="margin-top:10px;width:100%;">
          <i class="fas fa-paper-plane"></i> Enviar
        </button>
      </form>
    </div>
  </section>
 
  <footer>
    <div class="footer-content">
      <div class="footer-logo">
        <img src="images/logo2.jpg" alt="Logo Colegio" style="height:48px;border-radius:50%;margin-bottom:8px;">
        <div style="font-weight:700;">Colegio Rene Barrientos Ortuño</div>
      </div>
      <div class="footer-links">
        <a href="#" style="color:#fff;text-decoration:underline;margin:0 10px;">Inicio</a>
        <a href="SobreNosotros.html" style="color:#fff;text-decoration:underline;margin:0 10px;">Sobre Nosotros</a>
        <a href="#" style="color:#fff;text-decoration:underline;margin:0 10px;">Contacto</a>
      </div>
      <div style="margin-top:10px;font-size:0.95rem;">&copy; 2025 Colegio Rene Barrientos Ortuño. Todos los derechos reservados.</div>
    </div>
  </footer>
  <script>
    // Cambiar entre pestañas de login y registro
    document.getElementById('loginTab').addEventListener('click', function() {
      document.getElementById('loginForm').classList.add('active');
      document.getElementById('registerForm').classList.remove('active');
      this.classList.add('active');
      document.getElementById('registerTab').classList.remove('active');
    });
    
    document.getElementById('registerTab').addEventListener('click', function() {
      document.getElementById('registerForm').classList.add('active');
      document.getElementById('loginForm').classList.remove('active');
      this.classList.add('active');
      document.getElementById('loginTab').classList.remove('active');
    });
    
    // Mostrar/ocultar campos según tipo de usuario
    const rolInputs = document.querySelectorAll('input[name="rol"]');
    const cursoField = document.getElementById('curso').parentElement;
    
    rolInputs.forEach(input => {
      input.addEventListener('change', function() {
        if (this.value === 'profesor') {
          cursoField.style.display = 'none';
          document.getElementById('curso').value = '';
        } else {
          cursoField.style.display = 'block';
        }
      });
    });
    
    // Inicializar visibilidad del campo curso
    if (document.querySelector('input[name="rol"]:checked').value === 'profesor') {
      cursoField.style.display = 'none';
    }
  </script>
</body>
</html>