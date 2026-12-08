
<?php
session_start();

require_once "config/conexion.php";

$mensaje = "";
$tipo_mensaje = "error";

// Mensaje cuando alguien termina de registrarse
if (isset($_GET["registro"]) && $_GET["registro"] == "exitoso") {
    $mensaje = "Registro realizado correctamente. Ya puedes acceder.";
    $tipo_mensaje = "exito";
}

// Procesar inicio de sesión
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $correo = trim($_POST["correo"] ?? "");
    $contraseña = $_POST["contraseña"] ?? "";

    // Tablas y roles de los usuarios
    $tablas = [
        "administrador" => "administrador",
        "docentes" => "docente",
        "alumnos" => "alumno"
    ];

    $usuario = null;
    $rol = null;
    $tablaEncontrada = null;

    try {

        // Buscar el correo en las tres tablas
        foreach ($tablas as $tabla => $rolUsuario) {

            $consulta = $conexion->prepare(
                "SELECT id, nombre, apellidos, correo, contraseña
                 FROM `$tabla`
                 WHERE correo = :correo
                 LIMIT 1"
            );

            $consulta->execute([
                ":correo" => $correo
            ]);

            $resultado = $consulta->fetch(PDO::FETCH_ASSOC);

            if ($resultado) {
                $usuario = $resultado;
                $rol = $rolUsuario;
                $tablaEncontrada = $tabla;
                break;
            }
        }

        // Verificar contraseña
        $acceso = false;

        if ($usuario) {

            // Si la contraseña ya está cifrada
            if (password_verify(
                $contraseña,
                $usuario["contraseña"]
            )) {

                $acceso = true;

            }
            // Compatibilidad con contraseñas anteriores en texto normal
            elseif (hash_equals(
                (string)$usuario["contraseña"],
                $contraseña
            )) {

                $acceso = true;

                // Cifrar y actualizar la contraseña antigua
                $nuevoHash = password_hash(
                    $contraseña,
                    PASSWORD_DEFAULT
                );

                $actualizar = $conexion->prepare(
                    "UPDATE `$tablaEncontrada`
                     SET contraseña = :contrasena
                     WHERE id = :id"
                );

                $actualizar->execute([
                    ":contrasena" => $nuevoHash,
                    ":id" => $usuario["id"]
                ]);
            }
        }

        if ($acceso) {

            // Crear sesión segura
            session_regenerate_id(true);

            $_SESSION["id"] = $usuario["id"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["apellidos"] = $usuario["apellidos"];
            $_SESSION["correo"] = $usuario["correo"];
            $_SESSION["rol"] = $rol;

            // Entrar al sistema según el rol
            if ($rol == "administrador") {

                header("Location: admin/inicio.php");
                exit;

            } elseif ($rol == "docente") {

                header("Location: docentes/inicioDocentes.php");
                exit;

            } elseif ($rol == "alumno") {

                header("Location: alumnos/inicioAlumnos.php");
                exit;

            }

        } else {

            $mensaje = "Correo o contraseña incorrectos.";
            $tipo_mensaje = "error";
        }

    } catch (PDOException $e) {

        $mensaje = "Error al iniciar sesión. Verifica la conexión con la base de datos.";
        $tipo_mensaje = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión</title>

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
            font-family: Georgia, 'Times New Roman', serif;
            background-color: #ffffff;
        }

        /* ENCABEZADO */
        .encabezado {
            width: 100%;
            height: 84px;
            background-color: #9bdcf3;
            display: grid;
            grid-template-columns: 65px 1fr 105px;
            align-items: center;
            padding: 0 25px;
            gap: 15px;
        }

        .regresar {
            width: 50px;
            height: 50px;
            background-color: #000000;
            color: #ffffff;
            text-decoration: none;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 30px;
            font-weight: bold;
        }

        .encabezado h2 {
            text-align: center;
            font-size: clamp(17px, 2vw, 23px);
            color: #000000;
        }

        .logo-encabezado {
            width: 105px;
            height: 60px;
            object-fit: contain;
            justify-self: end;
            background-color: #ffffff;
            border-radius: 8px;
        }

        /* ÁREA PRINCIPAL */
        .contenedor-formulario {
            width: 100%;
            min-height: calc(100vh - 84px);
            display: flex;
            justify-content: center;
            align-items: flex-start;
            padding: 26px 15px 40px;
            background-color: #ffffff;
        }

        /* FORMULARIO */
        .formulario {
            width: 100%;
            max-width: 420px;
            background-color: #cfe2f4;
            border: 2px solid #000000;
            border-radius: 20px;
            padding: 15px 38px 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .formulario label {
            font-size: 15px;
            color: #000000;
            margin-top: 0;
        }

        .formulario input {
            width: 100%;
            height: 31px;
            background-color: #ffffff;
            border: none;
            border-radius: 9px;
            padding: 5px 11px;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 15px;
            color: #000000;
            outline: none;
            margin-bottom: 9px;
        }

        .formulario input::placeholder {
            color: #777777;
            opacity: 1;
        }

        .formulario input:focus {
            outline: 1px solid #6486c5;
        }

        /* BOTÓN ACEPTAR */
        .formulario button {
            width: 101px;
            height: 43px;
            align-self: center;
            margin-top: 0;
            background-color: #6486c5;
            color: #000000;
            border: 1px solid #263b68;
            border-radius: 9px;
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 15px;
            cursor: pointer;
            transition: 0.3s;
        }

        .formulario button:hover {
            background-color: #cca5e9;
            transform: scale(1.04);
        }

        /* MENSAJES */
        .mensaje {
            font-size: 13px;
            text-align: center;
            padding: 8px;
            border-radius: 6px;
        }

        .exito {
            color: #155724;
            background-color: #d4edda;
        }

        .error {
            color: #721c24;
            background-color: #f8d7da;
        }

        /* ADAPTACIÓN PARA CELULARES */
        @media (max-width: 600px) {

            .encabezado {
                height: 75px;
                grid-template-columns: 45px 1fr 65px;
                padding: 0 10px;
                gap: 7px;
            }

            .regresar {
                width: 38px;
                height: 38px;
                font-size: 23px;
            }

            .encabezado h2 {
                font-size: 14px;
            }

            .logo-encabezado {
                width: 65px;
                height: 48px;
            }

            .contenedor-formulario {
                min-height: calc(100vh - 75px);
                padding: 26px 15px;
            }

            .formulario {
                max-width: 420px;
                padding: 20px;
            }

            .formulario label {
                font-size: 14px;
            }
        }

    </style>
</head>

<body>

    <header class="encabezado">

        <a href="index.html" class="regresar" aria-label="Regresar">⬅</a>

        <h2>INSTITUTO TECNOLÓGICO DE SALINA CRUZ</h2>

        <img src="img/logo.png"
             alt="Logo ITSAL"
             class="logo-encabezado">

    </header>

    <main class="contenedor-formulario">

        <form method="POST" class="formulario">

            <label for="correo">Correo electrónico:</label>

            <input
                type="email"
                id="correo"
                name="correo"
                placeholder="Escribe tu correo electrónico"
                required
                autocomplete="off"
            >

            <label for="contraseña">Contraseña:</label>

            <input
                type="password"
                id="contraseña"
                name="contraseña"
                placeholder="Escribe tu contraseña"
                required
                autocomplete="off"
            >

            <?php if ($mensaje != ""): ?>

                <p class="mensaje <?= $tipo_mensaje ?>">
                    <?= htmlspecialchars($mensaje) ?>
                </p>

            <?php endif; ?>

            <button type="submit">Aceptar</button>

        </form>

    </main>

</body>
</html>
