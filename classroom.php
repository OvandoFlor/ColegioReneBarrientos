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

// Obtener información del usuario (CORREGIDO)
$stmt = $con->prepare('SELECT i.nombre, i.apellido FROM usuario u 
                      INNER JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion 
                      WHERE u.idUsuario = ?');
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();
$nombre_usuario = $usuario['nombre'] . ' ' . $usuario['apellido'];
$inicial_usuario = strtoupper(substr($usuario['nombre'], 0, 1));

$mensaje = '';
$mensaje_tipo = '';
// Procesar formulario de unirse a clase
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigoClase'])) {
    $codigo = trim($_POST['codigoClase']);
    if ($codigo === '') {
        $mensaje = 'El código de clase no puede estar vacío.';
        $mensaje_tipo = 'error';
    } else {
        // Buscar clase por código
        $stmt = $con->prepare('SELECT idClases FROM clases WHERE codigo = ?');
        $stmt->bind_param('s', $codigo);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $idClase = $row['idClases'];
            // Verificar si ya está inscrito
            $stmt2 = $con->prepare('SELECT 1 FROM usuario_has_clases WHERE Usuario_idUsuario = ? AND Clases_idClases = ?');
            $stmt2->bind_param('ii', $usuario_id, $idClase);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            if ($result2->fetch_assoc()) {
                $mensaje = 'Ya estás inscrito en esta clase.';
                $mensaje_tipo = 'error';
            } else {
                // Insertar en tabla intermedia
                $stmt3 = $con->prepare('INSERT INTO usuario_has_clases (Usuario_idUsuario, Clases_idClases) VALUES (?, ?)');
                $stmt3->bind_param('ii', $usuario_id, $idClase);
                if ($stmt3->execute()) {
                    $mensaje = 'Te has unido a la clase correctamente.';
                    $mensaje_tipo = 'exito';
                } else {
                    $mensaje = 'Error al unirse to la clase.';
                    $mensaje_tipo = 'error';
                }
            }
        } else {
            $mensaje = 'No existe una clase con ese código.';
            $mensaje_tipo = 'error';
        }
    }
}
// Obtener solo las clases a las que el estudiante está inscrito
$clases = [];
$sql = 'SELECT c.idClases, c.nombre, c.codigo, c.creador, c.Usuario_idUsuario FROM clases c INNER JOIN usuario_has_clases uhc ON c.idClases = uhc.Clases_idClases WHERE uhc.Usuario_idUsuario = ? ORDER BY c.idClases DESC';
$stmt = $con->prepare($sql);
$stmt->bind_param('i', $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $clases[] = $row;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Classroom</title>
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
    .join-button {
      font-size: 28px;
      background-color: var(--azul-classroom);
      border: none;
      border-radius: 50%;
      width: 44px;
      height: 44px;
      color: var(--blanco);
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 2px 6px rgba(66,133,244,0.15);
      transition: background var(--anim-fast), box-shadow var(--anim-fast), transform var(--anim-fast);
      animation: scaleInBtn var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .join-button:hover {
      background-color: var(--guinda-claro);
      box-shadow: 0 4px 12px rgba(66,133,244,0.18);
      transform: scale(1.13) rotate(-7deg);
    }
    @keyframes scaleInBtn {
      from { transform: scale(0.7); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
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
      cursor: pointer;
      text-decoration: none;
    }
    .profile:hover {
      box-shadow: 0 4px 16px rgba(88,2,9,0.18);
      transform: scale(1.12) rotate(7deg);
    }
    @keyframes fadeInProfile {
      from { opacity: 0; transform: scale(0.7); }
      to { opacity: 1; transform: scale(1); }
    }
    .container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 32px;
      padding: 40px 32px 32px 32px;
      max-width: 1400px;
      margin: 0 auto;
      animation: fadeInContainer var(--anim-dur) ease;
    }
    @keyframes fadeInContainer {
      from { opacity: 0; transform: translateY(40px); }
      to { opacity: 1; transform: none; }
    }
    .clase {
      background: var(--blanco);
      border-radius: 16px;
      box-shadow: 0 4px 16px rgba(66,133,244,0.08);
      overflow: hidden;
      display: flex;
      flex-direction: column;
      min-height: 180px;
      border: 1.5px solid var(--gris-borde);
      transition: box-shadow var(--anim-fast), border var(--anim-fast), transform var(--anim-fast);
      position: relative;
      animation: popInCard var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .clase:hover {
      box-shadow: 0 8px 32px rgba(66,133,244,0.18);
      border: 1.5px solid var(--azul-classroom);
      transform: scale(1.03) translateY(-4px);
    }
    @keyframes popInCard {
      from { transform: scale(0.93); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .clase-header {
      background: linear-gradient(90deg, var(--azul-classroom) 60%, var(--guinda-hover) 100%);
      color: var(--blanco);
      padding: 18px 20px 12px 20px;
      font-size: 20px;
      font-weight: 500;
      letter-spacing: 0.5px;
      border-bottom: 1px solid rgba(255,255,255,0.12);
      display: flex;
      align-items: center;
      gap: 10px;
      animation: fadeInText var(--anim-dur) ease;
      transition: background var(--anim-fast), color var(--anim-fast);
    }
    .clase-header:hover {
      background: linear-gradient(90deg, var(--guinda-hover) 60%, var(--azul-classroom) 100%);
      color: var(--amarillo-classroom);
    }
    .clase-body {
      flex: 1;
      padding: 18px 20px 16px 20px;
      display: flex;
      flex-direction: column;
      justify-content: flex-end;
    }
    .clase-footer {
      padding: 10px 20px 14px 20px;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }
    .clase-btn {
      background: var(--guinda-claro);
      color: var(--blanco);
      border: none;
      border-radius: 6px;
      padding: 7px 18px;
      font-size: 15px;
      font-weight: 500;
      cursor: pointer;
      transition: background var(--anim-fast), transform var(--anim-fast), box-shadow var(--anim-fast);
      box-shadow: 0 2px 8px rgba(139,13,42,0.10);
      animation: scaleInBtn var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .clase-btn:hover {
      background: var(--guinda-hover);
      transform: scale(1.09) translateY(-2px);
      box-shadow: 0 4px 16px rgba(139,13,42,0.18);
    }
    .modal {
      position: fixed;
      z-index: 1000;
      left: 0; top: 0; width: 100vw; height: 100vh;
      background: rgba(0,0,0,0.25);
      display: flex; align-items: center; justify-content: center;
      animation: fadeInModal var(--anim-fast);
      transition: background var(--anim-fast);
    }
    @keyframes fadeInModal {
      from { opacity: 0; }
      to { opacity: 1; }
    }
    .modal-content {
      background: #fff;
      padding: 32px 28px 24px 28px;
      border-radius: 12px;
      box-shadow: 0 8px 32px rgba(66,133,244,0.18);
      min-width: 320px;
      max-width: 95vw;
      position: relative;
      animation: popInModal var(--anim-fast);
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    @keyframes popInModal {
      from { transform: scale(0.93); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .modal-content h2 {
      margin-top: 0;
      color: var(--azul-classroom);
      font-size: 22px;
      font-weight: 600;
    }
    .close {
      position: absolute;
      top: 12px; right: 18px;
      font-size: 28px;
      color: #888;
      cursor: pointer;
      font-weight: bold;
      transition: color var(--anim-fast), transform var(--anim-fast);
    }
    .close:hover { color: var(--guinda-claro); transform: scale(1.2) rotate(10deg); }
    /* Mensaje animado */
    .mensaje-animado {
      animation: fadeInMsg var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: background var(--anim-fast), color var(--anim-fast), box-shadow var(--anim-fast);
      box-shadow: 0 2px 8px rgba(52,168,83,0.10);
    }
    @keyframes fadeInMsg {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: none; }
    }
    @media (max-width: 700px) {
      .container {
        padding: 20px 5vw;
        gap: 18px;
        animation: fadeInContainer var(--anim-dur) ease;
      }
      header {
        padding: 10px 5vw;
        animation: slideDownHeader var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      }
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
      <button class="join-button" title="Unirse a clase" id="openJoinModal">＋</button>
      <a href="perfilUsuario.php" class="profile" title="<?php echo htmlspecialchars($nombre_usuario); ?>"><?php echo $inicial_usuario; ?></a>
    </div>
  </header>
  <!-- Modal para unirse a clase -->
  <div id="joinModal" class="modal" style="display:none;">
    <div class="modal-content">
      <span class="close" id="closeJoinModal">&times;</span>
      <h2>Unirse a una clase</h2>
      <form id="joinClassForm" method="post" action="">
        <label for="codigoClase">Código de la clase:</label>
        <input type="text" id="codigoClase" name="codigoClase" maxlength="12" required autocomplete="off" style="font-size:18px; padding:8px; width:100%; margin:12px 0 18px 0; border-radius:6px; border:1px solid #ccc;">
        <div style="display:flex; gap:12px; justify-content:flex-end;">
          <button type="button" id="cancelJoin" style="background:#ccc; color:#222; border:none; border-radius:6px; padding:8px 18px; font-size:16px; cursor:pointer;">Cancelar</button>
          <button type="submit" style="background:var(--azul-classroom); color:#fff; border:none; border-radius:6px; padding:8px 18px; font-size:16px; font-weight:500; cursor:pointer;">Unirse</button>
        </div>
      </form>
    </div>
  </div>
  <div class="container">
    <?php if ($mensaje): ?>
      <div class="mensaje-animado" style="background:<?php echo $mensaje_tipo==='exito'?'#e6f9ed':'#ffe6e6'; ?>; color:<?php echo $mensaje_tipo==='exito'?'#20734d':'#a94442'; ?>; border:1.5px solid <?php echo $mensaje_tipo==='exito'?'#34a853':'#ea4335'; ?>; padding:16px; border-radius:8px; margin-bottom:24px; text-align:center; font-size:17px; font-weight:500;">
        <?php echo htmlspecialchars($mensaje); ?>
      </div>
    <?php endif; ?>
    <?php if (count($clases) === 0): ?>
      <div style="background:#fff; padding:20px; border-radius:8px; text-align:center; border:1px solid #ccc;">No te has unido a ninguna clase.</div>
    <?php else: ?>
      <?php foreach ($clases as $clase): ?>
        <div class="clase">
          <div class="clase-header"><?= htmlspecialchars($clase['nombre']) ?> <span style="font-size:13px;opacity:0.7;">(<?= htmlspecialchars($clase['codigo']) ?>)</span></div>
          <div class="clase-body">
            <div>Profesor: <?= htmlspecialchars($clase['creador']) ?></div> 
          </div>
          <div class="clase-footer">
            <a href="clase.php?id=<?= $clase['idClases'] ?>" class="clase-btn">Entrar</a>
            <button class="clase-btn">Tareas</button>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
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
    const openBtn = document.getElementById('openJoinModal');
    const modal = document.getElementById('joinModal');
    const closeBtn = document.getElementById('closeJoinModal');
    const cancelBtn = document.getElementById('cancelJoin');
    openBtn.onclick = () => { modal.style.display = 'flex'; document.getElementById('codigoClase').focus(); };
    closeBtn.onclick = cancelBtn.onclick = () => { modal.style.display = 'none'; document.getElementById('joinClassForm').reset(); };
    window.onclick = function(event) {
      if (event.target === modal) { modal.style.display = 'none'; document.getElementById('joinClassForm').reset(); }
    };
    document.getElementById('joinClassForm').onsubmit = function(e) {
      // Permitir submit normal para recargar y mostrar mensajes PHP
    };
  </script>
</body>
</html>