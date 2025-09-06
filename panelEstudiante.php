<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>MI AULA VIRTUAL</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color:rgb(12, 25, 144);
            margin: 0;
            padding: 20px;
            color: #000000;
            min-height: 100vh;
        }
        .main-container {
            display: flex;
            flex-direction: column;
            max-width: 800px;
            margin: 0 auto;
            gap: 15px;
        }
        .header-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: box-shadow 0.3s ease;
        }
        .header-container:hover {
            box-shadow: 0 6px 12px rgba(0,0,0,0.3);
        }
        .header-title {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header-title img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }
        .profesor-container {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .profesor-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            transition: transform 0.3s ease;
        }
        .profesor-icon:hover {
            transform: scale(1.1) rotate(10deg);
            cursor: pointer;
        }
        .profesor-info {
            text-align: right;
        }
        .profesor-name {
            font-style: italic;
        }
        .content-row {
            display: flex;
            gap: 15px;
        }
        .student-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            padding: 20px;
            flex: 1;
            transition: box-shadow 0.3s ease, transform 0.3s ease;
        }
        .student-container:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.3);
            transform: translateY(-5px);
            cursor: pointer;
        }
        #content-container {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            padding: 20px;
            flex: 2;
            transition: box-shadow 0.3s ease;
        }
        #content-container:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.3);
        }
        .subjects-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            grid-template-rows: repeat(2, 1fr);
            gap: 15px;
        }
        .subject-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: box-shadow 0.3s ease, transform 0.3s ease;
        }
        .subject-item:hover {
            box-shadow: 0 8px 16px rgba(0,0,0,0.3);
            transform: translateY(-5px);
            cursor: pointer;
        }
        h1 {
            color: #000000;
            font-size: 24px;
            margin: 0;
        }
        h2 {
            color: #000000;
            font-size: 18px;
            margin-top: 0;
            margin-bottom: 10px;
        }
        .student-name {
            font-style: italic;
            margin: 0;
            color: #000000;
        }
        .subject {
            font-weight: bold;
            margin-bottom: 10px;
            color: #000000;
        }
        .subject-icon {
            width: 50px;
            height: 50px;
            margin-bottom: 10px;
            transition: transform 0.3s ease;
        }
        .subject-icon:hover {
            transform: scale(1.1) rotate(10deg);
            cursor: pointer;
        }
        .menu-container {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .menu-button {
            color: #000000;
            text-decoration: none;
            font-weight: bold;
            background-color: white;
            padding: 10px 20px;
            border: 1px solid #000000;
            border-radius: 20px;
            text-align: center;
            width: 120px;
            transition: background-color 0.3s ease, color 0.3s ease, transform 0.3s ease;
        }
        .menu-button:hover {
            background-color:rgb(12, 96, 144);
            color: white;
            transform: scale(1.05);
            cursor: pointer;
        }
        .student-images {
            margin-top: 15px;
        }
        .student-images img {
            display: block;
            margin: 10px auto;
            max-width: 80%;
            height: auto;
            border-radius: 10px;
            transition: transform 0.3s ease;
        }
        .student-images img:hover {
            transform: scale(1.1) rotate(3deg);
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="header-container">
            <div class="header-title">
                <h1>MI AULA VIRTUAL</h1>
            </div>
            <div class="profesor-container">
                <img src="images/profesor.png" alt="Icono profesor" class="profesor-icon" />
                <div class="profesor-info">
                    <p><strong>Profesor</strong></p>
                    <p class="profesor-name">nombre del profesor</p>
                </div>
            </div>
        </div>

        <div class="content-row">
            <div class="student-container">
                <h2>ESTUDIANTE</h2>
                <p class="student-name">nombre del estudiante</p>
                <div class="student-images">
                    <img src="images/estudiante.png" alt="Imagen 1 del estudiante" />
                    <img src="images/gmail.png" alt="Imagen 2 del estudiante" />
                </div>
            </div>

            <div id="content-container">
                <div class="subjects-grid">
                    <div class="subject-item">
                        <img src="images/matematicas.png" alt="Matemáticas" class="subject-icon" />
                        <p class="subject">Matemáticas</p>
                    </div>
                    <div class="subject-item">
                        <img src="images/sociales.png" alt="Sociales" class="subject-icon" />
                        <p class="subject">Sociales</p>
                    </div>
                    <div class="subject-item">
                        <img src="images/ingles.png" alt="Inglés" class="subject-icon" />
                        <p class="subject">Inglés</p>
                    </div>
                    <div class="subject-item">
                        <img src="images/quimica.png" alt="Química" class="subject-icon" />
                        <p class="subject">Química</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="menu-container">
            <a href="index.php" class="menu-button">Página principal</a>
            <a href="classroom.php" class="menu-button">Ver Clases</a>
            <a href="unirse.php" class="menu-button">Unirse Clase</a>
        </div>
    </div>
</body>
</html>
