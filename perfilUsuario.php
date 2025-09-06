<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'estudiante') {
  if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'profesor') {
    header('Location: panelProfesor.php');
    exit();
  }
  header('Location: index.php');
  exit();
}
$usuario_id = $_SESSION['user_id'];

// Obtener información del usuario
$stmt = $con->prepare('SELECT i.nombre, i.apellido, i.direccion, i.telefono, i.curso, i.CI, i.Rude, i.Fecha_Nacimiento 
                      FROM usuario u 
                      INNER JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion 
                      WHERE u.idUsuario = ?');
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$nombre_completo = $usuario['nombre'] . ' ' . $usuario['apellido'];
$inicial_usuario = strtoupper(substr($usuario['nombre'], 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Perfil de Usuario</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <style>
    :root {
      --guinda-oscuro: #580209;
      --guinda-claro: #8b0d2a;
      --guinda-hover: #a13c53;
      --azul-classroom: #4285f4;
      --verde-classroom: #34a853;
      --amarillo-classroom: #fbbc04;
      --rojo-classroom: #ea4335;
      --gris-fondo: #f8f9fa;
      --gris-borde: #dadce0;
      --gris-texto: #5f6368;
      --texto: #202124;
      --blanco: #ffffff;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    body {
      font-family: 'Roboto', Arial, sans-serif;
      background-color: var(--gris-fondo);
      color: var(--texto);
      line-height: 1.6;
    }
    .container {
      max-width: 1000px;
      margin: 0 auto;
      padding: 20px;
    }
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 24px;
      background-color: var(--blanco);
      border-bottom: 1px solid var(--gris-borde);
    }
    .logo {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .logo img {
      height: 40px;
    }
    .logo h1 {
      font-size: 22px;
      font-weight: 500;
      color: var(--gris-texto);
    }
    .search-bar {
      display: flex;
      align-items: center;
      background: var(--gris-fondo);
      border-radius: 24px;
      padding: 8px 16px;
      width: 40%;
      border: 1px solid var(--gris-borde);
    }
    .search-bar span {
      color: var(--gris-texto);
      margin-right: 8px;
      font-size: 18px;
    }
    .search-bar input {
      border: none;
      background: transparent;
      width: 100%;
      outline: none;
      font-size: 16px;
    }
    .user-profile {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .profile-icon {
      width: 40px;
      height: 40px;
      background: linear-gradient(135deg, var(--guinda-oscuro), var(--guinda-claro));
      color: var(--blanco);
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      font-weight: bold;
      font-size: 18px;
      cursor: pointer;
    }
    .main-content {
      display: flex;
      margin-top: 24px;
      gap: 24px;
    }
    .sidebar {
      width: 280px;
      background: var(--blanco);
      border-radius: 8px;
      padding: 24px;
      box-shadow: 0 1px 2px rgba(60, 64, 67, 0.3), 0 1px 3px 1px rgba(60, 64, 67, 0.15);
    }
    .welcome-section {
      text-align: center;
      margin-bottom: 32px;
    }
    .welcome-icon {
      width: 80px;
      height: 80px;
      background: linear-gradient(135deg, var(--guinda-oscuro), var(--guinda-claro));
      color: var(--blanco);
      border-radius: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      font-weight: bold;
      font-size: 32px;
      margin: 0 auto 16px;
    }
    .welcome-section h2 {
      font-size: 24px;
      font-weight: 500;
      margin-bottom: 8px;
      color: var(--texto);
    }
    .welcome-section p {
      color: var(--gris-texto);
      font-size: 14px;
    }
    .nav-section {
      margin-bottom: 24px;
    }
    .nav-section h3 {
      font-size: 16px;
      font-weight: 500;
      margin-bottom: 16px;
      color: var(--texto);
    }
    .nav-item {
      display: flex;
      align-items: center;
      padding: 12px;
      border-radius: 8px;
      margin-bottom: 8px;
      cursor: pointer;
      transition: background 0.2s;
    }
    .nav-item:hover {
      background: var(--gris-fondo);
    }
    .nav-item i {
      margin-right: 12px;
      color: var(--gris-texto);
    }
    .nav-item span {
      color: var(--gris-texto);
      font-size: 14px;
    }
    .content {
      flex: 1;
      background: var(--blanco);
      border-radius: 8px;
      padding: 24px;
      box-shadow: 0 1px 2px rgba(60, 64, 67, 0.3), 0 1px 3px 1px rgba(60, 64, 67, 0.15);
    }
    .content h2 {
      font-size: 20px;
      font-weight: 500;
      margin-bottom: 24px;
      color: var(--texto);
    }
    .info-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 16px;
    }
    .info-card {
      border: 1px solid var(--gris-borde);
      border-radius: 8px;
      padding: 16px;
    }
    .info-card h3 {
      font-size: 16px;
      font-weight: 500;
      margin-bottom: 12px;
      color: var(--texto);
    }
    .info-item {
      display: flex;
      margin-bottom: 12px;
    }
    .info-label {
      font-weight: 500;
      color: var(--gris-texto);
      min-width: 120px;
    }
    .info-value {
      color: var(--texto);
    }
    .security-status {
      background: #e6f4ea;
      border: 1px solid #34a853;
      border-radius: 8px;
      padding: 16px;
      margin-top: 24px;
    }
    .security-status h3 {
      font-size: 16px;
      font-weight: 500;
      margin-bottom: 8px;
      color: var(--texto);
    }
    .security-status p {
      color: var(--gris-texto);
      font-size: 14px;
      margin-bottom: 12px;
    }
    .security-status button {
      background: transparent;
      border: none;
      color: var(--azul-classroom);
      font-weight: 500;
      cursor: pointer;
      font-size: 14px;
    }
    .back-button {
      display: inline-flex;
      align-items: center;
      padding: 10px 20px;
      background: var(--guinda-oscuro);
      color: var(--blanco);
      border-radius: 6px;
      text-decoration: none;
      font-weight: 500;
      margin-top: 24px;
      transition: background 0.2s;
    }
    .back-button:hover {
      background: var(--guinda-claro);
    }
    @media (max-width: 768px) {
      .main-content {
        flex-direction: column;
      }
      .sidebar {
        width: 100%;
      }
      .info-grid {
        grid-template-columns: 1fr;
      }
      .search-bar {
        display: none;
      }
    }
  </style>
</head>
<body>
  <header>
    <div class="logo">
      <img src="https://ssl.gstatic.com/classroom/ic_product_classroom_48.png" alt="Google Classroom Logo">
      <h1>Classroom</h1>
    </div>
    <div class="search-bar">
      <span class="material-icons">search</span>
      <input type="text" placeholder="Buscar en la cuenta de Google">
    </div>
    <div class="user-profile">
      <a href="classroom.php" class="back-button">Volver al Classroom</a>
      <div class="profile-icon"><?php echo $inicial_usuario; ?></div>
    </div>
  </header>

  <div class="container">
    <div class="main-content">
      <div class="sidebar">
        <div class="welcome-section">
          <div class="welcome-icon"><?php echo $inicial_usuario; ?></div>
          <h2>Te damos la bienvenida, <?php echo htmlspecialchars($nombre_completo); ?></h2>
          <p>Gestiona tu información, la privacidad y la seguridad para mejorar tu experiencia en Google. Más información 😊</p>
        </div>

        <div class="nav-section">
          <h3>Privacidad y personalización</h3>
          <div class="nav-item">
            <i class="material-icons">manage_accounts</i>
            <span>Gestionar tus datos y tu privacidad</span>
          </div>
        </div>

        <div class="nav-section">
          <h3>Seguridad</h3>
          <div class="nav-item">
            <i class="material-icons">security</i>
            <span>Revisión de seguridad</span>
          </div>
        </div>
      </div>

      <div class="content">
        <h2>Información personal</h2>
        
        <div class="info-grid">
          <div class="info-card">
            <h3>Datos personales</h3>
            <div class="info-item">
              <span class="info-label">Nombre:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['nombre']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Apellido:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['apellido']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">CI:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['CI']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Fecha Nac.:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['Fecha_Nacimiento']); ?></span>
            </div>
          </div>

          <div class="info-card">
            <h3>Información de contacto</h3>
            <div class="info-item">
              <span class="info-label">Dirección:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['direccion']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Teléfono:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['telefono']); ?></span>
            </div>
          </div>

          <div class="info-card">
            <h3>Información académica</h3>
            <div class="info-item">
              <span class="info-label">Curso:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['curso']); ?></span>
            </div>
            <div class="info-item">
              <span class="info-label">Rude:</span>
              <span class="info-value"><?php echo htmlspecialchars($usuario['Rude']); ?></span>
            </div>
          </div>

          <div class="info-card">
            <h3>Preferencias</h3>
            <div class="info-item">
              <span class="info-label">Idioma:</span>
              <span class="info-value">Español</span>
            </div>
            <div class="info-item">
              <span class="info-label">Zona horaria:</span>
              <span class="info-value">GMT-4</span>
            </div>
          </div>
        </div>

        <div class="security-status">
          <h3>Tu cuenta está protegida</h3>
          <p>La Revisión de Seguridad ha comprobado tu cuenta y no ha encontrado ninguna acción recomendada.</p>
          <button>Ver detalles</button>
        </div>
      </div>
    </div>
  </div>
</body>
</html>