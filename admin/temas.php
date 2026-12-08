
<?php
session_start();

// VERIFICAR SESIÓN
if (!isset($_SESSION["id"]) || ($_SESSION["rol"] ?? "") !== "administrador") {
    header("Location: ../login.php");
    exit;
}

// CONEXIÓN
$host = "localhost";
$db = "administracion_redes";
$user = "root";
$password = "";

try {
    $conexion = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $password
    );
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error al conectar con la base de datos.");
}

// FUNCIÓN PARA MOSTRAR TEXTO DE FORMA SEGURA
function limpiar($dato) {
    return htmlspecialchars((string)$dato, ENT_QUOTES, "UTF-8");
}

// FUNCIÓN PARA RESALTAR COINCIDENCIAS
function resaltar($texto, $busqueda) {
    $texto = limpiar($texto);

    if ($busqueda === "") {
        return $texto;
    }

    $buscar = limpiar($busqueda);
    $patron = '/' . preg_quote($buscar, '/') . '/iu';

    return preg_replace($patron, '<mark>$0</mark>', $texto);
}

// FUNCIÓN PARA CONTAR CARACTERES
function contarCaracteres($texto) {
    return function_exists("mb_strlen")
        ? mb_strlen($texto, "UTF-8")
        : strlen($texto);
}

// TOKEN CSRF
if (empty($_SESSION["csrf_temas"])) {
    $_SESSION["csrf_temas"] = bin2hex(random_bytes(32));
}
$token = $_SESSION["csrf_temas"];

$error = "";
$modalInicial = "";
$datosFormulario = [];

// MENSAJE DE ÉXITO
$mensaje = $_SESSION["mensaje_temas"] ?? "";
unset($_SESSION["mensaje_temas"]);

// PROCESAR ACCIONES
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // VERIFICAR TOKEN CSRF
    if (
        !isset($_POST["csrf_token"]) ||
        !is_string($_POST["csrf_token"]) ||
        !hash_equals($token, $_POST["csrf_token"])
    ) {
        die("Solicitud no válida. Recarga la página e inténtalo nuevamente.");
    }

    $accion = $_POST["accion"] ?? "";

    // AGREGAR TEMA
    if ($accion === "agregar") {

        $numeroTexto = trim($_POST["numero_tema"] ?? "");

        $numero = filter_var(
            $numeroTexto,
            FILTER_VALIDATE_INT,
            ["options" => ["min_range" => 1]]
        );

        $nombreTema = trim($_POST["nombre"] ?? "");

        $datosFormulario = [
            "numero_tema" => $numeroTexto,
            "nombre" => $nombreTema
        ];

        $modalInicial = "agregar";

        if ($numero === false || $nombreTema === "") {

            $error = "Completa correctamente todos los campos.";

        } elseif (contarCaracteres($nombreTema) > 255) {

            $error = "El nombre del tema no debe superar 255 caracteres.";

        } else {

            try {

                $consulta = $conexion->prepare(
                    "INSERT INTO temas (numero_tema, nombre) VALUES (?, ?)"
                );

                $consulta->execute([$numero, $nombreTema]);

                header("Location: temas.php");
                exit;

            } catch (PDOException $e) {

                if ($e->getCode() === "23000") {

                    $error = "Ya existe un tema con ese número. Escribe otro número.";

                } else {

                    $error = "No se pudo agregar el tema. Inténtalo nuevamente.";
                }
            }
        }
    }

    // EDITAR TEMA: EL NÚMERO NO SE MODIFICA
    elseif ($accion === "editar") {

        $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

        $nombreTema = trim($_POST["nombre"] ?? "");

        $datosFormulario = [
            "id" => $id,
            "nombre" => $nombreTema
        ];

        $modalInicial = "editar";

        if ($id === false || $id < 1 || $nombreTema === "") {

            $error = "Escribe un nombre válido para el tema.";

        } elseif (contarCaracteres($nombreTema) > 255) {

            $error = "El nombre del tema no debe superar 255 caracteres.";

        } else {

            try {

                $consulta = $conexion->prepare(
                    "UPDATE temas SET nombre = ? WHERE id = ?"
                );

                $consulta->execute([$nombreTema, $id]);

                header("Location: temas.php");
                exit;

            } catch (PDOException $e) {

                $error = "No se pudieron guardar los cambios.";
            }
        }
    }

    // ELIMINAR TEMA
    elseif ($accion === "eliminar") {

        $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);

        if ($id !== false && $id > 0) {

            try {

                $consulta = $conexion->prepare(
                    "DELETE FROM temas WHERE id = ?"
                );

                $consulta->execute([$id]);

            } catch (PDOException $e) {

                $_SESSION["mensaje_temas"] = "No se pudo eliminar el tema.";
            }

        } else {

            $_SESSION["mensaje_temas"] = "Identificador de tema no válido.";
        }

        header("Location: temas.php");
        exit;
    }
}

// CONSULTAR TEMAS CON BÚSQUEDA
$busqueda = trim($_GET["buscar"] ?? "");

try {

    if ($busqueda !== "") {

        $consulta = $conexion->prepare("
            SELECT id, numero_tema, nombre
            FROM temas
            WHERE CAST(id AS CHAR) LIKE ?
               OR CAST(numero_tema AS CHAR) LIKE ?
               OR nombre LIKE ?
            ORDER BY numero_tema ASC
        ");

        $filtro = "%" . $busqueda . "%";

        $consulta->execute([
            $filtro,
            $filtro,
            $filtro
        ]);

    } else {

        $consulta = $conexion->prepare("
            SELECT id, numero_tema, nombre
            FROM temas
            ORDER BY numero_tema ASC
        ");

        $consulta->execute();
    }

    $temas = $consulta->fetchAll(PDO::FETCH_ASSOC);

    // RECUPERAR EL NÚMERO ACTUAL AL EDITAR
    if ($modalInicial === "editar" && !empty($datosFormulario["id"])) {

        foreach ($temas as $temaActual) {

            if ((int)$temaActual["id"] === (int)$datosFormulario["id"]) {

                $datosFormulario["numero_tema"] = $temaActual["numero_tema"];

                break;
            }
        }
    }

} catch (PDOException $e) {

    die("Error al consultar los temas.");
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Temas</title>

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

/* BOTÓN AGREGAR */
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

/* ANCHOS DE COLUMNAS PARA TEMAS */
th:nth-child(1),
td:nth-child(1) {
    width: 9%;
    text-align: center;
}

th:nth-child(2),
td:nth-child(2) {
    width: 16%;
    text-align: center;
}

th:nth-child(3),
td:nth-child(3) {
    width: 55%;
    text-align: left;
}

th:nth-child(4),
td:nth-child(4),
th:nth-child(5),
td:nth-child(5) {
    width: 10%;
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

/* RESALTADO DE BÚSQUEDA */
mark {
    background-color: #ffe66d;
    color: #000;
    padding: 2px 3px;
    border-radius: 3px;
    font-weight: bold;
}

.sin-resultados {
    text-align: center;
    padding: 25px;
}

.mensaje {
    padding: 12px;
    margin-bottom: 12px;
    background: #d9f2df;
    border: 1px solid #80bd8b;
    border-radius: 6px;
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

        <p class="nombre-usuario">Administración de redes</p>

        <nav>

            <a href="inicio.php" class="opcion-menu">
                Inicio
            </a>

            <a href="docentes.php" class="opcion-menu">
                <span class="icono">👤</span>Docentes
            </a>

            <a href="documentos.php" class="opcion-menu">
                <span class="icono">▤</span>Documentos
            </a>

            <a href="alumnos.php" class="opcion-menu">
                <span class="icono">👤</span>Alumnos
            </a>

            <a href="temas.php" class="opcion-menu activo">
                <span class="icono">▤</span>Temas
            </a>

        </nav>

    </aside>

    <main class="contenido-principal">

        <header class="barra-superior">
            <h1>Temas</h1>
        </header>

        <?php if ($mensaje !== ""): ?>

            <div class="mensaje">
                <?= limpiar($mensaje) ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="mensaje" style="background:#ffe1e1;border-color:#d88;">

                <?= limpiar($error) ?>

            </div>

        <?php endif; ?>

        <!-- BUSCADOR Y BOTÓN AGREGAR -->
        <div class="barra-acciones">

            <form method="GET" action="temas.php" class="busqueda" id="formBusqueda">

                <span class="icono-buscar">⌕</span>

                <input
                    type="text"
                    name="buscar"
                    id="inputBusqueda"
                    placeholder="Buscar tema"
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

                Agregar tema

            </button>

        </div>

        <!-- TABLA -->
        <section class="tabla-contenedor">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>
                        <th>Número de tema</th>
                        <th>Nombre</th>
                        <th></th>
                        <th></th>

                    </tr>

                </thead>

                <tbody>

                    <?php if (count($temas) > 0): ?>

                        <?php foreach ($temas as $tema): ?>

                            <tr>

                                <td>
                                    <?= resaltar($tema["id"], $busqueda) ?>
                                </td>

                                <td>
                                    <?= resaltar($tema["numero_tema"], $busqueda) ?>
                                </td>

                                <td>
                                    <?= resaltar($tema["nombre"], $busqueda) ?>
                                </td>

                                <td>

                                    <div class="acciones">

                                        <button
                                            type="button"
                                            class="editar"
                                            title="Editar tema"
                                            onclick='abrirConfirmacionEditar(
                                                <?= htmlspecialchars(
                                                    json_encode(
                                                        [
                                                            "id" => $tema["id"],
                                                            "numero_tema" => $tema["numero_tema"],
                                                            "nombre" => $tema["nombre"]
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
                                        >✎</button>

                                    </div>

                                </td>

                                <td>

                                    <div class="acciones">

                                        <button
                                            type="button"
                                            class="eliminar"
                                            title="Eliminar tema"
                                            onclick='abrirConfirmacionEliminar(
                                                <?= (int)$tema["id"] ?>,
                                                <?= htmlspecialchars(
                                                    json_encode(
                                                        $tema["nombre"],
                                                        JSON_HEX_APOS |
                                                        JSON_HEX_QUOT |
                                                        JSON_HEX_TAG |
                                                        JSON_HEX_AMP
                                                    ),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            )'
                                        >🗑</button>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="5" class="sin-resultados">

                                <?= $busqueda !== ""
                                    ? "No se encontraron temas con esa búsqueda."
                                    : "No hay temas registrados." ?>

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

<!-- FORMULARIO AGREGAR -->
<div class="modal-fondo" id="modalAgregar">

    <div class="modal-contenido">

        <h2>Agregar tema</h2>

        <?php if ($modalInicial === "agregar" && $error !== ""): ?>

            <p class="error-modal">
                <?= limpiar($error) ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="temas.php" id="formAgregar">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= limpiar($token) ?>"
            >

            <input
                type="hidden"
                name="accion"
                value="agregar"
            >

            <div class="campo-modal">

                <label>Número de tema</label>

                <input
                    type="text"
                    name="numero_tema"
                    inputmode="numeric"
                    pattern="[0-9]+"
                    maxlength="9"
                    autocomplete="off"
                    value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["numero_tema"] ?? "") : "" ?>"
                    placeholder="Escribe el número del tema"
                    required
                >

            </div>

            <div class="campo-modal">

                <label>Nombre del tema</label>

                <input
                    type="text"
                    name="nombre"
                    maxlength="255"
                    value="<?= $modalInicial === "agregar" ? limpiar($datosFormulario["nombre"] ?? "") : "" ?>"
                    placeholder="Escribe el nombre del tema"
                    required
                >

            </div>

            <div class="botones-formulario">

                <button type="submit" class="btn-modal">
                    Aceptar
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

<!-- FORMULARIO EDITAR: SOLO CAMBIA EL NOMBRE -->
<div class="modal-fondo" id="modalEditar">

    <div class="modal-contenido">

        <h2>Editar tema</h2>

        <?php if ($modalInicial === "editar" && $error !== ""): ?>

            <p class="error-modal">
                <?= limpiar($error) ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="temas.php">

            <input
                type="hidden"
                name="csrf_token"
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

            <div class="campo-modal">

                <label>Número de tema</label>

                <input
                    type="text"
                    id="editarNumero"
                    readonly
                    aria-readonly="true"
                    value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["numero_tema"] ?? "") : "" ?>"
                >

            </div>

            <div class="campo-modal">

                <label>Nombre del tema</label>

                <input
                    type="text"
                    name="nombre"
                    id="editarNombre"
                    maxlength="255"
                    value="<?= $modalInicial === "editar" ? limpiar($datosFormulario["nombre"] ?? "") : "" ?>"
                    required
                >

            </div>

            <div class="botones-formulario">

                <button type="submit" class="btn-modal">
                    Aceptar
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

<!-- FORMULARIO OCULTO PARA ELIMINAR -->
<form
    method="POST"
    action="temas.php"
    id="formEliminar"
    style="display:none;"
>

    <input
        type="hidden"
        name="csrf_token"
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

<script>

// VARIABLES GLOBALES
let accionPendiente = "";
let temaSeleccionado = null;

// MOSTRAR MODAL
function mostrarModal(id) {

    document.getElementById(id).classList.add("mostrar");

}

// OCULTAR MODAL
function ocultarModal(id) {

    document.getElementById(id).classList.remove("mostrar");

}

// AGREGAR: PRIMERO CONFIRMACIÓN, DESPUÉS FORMULARIO
function abrirConfirmacionAgregar() {

    accionPendiente = "agregar";

    temaSeleccionado = null;

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas agregar un nuevo tema?";

    mostrarModal("modalConfirmacion");

}

// EDITAR: PRIMERO CONFIRMACIÓN, DESPUÉS FORMULARIO
function abrirConfirmacionEditar(tema) {

    temaSeleccionado = tema;

    accionPendiente = "editar";

    document.getElementById("textoConfirmacion").textContent =
        "¿Deseas editar el tema " +
        tema.numero_tema +
        " - " +
        tema.nombre +
        "?";

    mostrarModal("modalConfirmacion");

}

// ELIMINAR: CONFIRMACIÓN SÍ/NO
function abrirConfirmacionEliminar(id, nombre) {

    temaSeleccionado = {
        id: id,
        nombre: nombre
    };

    accionPendiente = "eliminar";

    document.getElementById("textoConfirmacion").textContent =
        '¿Deseas eliminar el tema "' + nombre + '"?';

    mostrarModal("modalConfirmacion");

}

// ACEPTAR CONFIRMACIÓN
function aceptarConfirmacion() {

    ocultarModal("modalConfirmacion");

    if (accionPendiente === "agregar") {

        // ABRIR EL FORMULARIO LIMPIO
        document.getElementById("formAgregar").reset();

        mostrarModal("modalAgregar");

    } else if (accionPendiente === "editar" && temaSeleccionado) {

        document.getElementById("editarId").value =
            temaSeleccionado.id;

        document.getElementById("editarNumero").value =
            temaSeleccionado.numero_tema;

        document.getElementById("editarNombre").value =
            temaSeleccionado.nombre;

        mostrarModal("modalEditar");

    } else if (accionPendiente === "eliminar" && temaSeleccionado) {

        document.getElementById("eliminarId").value =
            temaSeleccionado.id;

        document.getElementById("formEliminar").submit();

    }

}

// CERRAR TODAS LAS VENTANAS
function cerrarVentanas() {

    [
        "modalConfirmacion",
        "modalAgregar",
        "modalEditar"
    ].forEach(ocultarModal);

    accionPendiente = "";

    temaSeleccionado = null;

}

// CANCELAR AGREGAR Y BORRAR TODOS LOS CAMPOS
function cancelarAgregar() {

    // REINICIAR LOS CAMPOS DEL FORMULARIO
    document.getElementById("formAgregar").reset();

    // CERRAR TODAS LAS VENTANAS
    cerrarVentanas();

}

// ABRIR FORMULARIO AUTOMÁTICAMENTE SI EL SERVIDOR DEVUELVE UN ERROR
<?php if ($modalInicial === "agregar"): ?>

    mostrarModal("modalAgregar");

<?php elseif ($modalInicial === "editar"): ?>

    mostrarModal("modalEditar");

<?php endif; ?>

// BÚSQUEDA COMO EN ALUMNOS
const inputBusqueda = document.getElementById("inputBusqueda");

if (inputBusqueda) {

    inputBusqueda.addEventListener("input", function() {

        if (this.value.trim() === "" && window.location.search !== "") {

            window.location.href = "temas.php";

        }

    });

}

// CERRAR AL HACER CLIC FUERA DE LAS VENTANAS
window.addEventListener("click", function(event) {

    if (event.target.classList.contains("modal-fondo")) {

        // SI SE CIERRA AGREGAR, TAMBIÉN SE BORRAN SUS DATOS
        if (event.target.id === "modalAgregar") {

            cancelarAgregar();

        } else {

            cerrarVentanas();

        }

    }

});

// MENSAJE DE RESULTADO
<?php if ($mensaje !== ""): ?>

    alert(<?= json_encode($mensaje) ?>);

<?php endif; ?>

</script>

</body>
</html>
