<?php
session_start();
require_once 'db.php';
$mensaje = '';
$mensaje_tipo = '';
$codigo_ingresado = '';
// Verificar que el usuario esté logueado
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
$usuario_id = $_SESSION['user_id'];
// Verificar que el usuario sea estudiante en la tabla usuario
$stmt_rol = $con->prepare('SELECT rol FROM usuario WHERE idUsuario = ?');
$stmt_rol->bind_param('i', $usuario_id);
$stmt_rol->execute();
$result_rol = $stmt_rol->get_result();
if (!$row_rol = $result_rol->fetch_assoc() || $row_rol['rol'] !== 'estudiante') {
    header('Location: index.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['codigo'])) {
    $codigo = trim($_POST['codigo']);
    $codigo_ingresado = htmlspecialchars($codigo);
    if ($codigo === '') {
        $mensaje = 'El código de clase no puede estar vacío.';
        $mensaje_tipo = 'error';
    } else {
        // Buscar clase por código y obtener idClases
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
                if ($stmt3 === false) {
                    $mensaje = 'Error al preparar la consulta: ' . $con->error;
                    $mensaje_tipo = 'error';
                } else {
                    $stmt3->bind_param('ii', $usuario_id, $idClase);
                    if ($stmt3->execute()) {
                        header('Location: panelEstudiante.php?joined=1');
                        exit();
                    } else {
                        $mensaje = 'Error al unirse a la clase: ' . $stmt3->error;
                        $mensaje_tipo = 'error';
                    }
                }
            }
        } else {
            $mensaje = 'No existe una clase con ese código.';
            $mensaje_tipo = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unirse a Clase</title>
    <script src="https://code.jquery.com/jquery-3.6.3.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #e3f2fd; /* azul claro */
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #0d47a1;
        }

        .ventana {
            background-color: #ffffff;
            padding: 32px;
            width: 350px;
            border: 2px solid #1976d2;
            border-radius: 10px;
            color: #0d47a1;
        }

        h3 {
            margin-top: 0;
            font-size: 24px;
            text-align: center;
            color: #1565c0;
        }

        label {
            color: #1565c0;
            font-weight: bold;
        }

        input {
            width: 100%;
            margin-top: 8px;
            padding: 10px;
            border: 1.5px solid #90caf9;
            border-radius: 6px;
            font-size: 15px;
            color: #0d47a1;
            background: #e3f2fd;
        }

        input:focus {
            border-color: #1976d2;
            outline: none;
        }

        .texto-ayuda {
            color: #1976d2;
            font-size: 13px;
            margin-top: 16px;
            background-color: #e3f2fd;
            padding: 10px;
            border-radius: 6px;
            border-left: 3px solid #1976d2;
        }

        .texto-ayuda ul {
            padding-left: 18px;
            margin: 8px 0 0 0;
        }

        .texto-ayuda li {
            margin-bottom: 5px;
        }

        .error {
            color: #fff;
            background-color: #1976d2;
            padding: 10px;
            border-radius: 6px;
            margin-top: 16px;
            font-size: 13px;
            display: none;
        }

        .acciones {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-top: 22px;
        }

        .acciones button {
            flex: 1;
            padding: 10px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            border: none;
        }

        .btn-cancelar {
            background-color: #bbdefb;
            color: #1565c0;
            border: 1.5px solid #1976d2;
        }

        .btn-unirse { 
            background-color: #1976d2;
            color: white;
        }

        .success {
            color: #388e3c;
            font-size: 13px;
            margin-top: 5px;
            display: block;
        }
    </style>
</head>
<body>
    <form action="" method="post" id="joinForm">
        <div class="ventana">
            <div id="form-clase">
                <h3>Unirse a clase</h3>
                <?php if ($mensaje): ?>
                <div style="background:<?php echo $mensaje_tipo==='exito'?'#e6f9ed':'#ffe6e6'; ?>; color:<?php echo $mensaje_tipo==='exito'?'#20734d':'#a94442'; ?>; border:1.5px solid <?php echo $mensaje_tipo==='exito'?'#34a853':'#ea4335'; ?>; padding:16px; border-radius:8px; margin-bottom:24px; text-align:center; font-size:17px; font-weight:500;">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
                <?php endif; ?>

                <label for="codigo">Código de clase:</label>
                <input type="text" name="codigo" id="codigo" placeholder="Ej: abc123" required maxlength="12" autocomplete="off" value="<?php echo $codigo_ingresado; ?>">

                <div class="texto-ayuda">
                    <strong>Requisitos para unirse:</strong>
                    <ul>
                        <li>Usa una cuenta autorizada</li>
                        <li>Código con 5-12 letras o números</li>
                        <li>No uses espacios ni símbolos especiales</li>
                    </ul>
                </div>

                <p id="error" class="error"></p>

                <div class="acciones">
                    <button type="button" class="btn-cancelar" onclick="cancelar()">Cancelar</button>
                    <button type="button" class="btn-unirse" onclick="unirse()">Unirse a clase</button>
                </div>
            </div>
        </div>
    </form>

    <script>
        // Validación del formulario
        $("#joinForm").validate({
            rules: {
                codigo: {
                    required: true,
                    maxlength: 12,
                    minlength: 5,
                    alphanumeric: true
                }
            },
            messages: {
                codigo: {
                    required: "El código de clase es requerido",
                    maxlength: "El código debe tener máximo 12 caracteres",
                    minlength: "El código debe tener al menos 5 caracteres",
                    alphanumeric: "Solo letras y números permitidos"
                }
            },
            errorElement: "div",
            errorClass: "error",
            errorPlacement: function(error, element) {
                error.insertAfter(element);
                $("#error").hide();
            },
            success: function(label) {
                label.text("✓ Correcto").addClass("success");
            }
        });

        // Método personalizado para validar alfanumérico
        $.validator.addMethod("alphanumeric", function(value, element) {
            return this.optional(element) || /^[a-zA-Z0-9]+$/.test(value);
        }, "Solo letras y números permitidos");

        // Función para cancelar
        function cancelar() {
            window.location.href = "panelEstudiante.php";
        }

        // Función para unirse
        function unirse() {
            if ($("#joinForm").valid()) {
                $("#error")
                    .text("Verificando datos...")
                    .css("background-color", "#4CAF50")
                    .fadeIn();
                setTimeout(function() {
                    $("#joinForm").submit();
                }, 1000);
            } else {
                $("#error")
                    .text("Por favor corrige los errores en el formulario")
                    .css("background-color", "#D32F2F")
                    .fadeIn();
            }
        }
    </script>
</body>
</html>