
<?php
require_once "config/conexion.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $apellidos = trim($_POST["apellidos"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $contraseña = $_POST["contraseña"] ?? "";
    $confirmar = $_POST["confirmar"] ?? "";

    // VALIDAR CAMPOS VACÍOS
    if (
        $nombre === "" ||
        $apellidos === "" ||
        $correo === "" ||
        $contraseña === "" ||
        $confirmar === ""
    ) {

        $mensaje = "Todos los campos son obligatorios.";

    // VALIDAR CORREO
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {

        $mensaje = "Ingresa un correo electrónico válido.";

    // VALIDAR CONTRASEÑAS
    } elseif ($contraseña !== $confirmar) {

        $mensaje = "Las contraseñas no coinciden.";

    // VALIDAR LONGITUD
    } elseif (strlen($contraseña) < 6) {

        $mensaje = "La contraseña debe tener al menos 6 caracteres.";

    } else {

        try {

            // COMPROBAR SI EL CORREO YA EXISTE
            $consulta = $conexion->prepare(
                "SELECT id FROM alumnos WHERE correo = ?"
            );

            $consulta->execute([$correo]);

            if ($consulta->fetch()) {

                $mensaje = "Este correo ya está registrado.";

            } else {

                // ENCRIPTAR CONTRASEÑA
                $contraseña_segura = password_hash(
                    $contraseña,
                    PASSWORD_DEFAULT
                );

                // INSERTAR ALUMNO
                $insertar = $conexion->prepare(
                    "INSERT INTO alumnos
                    (nombre, apellidos, correo, contraseña)
                    VALUES (?, ?, ?, ?)"
                );

                $insertar->execute([
                    $nombre,
                    $apellidos,
                    $correo,
                    $contraseña_segura
                ]);

                // REGISTRO EXITOSO
                header("Location: login.php?registro=exitoso");
                exit;
            }

        } catch (PDOException $e) {

            $mensaje = "Ocurrió un error al registrar. Inténtalo nuevamente.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registro</title>

    <style>

        /* CONFIGURACIÓN GENERAL */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Georgia, "Times New Roman", serif;
            background-color: #ffffff;
            min-height: 100vh;
        }

        /* ENCABEZADO */
        .encabezado {
            width: 100%;
            height: 85px;
            background-color: #9cdef5;

            display: flex;
            align-items: center;
            justify-content: space-between;

            padding: 0 25px;
            position: relative;
        }

        /* BOTÓN REGRESAR */
        .regresar {
            width: 49px;
            height: 49px;

            background-color: #000000;
            color: white;

            border-radius: 50%;
            text-decoration: none;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 28px;
            font-weight: bold;
            transition: 0.3s;
        }

        .regresar:hover {
            background-color: #444444;
            transform: scale(1.05);
        }

        /* TÍTULO */
        .encabezado h2 {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);

            font-size: 21px;
            font-weight: bold;
            text-align: center;
            white-space: nowrap;
            color: #000000;
        }

        /* LOGOTIPO */
        .logo-encabezado {
            width: 105px;
            height: 57px;
            object-fit: contain;

            background-color: white;
            border: 1px solid #777777;
            border-radius: 9px;
        }

        /* CONTENEDOR DEL FORMULARIO */
        .contenedor-formulario {
            width: 100%;
            min-height: calc(65vh - 85px);

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 25px 15px;
            background-color: #ffffff;
        }

        /* FORMULARIO */
        .formulario {
            width: 423px;
            max-width: 100%;

            background-color: #cfe2f3;

            border: 2px solid #000000;
            border-radius: 20px;

            padding: 13px 40px 21px;

            display: flex;
            flex-direction: column;
        }

        /* ETIQUETAS */
        .formulario label {
            font-size: 15px;
            color: #000000;

            margin: 0 0 5px 9px;
        }

        /* CAMPOS */
        .formulario input {
            width: 100%;
            height: 31px;

            border: none;
            outline: none;
            border-radius: 9px;

            background-color: #ffffff;

            padding: 5px 10px;
            margin-bottom: 17px;

            font-family: Georgia, "Times New Roman", serif;
            font-size: 15px;
            color: #000000;
        }

        .formulario input:focus {
            outline: 2px solid #6689c9;
        }

        /* BOTÓN REGISTRARSE */
        .formulario button {
            width: 102px;
            height: 43px;
            margin: 0 auto;

            background-color: #6485c5;
            color: #000000;

            border: 1px solid #344d80;
            border-radius: 10px;

            font-family: Georgia, "Times New Roman", serif;
            font-size: 14px;

            cursor: pointer;
            transition: 0.3s;
        }

        .formulario button:hover {
            background-color: #cca5e9;
            transform: scale(1.04);
        }

        /* MENSAJES */
        .mensaje.error {
            color: #b00020;
            font-size: 13px;
            text-align: center;
            margin-bottom: 12px;
        }

        /* RESPONSIVE */
        @media (max-width: 600px) {

            .encabezado {
                height: 75px;
                padding: 0 12px;
            }

            .encabezado h2 {
                font-size: 12px;
                white-space: normal;
                width: 60%;
            }

            .regresar {
                width: 38px;
                height: 38px;
                font-size: 22px;
            }

            .logo-encabezado {
                width: 65px;
                height: 43px;
            }

            .contenedor-formulario {
                min-height: calc(100vh - 75px);
                padding: 20px 12px;
            }

            .formulario {
                width: 100%;
                max-width: 423px;
                padding: 18px 22px;
            }
        }

    </style>

</head>

<body>

    <header class="encabezado">

        <a href="index.html" class="regresar">⬅</a>

        <h2>INSTITUTO TECNOLÓGICO DE SALINA CRUZ</h2>

        <img
            src="img/logo.png"
            class="logo-encabezado"
            alt="Logo ITSAL"
        >

    </header>

    <main class="contenedor-formulario">

        <form method="POST" class="formulario">

            <label for="nombre">Nombre:</label>

            <input
                type="text"
                id="nombre"
                name="nombre"
                placeholder="Escribe tu nombre"
                required
            >

            <label for="apellidos">Apellidos:</label>

            <input
                type="text"
                id="apellidos"
                name="apellidos"
                placeholder="Escribe tus apellidos"
                required
            >

            <label for="correo">Correo electrónico:</label>

            <input
                type="email"
                id="correo"
                name="correo"
                placeholder="Escribe tu correo electrónico"
                required
            >

            <label for="contraseña">Contraseña:</label>

            <input
                type="password"
                id="contraseña"
                name="contraseña"
                placeholder="Crea una contraseña"
                required
            >

            <label for="confirmar">Confirmar contraseña:</label>

            <input
                type="password"
                id="confirmar"
                name="confirmar"
                placeholder="Confirma tu contraseña"
                required
            >

            <?php if (
                $_SERVER["REQUEST_METHOD"] === "POST" &&
                $mensaje !== ""
            ): ?>

                <p class="mensaje error">
                    <?= htmlspecialchars($mensaje, ENT_QUOTES, "UTF-8") ?>
                </p>

            <?php endif; ?>

            <button type="submit">Registrarse</button>

        </form>

    </main>

</body>

</html>
