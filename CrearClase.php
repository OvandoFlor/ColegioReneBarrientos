<?php
session_start();
$error = '';
$success = '';
require_once 'db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
$usuario_id = $_SESSION['user_id'];
$creador = '';
// Obtener nombre y apellido reales del usuario logueado
override_creador:
$stmt = $con->prepare("SELECT i.nombre, i.apellido FROM usuario u JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion WHERE u.idUsuario = ? LIMIT 1");
$stmt->bind_param("s", $usuario_id);
$stmt->execute();
$stmt->bind_result($nombre_creador, $apellido_creador);
if ($stmt->fetch()) {
    $creador = $nombre_creador . ' ' . $apellido_creador;
}
$stmt->close();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombreClase = trim($_POST['nombreClase'] ?? '');
    $codigo = trim($_POST['codigo'] ?? '');
    if (empty($nombreClase) || empty($codigo)) {
        $error = 'Todos los campos son obligatorios.';
    } else {
        $stmt = $con->prepare("INSERT INTO clases (nombre, codigo, creador, Usuario_idUsuario) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nombreClase, $codigo, $creador, $usuario_id);
        if ($stmt->execute()) {
            $success = '¡Clase creada exitosamente!';
        } else {
            $error = 'Error al crear la clase: ' . $con->error;
        }
        $stmt->close();
    }
}
// Obtener clases creadas por el profesor actual
$clases_creadas = [];
$stmt = $con->prepare("SELECT idClases, nombre, codigo FROM clases WHERE Usuario_idUsuario = ? ORDER BY idClases DESC");
$stmt->bind_param("s", $usuario_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $clases_creadas[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Nueva Clase</title>
    <script src="https://code.jquery.com/jquery-3.6.0.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.19.3/dist/jquery.validate.js"></script>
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
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            background-color: var(--fondo);
            color: var(--texto);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .contenedor-formulario {
            background-color: var(--blanco);
            padding: 30px;
            border: 2px solid var(--borde);
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 400px;
        }

        h1 {
            text-align: center;
            color: var(--guinda-oscuro);
            margin-bottom: 25px;
            font-size: 28px;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: 600;
            color: var(--guinda-oscuro);
        }

        input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            font-size: 16px;
            margin-top: 8px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: var(--blanco);
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        input[type="text"]:focus {
            border-color: var(--guinda-claro);
            box-shadow: 0 0 0 3px rgba(139, 13, 42, 0.2);
            outline: none;
        }

        .botones {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            gap: 15px;
        }

        button {
            padding: 12px 20px;
            font-size: 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            flex: 1;
        }

        .crear {
            background-color: var(--exito);
            color: var(--blanco);
        }

        .crear:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }

        .borrar {
            background-color: var(--error);
            color: var(--blanco);
        }

        .borrar:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        .volver {
            background-color: var(--guinda-claro);
            color: var(--blanco);
        }

        .volver:hover {
            background-color: var(--guinda-hover);
            color: var(--blanco);
            transform: translateY(-2px);
        }

        .editar-mas {
            background-color: var(--guinda-oscuro);
            color: var(--blanco);
        }

        .editar-mas:hover {
            background-color: var(--guinda-claro);
            color: var(--blanco);
            transform: translateY(-2px);
        }

        .error {
            color: var(--error);
            font-size: 14px;
            margin-top: 5px;
            display: block;
        }

        input.error {
            border-color: var(--error);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 16px;
            background: #fff;
            box-shadow: 0 2px 8px rgba(88, 2, 9, 0.07);
        }

        th, td {
            padding: 10px 6px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: var(--guinda-claro);
            color: #fff;
        }

        tr:hover {
            background: #f1f1f1;
        }
    </style>
</head>
<body>
    <div class="contenedor-formulario">
        <?php if (!empty($error)): ?>
            <div style="color: #dc3545; font-weight: bold; margin-bottom: 15px; text-align:center;"> <?= htmlspecialchars($error) ?> </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div style="color: #28a745; font-weight: bold; margin-bottom: 15px; text-align:center;"> <?= htmlspecialchars($success) ?> </div>
        <?php endif; ?>
        <form id="formClase" method="POST" autocomplete="off">
            <h1>Crear Clase</h1>
            <label for="nombreClase">Nombre Clase:</label>
            <input type="text" id="nombreClase" name="nombreClase" placeholder="Ej: Matemáticas Avanzadas">
            <label for="codigo">Código:</label>
            <input type="text" id="codigo" name="codigo" placeholder="Ej: MAT2023">
            <div class="botones">
                <button type="submit" class="crear">Crear Clase</button>
                <button type="reset" class="borrar">Limpiar</button>
                <button type="button" class="volver" onclick="window.location.href='panelProfesor.php'">Volver</button>
            </div>
        </form>
        <?php if (count($clases_creadas) > 0): ?>
        <h2 style="text-align:center;color:var(--guinda-oscuro);margin-top:32px;">Tus Clases Creadas</h2>
        <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Nombre</th>
                    <th>Código</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clases_creadas as $clase): ?>
                <tr>
                    <td> <?= htmlspecialchars($clase['nombre']) ?> </td>
                    <td> <?= htmlspecialchars($clase['codigo']) ?> </td>
                    <td style="text-align:center;">
                        <button class="editar-mas" style="padding:7px 16px;font-size:15px;" onclick="window.location.href='Editar.php?id=<?= $clase['idClases'] ?>'">Editar</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </div>

    <script>  
        $(document).ready(function() {
            $("#formClase").validate({
                rules: {
                    nombreClase: {
                        required: true,
                        minlength: 3,
                        maxlength: 30
                    },
                    codigo: {
                        required: true,
                        minlength: 4,
                        maxlength: 10
                    },
                    profesor: {
                        required: true,
                        minlength: 5
                    }
                },
                messages: {
                    nombreClase: {
                        required: "El nombre de la clase es obligatorio.",
                        minlength: "Debe tener al menos 3 caracteres.",
                        maxlength: "No debe exceder los 30 caracteres."
                    },
                    codigo: {
                        required: "El código es obligatorio.",
                        minlength: "Debe tener al menos 4 caracteres.",
                        maxlength: "No debe exceder los 10 caracteres."
                    },
                    profesor: {
                        required: "El nombre del profesor es obligatorio.",
                        minlength: "Debe tener al menos 5 caracteres."
                    }
                },
                errorElement: "span",
                errorClass: "error",
                highlight: function(element, errorClass) {
                    $(element).addClass(errorClass);
                },
                unhighlight: function(element, errorClass) {
                    $(element).removeClass(errorClass);
                }
            });
        });
    </script>
</body>
</html>