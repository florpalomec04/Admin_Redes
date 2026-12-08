
<?php
session_start();

// ================================================
// 1. VERIFICAR SESIÓN
// ================================================

if (!isset($_SESSION["id"])) {
    header("Location: ../login.php");
    exit;
}

// ================================================
// 2. OBTENER INFORMACIÓN DEL USUARIO
// ================================================

$rol = $_SESSION["rol"] ?? "";
$nombre = $_SESSION["nombre"] ?? "";
$apellidos = $_SESSION["apellidos"] ?? "";

// Esta vista corresponde al administrador
if ($rol !== "administrador") {
    header("Location: ../login.php");
    exit;
}

// Nombre completo del usuario que inició sesión
$nombreCompleto = trim($nombre . " " . $apellidos);

// Si no hay nombre registrado en la sesión
if ($nombreCompleto === "") {
    $nombreCompleto = "Usuario";
}

// Función para mostrar texto de forma segura
function limpiar($dato) {
    return htmlspecialchars(
        (string)$dato,
        ENT_QUOTES,
        "UTF-8"
    );
}

// ================================================
// 3. TEMAS Y COMPETENCIAS
// ================================================

$temas = [
    [
        "id" => 1,
        "tema" => "Introducción a la administración de redes",
        "competencias" => "Evalúa plataformas de servicios de red actuales para realizar una toma de decisión fundamentada.
Genéricas:
-Habilidades para solución de problemas
-Toma de decisiones
-Trabajo en equipo
-Capacidad de aplicar conocimientos en la práctica
-Habilidades de investigación"
    ],
    [
        "id" => 2,
        "tema" => "Contenedores y virtualizadores",
        "competencias" => "Instala y configura herramientas de contenerización y virtualización para crear y administrar entornos de trabajo aislados, facilitando la implementación.
Genéricas:
-Habilidades para solución de problemas
-Toma de decisiones
-Trabajo en equipo
-Capacidad de aplicar conocimientos en la práctica
-Habilidades de investigación"
    ],
    [
        "id" => 3,
        "tema" => "Servidores",
        "competencias" => "Instala y configura servicios de red en servidores para su correcta puesta en marcha.
Genéricas:
-Habilidades para solución de problemas
-Toma de decisiones
-Trabajo en equipo
-Capacidad de aplicar conocimientos en la práctica
-Habilidades de investigación"
    ],
    [
        "id" => 4,
        "tema" => "FCAPS",
        "competencias" => "Implementa en una intranet políticas de seguridad basadas en normas internacionales para prevenir riesgos y protegerla de amenazas.
Genéricas:
-Habilidades para solución de problemas
-Toma de decisiones
-Capacidad de aplicar conocimientos en la práctica
-Habilidades de investigación"
    ]
];
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Administración de redes</title>

<style>

/* CONFIGURACIÓN GENERAL */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html, body {
    width: 100%;
    min-height: 100%;
}

body {
    font-family: Georgia, "Times New Roman", serif;
    background: #ffffff;
    color: #000000;
}

/* PANEL PRINCIPAL */
.panel {
    display: flex;
    width: 100%;
    min-height: 100vh;
    background: white;
}

/* MENU LATERAL */
.menu-lateral {
    width: 24.3%;
    min-width: 280px;
    min-height: 100vh;
    background-color: #99d9f1;
    padding: 55px 30px;
    text-align: center;
}

/* ICONO DEL USUARIO */
.usuario-icono {
    font-size: 52px;
    margin-bottom: 18px;
    color: #000000;
    filter: grayscale(100%);
}

/* NOMBRE DEL USUARIO */
.nombre-usuario {
    font-size: 17px;
    margin-bottom: 54px;
    white-space: normal;
    overflow-wrap: anywhere;
}

/* NAVEGACIÓN */
nav {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 13px;
}

.opcion-menu {
    width: 188px;
    min-height: 58px;
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 13px;
    padding: 12px 17px;
    background-color: #6485c8;
    border: 1px solid #405f9c;
    border-radius: 12px;
    text-decoration: none;
    color: black;
    font-size: 17px;
    transition: 0.2s;
}

.opcion-menu:hover {
    background-color: #496cb2;
    color: black;
}

.opcion-menu.activo {
    background-color: white;
    border: 1px solid #555;
    justify-content: center;
    align-items: center;
}

/* ICONOS DEL MENU EN COLOR NEGRO */
.icono {
    font-size: 24px;
    width: 25px;
    text-align: center;
    color: #000000;
    filter: grayscale(100%);
}

/* BOTÓN SALIR */
.salir {
    width: 150px;
    min-height: 58px;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 0;
    margin-top: 1px;
    background-color: #ef4d50;
    border: 1px solid #b82f32;
    border-radius: 12px;
    text-decoration: none;
    color: black;
    font-size: 17px;
    transition: 0.2s;
}

.salir:hover {
    background-color: #c62828;
    color: black;
    justify-content: center;
}

/* CONTENIDO PRINCIPAL */
.contenido-principal {
    flex: 1;
    min-width: 0;
    background-color: white;
    padding: 15px 22px 20px;
}

/* ENCABEZADO */
.barra-superior {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
}

.barra-superior h1 {
    font-size: 32px;
    font-weight: normal;
}

.barra-superior img {
    width: 210px;
    height: 115px;
    object-fit: contain;
}

/* TABLA DE TEMAS */
.tabla-contenedor {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    background: white;
}

/* ENCABEZADO DE TABLA */
thead {
    background-color: #99d9f1;
}

th {
    height: 40px;
    padding: 7px 12px;
    border: 1px solid #555;
    text-align: left;
    font-size: 15px;
    font-weight: normal;
}

/* CELDAS */
td {
    border: 1px solid #555;
    padding: 12px 10px;
    vertical-align: middle;
    white-space: pre-line;
    font-size: 14px;
    line-height: 1.2;
}

/* DISTRIBUCIÓN DE COLUMNAS */
th:nth-child(1),
td:nth-child(1) {
    width: 5%;
    text-align: center;
}

th:nth-child(2),
td:nth-child(2) {
    width: 25%;
    padding-left: 10px;
}

th:nth-child(3),
td:nth-child(3) {
    width: 55%;
    padding: 5px 8px;
}

/* ALTURA DE LAS FILAS */
tbody tr {
    height: auto;
}

tbody tr td {
    padding-top: 5px;
    padding-bottom: 5px;
}

/* RESPONSIVE */
@media (max-width: 750px) {

    .panel {
        flex-direction: column;
    }

    .menu-lateral {
        width: 100%;
        min-width: 0;
        min-height: auto;
        padding: 25px 15px;
    }

    .nombre-usuario {
        margin-bottom: 20px;
        white-space: normal;
    }

    nav {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
    }

    .opcion-menu {
        width: 100%;
    }

    .salir {
        width: 100%;
        grid-column: span 2;
    }

    .contenido-principal {
        padding: 15px;
    }

    .barra-superior h1 {
        font-size: 21px;
    }

    .barra-superior img {
        width: 110px;
        height: 80px;
    }

    table {
        min-width: 700px;
    }
}

</style>
</head>

<body>

<div class="panel">

    <!-- MENU LATERAL -->
    <aside class="menu-lateral">

        <div class="usuario-icono">
            👤
        </div>

        <!-- NOMBRE DINÁMICO DEL USUARIO -->
        <p class="nombre-usuario">
            <?= limpiar($nombreCompleto) ?>
        </p>

        <nav>

            <a href="" onclick="location.reload(); return false;" class="opcion-menu activo">
                Inicio
            </a>

            <a href="docentes.php" class="opcion-menu">
                <span class="icono" style="color: black;">👤</span>
                Docentes
            </a>

            <a href="documentos.php" class="opcion-menu">
                <span class="icono" style="color: black;">▤</span>
                Documentos
            </a>

            <a href="alumnos.php" class="opcion-menu">
                <span class="icono" style="color: black;">👤</span>
                Alumnos
            </a>

            <a href="temas.php" class="opcion-menu">
                <span class="icono" style="color: black;">▤</span>
                Temas
            </a>
            <a href="../salir.php" class="salir">
                Salir
            </a>

        </nav>

    </aside>

    <!-- CONTENIDO DERECHO -->
    <main class="contenido-principal">

        <!-- TITULO Y LOGOTIPO -->
        <header class="barra-superior">

            <h1>Administración de redes</h1>

            <img src="../img/logo.png" alt="Logo ITSAL">

        </header>

        <!-- TABLA DE COMPETENCIAS -->
        <section class="tabla-contenedor">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Tema</th>
                        <th>Competencias</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($temas as $tema): ?>

                    <tr>

                        <td>
                            <?= $tema["id"] ?>
                        </td>

                        <td>
                            <?= limpiar($tema["tema"]) ?>
                        </td>

                        <td>
                            <?= limpiar($tema["competencias"]) ?>
                        </td>

                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

</body>
</html>
