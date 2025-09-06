<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'profesor') {
  header('Location: index.php');
  exit();
}
$usuario_id = $_SESSION['user_id'];
$nombre_profesor = $_SESSION['user_name'] ?? 'Profesor';
$correo_profesor = $_SESSION['user_email'] ?? '';
$clases = [];
$stmt = $con->prepare("SELECT DISTINCT nombre, codigo, idClases FROM clases WHERE Usuario_idUsuario = ?");
$stmt->bind_param("s", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $clases[] = $row;
}
$stmt->close();

// NUEVO: Obtener tareas entregadas con JOIN para mostrar nombre del estudiante y tarea
$tareas_entregadas = [];
$stmt = $con->prepare("
  SELECT 
    e.idEntrega, e.nota_obtenida, e.fecha_entrega, e.archivo_entrega, e.comentario_profesor, e.estado,
    t.titulo AS titulo_tarea, t.nota_maxima,
    i.nombre, i.apellido, i.curso
  FROM entrega e
  INNER JOIN tarea t ON e.Tarea_idTarea = t.idTarea
  INNER JOIN usuario u ON e.Usuario_idUsuario = u.idUsuario
  INNER JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion
  WHERE t.Clases_idClases IN (SELECT idClases FROM clases WHERE Usuario_idUsuario = ?)
  ORDER BY e.fecha_entrega DESC
");
$stmt->bind_param("s", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
  $tareas_entregadas[] = $row;
}
$stmt->close();

// Procesar devolución de nota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['devolver_nota'])) {
  $idEntrega = intval($_POST['id_entrega']);
  $nota = floatval($_POST['nota_obtenida']);
  $comentario = trim($_POST['comentario_profesor']);
  $stmt = $con->prepare("UPDATE entrega SET nota_obtenida=?, comentario_profesor=? WHERE idEntrega=?");
  $stmt->bind_param("dsi", $nota, $comentario, $idEntrega);
  $stmt->execute();
  $stmt->close();
  header("Location: ver_clases_profesor.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Materias del Profesor</title>
  <script src="https://code.jquery.com/jquery-3.6.3.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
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

    /* Estilos para el header */
    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 12px 24px;
      background-color: var(--blanco);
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
      letter-spacing: 1px;
      margin: 0 0 0 8px;
      transition: color var(--anim-fast), text-shadow var(--anim-fast);
    }
    .brand-title:hover {
      color: var(--guinda-hover);
      text-shadow: 0 2px 8px var(--azul-classroom);
    }
    .right-header {
      display: flex;
      align-items: center;
    }
    .profile {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: var(--azul-classroom);
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 18px;
      cursor: pointer;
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

    .encabezado {
      background: linear-gradient(90deg, var(--azul-classroom) 60%, var(--guinda-hover) 100%);
      color: var(--blanco);
      padding: 32px 0 24px 0;
      text-align: center;
      box-shadow: 0 4px 16px rgba(0,33,71,0.10);
      border-bottom: 2px solid var(--guinda-claro);
      animation: slideDownHeader var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      position: relative;
    }
    @keyframes slideDownHeader {
      from { transform: translateY(-40px); opacity: 0; }
      to { transform: none; opacity: 1; }
    }
    @keyframes fadeInText {
      from { opacity: 0; letter-spacing: 10px; }
      to { opacity: 1; letter-spacing: 1.5px; }
    }
    .encabezado h1 {
      font-size: 2.3rem;
      font-weight: 700;
      letter-spacing: 1.5px;
      margin: 0;
      text-shadow: 0 2px 8px var(--azul-classroom);
      transition: color var(--anim-fast), text-shadow var(--anim-fast);
      animation: fadeInText var(--anim-dur) ease;
    }
    .encabezado h1:hover {
      color: var(--guinda-claro);
      text-shadow: 0 4px 16px var(--guinda-claro);
    }

    .contenedor {
      padding: 40px 5vw 20px 5vw;
      max-width: 1200px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
      gap: 32px;
      animation: fadeInContainer var(--anim-dur) ease;
    }
    @keyframes fadeInContainer {
      from { opacity: 0; transform: translateY(40px); }
      to { opacity: 1; transform: none; }
    }

    .tarjeta {
      background: var(--blanco);
      border-radius: 16px;
      box-shadow: 0 4px 16px rgba(66,133,244,0.08);
      border: 2px solid var(--gris-borde);
      padding: 28px 24px 22px 24px;
      display: flex;
      flex-direction: column;
      min-height: 120px;
      position: relative;
      animation: popInCard var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: box-shadow var(--anim-fast), border var(--anim-fast), transform var(--anim-fast);
    }
    .tarjeta:hover {
      box-shadow: 0 8px 32px rgba(66,133,244,0.18);
      border: 2px solid var(--azul-classroom);
      transform: scale(1.03) translateY(-4px);
    }
    @keyframes popInCard {
      from { transform: scale(0.93); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }
    .tarjeta h3 {
      margin-top: 0;
      font-size: 1.3rem;
      color: var(--azul-classroom);
      font-weight: 600;
      letter-spacing: 1px;
      margin-bottom: 10px;
      transition: color var(--anim-fast), text-shadow var(--anim-fast);
    }
    .tarjeta h3:hover {
      color: var(--guinda-hover);
      text-shadow: 0 2px 8px var(--azul-classroom);
    }

    .tarjeta-footer {
      display: flex;
      gap: 12px;
      margin-top: 10px;
      flex-wrap: wrap;
    }

    .boton {
      display: inline-block;
      padding: 10px 22px;
      border: 2px solid var(--guinda-oscuro);
      color: var(--guinda-oscuro);
      background: linear-gradient(90deg, #fff 70%, var(--guinda-claro) 100%);
      text-decoration: none;
      border-radius: 8px;
      font-size: 1rem;
      font-weight: 500;
      box-shadow: 0 2px 8px rgba(66,133,244,0.10);
      transition: background var(--anim-fast), color var(--anim-fast), transform var(--anim-fast), box-shadow var(--anim-fast);
      animation: scaleInBtn var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
    }
    .boton:hover {
      background: linear-gradient(90deg, var(--guinda-claro) 70%, #fff 100%);
      color: #fff;
      transform: scale(1.09) translateY(-2px);
      box-shadow: 0 4px 16px rgba(218,165,32,0.18);
    }
    @keyframes scaleInBtn {
      from { transform: scale(0.7); opacity: 0; }
      to { transform: scale(1); opacity: 1; }
    }

    .boton-secundario {
      background: linear-gradient(90deg, #fff 70%, var(--azul-classroom) 100%);
      color: var(--azul-classroom);
      border: 2px solid var(--azul-classroom);
    }
    .boton-secundario:hover {
      background: linear-gradient(90deg, var(--azul-classroom) 70%, #fff 100%);
      color: #fff;
      border: 2px solid var(--azul-classroom);
    }

    .contenedor-volver {
      background: var(--blanco);
      padding: 30px;
      margin: 40px auto 24px auto;
      text-align: center;
      border-radius: 16px;
      width: 90%;
      max-width: 500px;
      border: 2px solid var(--guinda-oscuro);
      box-shadow: 0 4px 16px rgba(0,33,71,0.10);
      animation: popInCard var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: box-shadow var(--anim-fast), transform var(--anim-fast);
    }
    .contenedor-volver:hover {
      box-shadow: 0 8px 32px rgba(0,33,71,0.18);
      transform: scale(1.03) translateY(-4px);
    }
    .boton-volver {
      display: inline-block;
      padding: 16px 32px;
      background: linear-gradient(90deg, var(--guinda-oscuro) 70%, var(--guinda-claro) 100%);
      color: #fff;
      text-decoration: none;
      border-radius: 10px;
      font-weight: bold;
      font-size: 18px;
      border: none;
      cursor: pointer;
      box-shadow: 0 2px 8px rgba(0,33,71,0.10);
      transition: background var(--anim-fast), transform var(--anim-fast), box-shadow var(--anim-fast);
    }
    .boton-volver:hover {
      background: linear-gradient(90deg, var(--guinda-claro) 70%, var(--guinda-oscuro) 100%);
      color: #fff;
      transform: scale(1.09) translateY(-2px);
      box-shadow: 0 6px 18px rgba(218,165,32,0.18);
    }

    /* Mensaje cuando no hay clases */
    .sin-clases {
      background: var(--blanco);
      padding: 28px;
      border-radius: 16px;
      text-align: center;
      border: 2px solid var(--gris-borde);
      font-size: 1.1rem;
      font-weight: 500;
      color: var(--azul-classroom);
      box-shadow: 0 2px 8px rgba(66,133,244,0.10);
      margin: 20px 0;
      animation: fadeInMsg var(--anim-dur) cubic-bezier(.5,1.5,.5,1);
      transition: background var(--anim-fast), color var(--anim-fast), box-shadow var(--anim-fast);
    }
    @keyframes fadeInMsg {
      from { opacity: 0; transform: translateY(-20px); }
      to { opacity: 1; transform: none; }
    }
    .sin-clases p {
      font-size: 1.1rem;
      color: var(--azul-classroom);
      margin: 0;
    }

    @media (max-width: 900px) {
      .encabezado h1 {
        font-size: 1.8rem;
      }
      .contenedor {
        padding: 20px 15px;
      }
      .tarjeta {
        padding: 15px;
      }
      header {
        padding: 12px 15px;
      }
    }
  </style>
</head>
<body>

  <!-- Barra de navegación -->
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
  
  <main>
    <div class="encabezado">
      <h1>Mis Materias</h1>
    </div>

    <div class="contenedor">
      <?php if (count($clases) === 0): ?>
        <div class="sin-clases">
          <p>No tienes clases registradas.</p>
        </div>
      <?php else: ?>
        <?php foreach ($clases as $clase): ?>
          <div class="tarjeta">
            <h3><?= htmlspecialchars($clase['nombre']) ?> <span style="font-size:0.95rem;opacity:0.7;">(<?= htmlspecialchars($clase['codigo']) ?>)</span></h3>
            <div class="tarjeta-footer">
              <a href="clase_profesor.php?id=<?= $clase['idClases'] ?>" class="boton">Entrar</a>
              <a href="ver_clases_profesor.php" class="boton boton-secundario">Clases</a>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- NUEVO: Tareas Entregadas -->
    <div class="contenedor" style="margin-top:40px;">
      <div class="tarjeta" style="grid-column:1/-1;">
        <h3 style="color:#34a853;">Tareas Entregadas</h3>
        <?php if (empty($tareas_entregadas)): ?>
          <p style="color:#888;">No hay tareas entregadas aún.</p>
        <?php else: ?>
          <div style="overflow-x:auto;">
          <table style="width:100%;border-collapse:collapse;">
            <thead>
              <tr style="background:#f8fafc;">
                <th style="padding:8px 6px;">Tarea</th>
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
              <?php foreach ($tareas_entregadas as $ent): ?>
                <tr style="border-bottom:1px solid #e0e0e0;">
                  <td><?= htmlspecialchars($ent['titulo_tarea']) ?></td>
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
                      <input type="number" name="nota_obtenida" value="<?= htmlspecialchars($ent['nota_obtenida']) ?>" min="0" max="<?= htmlspecialchars($ent['nota_maxima']) ?>" step="0.01" style="width:60px;padding:3px 6px;border-radius:5px;border:1px solid #ccc;">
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

    <div class="contenedor-volver">
      <a href="panelProfesor.php" class="boton-volver">Volver al Panel del Profesor</a>
    </div>
  </main>
</body>
</html>