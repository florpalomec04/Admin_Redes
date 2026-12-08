
<?php
session_start();

// VERIFICAR SESIÓN
if (!isset($_SESSION["id"]) || $_SESSION["rol"] !== "administrador") {
    header("Location: ../login.php");
    exit;
}

// FUNCIÓN PARA PROTEGER TEXTO
function limpiar($dato) {
    return htmlspecialchars((string)$dato, ENT_QUOTES, "UTF-8");
}

// FUNCIÓN PARA RESALTAR COINCIDENCIAS DE BÚSQUEDA
function resaltar($texto, $busqueda) {
    $texto = limpiar($texto);

    if ($busqueda === "") {
        return $texto;
    }

    $buscar = limpiar($busqueda);
    $patron = '/' . preg_quote($buscar, '/') . '/iu';

    return preg_replace($patron, '<mark>$0</mark>', $texto);
}

// CONEXIÓN
require_once __DIR__ . "/../config/conexion.php";

// PROTECCIÓN CSRF
if (empty($_SESSION["token_alumnos"])) {
    $_SESSION["token_alumnos"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_alumnos"];
$error = "";
$modalInicial = "";
$datosFormulario = [];

// MENSAJE DE ÉXITO
$mensaje = $_SESSION["mensaje_alumnos"] ?? "";
unset($_SESSION["mensaje_alumnos"]);

// PROCESAR ACCIONES
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["token"]) ||
        !hash_equals($token, $_POST["token"])
    ) {
        die("Solicitud no válida. Recarga la página e inténtalo nuevamente.");
    }

    $accion = $_POST["accion"] ?? "";

    // AGREGAR ALUMNO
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

                $contrasenaSegura = password_hash(
                    $contrasena,
                    PASSWORD_DEFAULT
                );

                $consulta = $conexion->prepare("
                    INSERT INTO alumnos
                    (nombre, apellidos, correo, contraseña)
                    VALUES (?, ?, ?, ?)
                ");

                $consulta->execute([
                    $nombre,
                    $apellidos,
                    $correo,
                    $contrasenaSegura
                ]);

                $_SESSION["mensaje_alumnos"] =
                    "¡Alumno agregado correctamente!";

                header("Location: alumnos.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() == "23000") {
                    $error = "Este correo ya está registrado.";
                } else {
                    $error = "No se pudo agregar el alumno.";
                }
            }
        }
    }

    // EDITAR ALUMNO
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

                if ($contrasena !== "") {

                    $contrasenaSegura = password_hash(
                        $contrasena,
                        PASSWORD_DEFAULT
                    );

                    $consulta = $conexion->prepare("
                        UPDATE alumnos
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

                    $consulta = $conexion->prepare("
                        UPDATE alumnos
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

                $_SESSION["mensaje_alumnos"] =
                    "¡Alumno actualizado correctamente!";

                header("Location: alumnos.php");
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

    // ELIMINAR ALUMNO
    elseif ($accion === "eliminar") {

        $id = filter_var(
            $_POST["id"] ?? "",
            FILTER_VALIDATE_INT
        );

        if ($id) {

            try {

                $consulta = $conexion->prepare("
                    DELETE FROM alumnos WHERE id = ?
                ");

                $consulta->execute([$id]);

                if ($consulta->rowCount() > 0) {

                    $_SESSION["mensaje_alumnos"] =
                        "¡Alumno eliminado correctamente!";

                } else {

                    $_SESSION["mensaje_alumnos"] =
                        "No se encontró el alumno seleccionado.";
                }

                header("Location: alumnos.php");
                exit;

            } catch (PDOException $e) {

                $_SESSION["mensaje_alumnos"] =
                    "No se pudo eliminar el alumno.";

                header("Location: alumnos.php");
                exit;
            }
        }
    }
}

// BUSCADOR DE ALUMNOS
$busqueda = trim($_GET["buscar"] ?? "");

// CONSULTAR ALUMNOS
try {

    if ($busqueda !== "") {

        $consulta = $conexion->prepare("
            SELECT id, nombre, apellidos, correo
            FROM alumnos
            WHERE CAST(id AS CHAR) LIKE ?
               OR nombre LIKE ?
               OR apellidos LIKE ?
               OR CONCAT(nombre, ' ', apellidos) LIKE ?
               OR correo LIKE ?
            ORDER BY id ASC
        ");

        $filtro = "%" . $busqueda . "%";

        $consulta->execute([
            $filtro,
            $filtro,
            $filtro,
            $filtro,
            $filtro
        ]);

    } else {

        $consulta = $conexion->prepare("
            SELECT id, nombre, apellidos, correo
            FROM alumnos
            ORDER BY id ASC
        ");

        $consulta->execute();
    }

    $alumnos = $consulta->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error al consultar alumnos: " . $e->getMessage());
}

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Alumnos</title>

<style>

/* CONFIGURACIÓN GENERAL */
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

/* PANEL PRINCIPAL */
.panel {
    display: flex;
    width: 100%;
    min-height: 100vh;
}

/* MENÚ LATERAL */
.menu-lateral {
    width: 24.3%;
    min-width: 280px;
    min-height: 100vh;
    background-color: #99d9f1;
    padding: 55px 30px;
    text-align: center;
}

/* NOMBRE DEL INSTITUTO */
.instituto {
    font-size: 23px;
    line-height: 1.2;
    margin-bottom: 5px;
    font-weight: bold;
}

/* SUBTÍTULO */
.nombre-usuario {
    font-size: 17px;
    margin-top: 20px;
    margin-bottom: 54px;
}

/* NAVEGACIÓN */
nav {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 13px;
}

/* BOTONES DEL MENÚ */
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

/* CONTENIDO PRINCIPAL */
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

/* BUSCADOR Y BOTÓN AGREGAR */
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

/* RESALTAR RESULTADOS */
mark {
    background-color: #ffe66d;
    color: #000;
    padding: 2px 3px;
    border-radius: 3px;
    font-weight: bold;
}

/* TABLA */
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

/* ANCHOS DE COLUMNAS */
th:nth-child(1),
td:nth-child(1) {
    width: 6%;
    text-align: center;
}

th:nth-child(2),
td:nth-child(2) {
    width: 24%;
    text-align: left;
}

th:nth-child(3),
td:nth-child(3) {
    width: 24%;
    text-align: left;
}

th:nth-child(4),
td:nth-child(4) {
    width: 17%;
    text-align: center;
}

th:nth-child(5),
td:nth-child(5),
th:nth-child(6),
td:nth-child(6) {
    width: 5%;
    text-align: center;
}

/* CORREO */
.correo {
    color: black;
    text-decoration: underline;
}

/* ACCIONES */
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

/* VENTANAS EMERGENTES */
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

/* VENTANA DE CONFIRMACIÓN */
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

/* FORMULARIOS EMERGENTES */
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

/* CAMPOS */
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

/* BOTONES DEL FORMULARIO */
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

/* MENSAJES */
.error-modal {
    color: #b00020;
    font-size: 14px;
    margin-bottom: 15px;
    text-align: center;
}

/* DISEÑO RESPONSIVE */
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

    .busqueda {
        width: 100%;
        flex: 1 1 100%;
        margin-left: 0;
    }

    .busqueda input {
        max-width: none;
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

    <!-- MENÚ LATERAL -->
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

            <a href="docentes.php" class="opcion-menu">
                <span class="icono">👤</span>
                Docentes
            </a>

            <a href="documentos.php" class="opcion-menu">
                <span class="icono">▤</span>
                Documentos
            </a>

            <a href="alumnos.php" class="opcion-menu activo">
                <span class="icono">👤</span>
                Alumnos
            </a>

            <a href="temas.php" class="opcion-menu">
                <span class="icono" style="color: black;">▤</span>
                Temas
            </a>

        </nav>

    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="contenido-principal">

        <header class="barra-superior">
            <h1>Alumnos</h1>
        </header>

        <!-- BUSCADOR Y BOTÓN AGREGAR -->
        <div class="barra-acciones">

            <form method="GET"
                  action="alumnos.php"
                  class="busqueda"
                  id="formBusqueda">
                <span class="icono-buscar">⌕</span>
                <input
                    type="text"
                    name="buscar"
                    id="inputBusqueda"
                    placeholder="Buscar alumno"
                    value="<?= limpiar($busqueda) ?>"
                    autocomplete="off"
                    autocorrect="off"
                    spellcheck="false"
                >

            </form>

            <button type="button"
                    class="btn-agregar"
                    onclick="abrirConfirmacionAgregar()">

                <span class="icono-agregar">👤</span>
                Agregar alumno
            </button>

        </div>

        <!-- TABLA DE ALUMNOS -->
        <section class="tabla-contenedor">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Contraseña</th>
                        <th></th>
                        <th></th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (count($alumnos) > 0): ?>

                        <?php foreach ($alumnos as $alumno): ?>

                        <tr>

                            <td>
                                <?= resaltar($alumno["id"], $busqueda) ?>
                            </td>

                            <td>
                                <?= resaltar(
                                    $alumno["nombre"] . " " . $alumno["apellidos"],
                                    $busqueda
                                ) ?>
                            </td>

                            <td>

                                <a class="correo"
                                   href="mailto:<?= limpiar($alumno["correo"]) ?>">

                                    <?= resaltar($alumno["correo"], $busqueda) ?>

                                </a>

                            </td>

                            <td>
                                <strong>Protegida</strong>
                            </td>

                            <!-- EDITAR -->
                            <td>

                                <div class="acciones">

                                    <button type="button"
                                            class="editar"
                                            title="Editar alumno"
                                            onclick='abrirConfirmacionEditar(
                                                <?= htmlspecialchars(
                                                    json_encode([
                                                        "id" => $alumno["id"],
                                                        "nombre" => $alumno["nombre"],
                                                        "apellidos" => $alumno["apellidos"],
                                                        "correo" => $alumno["correo"]
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            )'>

                                        ✎

                                    </button>

                                </div>

                            </td>

                            <!-- ELIMINAR -->
                            <td>

                                <div class="acciones">

                                    <button type="button"
                                            class="eliminar"
                                            title="Eliminar alumno"
                                            onclick='abrirConfirmacionEliminar(
                                                <?= (int)$alumno["id"] ?>,
                                                <?= htmlspecialchars(
                                                    json_encode(
                                                        $alumno["nombre"] . " " . $alumno["apellidos"],
                                                        JSON_HEX_APOS | JSON_HEX_QUOT
                                                    ),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            )'>

                                        🗑

                                    </button>

                                </div>

                            </td>

                        </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="6"
                                style="text-align:center; padding:20px;">

                                <?= $busqueda !== ""
                                    ? "No se encontraron alumnos con esa búsqueda."
                                    : "No hay alumnos registrados." ?>

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

    </main>

</div>


<!-- VENTANA DE CONFIRMACIÓN -->
<div class="modal-fondo" id="modalConfirmacion">

    <div class="modal-confirmacion">

        <p id="textoConfirmacion">
            ¿Deseas realizar esta acción?
        </p>

        <div class="botones-modal">

            <button type="button" onclick="aceptarConfirmacion()">
                Sí
            </button>

            <button type="button" onclick="cerrarVentanas()">
                No
            </button>

        </div>

    </div>

</div>


<!-- VENTANA AGREGAR -->
<div class="modal-fondo" id="modalAgregar">

    <div class="modal-contenido">

        <h2>Agregar alumno</h2>

        <?php if ($modalInicial === "agregar" && $error !== ""): ?>

            <p class="error-modal">
                <?= limpiar($error) ?>
            </p>

        <?php endif; ?>

        <form method="POST"
              action="alumnos.php"
              autocomplete="off">

            <input type="hidden"
                   name="token"
                   value="<?= limpiar($token) ?>">

            <input type="hidden"
                   name="accion"
                   value="agregar">

            <div class="campo-modal">

                <label>Nombre</label>

                <input type="text"
                       name="nombre"
                       maxlength="50"
                       placeholder="Escribe tu nombre"
                       autocomplete="off"
                       autocorrect="off"
                       spellcheck="false"
                       value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["nombre"] ?? "") : "" ?>"
                       required>

            </div>

            <div class="campo-modal">

                <label>Apellidos</label>

                <input type="text"
                       name="apellidos"
                       maxlength="50"
                       placeholder="Escribe tus apellidos"
                       autocomplete="off"
                       autocorrect="off"
                       spellcheck="false"
                       value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["apellidos"] ?? "") : "" ?>"
                       required>

            </div>

            <div class="campo-modal">

                <label>Correo</label>

                <input type="email"
                       name="correo"
                       maxlength="150"
                       placeholder="Escribe tu correo electrónico"
                       autocomplete="off"
                       autocorrect="off"
                       spellcheck="false"
                       value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["correo"] ?? "") : "" ?>"
                       required>

            </div>

            <div class="campo-modal">

                <label>Contraseña</label>

                <input type="password"
                       name="contraseña"
                       maxlength="255"
                       placeholder="Crea una contraseña"
                       autocomplete="new-password"
                       required>

            </div>

            <div class="botones-formulario">

                <button type="submit" class="btn-modal">
                    Agregar
                </button>

                <button type="button"
                        class="btn-modal btn-cancelar"
                        onclick="cancelarAgregar()">

                    Cancelar

                </button>

            </div>

        </form>

    </div>

</div>


<!-- VENTANA EDITAR -->
<div class="modal-fondo" id="modalEditar">

    <div class="modal-contenido">

        <h2>Editar alumno</h2>

        <?php if ($modalInicial === "editar" && $error !== ""): ?>

            <p class="error-modal">
                <?= limpiar($error) ?>
            </p>

        <?php endif; ?>

        <form method="POST"
              action="alumnos.php"
              autocomplete="off">

            <input type="hidden"
                   name="token"
                   value="<?= limpiar($token) ?>">

            <input type="hidden"
                   name="accion"
                   value="editar">

            <input type="hidden"
                   name="id"
                   id="editarId"
                   value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["id"] ?? "") : "" ?>">

            <div class="campo-modal">

                <label>Nombre</label>

                <input type="text"
                       name="nombre"
                       id="editarNombre"
                       maxlength="50"
                       placeholder="Escribe el nombre"
                       autocomplete="off"
                       autocorrect="off"
                       spellcheck="false"
                       value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["nombre"] ?? "") : "" ?>"
                       required>

            </div>

            <div class="campo-modal">

                <label>Apellidos</label>

                <input type="text"
                       name="apellidos"
                       id="editarApellidos"
                       maxlength="50"
                       placeholder="Escribe los apellidos"
                       autocomplete="off"
                       autocorrect="off"
                       spellcheck="false"
                       value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["apellidos"] ?? "") : "" ?>"
                       required>

            </div>

            <div class="campo-modal">

                <label>Correo</label>

                <input type="email"
                       name="correo"
                       id="editarCorreo"
                       maxlength="150"
                       placeholder="Escribe el correo electrónico"
                       autocomplete="off"
                       autocorrect="off"
                       spellcheck="false"
                       value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["correo"] ?? "") : "" ?>"
                       required>

            </div>

            <div class="campo-modal">

                <label>Nueva contraseña</label>

                <input type="password"
                       name="contraseña"
                       maxlength="255"
                       placeholder="Dejar vacío para conservarla"
                       autocomplete="new-password">

            </div>

            <div class="botones-formulario">

                <button type="submit" class="btn-modal">
                    Guardar cambios
                </button>

                <button type="button"
                        class="btn-modal btn-cancelar"
                        onclick="cerrarVentanas()">

                    Cancelar

                </button>

            </div>

        </form>

    </div>

</div>


<!-- FORMULARIO OCULTO PARA ELIMINAR -->
<form method="POST"
      action="alumnos.php"
      id="formEliminar">

    <input type="hidden"
           name="token"
           value="<?= limpiar($token) ?>">

    <input type="hidden"
           name="accion"
           value="eliminar">

    <input type="hidden"
           name="id"
           id="eliminarId">

</form>


<!-- FUNCIONES JAVASCRIPT -->
<script>

// ACCIÓN PENDIENTE
let accionPendiente = "";
let alumnoSeleccionado = null;

// ABRIR VENTANAS
function mostrarModal(id) {
    document.getElementById(id).classList.add("mostrar");
}

function ocultarModal(id) {
    document.getElementById(id).classList.remove("mostrar");
}

// AGREGAR
function abrirConfirmacionAgregar() {

    accionPendiente = "agregar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas agregar un nuevo alumno?";

    mostrarModal("modalConfirmacion");
}

// EDITAR
function abrirConfirmacionEditar(alumno) {

    alumnoSeleccionado = alumno;
    accionPendiente = "editar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas editar los datos de " +
        alumno.nombre + " " + alumno.apellidos + "?";

    mostrarModal("modalConfirmacion");
}

// ELIMINAR
function abrirConfirmacionEliminar(id, nombre) {

    alumnoSeleccionado = {id: id};
    accionPendiente = "eliminar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas eliminar al alumno " + nombre + "?";

    mostrarModal("modalConfirmacion");
}

// ACEPTAR CONFIRMACIÓN
function aceptarConfirmacion() {

    ocultarModal("modalConfirmacion");

    if (accionPendiente === "agregar") {

        // ABRIR FORMULARIO AGREGAR
        mostrarModal("modalAgregar");

    } else if (accionPendiente === "editar") {

        // CARGAR DATOS DEL ALUMNO
        document.getElementById("editarId").value =
            alumnoSeleccionado.id;

        document.getElementById("editarNombre").value =
            alumnoSeleccionado.nombre;

        document.getElementById("editarApellidos").value =
            alumnoSeleccionado.apellidos;

        document.getElementById("editarCorreo").value =
            alumnoSeleccionado.correo;

        // ABRIR FORMULARIO EDITAR
        mostrarModal("modalEditar");

    } else if (accionPendiente === "eliminar") {

        // ELIMINAR ALUMNO
        document.getElementById("eliminarId").value =
            alumnoSeleccionado.id;

        document.getElementById("formEliminar").submit();
    }
}

// CERRAR VENTANAS
function cerrarVentanas() {

    ocultarModal("modalConfirmacion");
    ocultarModal("modalAgregar");
    ocultarModal("modalEditar");

    accionPendiente = "";
    alumnoSeleccionado = null;
}

// CANCELAR AGREGAR ALUMNO
function cancelarAgregar() {

    // LIMPIAR TODOS LOS CAMPOS DEL FORMULARIO
    document.querySelector("#modalAgregar form").reset();

    // CERRAR TODAS LAS VENTANAS
    cerrarVentanas();

    // LIMPIAR DATOS TEMPORALES
    accionPendiente = "";
    alumnoSeleccionado = null;

    // REGRESAR A LA TABLA COMPLETA DE ALUMNOS
    window.location.href = "alumnos.php";
}


// ABRIR FORMULARIO AUTOMÁTICAMENTE SI HAY ERROR
<?php if ($modalInicial === "agregar"): ?>

    mostrarModal("modalAgregar");

<?php elseif ($modalInicial === "editar"): ?>

    <?php
    $datosEdicion = $datosFormulario;
    ?>

    alumnoSeleccionado = {

        id: <?= json_encode($datosEdicion["id"] ?? "") ?>,

        nombre: <?= json_encode($datosEdicion["nombre"] ?? "") ?>,

        apellidos: <?= json_encode($datosEdicion["apellidos"] ?? "") ?>,

        correo: <?= json_encode($datosEdicion["correo"] ?? "") ?>

    };

    document.getElementById("editarId").value =
        alumnoSeleccionado.id;

    document.getElementById("editarNombre").value =
        alumnoSeleccionado.nombre;

    document.getElementById("editarApellidos").value =
        alumnoSeleccionado.apellidos;

    document.getElementById("editarCorreo").value =
        alumnoSeleccionado.correo;

    mostrarModal("modalEditar");

<?php endif; ?>


// BUSCADOR: AL BORRAR EL TEXTO, REGRESAR A LA TABLA COMPLETA
const inputBusqueda = document.getElementById("inputBusqueda");

if (inputBusqueda) {

    inputBusqueda.addEventListener("input", function() {

        if (
            this.value.trim() === "" &&
            window.location.search !== ""
        ) {

            window.location.href = "alumnos.php";

        }

    });

}


// MENSAJE DE RESULTADO
<?php if ($mensaje !== ""): ?>

    alert(<?= json_encode($mensaje) ?>);

<?php endif; ?>

</script>

</body>
</html>
