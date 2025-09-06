<?php
session_start();
require_once 'db.php';

function generarID($rol) {
    $prefix = ($rol == 'profesor') ? 'PROF' : 'EST';
    return $prefix . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

$error = '';
$success = '';
$formulario_activo = 'login';

// Procesar Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $formulario_activo = 'login';
    $nombre = trim($_POST['nombre']);
    $contrasena = $_POST['contrasena'];
    
    if (empty($nombre) || empty($contrasena)) {
        $error = "Por favor ingrese su nombre y contraseña";
    } else {
        // Buscar por nombre en la tabla informacion
        $stmt = $con->prepare("SELECT u.idUsuario, u.contrasena, u.rol, u.bloqueado, 
                              i.nombre, i.apellido, i.curso 
                              FROM usuario u 
                              JOIN informacion i ON u.Informacion_idInformacion = i.idInformacion 
                              WHERE i.nombre = ?");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($contrasena, $user['contrasena'])) {
                if ($user['bloqueado'] == 1) {
                    $error = "Su cuenta está bloqueada. Contacte al administrador.";
                } else {
                    $_SESSION['user_id'] = $user['idUsuario'];
                    $_SESSION['user_name'] = $user['nombre'] . ' ' . $user['apellido'];
                    $_SESSION['user_role'] = $user['rol'];
                    $_SESSION['user_curso'] = $user['curso'];
                    
                    if ($user['rol'] == 'admin') {
                        header("Location: admin_panel.php");
                    } elseif ($user['rol'] == 'profesor') {
                        header("Location: panelProfesor.php");
                    } else {
                        header("Location: panelEstudiante.php");
                    }
                    exit();
                }
            } else {
                $error = "Credenciales incorrectas";
            }
        } else {
            $error = "Usuario no encontrado";
        }
        $stmt->close();
    }
}

// Procesar Registro - Versión mejorada
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $formulario_activo = 'register';
    
    // Recoger todas las variables del formulario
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
    
    // Validaciones
    if (empty($nombre) || empty($apellido) || empty($ci) || empty($contrasena)) {
        $error = "Todos los campos marcados con * son obligatorios";
    } elseif ($contrasena !== $confirm_contrasena) {
        $error = "Las contraseñas no coinciden";
    } elseif (strlen($contrasena) < 8) {
        $error = "La contraseña debe tener al menos 8 caracteres";
    } else {
        // Iniciar transacción
        $con->begin_transaction();
        
        try {
            // Verificar si el CI ya existe
            $stmt = $con->prepare("SELECT idInformacion FROM informacion WHERE CI = ?");
            $stmt->bind_param("s", $ci);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                throw new Exception("El número de CI ya está registrado");
            }
            
            // Insertar información personal
            $stmt = $con->prepare("INSERT INTO informacion 
                                  (nombre, apellido, direccion, telefono, curso, CI, Rude, Fecha_Nacimiento) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $nombre, $apellido, $direccion, $telefono, 
                             $curso, $ci, $rude, $fecha_nacimiento);
            
            if (!$stmt->execute()) {
                throw new Exception("Error al registrar la información personal: " . $con->error);
            }
            
            $idInformacion = $con->insert_id;
            $idUsuario = generarID($rol);
            $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);
            
            // Insertar usuario
            $stmt = $con->prepare("INSERT INTO usuario 
                                  (idUsuario, contrasena, rol, bloqueado, Informacion_idInformacion) 
                                  VALUES (?, ?, ?, 0, ?)");
            $stmt->bind_param("sssi", $idUsuario, $contrasena_hash, $rol, $idInformacion);
            
            if (!$stmt->execute()) {
                throw new Exception("Error al crear el usuario: " . $con->error);
            }
            
            // Verificar que realmente se insertó
            if ($con->affected_rows === 0) {
                throw new Exception("No se pudo crear el usuario (ninguna fila afectada)");
            }
            
            // Todo correcto, confirmar transacción
            $con->commit();
            
            $success = "¡Registro exitoso! Tu ID de usuario es: <strong>$idUsuario</strong>";
            $formulario_activo = 'login';
            
        } catch (Exception $e) {
            // Algo falló, revertir transacción
            $con->rollback();
            $error = $e->getMessage();
        }
        
        if ($stmt) $stmt->close();
    }
}
$con = new mysqli($host, $user, '', $nombrebase, $port);
?>