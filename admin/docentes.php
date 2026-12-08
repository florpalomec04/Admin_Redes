
<?php
session_start();

// ================================================
// 1. VERIFICAR SESIÓN DE ADMINISTRADOR
// ================================================

if (
    !isset($_SESSION["id"]) ||
    !isset($_SESSION["rol"]) ||
    $_SESSION["rol"] !== "administrador"
) {
    header("Location: ../login.php");
    exit;
}

// ================================================
// 2. FUNCIÓN PARA PROTEGER TEXTO
// ================================================

function limpiar($dato) {
    return htmlspecialchars(
        (string)$dato,
        ENT_QUOTES,
        "UTF-8"
    );
}

// ================================================
// 3. CONEXIÓN A LA BASE DE DATOS
// ================================================

require_once __DIR__ . "/../config/conexion.php";

// ================================================
// 4. PROTECCIÓN CSRF
// ================================================

if (empty($_SESSION["token_docentes"])) {
    $_SESSION["token_docentes"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_docentes"];

$error = "";
$modalInicial = "";
$datosFormulario = [];

// ================================================
// 5. MENSAJE DE ÉXITO
// ================================================

$mensaje = $_SESSION["mensaje_docentes"] ?? "";

unset($_SESSION["mensaje_docentes"]);

// ================================================
// 6. PROCESAR ACCIONES
// ================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VERIFICAR TOKEN

    if (
        !isset($_POST["token"]) ||
        !hash_equals($token, $_POST["token"])
    ) {
        die("Solicitud no válida. Recarga la página e inténtalo nuevamente.");
    }

    $accion = $_POST["accion"] ?? "";

    // ============================================
    // 6.1 AGREGAR DOCENTE
    // ============================================

    if ($accion === "agregar") {

        $nombre = trim($_POST["nombre"] ?? "");
        $apellidos = trim($_POST["apellidos"] ?? "");
        $correo = trim($_POST["correo"] ?? "");
        $contrasena = $_POST["contraseña"] ?? "";

        $datosFormulario = [
            "nombre" => $nombre,
            "apellidos" => $apellidos,
            "correo" => $correo
        ];

        $modalInicial = "agregar";

        if (
            $nombre === "" ||
            $apellidos === "" ||
            $correo === "" ||
            $contrasena === ""
        ) {

            $error = "Todos los campos son obligatorios.";

        } elseif (
            strlen($nombre) > 50 ||
            strlen($apellidos) > 50 ||
            strlen($correo) > 150 ||
            strlen($contrasena) > 255
        ) {

            $error = "Uno de los campos supera la longitud permitida.";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

            $error = "Ingresa un correo electrónico válido.";

        } else {

            try {

                // PROTEGER CONTRASEÑA

                $contrasenaSegura = password_hash(
                    $contrasena,
                    PASSWORD_DEFAULT
                );

                // INSERTAR DOCENTE

                $consulta = $conexion->prepare("
                    INSERT INTO docentes
                    (nombre, apellidos, correo, contraseña)
                    VALUES (?, ?, ?, ?)
                ");

                $consulta->execute([
                    $nombre,
                    $apellidos,
                    $correo,
                    $contrasenaSegura
                ]);

                $_SESSION["mensaje_docentes"] =
                    "¡Docente agregado correctamente!";

                header("Location: docentes.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() == "23000") {

                    $error = "Este correo ya está registrado.";

                } else {

                    $error = "No se pudo agregar el docente.";

                }
            }
        }
    }

    // ============================================
    // 6.2 EDITAR DOCENTE
    // ============================================

    elseif ($accion === "editar") {

        $id = filter_var(
            $_POST["id"] ?? "",
            FILTER_VALIDATE_INT
        );

        $nombre = trim($_POST["nombre"] ?? "");
        $apellidos = trim($_POST["apellidos"] ?? "");
        $correo = trim($_POST["correo"] ?? "");
        $contrasena = $_POST["contraseña"] ?? "";

        $datosFormulario = [
            "id" => $id,
            "nombre" => $nombre,
            "apellidos" => $apellidos,
            "correo" => $correo
        ];

        $modalInicial = "editar";

        if (
            !$id ||
            $nombre === "" ||
            $apellidos === "" ||
            $correo === ""
        ) {

            $error = "Completa todos los campos obligatorios.";

        } elseif (
            strlen($nombre) > 50 ||
            strlen($apellidos) > 50 ||
            strlen($correo) > 150 ||
            strlen($contrasena) > 255
        ) {

            $error = "Uno de los campos supera la longitud permitida.";

        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

            $error = "Ingresa un correo electrónico válido.";

        } else {

            try {

                // SI SE ESCRIBIÓ UNA NUEVA CONTRASEÑA

                if ($contrasena !== "") {

                    $contrasenaSegura = password_hash(
                        $contrasena,
                        PASSWORD_DEFAULT
                    );

                    $consulta = $conexion->prepare("
                        UPDATE docentes
                        SET nombre = ?,
                            apellidos = ?,
                            correo = ?,
                            contraseña = ?
                        WHERE id = ?
                    ");

                    $consulta->execute([
                        $nombre,
                        $apellidos,
                        $correo,
                        $contrasenaSegura,
                        $id
                    ]);

                } else {

                    // CONSERVAR LA CONTRASEÑA ACTUAL

                    $consulta = $conexion->prepare("
                        UPDATE docentes
                        SET nombre = ?,
                            apellidos = ?,
                            correo = ?
                        WHERE id = ?
                    ");

                    $consulta->execute([
                        $nombre,
                        $apellidos,
                        $correo,
                        $id
                    ]);

                }

                $_SESSION["mensaje_docentes"] =
                    "¡Docente actualizado correctamente!";

                header("Location: docentes.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() == "23000") {

                    $error = "Este correo ya está registrado.";

                } else {

                    $error = "No se pudieron guardar los cambios.";

                }
            }
        }
    }

    // ============================================
    // 6.3 ELIMINAR DOCENTE
    // ============================================

    elseif ($accion === "eliminar") {

        $id = filter_var(
            $_POST["id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if ($id) {

            try {

                $consulta = $conexion->prepare("
                    DELETE FROM docentes
                    WHERE id = ?
                ");

                $consulta->execute([$id]);

                if ($consulta->rowCount() > 0) {

                    $_SESSION["mensaje_docentes"] =
                        "¡Docente eliminado correctamente!";

                } else {

                    $_SESSION["mensaje_docentes"] =
                        "No se encontró el docente seleccionado.";

                }

                header("Location: docentes.php");
                exit;

            } catch (PDOException $e) {

                $_SESSION["mensaje_docentes"] =
                    "No se pudo eliminar el docente.";

                header("Location: docentes.php");
                exit;
            }
        }
    }
}

// ================================================
// 7. CONSULTAR DOCENTES
// ================================================

try {

    $consulta = $conexion->prepare("
        SELECT
            id,
            nombre,
            apellidos,
            correo
        FROM docentes
        ORDER BY id ASC
    ");

    $consulta->execute();

    $docentes = $consulta->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    die("Error al consultar docentes: " . $e->getMessage());

}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Docentes</title>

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
    background: white;
    color: black;
}

/* ================================================
   2. PANEL PRINCIPAL
================================================ */

.panel {
    display: flex;
    width: 100%;
    min-height: 100vh;
}

/* ================================================
   3. MENÚ LATERAL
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
    word-spacing: 2px;
    transition: 0.2s;
}

.opcion-menu:hover {
    background-color: #496cb2;
}

.opcion-menu.activo {
    background-color: white;
    border: 1px solid #555;
}

/* ICONOS */

.icono {
    font-size: 24px;
    width: 25px;
    text-align: center;
    filter: grayscale(100%);
}

/* ================================================
   4. CONTENIDO PRINCIPAL
================================================ */

.contenido-principal {
    flex: 1;
    min-width: 0;
    background-color: white;
    padding: 55px 22px 20px;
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

/* ================================================
   5. BOTÓN AGREGAR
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

.btn-agregar {
    width: 185px;
    min-height: 52px;
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 9px;
    background-color: #6485c8;
    border: 1px solid #405f9c;
    border-radius: 12px;
    color: black;
    text-decoration: none;
    font-size: 16px;
    word-spacing: 2px;
    transition: 0.2s;
    cursor: pointer;
    font-family: inherit;
}

.btn-agregar:hover {
    background-color: #496cb2;
}

.icono-agregar {
    font-size: 24px;
    filter: grayscale(100%);
}

/* ================================================
   6. TABLA DE DOCENTES
================================================ */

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

/* ENCABEZADO */

thead {
    background-color: #99d9f1;
}

th {
    height: 40px;
    padding: 7px 12px;
    border: 1px solid #555;
    text-align: center;
    font-size: 15px;
    font-weight: normal;
}

/* CELDAS */

td {
    border: 1px solid #555;
    padding: 12px 10px;
    vertical-align: middle;
    font-size: 14px;
    line-height: 1.2;
}

tbody tr {
    height: 50px;
}

/* ANCHOS DE COLUMNAS
   Se distribuyen las 7 columnas para que ninguna
   ocupe el espacio sobrante de la tabla.
*/

th:nth-child(1),
td:nth-child(1) {
    width: 6%;
    text-align: center;
}

th:nth-child(2),
td:nth-child(2) {
    width: 19%;
    text-align: left;
}

th:nth-child(3),
td:nth-child(3) {
    width: 19%;
    text-align: left;
}

th:nth-child(4),
td:nth-child(4) {
    width: 24%;
    text-align: center;
    overflow-wrap: anywhere;
}

th:nth-child(5),
td:nth-child(5) {
    width: 17%;
    text-align: center;
}

th:nth-child(6),
td:nth-child(6),
th:nth-child(7),
td:nth-child(7) {
    width: 7.5%;
    text-align: center;
}

/* CONTRASEÑA */

td strong {
    font-weight: bold;
}

/* CORREO */

.correo {
    color: black;
    text-decoration: underline;
    overflow-wrap: anywhere;
}

/* ================================================
   7. BOTONES DE ACCIONES
================================================ */

.acciones a,
.acciones button {
    display: inline-block;
    font-size: 25px;
    color: black;
    text-decoration: none;
    cursor: pointer;
    transition: 0.2s;
}

.acciones button {
    background: none;
    border: none;
    font-family: inherit;
}

.editar:hover {
    color: #496cb2;
}

.eliminar:hover {
    color: red;
}

/* ================================================
   8. VENTANAS EMERGENTES
================================================ */

.modal-fondo {
    display: none;
    position: fixed;
    z-index: 1000;
    inset: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.35);
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.modal-fondo.mostrar {
    display: flex;
}

/* ================================================
   9. VENTANA DE CONFIRMACIÓN
================================================ */

.modal-confirmacion {
    width: 100%;
    max-width: 360px;
    background: #99d9f1;
    border: 2px solid #405f9c;
    border-radius: 12px;
    padding: 25px;
    text-align: center;
}

.modal-confirmacion p {
    font-size: 19px;
    margin-bottom: 20px;
}

/* BOTONES DE CONFIRMACIÓN */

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
    background: #6485c8;
    color: black;
    font-family: inherit;
    font-size: 16px;
    cursor: pointer;
}

.botones-modal button:hover {
    background: #496cb2;
}

/* ================================================
   10. FORMULARIOS EMERGENTES
================================================ */

.modal-contenido {
    width: 100%;
    max-width: 455px;
    max-height: 90vh;
    overflow-y: auto;
    background: white;
    border: 2px solid #2196e6;
    padding: 25px 32px;
    text-align: left;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.modal-contenido h2 {
    font-size: 25px;
    text-align: center;
    margin-bottom: 22px;
    font-weight: normal;
}

/* ================================================
   11. CAMPOS
================================================ */

.campo-modal {
    margin-bottom: 18px;
}

.campo-modal label {
    display: block;
    font-size: 16px;
    margin-bottom: 7px;
}

.campo-modal input {
    width: 100%;
    height: 42px;
    padding: 9px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background: white;
    font-family: Georgia, "Times New Roman", serif;
    font-size: 15px;
}

.campo-modal input:focus {
    outline: none;
    border: 2px solid #2196e6;
}

/* ================================================
   12. BOTONES DEL FORMULARIO
================================================ */

.botones-formulario {
    display: flex;
    justify-content: center;
    gap: 25px;
    margin-top: 30px;
}

.btn-modal {
    width: 125px;
    min-height: 45px;
    border: 1px solid #405f9c;
    border-radius: 10px;
    background: #6485c8;
    color: black;
    font-family: inherit;
    font-size: 15px;
    cursor: pointer;
}

.btn-modal:hover {
    background: #496cb2;
}

.btn-cancelar {
    background: #ddd;
    border-color: #777;
}

.btn-cancelar:hover {
    background: #bbb;
}

/* ================================================
   13. MENSAJES DE ERROR
================================================ */

.error-modal {
    color: #b00020;
    font-size: 14px;
    margin-bottom: 15px;
    text-align: center;
}

/* ================================================
   14. DISEÑO RESPONSIVE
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
        padding: 25px 15px 20px;
    }

    .barra-superior h1 {
        font-size: 25px;
    }

    .barra-acciones {
        margin-top: 30px;
        flex-wrap: wrap;
    }

    table {
        min-width: 750px;
    }

    .btn-agregar {
        width: 100%;
    }

}

</style>

</head>

<body>

<div class="panel">

    <!-- =========================================
         MENÚ LATERAL
    ========================================== -->

    <aside class="menu-lateral">

        <h2 class="instituto">
            INSTITUTO TECNOLÓGICO
            DE SALINA CRUZ
        </h2>

        <p class="nombre-usuario">
            Administración de redes
        </p>

        <nav>

            <a href="inicio.php" class="opcion-menu">
                Inicio
            </a>

            <a href="docentes.php" class="opcion-menu activo">
                <span class="icono">👤</span>
                Docentes
            </a>

            <a href="documentos.php" class="opcion-menu">
                <span class="icono">▤</span>
                Documentos
            </a>

            <a href="alumnos.php" class="opcion-menu">
                <span class="icono">👤</span>
                Alumnos
            </a>

            <a href="temas.php" class="opcion-menu">
                <span class="icono">▤</span>
                Temas
            </a>

        </nav>

    </aside>

    <!-- =========================================
         CONTENIDO PRINCIPAL
    ========================================== -->

    <main class="contenido-principal">

        <header class="barra-superior">

            <h1>Docentes</h1>

        </header>

        <!-- BOTÓN AGREGAR -->

        <div class="barra-acciones">

            <button
                type="button"
                class="btn-agregar"
                onclick="abrirConfirmacionAgregar()"
            >

                <span class="icono-agregar">👤</span>

                Agregar docentes

            </button>

        </div>

        <!-- =====================================
             TABLA DE DOCENTES
        ====================================== -->

        <section class="tabla-contenedor">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Nombre</th>

                        <th>Apellidos</th>

                        <th>Correo</th>

                        <th>Contraseña</th>

                        <th></th>

                        <th></th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (count($docentes) > 0): ?>

                        <?php foreach ($docentes as $docente): ?>

                        <tr>

                            <!-- ID -->

                            <td>
                                <?= limpiar($docente["id"]) ?>
                            </td>

                            <!-- NOMBRE -->

                            <td>
                                <?= limpiar($docente["nombre"]) ?>
                            </td>

                            <!-- APELLIDOS -->

                            <td>
                                <?= limpiar($docente["apellidos"]) ?>
                            </td>

                            <!-- CORREO -->

                            <td>

                                <a
                                    class="correo"
                                    href="mailto:<?= limpiar($docente["correo"]) ?>"
                                >

                                    <?= limpiar($docente["correo"]) ?>

                                </a>

                            </td>

                            <!-- CONTRASEÑA -->

                            <td>
                                <strong>Protegida</strong>
                            </td>

                            <!-- EDITAR -->

                            <td>

                                <div class="acciones">

                                    <button
                                        type="button"
                                        class="editar"
                                        title="Editar docente"
                                        onclick='abrirConfirmacionEditar(
                                            <?= htmlspecialchars(
                                                json_encode([
                                                    "id" => $docente["id"],
                                                    "nombre" => $docente["nombre"],
                                                    "apellidos" => $docente["apellidos"],
                                                    "correo" => $docente["correo"]
                                                ],
                                                JSON_HEX_APOS |
                                                JSON_HEX_QUOT |
                                                JSON_HEX_TAG |
                                                JSON_HEX_AMP
                                                ),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        )'
                                    >

                                        ✎

                                    </button>

                                </div>

                            </td>

                            <!-- ELIMINAR -->

                            <td>

                                <div class="acciones">

                                    <button
                                        type="button"
                                        class="eliminar"
                                        title="Eliminar docente"
                                        onclick='abrirConfirmacionEliminar(
                                            <?= (int)$docente["id"] ?>,
                                            <?= htmlspecialchars(
                                                json_encode(
                                                    $docente["nombre"] . " " . $docente["apellidos"],
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_QUOT |
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_AMP
                                                ),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        )'
                                    >

                                        🗑

                                    </button>

                                </div>

                            </td>

                        </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td
                                colspan="7"
                                style="text-align:center; padding:20px;"
                            >

                                No hay docentes registrados.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>


<!-- =============================================
     VENTANA DE CONFIRMACIÓN
============================================== -->

<div class="modal-fondo" id="modalConfirmacion">

    <div class="modal-confirmacion">

        <p id="textoConfirmacion">
            ¿Deseas realizar esta acción?
        </p>

        <div class="botones-modal">

            <button
                type="button"
                onclick="aceptarConfirmacion()"
            >
                Sí
            </button>

            <button
                type="button"
                onclick="cerrarVentanas()"
            >
                No
            </button>

        </div>

    </div>

</div>


<!-- =============================================
     VENTANA AGREGAR DOCENTE
============================================== -->

<div class="modal-fondo" id="modalAgregar">

    <div class="modal-contenido">

        <h2>Agregar docente</h2>

        <?php if ($modalInicial === "agregar" && $error !== ""): ?>

            <p class="error-modal">
                <?= limpiar($error) ?>
            </p>

        <?php endif; ?>

        <form
            method="POST"
            action="docentes.php"
            autocomplete="off"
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

            <!-- NOMBRE -->

            <div class="campo-modal">

                <label>Nombre</label>

                <input
                    type="text"
                    name="nombre"
                    maxlength="50"
                    placeholder="Escribe tu nombre"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["nombre"] ?? "") : "" ?>"
                    required
                >

            </div>

            <!-- APELLIDOS -->

            <div class="campo-modal">

                <label>Apellidos</label>

                <input
                    type="text"
                    name="apellidos"
                    maxlength="50"
                    placeholder="Escribe tus apellidos"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["apellidos"] ?? "") : "" ?>"
                    required
                >

            </div>

            <!-- CORREO -->

            <div class="campo-modal">

                <label>Correo</label>

                <input
                    type="email"
                    name="correo"
                    maxlength="150"
                    placeholder="Escribe tu correo electrónico"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["correo"] ?? "") : "" ?>"
                    required
                >

            </div>

            <!-- CONTRASEÑA -->

            <div class="campo-modal">

                <label>Contraseña</label>

                <input
                    type="password"
                    name="contraseña"
                    maxlength="255"
                    placeholder="Crea una contraseña"
                    autocomplete="new-password"
                    required
                >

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
                    onclick="cancelarAgregar()"
                >
                    Cancelar
                </button>

            </div>

        </form>

    </div>

</div>


<!-- =============================================
     VENTANA EDITAR DOCENTE
============================================== -->

<div class="modal-fondo" id="modalEditar">

    <div class="modal-contenido">

        <h2>Editar docente</h2>

        <?php if ($modalInicial === "editar" && $error !== ""): ?>

            <p class="error-modal">
                <?= limpiar($error) ?>
            </p>

        <?php endif; ?>

        <form
            method="POST"
            action="docentes.php"
            autocomplete="off"
        >

            <input
                type="hidden"
                name="token"
                value="<?= limpiar($token) ?>"
            >

            <input
                type="hidden"
                name="accion"
                value="editar"
            >

            <input
                type="hidden"
                name="id"
                id="editarId"
                value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["id"] ?? "") : "" ?>"
            >

            <!-- NOMBRE -->

            <div class="campo-modal">

                <label>Nombre</label>

                <input
                    type="text"
                    name="nombre"
                    id="editarNombre"
                    maxlength="50"
                    placeholder="Escribe el nombre"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["nombre"] ?? "") : "" ?>"
                    required
                >

            </div>

            <!-- APELLIDOS -->

            <div class="campo-modal">

                <label>Apellidos</label>

                <input
                    type="text"
                    name="apellidos"
                    id="editarApellidos"
                    maxlength="50"
                    placeholder="Escribe los apellidos"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["apellidos"] ?? "") : "" ?>"
                    required
                >

            </div>

            <!-- CORREO -->

            <div class="campo-modal">

                <label>Correo</label>

                <input
                    type="email"
                    name="correo"
                    id="editarCorreo"
                    maxlength="150"
                    placeholder="Escribe el correo electrónico"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                    value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["correo"] ?? "") : "" ?>"
                    required
                >

            </div>

            <!-- NUEVA CONTRASEÑA -->

            <div class="campo-modal">

                <label>Nueva contraseña</label>

                <input
                    type="password"
                    name="contraseña"
                    maxlength="255"
                    placeholder="Dejar vacío para conservarla"
                    autocomplete="new-password"
                >

            </div>

            <!-- BOTONES -->

            <div class="botones-formulario">

                <button
                    type="submit"
                    class="btn-modal"
                >
                    Guardar cambios
                </button>

                <button
                    type="button"
                    class="btn-modal btn-cancelar"
                    onclick="cerrarVentanas()"
                >
                    Cancelar
                </button>

            </div>

        </form>

    </div>

</div>


<!-- =============================================
     FORMULARIO OCULTO PARA ELIMINAR
============================================== -->

<form
    method="POST"
    action="docentes.php"
    id="formEliminar"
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
        id="eliminarId"
    >

</form>


<!-- =============================================
     FUNCIONES JAVASCRIPT
============================================== -->

<script>

// ================================================
// 1. ACCIÓN PENDIENTE
// ================================================

let accionPendiente = "";
let docenteSeleccionado = null;


// ================================================
// 2. MOSTRAR Y OCULTAR VENTANAS
// ================================================

function mostrarModal(id) {

    document.getElementById(id)
        .classList.add("mostrar");

}

function ocultarModal(id) {

    document.getElementById(id)
        .classList.remove("mostrar");

}


// ================================================
// 3. AGREGAR DOCENTE
// ================================================

function abrirConfirmacionAgregar() {

    accionPendiente = "agregar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas agregar un nuevo docente?";

    mostrarModal("modalConfirmacion");

}


// ================================================
// 4. EDITAR DOCENTE
// ================================================

function abrirConfirmacionEditar(docente) {

    docenteSeleccionado = docente;

    accionPendiente = "editar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas editar los datos de " +
        docente.nombre + " " + docente.apellidos + "?";

    mostrarModal("modalConfirmacion");

}


// ================================================
// 5. ELIMINAR DOCENTE
// ================================================

function abrirConfirmacionEliminar(id, nombre) {

    docenteSeleccionado = {
        id: id
    };

    accionPendiente = "eliminar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas eliminar al docente " + nombre + "?";

    mostrarModal("modalConfirmacion");

}


// ================================================
// 6. ACEPTAR CONFIRMACIÓN
// ================================================

function aceptarConfirmacion() {

    ocultarModal("modalConfirmacion");

    if (accionPendiente === "agregar") {

        // ABRIR FORMULARIO AGREGAR

        mostrarModal("modalAgregar");

    } else if (accionPendiente === "editar") {

        // CARGAR DATOS DEL DOCENTE

        document.getElementById("editarId").value =
            docenteSeleccionado.id;

        document.getElementById("editarNombre").value =
            docenteSeleccionado.nombre;

        document.getElementById("editarApellidos").value =
            docenteSeleccionado.apellidos;

        document.getElementById("editarCorreo").value =
            docenteSeleccionado.correo;

        // ABRIR FORMULARIO EDITAR

        mostrarModal("modalEditar");

    } else if (accionPendiente === "eliminar") {

        // ELIMINAR DOCENTE

        document.getElementById("eliminarId").value =
            docenteSeleccionado.id;

        document.getElementById("formEliminar").submit();

    }

}


// ================================================
// 7. CERRAR VENTANAS
// ================================================

function cerrarVentanas() {

    ocultarModal("modalConfirmacion");

    ocultarModal("modalAgregar");

    ocultarModal("modalEditar");

    accionPendiente = "";

    docenteSeleccionado = null;

}


// ================================================
// 8. CANCELAR AGREGAR DOCENTE
// ================================================

function cancelarAgregar() {

    // LIMPIAR FORMULARIO

    document.querySelector("#modalAgregar form").reset();

    // CERRAR VENTANAS

    cerrarVentanas();

    // LIMPIAR DATOS TEMPORALES

    accionPendiente = "";

    docenteSeleccionado = null;

    // REGRESAR A LA TABLA COMPLETA

    window.location.href = "docentes.php";

}


// ================================================
// 9. ABRIR FORMULARIO AUTOMÁTICAMENTE
//    SI EXISTE UN ERROR
// ================================================

<?php if ($modalInicial === "agregar"): ?>

    mostrarModal("modalAgregar");

<?php elseif ($modalInicial === "editar"): ?>

    docenteSeleccionado = {

        id: <?= json_encode($datosFormulario["id"] ?? "") ?>,

        nombre: <?= json_encode($datosFormulario["nombre"] ?? "") ?>,

        apellidos: <?= json_encode($datosFormulario["apellidos"] ?? "") ?>,

        correo: <?= json_encode($datosFormulario["correo"] ?? "") ?>

    };

    document.getElementById("editarId").value =
        docenteSeleccionado.id;

    document.getElementById("editarNombre").value =
        docenteSeleccionado.nombre;

    document.getElementById("editarApellidos").value =
        docenteSeleccionado.apellidos;

    document.getElementById("editarCorreo").value =
        docenteSeleccionado.correo;

    mostrarModal("modalEditar");

<?php endif; ?>

// ================================================
// 10. MOSTRAR MENSAJE DE RESULTADO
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

</body>
</html>
