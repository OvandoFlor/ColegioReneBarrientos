<?php
session_start();
require_once 'db.php';

if (!isset($_GET['id'])) {
  header('Location: index.php');
  exit();
}

$idUsuario = intval($_GET['id']);

// Obtener datos del usuario
$stmt = $con->prepare('SELECT idUsuario, contrasena, rol, bloqueado, Informacion_idInformacion FROM usuario WHERE idUsuario = ?');
$stmt->bind_param('i', $idUsuario);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
  echo '<h2>Usuario no encontrado</h2>';
  exit();
}

// Obtener datos de Informacion
$stmt = $con->prepare('SELECT nombre, apellido, direccion, telefono, curso, CI, Rude, Fecha_Nacimiento FROM Informacion WHERE idInformacion = ?');
$stmt->bind_param('i', $usuario['Informacion_idInformacion']);
$stmt->execute();
$result = $stmt->get_result();
$info = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Perfil del Profesor</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --azul: #1a73e8;
      --gris-fondo: #f8f9fa;
      --gris-claro: #dadce0;
      --gris-texto: #5f6368;
      --negro: #202124;
      --blanco: #fff;
    }
    body {
      font-family: 'Roboto', Arial, sans-serif;
      background: var(--gris-fondo);
      margin: 0;
      color: var(--negro);
    }
    .perfil-container {
      max-width: 650px;
      margin: 60px auto;
      background: var(--blanco);
      border-radius: 12px;
      box-shadow: 0 1px 6px rgba(32,33,36,0.28);
      padding: 40px;
      animation: fadeIn 0.6s ease-out;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: none; }
    }
    .perfil-header {
      display: flex;
      align-items: center;
      gap: 20px;
      border-bottom: 1px solid var(--gris-claro);
      padding-bottom: 24px;
      margin-bottom: 24px;
    }
    .perfil-avatar {
      width: 90px;
      height: 90px;
      border-radius: 50%;
      background: var(--azul);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2.5rem;
      font-weight: 500;
    }
    .perfil-info {
      flex: 1;
    }
    .perfil-nombre {
      font-size: 1.6rem;
      font-weight: 500;
      margin-bottom: 4px;
    }
    .perfil-rol {
      font-size: 1rem;
      color: var(--gris-texto);
    }
    .perfil-datos {
      display: grid;
      grid-template-columns: 1fr 2fr;
      gap: 14px 24px;
    }
    .perfil-label {
      color: var(--gris-texto);
      font-size: 0.95rem;
      font-weight: 500;
    }
    .perfil-valor {
      color: var(--negro);
      font-size: 1rem;
    }
    .volver {
      display: inline-block;
      margin-top: 32px;
      background: var(--azul);
      color: #fff;
      padding: 12px 28px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: 500;
      font-size: 1rem;
      transition: background 0.2s, box-shadow 0.2s;
    }
    .volver:hover {
      background: #1765cc;
      box-shadow: 0 1px 4px rgba(0,0,0,0.2);
    }
  </style>
</head>
<body>
  <div class="perfil-container">
    <div class="perfil-header">
      <div class="perfil-avatar">
        <?= strtoupper(mb_substr($info['nombre'] ?? 'P', 0, 1, 'UTF-8')) ?>
      </div>
      <div class="perfil-info">
        <div class="perfil-nombre">
          <?= htmlspecialchars(($info['nombre'] ?? '') . ' ' . ($info['apellido'] ?? '')) ?>
        </div>
        <div class="perfil-rol">
          <?= htmlspecialchars($usuario['rol']) ?>
        </div>
      </div>
    </div>
    <div class="perfil-datos">
      <div class="perfil-label">Curso</div><div class="perfil-valor"><?= htmlspecialchars($info['curso'] ?? '-') ?></div>
      <div class="perfil-label">Dirección</div><div class="perfil-valor"><?= htmlspecialchars($info['direccion'] ?? '-') ?></div>
      <div class="perfil-label">Teléfono</div><div class="perfil-valor"><?= htmlspecialchars($info['telefono'] ?? '-') ?></div>
      <div class="perfil-label">CI</div><div class="perfil-valor"><?= htmlspecialchars($info['CI'] ?? '-') ?></div>
      <div class="perfil-label">Rude</div><div class="perfil-valor"><?= htmlspecialchars($info['Rude'] ?? '-') ?></div>
      <div class="perfil-label">Fecha de Nacimiento</div><div class="perfil-valor"><?= htmlspecialchars($info['Fecha_Nacimiento'] ?? '-') ?></div>
    </div>
    <a href="javascript:history.back()" class="volver">← Volver</a>
  </div>
</body>
</html>
