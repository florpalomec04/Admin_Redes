
<?php
session_start();

// ================================================
// 1. VERIFICAR SESIÓN DE DOCENTE
// ================================================

if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "docente"
) {
    header("Location: ../login.php");
    exit;
}

// ================================================
// 2. CONEXIÓN A LA BASE DE DATOS
// ================================================

require_once __DIR__ . "/../config/conexion.php";

// ================================================
// 3. CARPETA PARA GUARDAR DOCUMENTOS
// ================================================

$carpetaFisica = __DIR__ . "/../uploads/documentos/";

if (!is_dir($carpetaFisica)) {
    if (!mkdir($carpetaFisica, 0755, true) && !is_dir($carpetaFisica)) {
        die("No se pudo crear la carpeta de documentos.");
    }
}

// ================================================
// 4. TOKEN DE SEGURIDAD
// ================================================

if (empty($_SESSION["token_documentos"])) {
    $_SESSION["token_documentos"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_documentos"];

$error = "";

// ================================================
// 5. MENSAJES EMERGENTES
// ================================================

$mensaje = $_SESSION["mensaje_documentos"] ?? "";

unset($_SESSION["mensaje_documentos"]);

// ================================================
// 6. FUNCIÓN PARA PROTEGER TEXTO
// ================================================

function limpiar($dato) {
    return htmlspecialchars(
        (string)$dato,
        ENT_QUOTES,
        "UTF-8"
    );
}

// ================================================
// 7. FUNCIÓN PARA RESALTAR BÚSQUEDAS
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
// 8. CONSULTAR TEMAS DISPONIBLES
// ================================================

$consulta = $conexion->prepare("
    SELECT
        t.id,
        t.numero_tema,
        t.nombre
    FROM temas t
    WHERE NOT EXISTS (
        SELECT 1
        FROM documentos d
        WHERE d.tema_id = t.id
    )
    ORDER BY t.numero_tema ASC
");

$consulta->execute();

$temas = $consulta->fetchAll(PDO::FETCH_ASSOC);

// ================================================
// 9. VISUALIZAR Y DESCARGAR DOCUMENTOS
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

    $carpetaSegura = realpath($carpetaFisica);

    if (
        !$ruta ||
        !$carpetaSegura ||
        strpos(
            $ruta,
            $carpetaSegura . DIRECTORY_SEPARATOR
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

    // VISUALIZAR PDF Y TXT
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
// 10. PROCESAR FORMULARIOS
// ================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VERIFICAR TOKEN

    if (
        !isset($_POST["token"]) ||
        !hash_equals($token, $_POST["token"])
    ) {
        die("Solicitud no válida. Recarga la página.");
    }

    $accion = $_POST["accion"] ?? "";

    // ============================================
    // 10.1 AGREGAR DOCUMENTO
    // ============================================

    if ($accion === "agregar") {

        $tema_id = filter_var(
            $_POST["tema_id"] ?? "",
            FILTER_VALIDATE_INT
        );

        $practica = trim($_POST["practica"] ?? "");

        if (!$tema_id) {

            $error = "Debes seleccionar un tema.";

        } elseif ($practica === "") {

            $error = "Debes escribir el nombre de la práctica.";

        } elseif (strlen($practica) > 255) {

            $error = "El nombre de la práctica es demasiado largo.";

        } elseif (
            !isset($_FILES["archivo"]) ||
            $_FILES["archivo"]["error"] !== UPLOAD_ERR_OK
        ) {

            $codigoError = $_FILES["archivo"]["error"] ?? UPLOAD_ERR_NO_FILE;

            if (
                $codigoError === UPLOAD_ERR_INI_SIZE ||
                $codigoError === UPLOAD_ERR_FORM_SIZE
            ) {

                $error = "El archivo supera el tamaño permitido por PHP.";

            } elseif ($codigoError === UPLOAD_ERR_NO_FILE) {

                $error = "Debes seleccionar un documento.";

            } else {

                $error = "Ocurrió un problema al cargar el archivo.";

            }

        } else {

            $archivo = $_FILES["archivo"];

            // TAMAÑO MÁXIMO: 20 MB

            if ($archivo["size"] > 20 * 1024 * 1024) {

                $error = "El archivo no debe superar los 20 MB.";

            } elseif (!is_uploaded_file($archivo["tmp_name"])) {

                $error = "El archivo seleccionado no es válido.";

            } else {

                // EXTENSIONES PERMITIDAS

                $extensiones = [
                    "pdf",
                    "doc",
                    "docx",
                    "ppt",
                    "pptx",
                    "xls",
                    "xlsx",
                    "txt"
                ];

                $extension = strtolower(
                    pathinfo(
                        $archivo["name"],
                        PATHINFO_EXTENSION
                    )
                );

                // TIPOS MIME PERMITIDOS

                $mimesPermitidos = [

                    "pdf" => [
                        "application/pdf"
                    ],

                    "doc" => [
                        "application/msword"
                    ],

                    "docx" => [
                        "application/vnd.openxmlformats-officedocument.wordprocessingml.document"
                    ],

                    "ppt" => [
                        "application/vnd.ms-powerpoint"
                    ],

                    "pptx" => [
                        "application/vnd.openxmlformats-officedocument.presentationml.presentation"
                    ],

                    "xls" => [
                        "application/vnd.ms-excel"
                    ],

                    "xlsx" => [
                        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    ],

                    "txt" => [
                        "text/plain"
                    ]

                ];

                $finfo = new finfo(FILEINFO_MIME_TYPE);

                $mime = $finfo->file($archivo["tmp_name"]);

                if (
                    !in_array($extension, $extensiones, true) ||
                    !in_array(
                        $mime,
                        $mimesPermitidos[$extension] ?? [],
                        true
                    )
                ) {

                    $error = "Formato no permitido. Utiliza PDF, Word, PowerPoint, Excel o TXT.";

                } else {

                    // COMPROBAR QUE EL TEMA ESTÉ DISPONIBLE

                    $consulta = $conexion->prepare("
                        SELECT t.id
                        FROM temas t
                        WHERE t.id = ?
                          AND NOT EXISTS (
                              SELECT 1
                              FROM documentos d
                              WHERE d.tema_id = t.id
                          )
                    ");

                    $consulta->execute([$tema_id]);

                    $temaDisponible = $consulta->fetch(PDO::FETCH_ASSOC);

                    if (!$temaDisponible) {

                        $error = "El tema seleccionado no existe o ya tiene un documento registrado. Selecciona otro tema.";

                    } else {

                        $destino = null;

                        try {

                            // NOMBRE ORIGINAL

                            $nombreOriginal = basename(
                                $archivo["name"]
                            );

                            // GENERAR NOMBRE ÚNICO

                            $nombreNuevo = bin2hex(random_bytes(16))
                                         . "." . $extension;

                            $destino = $carpetaFisica . $nombreNuevo;

                            // GUARDAR ARCHIVO FÍSICAMENTE

                            if (!move_uploaded_file(
                                $archivo["tmp_name"],
                                $destino
                            )) {

                                throw new RuntimeException(
                                    "No se pudo guardar el archivo."
                                );

                            }

                            // RUTA QUE SE GUARDARÁ EN MYSQL

                            $rutaBD = "../uploads/documentos/" . $nombreNuevo;

                            // INSERTAR REGISTRO

                            $consulta = $conexion->prepare("
                                INSERT INTO documentos (
                                    tema_id,
                                    practica,
                                    archivo_nombre,
                                    archivo_ruta,
                                    archivo_mime,
                                    archivo_tamano
                                )
                                VALUES (?, ?, ?, ?, ?, ?)
                            ");

                            $consulta->execute([
                                $tema_id,
                                $practica,
                                $nombreOriginal,
                                $rutaBD,
                                $mime,
                                $archivo["size"]
                            ]);

                            // MENSAJE DE ÉXITO

                            $_SESSION["mensaje_documentos"] =
                                "¡Has agregado el documento correctamente!";

                            header("Location: documentos.php");
                            exit;

                        } catch (Throwable $e) {

                            // SI FALLA MYSQL, ELIMINAR EL ARCHIVO SUBIDO

                            if ($destino && is_file($destino)) {
                                unlink($destino);
                            }

                            $error = "No se pudo registrar el documento. Verifica la conexión y los campos de tu tabla.";
                        }
                    }
                }
            }
        }
    }

    // ============================================
    // 10.2 ELIMINAR DOCUMENTO
    // ============================================

    elseif ($accion === "eliminar") {

        $id = filter_var(
            $_POST["id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if ($id) {

            try {

                // BUSCAR ARCHIVO

                $consulta = $conexion->prepare("
                    SELECT archivo_ruta
                    FROM documentos
                    WHERE id = ?
                ");

                $consulta->execute([$id]);

                $documento = $consulta->fetch(PDO::FETCH_ASSOC);

                if ($documento) {

                    // ELIMINAR REGISTRO DE MYSQL

                    $consulta = $conexion->prepare("
                        DELETE FROM documentos
                        WHERE id = ?
                    ");

                    $consulta->execute([$id]);

                    // ELIMINAR ARCHIVO FÍSICO SI EXISTE

                    if (!empty($documento["archivo_ruta"])) {

                        $ruta = realpath(
                            __DIR__ . "/" . $documento["archivo_ruta"]
                        );

                        $carpetaSegura = realpath($carpetaFisica);

                        if (
                            $ruta &&
                            $carpetaSegura &&
                            strpos(
                                $ruta,
                                $carpetaSegura . DIRECTORY_SEPARATOR
                            ) === 0 &&
                            is_file($ruta)
                        ) {

                            unlink($ruta);

                        }
                    }

                    $_SESSION["mensaje_documentos"] =
                        "¡Has eliminado el documento correctamente!";

                } else {

                    $_SESSION["mensaje_documentos"] =
                        "No se encontró el documento seleccionado.";

                }

            } catch (PDOException $e) {

                $_SESSION["mensaje_documentos"] =
                    "No se pudo eliminar el documento.";

            }

            header("Location: documentos.php");
            exit;
        }
    }
}

// ================================================
// 11. BUSCADOR
// ================================================

$busqueda = trim($_GET["buscar"] ?? "");

// ================================================
// 12. CONSULTAR DOCUMENTOS Y TEMAS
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
    color: black;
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
   4. BUSCADOR Y BOTÓN AGREGAR
================================================ */

.barra-acciones {
    width: 100%;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 15px;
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

.btn-agregar {
    min-width: 185px;
    min-height: 52px;
    padding: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    background-color: #6485c8;
    border: 1px solid #405f9c;
    border-radius: 12px;
    color: black;
    font-family: inherit;
    font-size: 16px;
    cursor: pointer;
    transition: 0.2s;
}

.btn-agregar:hover {
    background-color: #496cb2;
}

.icono-agregar {
    font-size: 23px;
}

/* ================================================
   5. TABLA DE DOCUMENTOS
================================================ */

.tabla-contenedor {
    width: 100%;
    height: 360px;
    overflow: auto;
    border: none;
    background-color: white;
}

table {
    width: 100%;
    min-width: 1050px;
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

/* ANCHO DE CADA COLUMNA */

th:nth-child(1),
td:nth-child(1) {
    width: 5%;
    text-align: center;
}

th:nth-child(2),
td:nth-child(2) {
    width: 7%;
    text-align: center;
}

th:nth-child(3),
td:nth-child(3) {
    width: 17%;
    text-align: left;
}

th:nth-child(4),
td:nth-child(4) {
    width: 23%;
    text-align: left;
}

th:nth-child(5),
td:nth-child(5) {
    width: 17%;
    text-align: left;
}

th:nth-child(6),
td:nth-child(6) {
    width: 11%;
    text-align: center;
}

th:nth-child(7),
td:nth-child(7),
th:nth-child(8),
td:nth-child(8),
th:nth-child(9),
td:nth-child(9) {
    width: 6.67%;
    text-align: center;
}

/* ================================================
   6. RESALTAR RESULTADOS DEL BUSCADOR
================================================ */

mark {
    background-color: #ffe66d;
    color: #000;
    padding: 2px 3px;
    border-radius: 3px;
    font-weight: bold;
}

/* ================================================
   7. BOTONES DE ACCIONES
================================================ */

.celda-accion {
    text-align: center;
    vertical-align: middle;
}

.celda-accion a,
.celda-accion button {
    display: inline-block;
    font-size: 21px;
    color: black;
    text-decoration: none;
    background: none;
    border: none;
    cursor: pointer;
    transition: 0.2s;
}

.celda-accion a:hover,
.celda-accion button:hover {
    color: #496cb2;
}

.celda-accion button.eliminar:hover {
    color: red;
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
   9. VENTANAS EMERGENTES
================================================ */

.modal-fondo {
    display: none;
    position: fixed;
    z-index: 1000;
    inset: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.35);
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.modal-fondo.mostrar {
    display: flex;
}

/* VENTANA AGREGAR */

.modal-contenido {
    width: 100%;
    max-width: 455px;
    max-height: 90vh;
    overflow-y: auto;
    background-color: white;
    border: 2px solid #2196e6;
    padding: 25px 32px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.modal-contenido h2 {
    font-size: 25px;
    text-align: center;
    margin-bottom: 22px;
    font-weight: normal;
}

/* ================================================
   10. CAMPOS DEL FORMULARIO
================================================ */

.campo-modal {
    margin-bottom: 18px;
}

.campo-modal label {
    display: block;
    font-size: 16px;
    margin-bottom: 7px;
}

.campo-modal input,
.campo-modal select {
    width: 100%;
    min-height: 42px;
    padding: 9px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background-color: white;
    font-family: Georgia, "Times New Roman", serif;
    font-size: 15px;
}

.campo-modal input:focus,
.campo-modal select:focus {
    outline: none;
    border: 2px solid #2196e6;
}

.campo-modal small {
    display: block;
    margin-top: 7px;
    font-size: 12px;
    color: #555;
}

/* ================================================
   11. BOTONES DEL FORMULARIO
================================================ */

.botones-formulario {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 25px;
}

.btn-modal {
    min-width: 120px;
    min-height: 43px;
    padding: 8px;
    border: 1px solid #405f9c;
    border-radius: 10px;
    background-color: #6485c8;
    color: black;
    font-family: inherit;
    font-size: 15px;
    cursor: pointer;
}

.btn-modal:hover {
    background-color: #496cb2;
}

.btn-cancelar {
    background-color: #ddd;
    border-color: #777;
}

.btn-cancelar:hover {
    background-color: #bbb;
}

/* ================================================
   12. VENTANA DE CONFIRMACIÓN
================================================ */

.modal-confirmacion {
    width: 100%;
    max-width: 360px;
    background-color: #99d9f1;
    border: 2px solid #405f9c;
    border-radius: 12px;
    padding: 25px;
    text-align: center;
}

.modal-confirmacion p {
    font-size: 19px;
    margin-bottom: 20px;
}

.botones-modal {
    display: flex;
    justify-content: center;
    gap: 15px;
}

.botones-modal button {
    width: 110px;
    min-height: 38px;
    border: 1px solid #405f9c;
    border-radius: 5px;
    background-color: #6485c8;
    color: black;
    font-family: inherit;
    font-size: 16px;
    cursor: pointer;
}

.botones-modal button:hover {
    background-color: #496cb2;
}

/* ================================================
   13. ERRORES
================================================ */

.error-modal {
    color: #b00020;
    font-size: 14px;
    margin-bottom: 15px;
    text-align: center;
}

/* ================================================
   14. RESPONSIVE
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

    .btn-agregar {
        width: 100%;
    }

    table {
        min-width: 1050px;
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

            <a href="inicioDocentes.php" class="opcion-menu">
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

        <!-- BUSCADOR Y BOTÓN AGREGAR -->

        <div class="barra-acciones">

            <form
                method="GET"
                action="documentos.php"
                class="busqueda"
                id="formBusqueda"
            >

                <span class="icono-buscar">⌕</span>

                <input
                    type="text"
                    name="buscar"
                    id="inputBusqueda"
                    placeholder="Buscar documento"
                    value="<?= limpiar($busqueda) ?>"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                >

            </form>

            <button
                type="button"
                class="btn-agregar"
                onclick="abrirConfirmacionAgregar()"
            >

                <span class="icono-agregar">▤</span>
                Agregar documento

            </button>

        </div>

        <!-- TABLA DE DOCUMENTOS -->

        <section class="tabla-contenedor">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>ID Tema</th>
                        <th>Nombre del tema</th>
                        <th>Práctica</th>
                        <th>Documento</th>
                        <th>Fecha</th>
                        <th></th>
                        <th></th>
                        <th></th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($documentos) > 0): ?>

                    <?php foreach ($documentos as $doc): ?>

                        <tr>

                            <td>
                                <?= (int)$doc["id"] ?>
                            </td>

                            <td>
                                <?= (int)$doc["tema_id"] ?>
                            </td>

                            <td>
                                <?= resaltar(
                                    $doc["nombre_tema"],
                                    $busqueda
                                ) ?>
                            </td>

                            <td>
                                <?= resaltar(
                                    $doc["practica"],
                                    $busqueda
                                ) ?>
                            </td>

                            <td>

                                <?php if (!empty($doc["archivo_nombre"])): ?>

                                    <?= resaltar(
                                        $doc["archivo_nombre"],
                                        $busqueda
                                    ) ?>

                                <?php else: ?>

                                    Sin archivo

                                <?php endif; ?>

                            </td>

                            <td>
                                <?= date(
                                    "d/m/Y",
                                    strtotime($doc["fecha_registro"])
                                ) ?>
                            </td>

                            <!-- ELIMINAR -->

                            <td class="celda-accion">

                                <button
                                    type="button"
                                    class="eliminar"
                                    title="Eliminar documento"
                                    onclick="confirmarEliminar(<?= (int)$doc['id'] ?>)"
                                >
                                    🗑
                                </button>

                            </td>

                            <!-- VISUALIZAR -->

                            <td class="celda-accion">

                                <?php if (!empty($doc["archivo_nombre"])): ?>

                                    <a
                                        href="documentos.php?accion=ver&id=<?= (int)$doc['id'] ?>"
                                        target="_blank"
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

                        <td colspan="9" class="sin-documentos">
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
     VENTANA CONFIRMAR AGREGAR DOCUMENTO
================================================= -->

<div class="modal-fondo" id="modalConfirmarAgregar">

    <div class="modal-confirmacion">

        <p>
            ¿Deseas agregar un documento?
        </p>

        <div class="botones-modal">

            <button
                type="button"
                onclick="mostrarFormularioAgregar()"
            >
                Sí
            </button>

            <button
                type="button"
                onclick="cerrarConfirmacionAgregar()"
            >
                No
            </button>

        </div>

    </div>

</div>

<!-- ================================================
     VENTANA AGREGAR DOCUMENTO
================================================= -->

<div class="modal-fondo" id="modalAgregar">

    <div class="modal-contenido">

        <h2>Agregar documento</h2>

        <form
            method="POST"
            action="documentos.php"
            enctype="multipart/form-data"
            autocomplete="off"
            id="formAgregarDocumento"
        >

            <input
                type="hidden"
                name="token"
                value="<?= limpiar($token) ?>"
            >

            <input
                type="hidden"
                name="accion"
                value="agregar"
            >

            <!-- SELECCIONAR TEMA -->

            <div class="campo-modal">

                <label>Seleccionar tema disponible</label>

                <select
                    name="tema_id"
                    id="temaDocumento"
                    required
                    autocomplete="off"
                >

                    <option value="">
                        Selecciona un tema
                    </option>

                    <?php foreach ($temas as $tema): ?>

                        <option value="<?= (int)$tema['id'] ?>">

                            <?= limpiar(
                                $tema["numero_tema"] . ". " .
                                $tema["nombre"]
                            ) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <!-- NOMBRE DE LA PRÁCTICA -->

            <div class="campo-modal">

                <label>Nombre de la práctica</label>

                <input
                    type="text"
                    name="practica"
                    id="practicaDocumento"
                    maxlength="255"
                    placeholder="Asigna un nombre a la práctica"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    required
                >

            </div>

            <!-- SELECCIONAR ARCHIVO -->

            <div class="campo-modal">

                <label>Seleccionar documento</label>

                <input
                    type="file"
                    name="archivo"
                    id="archivoDocumento"
                    accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt"
                    required
                >

                <small>

                    Formatos permitidos: PDF, Word, PowerPoint,
                    Excel y TXT.

                    Tamaño máximo: 20 MB.

                </small>

            </div>

            <!-- BOTONES -->

            <div class="botones-formulario">

                <button
                    type="submit"
                    class="btn-modal"
                >
                    Agregar
                </button>

                <button
                    type="button"
                    class="btn-modal btn-cancelar"
                    onclick="cerrarModal()"
                >
                    Cancelar
                </button>

            </div>

        </form>

    </div>

</div>

<!-- ================================================
     VENTANA CONFIRMAR ELIMINACIÓN
================================================= -->

<div class="modal-fondo" id="modalEliminar">

    <div class="modal-confirmacion">

        <p>
            ¿Deseas eliminar este documento?
        </p>

        <div class="botones-modal">

            <button
                type="button"
                onclick="eliminarDocumento()"
            >
                Sí
            </button>

            <button
                type="button"
                onclick="cerrarModalEliminar()"
            >
                No
            </button>

        </div>

    </div>

</div>

<!-- ================================================
     FORMULARIO OCULTO PARA ELIMINAR
================================================= -->

<form
    method="POST"
    action="documentos.php"
    id="formEliminar"
    style="display:none;"
>

    <input
        type="hidden"
        name="token"
        value="<?= limpiar($token) ?>"
    >

    <input
        type="hidden"
        name="accion"
        value="eliminar"
    >

    <input
        type="hidden"
        name="id"
        id="documentoEliminar"
    >

</form>

<!-- ================================================
     JAVASCRIPT
================================================= -->

<script>

// ================================================
// LIMPIAR FORMULARIO DE AGREGAR
// ================================================

function limpiarFormularioAgregar() {

    const formulario = document.getElementById("formAgregarDocumento");

    if (formulario) {
        formulario.reset();
    }

    const tema = document.getElementById("temaDocumento");
    const practica = document.getElementById("practicaDocumento");
    const archivo = document.getElementById("archivoDocumento");

    if (tema) {
        tema.selectedIndex = 0;
        tema.value = "";
    }

    if (practica) {
        practica.value = "";
    }

    if (archivo) {
        archivo.value = "";
    }

}

// ================================================
// ABRIR CONFIRMACIÓN PARA AGREGAR
// ================================================

function abrirConfirmacionAgregar() {

    limpiarFormularioAgregar();

    document.getElementById("modalConfirmarAgregar")
        .classList.add("mostrar");

}

// ================================================
// MOSTRAR FORMULARIO DE AGREGAR
// ================================================

function mostrarFormularioAgregar() {

    limpiarFormularioAgregar();

    document.getElementById("modalConfirmarAgregar")
        .classList.remove("mostrar");

    document.getElementById("modalAgregar")
        .classList.add("mostrar");

}

// ================================================
// CERRAR CONFIRMACIÓN PARA AGREGAR
// ================================================

function cerrarConfirmacionAgregar() {

    document.getElementById("modalConfirmarAgregar")
        .classList.remove("mostrar");

    limpiarFormularioAgregar();

}

// ================================================
// CERRAR VENTANA AGREGAR
// ================================================

function cerrarModal() {

    limpiarFormularioAgregar();

    document.getElementById("modalAgregar")
        .classList.remove("mostrar");

}

// ================================================
// CONFIRMAR ELIMINACIÓN
// ================================================

function confirmarEliminar(id) {

    document.getElementById("documentoEliminar").value = id;

    document.getElementById("modalEliminar")
        .classList.add("mostrar");

}

// ================================================
// ELIMINAR DOCUMENTO
// ================================================

function eliminarDocumento() {

    document.getElementById("formEliminar").submit();

}

// ================================================
// CERRAR CONFIRMACIÓN DE ELIMINACIÓN
// ================================================

function cerrarModalEliminar() {

    document.getElementById("modalEliminar")
        .classList.remove("mostrar");

}

// ================================================
// CERRAR MODALES AL PRESIONAR FUERA
// ================================================

document.querySelectorAll(".modal-fondo").forEach(function(modal) {

    modal.addEventListener("click", function(evento) {

        if (evento.target === modal) {

            modal.classList.remove("mostrar");

            if (
                modal.id === "modalAgregar" ||
                modal.id === "modalConfirmarAgregar"
            ) {
                limpiarFormularioAgregar();
            }

        }

    });

});

// ================================================
// BUSCADOR: REGRESAR A LA PÁGINA SIN FILTRO
// CUANDO SE BORRE TODO EL TEXTO
// ================================================

const inputBusqueda = document.getElementById("inputBusqueda");

if (inputBusqueda) {

    inputBusqueda.addEventListener("input", function() {

        if (
            this.value.trim() === "" &&
            window.location.search !== ""
        ) {

            window.location.href = "documentos.php";

        }

    });

}

// ================================================
// MOSTRAR VENTANA AGREGAR SI EXISTE ERROR
// ================================================

<?php if ($error !== ""): ?>

document.getElementById("modalAgregar")
    .classList.add("mostrar");

<?php endif; ?>

// ================================================
// MOSTRAR ALERTA DE ÉXITO
// ================================================

<?php if ($mensaje !== ""): ?>

alert(
    <?= json_encode(
        $mensaje,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    ) ?>
);

<?php endif; ?>

</script>

<?php if ($error !== ""): ?>

<script>

alert(
    <?= json_encode(
        $error,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_HEX_AMP
    ) ?>
);

</script>

<?php endif; ?>

</body>
</html>
