<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar</title>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.3/dist/jquery.validate.min.js"></script>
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
      --texto: #333;
    }
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: var(--fondo);
      margin: 0;
      padding: 20px;
      line-height: 1.6;
      color: var(--texto);
    }
    .container {
      max-width: 600px;
      margin: 0 auto;
      background-color: var(--blanco);
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
      padding: 30px;
      border: 2px solid var(--borde);
    }
    h1 {
      color: var(--guinda-oscuro);
      border-bottom: 2px solid var(--guinda-oscuro);
      padding-bottom: 10px;
      margin-top: 0;
      text-align: center;
    }
    .form-group {
      margin-bottom: 20px;
    }
    label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: var(--guinda-oscuro);
    }
    input[type="text"] {
      width: 100%;
      padding: 12px;
      border: 1px solid #ddd;
      border-radius: 8px;
      font-size: 16px;
      box-sizing: border-box;
      background-color: var(--blanco);
      transition: border-color 0.3s, box-shadow 0.3s;
    }
    input[type="text"]:focus {
      border-color: var(--guinda-claro);
      box-shadow: 0 0 0 3px rgba(139, 13, 42, 0.2);
      outline: none;
    }
    .button-group {
      display: flex;
      justify-content: space-between;
      margin-top: 30px;
      gap: 15px;
    }
    button {
      padding: 12px 20px;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      flex: 1;
    }
    .btn-primary {
      background-color: var(--guinda-claro);
      color: var(--blanco);
    }
    .btn-primary:hover {
      background-color: var(--guinda-hover);
    }
    .btn-secondary {
      background-color: var(--guinda-oscuro);
      color: var(--blanco);
    }
    .btn-secondary:hover {
      background-color: var(--guinda-claro);
    }
    .btn-danger {
      background-color: var(--error);
      color: var(--blanco);
    }
    .btn-danger:hover {
      background-color: #c82333;
    }
    .instructions {
      font-size: 14px;
      color: #5f6368;
      margin-top: 30px;
      padding-top: 15px;
      border-top: 1px solid #e0e0e0;
    }
    .error {
      color: var(--error);
      font-size: 13px;
      margin-top: 5px;
    }
    input.error {
      border-color: var(--error);
    }
  </style>
</head>
<body>
  <div class="container">
    <h1>Editar Clase</h1>
    <?php
    require_once 'db.php';
    session_start();
    $error = '';
    $success = '';
    // Validar sesión
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit();
    }
    $usuario_id = $_SESSION['user_id'];
    // Obtener ID de clase por GET
    $idClase = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($idClase <= 0) {
        $error = 'ID de clase inválido.';
    } else {
        // Obtener datos actuales de la clase
        $stmt = $con->prepare("SELECT nombre, codigo FROM clases WHERE idClases = ? AND Usuario_idUsuario = ? LIMIT 1");
        $stmt->bind_param("is", $idClase, $usuario_id);
        $stmt->execute();
        $stmt->bind_result($nombreClase, $codigoClase);
        if (!$stmt->fetch()) {
            $error = 'Clase no encontrada o no tienes permisos.';
        }
        $stmt->close();
    }
    // Procesar edición
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
        $nuevoNombre = trim($_POST['nombreclase'] ?? '');
        $nuevoCodigo = trim($_POST['codigo'] ?? '');
        if (empty($nuevoNombre) || empty($nuevoCodigo)) {
            $error = 'Todos los campos son obligatorios.';
        } else {
            $stmt = $con->prepare("UPDATE clases SET nombre = ?, codigo = ? WHERE idClases = ? AND Usuario_idUsuario = ?");
            $stmt->bind_param("ssis", $nuevoNombre, $nuevoCodigo, $idClase, $usuario_id);
            if ($stmt->execute()) {
                header('Location: CrearClase.php?success=1');
                exit();
            } else {
                $error = 'Error al actualizar la clase: ' . $con->error;
            }
            $stmt->close();
        }
    }
    ?>
    <?php if (!empty($error)): ?>
      <div class="error" style="margin-bottom:15px;text-align:center;"> <?= htmlspecialchars($error) ?> </div>
    <?php endif; ?>
    <?php if (!empty($success)): ?>
      <div style="color:var(--exito);font-weight:bold;margin-bottom:15px;text-align:center;"> <?= htmlspecialchars($success) ?> </div>
    <?php endif; ?>
    <form id="formClase" method="POST" action="">
      <div class="form-group">
        <label for="nombreclase">Editar Nombre de la clase</label>
        <input type="text" name="nombreclase" id="nombreclase" placeholder="Ej: Matemáticas 6to B" value="<?= isset($nombreClase) ? htmlspecialchars($nombreClase) : '' ?>">
      </div>
      <div class="form-group">
        <label for="codigo">Código de la clase</label>
        <input type="text" name="codigo" id="codigo" placeholder="Ej: mat6b2023" value="<?= isset($codigoClase) ? htmlspecialchars($codigoClase) : '' ?>">
      </div>
      <div class="button-group">
        <button type="submit" class="btn-primary">Guardar</button>
        <button type="reset" class="btn-secondary">Limpiar</button>
        <button type="button" class="btn-danger" onclick="window.location.href='CrearClase.php'">Cancelar</button>
      </div>
    </form>
    <div class="instructions">
      <p><strong>Instrucciones:</strong></p>
      <ul>
        <li>El código debe contener 5-8 letras o números</li>
        <li>No uses espacios ni símbolos especiales</li>
        <li>Todos los campos son obligatorios</li>
      </ul>
    </div>
  </div>
  <script>
    $(document).ready(function() {
      $("#formClase").validate({
        rules: {
          nombreclase: { required: true, minlength: 3, maxlength: 30 },
          codigo: { required: true, minlength: 4, maxlength: 10 },
          curso: { required: true, minlength: 3 },
          profesor: { required: true, minlength: 5 }
        },
        messages: {
          nombreclase: {
            required: "Este campo es obligatorio",
            minlength: "Mínimo 3 caracteres",
            maxlength: "Máximo 30 caracteres"
          },
          codigo: {
            required: "Este campo es obligatorio",
            minlength: "Mínimo 4 caracteres",
            maxlength: "Máximo 10 caracteres"
          },
          curso: {
            required: "Este campo es obligatorio",
            minlength: "Mínimo 3 caracteres"
          },
          profesor: {
            required: "Este campo es obligatorio",
            minlength: "Mínimo 5 caracteres"
          }
        },
        errorElement: "div",
        errorClass: "error",
        validClass: "valid",
        errorPlacement: function(error, element) {
          error.insertAfter(element);
        }
      });
    });
  </script>
</body>
</html>
