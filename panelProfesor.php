<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel Profesor</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color:rgb(14, 12, 144);
      margin: 20px;
      text-align: center;
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
    }

    h1 {
      color: white;
      margin: 0;
      flex-grow: 1;
      text-align: left;
      display: inline-block;
      animation: sway 4s ease-in-out infinite;
    }

    .profile-img {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      object-fit: cover;
      border: 3px solid #FFC300;
      transition: transform 0.3s ease;
      cursor: pointer;
    }

    .profile-img:hover {
      transform: scale(1.1) rotate(10deg);
    }

    p {
      color: white;
      margin-top: 0;
      margin-bottom: 20px;
      text-align: left;
    }

    h2 {
      color: black;
      text-align: center;
    }

    ul {
      list-style-type: none;
      padding-left: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    li {
      margin-bottom: 15px;
      color: black;
      display: flex;
      align-items: center;
      text-align: left;
      width: fit-content;
      transition: transform 0.3s ease;
      cursor: default;
    }

    li:hover {
      transform: translateX(8px);
    }

    .contenedor {
      display: flex;
      gap: 40px;
      margin-bottom: 30px;
      justify-content: center;
    }

    .seccion {
      background-color: white;
      padding: 20px;
      border-radius: 8px;
      flex: 1;
      max-width: 400px;
      display: flex;
      flex-direction: column;
      align-items: center;
      animation: floatMove 6s ease-in-out infinite;
      transition: box-shadow 0.3s ease, transform 0.3s ease;
      cursor: pointer;
    }

    .seccion:hover {
      transform: translateY(-15px) scale(1.1);
      box-shadow: 0 12px 25px rgba(0,0,0,0.3);
    }

    .icono {
      width: 32px;
      height: 32px;
      margin-right: 15px;
      transition: transform 0.3s ease;
      cursor: pointer;
    }

    .icono:hover {
      transform: scale(1.2) rotate(15deg);
    }

    .botones {
      display: flex;
      justify-content: center;
      gap: 15px;
      margin-top: 20px;
    }

    .boton {
      background-color: #FFC300;
      color: black;
      border: none;
      padding: 12px 18px;
      border-radius: 5px;
      font-weight: bold;
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 8px;
      transition: background-color 0.3s ease, transform 0.3s ease;
      font-size: 16px;
      text-decoration: none;
    }

    .boton:hover {
      background-color: #FFD700;
      transform: scale(1.1);
    }

    .boton-icono {
      width: 24px;
      height: 24px;
    }

  </style>
</head>
<body>
  <div class="header">
    <h1>PANEL CONTROL PROFESOR</h1>
    <img src="images/profesor.png" class="profile-img" alt="Foto del profesor" />
  </div>
  <p>Nombre del profesor</p>

  <div class="contenedor">
    <div class="seccion">
      <h2>Cursos activos</h2>
      <ul>
        <li><img src="images/quimica2.png" class="icono" alt="Química" />Química</li>
        <li><img src="images/literatura.png" class="icono" alt="Literatura" />Literatura</li>
        <li><img src="images/fisica.png" class="icono" alt="Física" />Física</li>
      </ul>
    </div>

    <div class="seccion">
      <h2>NOTIFICACIONES</h2>
      <ul>
        <li><img src="images/tarea.png" class="icono" alt="Tarea" />Un estudiante entregó<br>una tarea</li>
        <li><img src="images/escuela.png" class="icono" alt="Nuevo" />Un estudiante nuevo<br>ingresó a la clase</li>
        <li><img src="images/comentario.png" class="icono" alt="Comentario" />Un estudiante publicó<br>un comentario en la clase</li>
      </ul>
    </div>
  </div>

  <div class="botones">
    <a href="index.php" class="boton">
      <img src="images/mas.png" class="boton-icono" alt="+" />
      Página principal
    </a>

    <a href="CrearClase.php" class="boton">
      <img src="images/mas.png" class="boton-icono" alt="+" />
      Crear nueva clase
    </a>

    <a href="ver_clases_profesor.php" class="boton">
      <img src="images/mas.png" class="boton-icono" alt="+" />
      Ver clases
    </a>
  </div>
</body>
</html>