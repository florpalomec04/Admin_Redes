
<?php
session_start();

// ================================================
// 1. VERIFICAR SESIÓN DE ALUMNO
// ================================================

if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "alumno"
) {
    header("Location: ../login.php");
    exit;
}

// ================================================
// 2. CONEXIÓN A LA BASE DE DATOS
// ================================================

require_once __DIR__ . "/../config/conexion.php";

// ================================================
// 3. CARPETA DE DOCUMENTOS
// ================================================

$carpetaFisica = realpath(
    __DIR__ . "/../uploads/documentos/"
);

// ================================================
// 4. FUNCIÓN PARA PROTEGER TEXTO
// ================================================

function limpiar($dato) {
    return htmlspecialchars(
        (string)$dato,
        ENT_QUOTES,
        "UTF-8"
    );
}

// ================================================
// 5. FUNCIÓN PARA RESALTAR BÚSQUEDAS
// ================================================

function resaltar($texto, $busqueda) {

    $texto = limpiar($texto);

    if ($busqueda === "") {
        return $texto;
    }

    $buscar = limpiar($busqueda);

    $patron = '/' . preg_quote($buscar, '/') . '/iu';

    return preg_replace(
        $patron,
        '<mark>$0</mark>',
        $texto
    );
}

// ================================================
// 6. VISUALIZAR Y DESCARGAR DOCUMENTOS
// ================================================

if (
    isset($_GET["accion"]) &&
    in_array($_GET["accion"], ["ver", "descargar"], true)
) {

    $id = filter_var(
        $_GET["id"] ?? "",
        FILTER_VALIDATE_INT
    );

    if (!$id) {
        http_response_code(400);
        exit("Identificador no válido.");
    }

    $consulta = $conexion->prepare("
        SELECT
            archivo_nombre,
            archivo_ruta,
            archivo_mime
        FROM documentos
        WHERE id = ?
    ");

    $consulta->execute([$id]);

    $documento = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$documento || empty($documento["archivo_ruta"])) {
        http_response_code(404);
        exit("Documento no encontrado.");
    }

    // COMPROBAR RUTA DEL ARCHIVO

    $ruta = realpath(
        __DIR__ . "/" . $documento["archivo_ruta"]
    );

    if (
        !$ruta ||
        !$carpetaFisica ||
        strpos(
            $ruta,
            $carpetaFisica . DIRECTORY_SEPARATOR
        ) !== 0 ||
        !is_file($ruta)
    ) {
        http_response_code(404);
        exit("Archivo no encontrado.");
    }

    // FORMATOS PERMITIDOS

    $permitidos = [
        "application/pdf",
        "text/plain",
        "application/msword",
        "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        "application/vnd.ms-powerpoint",
        "application/vnd.openxmlformats-officedocument.presentationml.presentation",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
    ];

    $mime = $documento["archivo_mime"];

    if (!in_array($mime, $permitidos, true)) {
        http_response_code(415);
        exit("Formato no permitido.");
    }

    // PDF Y TXT SE PUEDEN VISUALIZAR
    // LOS DEMÁS FORMATOS SE DESCARGAN

    $inline = (
        $_GET["accion"] === "ver" &&
        in_array($mime, ["application/pdf", "text/plain"], true)
    );

    $nombre = basename($documento["archivo_nombre"]);

    header("Content-Type: " . $mime);
    header("X-Content-Type-Options: nosniff");
    header("Content-Length: " . filesize($ruta));

    header(
        "Content-Disposition: " .
        ($inline ? "inline" : "attachment") .
        "; filename*=UTF-8''" . rawurlencode($nombre)
    );

    readfile($ruta);
    exit;
}

// ================================================
// 7. BUSCADOR
// ================================================

$busqueda = trim($_GET["buscar"] ?? "");

// ================================================
// 8. CONSULTAR DOCUMENTOS Y TEMAS
// ================================================

$sql = "
    SELECT
        d.id,
        d.tema_id,
        d.practica,
        d.archivo_nombre,
        d.archivo_ruta,
        d.archivo_mime,
        d.fecha_registro,

        t.numero_tema,
        t.nombre AS nombre_tema

    FROM documentos d

    INNER JOIN temas t
        ON d.tema_id = t.id
";

if ($busqueda !== "") {

    $sql .= "
        WHERE
            d.practica LIKE ?
            OR d.archivo_nombre LIKE ?
            OR t.nombre LIKE ?
            OR CAST(d.id AS CHAR) LIKE ?
            OR CAST(d.tema_id AS CHAR) LIKE ?
            OR CAST(t.numero_tema AS CHAR) LIKE ?
    ";
}

$sql .= " ORDER BY d.id ASC";

$consulta = $conexion->prepare($sql);

if ($busqueda !== "") {

    $filtro = "%" . $busqueda . "%";

    $consulta->execute([
        $filtro,
        $filtro,
        $filtro,
        $filtro,
        $filtro,
        $filtro
    ]);

} else {

    $consulta->execute();

}

$documentos = $consulta->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Documentos | Administración de Redes</title>

<style>

/* ================================================
   1. CONFIGURACIÓN GENERAL
================================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Georgia, "Times New Roman", serif;
    background-color: white;
    color: black;
}

.panel {
    display: flex;
    width: 100%;
    min-height: 100vh;
}

/* ================================================
   2. MENÚ LATERAL
================================================ */

.menu-lateral {
    width: 24.3%;
    min-width: 280px;
    min-height: 100vh;
    background-color: #99d9f1;
    padding: 55px 30px;
    text-align: center;
}

.instituto {
    font-size: 23px;
    line-height: 1.2;
    margin-bottom: 5px;
    font-weight: bold;
}

.nombre-usuario {
    font-size: 17px;
    margin-top: 20px;
    margin-bottom: 54px;
}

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
    justify-content: center;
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
}

.opcion-menu.activo {
    background-color: white;
    border: 1px solid #555;
}

.icono {
    font-size: 23px;
    width: 25px;
    text-align: center;
}

/* ================================================
   3. CONTENIDO PRINCIPAL
================================================ */

.contenido-principal {
    flex: 1;
    min-width: 0;
    background-color: white;
    padding: 55px 22px 20px;
}

.barra-superior h1 {
    font-size: 32px;
    font-weight: normal;
    margin-left: 0;
}

/* ================================================
   4. BUSCADOR
================================================ */

.barra-acciones {
    width: 100%;
    display: flex;
    justify-content: flex-end;
    align-items: center;

    margin-top: 10px;
    margin-bottom: 14px;
}

.busqueda {
    display: flex;
    align-items: center;
    gap: 10px;

    flex: 0 1 440px;
    margin-left: auto;
}

.icono-buscar {
    font-size: 28px;
}

.busqueda input {
    width: 100%;
    max-width: 420px;
    height: 52px;

    padding: 12px 20px;

    border: 1px solid #555;
    border-radius: 12px;

    background-color: #ddd;

    font-family: inherit;
    font-size: 16px;
}

.busqueda input:focus {
    outline: 2px solid #6485c8;
}

/* ================================================
   5. TABLA DE DOCUMENTOS
================================================ */

.tabla-contenedor {
    width: 100%;
    max-width: 100%;
    height: 360px;
    overflow-x: hidden;
    overflow-y: auto;
    border: none;
    background-color: white;
}

table {
    width: 100%;
    min-width: 0;
    border-collapse: collapse;
    table-layout: fixed;
    background-color: white;
}

thead {
    background-color: #99d9f1;

    position: sticky;
    top: 0;
    z-index: 2;
}

th {
    height: 45px;

    padding: 8px;

    border: 1px solid #555;

    text-align: center;

    font-size: 15px;
    font-weight: normal;
}

td {
    padding: 10px 7px;

    border: 1px solid #555;

    vertical-align: middle;

    font-size: 14px;
    line-height: 1.3;

    overflow-wrap: anywhere;
}

tbody tr {
    background-color: white;
    transition: background-color 0.2s;
}

tbody tr:hover {
    background-color: #f0f8fc;
}

/* ANCHO DE LAS COLUMNAS VISIBLES PARA EL ALUMNO */

th:nth-child(1),
td:nth-child(1) {
    width: 9%;
    text-align: center;
}

th:nth-child(2),
td:nth-child(2) {
    width: 24%;
    text-align: left;
}

th:nth-child(3),
td:nth-child(3) {
    width: 32%;
    text-align: left;
}

th:nth-child(4),
td:nth-child(4) {
    width: 14%;
    text-align: center;
}

th:nth-child(5),
td:nth-child(5),
th:nth-child(6),
td:nth-child(6) {
    width: 10.5%;
    text-align: center;
}

/* ================================================
   6. RESALTAR BÚSQUEDAS
================================================ */

mark {
    background-color: #ffe66d;
    color: #000;

    padding: 2px 3px;

    border-radius: 3px;

    font-weight: bold;
}

/* ================================================
   7. BOTONES DE VISUALIZAR Y DESCARGAR
================================================ */

.celda-accion {
    text-align: center;
    vertical-align: middle;
}

.celda-accion a {
    display: inline-block;

    font-size: 21px;

    color: black;

    text-decoration: none;

    transition: 0.2s;
}

.celda-accion a:hover {
    color: #496cb2;
}

/* ================================================
   8. MENSAJE SIN RESULTADOS
================================================ */

.sin-documentos {
    text-align: center;
    padding: 25px;
    color: #555;
}

/* ================================================
   9. RESPONSIVE
================================================ */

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

    .instituto {
        font-size: 19px;
    }

    .nombre-usuario {
        font-size: 16px;
        margin-bottom: 15px;
    }

    nav {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .opcion-menu {
        width: 100%;
    }

    .contenido-principal {
        padding: 25px 15px;
    }

    .barra-superior h1 {
        font-size: 25px;
    }

    .barra-acciones {
        flex-wrap: wrap;
    }

    .busqueda {
        width: 100%;
        flex: 1 1 100%;
        margin-left: 0;
    }

    .busqueda input {
        max-width: none;
    }

    table {
        min-width: 0;
        width: 100%;
    }

    th {
        font-size: 11px;
        padding: 6px 2px;
        overflow-wrap: anywhere;
    }

    td {
        font-size: 11px;
        padding: 7px 3px;
    }

    .celda-accion a {
        font-size: 17px;
    }
}

</style>

</head>

<body>

<div class="panel">

    <!-- ==========================================
         MENÚ LATERAL
    =========================================== -->

    <aside class="menu-lateral">

        <h2 class="instituto">

            INSTITUTO TECNOLÓGICO
            <br>
            DE SALINA CRUZ

        </h2>

        <p class="nombre-usuario">
            Administración de redes
        </p>

        <nav>

            <a href="inicioAlumnos.php" class="opcion-menu">
                Inicio
            </a>

            <a href="documentos.php" class="opcion-menu activo">
                <span class="icono">▤</span>
                Documentos
            </a>

        </nav>

    </aside>

    <!-- ==========================================
         CONTENIDO PRINCIPAL
    =========================================== -->

    <main class="contenido-principal">

        <header class="barra-superior">

            <h1>Documentos</h1>

        </header>

        <!-- ======================================
             BUSCADOR
        ======================================= -->

        <div class="barra-acciones">

            <form
                method="GET"
                action="documentos.php"
                class="busqueda"
                id="formBusqueda"
                autocomplete="off"
            >

                <span class="icono-buscar">⌕</span>

                <input
                    type="text"
                    name="buscar"
                    id="inputBusqueda"
                    placeholder="Buscar documentos"
                    value="<?= limpiar($busqueda) ?>"
                    autocomplete="off"
                    autocapitalize="off"
                    spellcheck="false"
                >

            </form>

        </div>

        <!-- ======================================
             TABLA DE DOCUMENTOS
        ======================================= -->

        <section class="tabla-contenedor">

            <table>

                <thead>

                    <tr>

                        <th>Tema</th>

                        <th>Nombre del tema</th>
                        <th>Práctica</th>
                        <th>Fecha</th>
                        <th></th>
                        <th></th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($documentos) > 0): ?>

                    <?php foreach ($documentos as $doc): ?>

                        <tr>

                            <!-- ID DEL TEMA -->

                            <td>
                                <?= (int)$doc["tema_id"] ?>
                            </td>

                            <!-- NOMBRE DEL TEMA -->

                            <td>

                                <?= resaltar(
                                    $doc["nombre_tema"],
                                    $busqueda
                                ) ?>

                            </td>

                            <!-- NOMBRE DE LA PRÁCTICA -->

                            <td>

                                <?= resaltar(
                                    $doc["practica"],
                                    $busqueda
                                ) ?>

                            </td>

                            <!-- FECHA -->

                            <td>

                                <?= !empty($doc["fecha_registro"])
                                    ? date(
                                        "d/m/Y",
                                        strtotime($doc["fecha_registro"])
                                    )
                                    : "-" ?>

                            </td>

                            <!-- VISUALIZAR -->

                            <td class="celda-accion">

                                <?php if (!empty($doc["archivo_nombre"])): ?>

                                    <a
                                        href="documentos.php?accion=ver&id=<?= (int)$doc['id'] ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Visualizar documento"
                                    >
                                        👁️
                                    </a>

                                <?php else: ?>

                                    -

                                <?php endif; ?>

                            </td>

                            <!-- DESCARGAR -->

                            <td class="celda-accion">

                                <?php if (!empty($doc["archivo_nombre"])): ?>

                                    <a
                                        href="documentos.php?accion=descargar&id=<?= (int)$doc['id'] ?>"
                                        title="Descargar documento"
                                    >
                                        📥
                                    </a>

                                <?php else: ?>

                                    -

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6" class="sin-documentos">

                            No se encontraron documentos

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>

<!-- ================================================
     JAVASCRIPT
================================================= -->

<script>

// ================================================
// BUSCADOR: REGRESAR A LA TABLA COMPLETA
// CUANDO SE BORRE EL TEXTO
// ================================================

const inputBusqueda = document.getElementById("inputBusqueda");

inputBusqueda.addEventListener("input", function() {

    if (
        this.value.trim() === "" &&
        window.location.search !== ""
    ) {

        window.location.href = "documentos.php";

    }

});

</script>

</body>

</html>
