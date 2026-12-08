<?php
session_start();

require_once __DIR__ . "/clases/mysql.inc.php";
require_once __DIR__ . "/clases/RegistroUsuario.php";

$db = new mod_db();
$registro = new RegistroUsuario($db->getConexion());

$errores = [];
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenPost    = $_POST["csrf_token"] ?? "";
    $tokenSession = $_SESSION["csrf_token"] ?? "";

    if (empty($tokenSession) || empty($tokenPost) || !hash_equals($tokenSession, $tokenPost)) {
        $errores[] = "Token de seguridad CSRF inválido. Recarga el formulario e intenta de nuevo.";
    } else {
        unset($_SESSION["csrf_token"]);

        if ($registro->registrar($_POST)) {
            $exito = "Usuario registrado correctamente. Ya puedes iniciar sesión y configurar tu 2FA.";
        } else {
            $errores = $registro->getErrores();
        }
    }
}

// Generar token fresco para el formulario actual
$_SESSION["csrf_token"] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es" lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Registro de Usuario | UTP</title>
    <link rel="stylesheet" href="css/cmxform.css" type="text/css" />
    <link rel="stylesheet" href="Estilos/Techmania.css" type="text/css" />
    <script src="jquery/jquery-latest.js" type="text/javascript"></script>
    <script src="jquery/jquery.validate.js" type="text/javascript"></script>
    <style type="text/css">
        .contenedor-registro {
            width: 460px;
            margin: 30px auto;
            padding: 20px;
            background: #ffffff;
            border: 1px solid #cccccc;
            border-radius: 6px;
            text-align: left;
        }
        .campo-form {
            margin-bottom: 12px;
        }
        .campo-form label {
            display: block;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .campo-form input[type="text"],
        .campo-form input[type="email"],
        .campo-form input[type="password"],
        .campo-form select {
            width: 100%;
            padding: 7px;
            box-sizing: border-box;
        }
        .msg-error {
            background: #ffe6e6;
            color: #990000;
            border: 1px solid #cc0000;
            padding: 10px;
            margin-bottom: 14px;
        }
        .msg-exito {
            background: #e6ffe6;
            color: #006600;
            border: 1px solid #009900;
            padding: 10px;
            margin-bottom: 14px;
        }
        .acciones-form {
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
    <script type="text/javascript">
        $(document).ready(function () {
            $("#formRegistro").validate({
                rules: {
                    nombre: {
                        required: true,
                        minlength: 2
                    },
                    apellido: {
                        required: true,
                        minlength: 2
                    },
                    correo: {
                        required: true,
                        email: true
                    },
                    usuario: {
                        required: true,
                        minlength: 4
                    },
                    sexo: {
                        required: true
                    },
                    password: {
                        required: true,
                        minlength: 6
                    },
                    confirm_password: {
                        required: true,
                        minlength: 6,
                        equalTo: "#password"
                    }
                },
                messages: {
                    nombre: {
                        required: "Ingresa tu nombre.",
                        minlength: "Mínimo 2 caracteres."
                    },
                    apellido: {
                        required: "Ingresa tu apellido.",
                        minlength: "Mínimo 2 caracteres."
                    },
                    correo: {
                        required: "Ingresa tu correo electrónico.",
                        email: "Ingresa un correo válido."
                    },
                    usuario: {
                        required: "Ingresa un nombre de usuario.",
                        minlength: "Mínimo 4 caracteres."
                    },
                    sexo: {
                        required: "Selecciona el sexo."
                    },
                    password: {
                        required: "Ingresa una contraseña.",
                        minlength: "Mínimo 6 caracteres."
                    },
                    confirm_password: {
                        required: "Confirma tu contraseña.",
                        minlength: "Mínimo 6 caracteres.",
                        equalTo: "Las contraseñas no coinciden."
                    }
                }
            });
        });
    </script>
</head>
<body>
<div id="wrap">
    <div id="headerlogin"></div>
    <div class="contenedor-registro">
        <h2 style="text-align:center;">Registro de Usuario — 2FA</h2>

        <?php if (!empty($errores)): ?>
            <div class="msg-error">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($errores as $err): ?>
                        <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($exito !== ""): ?>
            <div class="msg-exito">
                <?php echo htmlspecialchars($exito, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form id="formRegistro" name="formRegistro" method="post" action="registro.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />

            <div class="campo-form">
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" required="required" value="<?php echo htmlspecialchars($_POST['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
            </div>

            <div class="campo-form">
                <label for="apellido">Apellido:</label>
                <input type="text" id="apellido" name="apellido" required="required" value="<?php echo htmlspecialchars($_POST['apellido'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
            </div>

            <div class="campo-form">
                <label for="correo">Correo electrónico:</label>
                <input type="email" id="correo" name="correo" required="required" value="<?php echo htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
            </div>

            <div class="campo-form">
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" minlength="4" required="required" value="<?php echo htmlspecialchars($_POST['usuario'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" />
            </div>

            <div class="campo-form">
                <label for="sexo">Sexo:</label>
                <select id="sexo" name="sexo" required="required">
                    <option value="">-- Seleccione --</option>
                    <option value="M" <?php echo (($_POST['sexo'] ?? '') === 'M') ? 'selected="selected"' : ''; ?>>Masculino (M)</option>
                    <option value="F" <?php echo (($_POST['sexo'] ?? '') === 'F') ? 'selected="selected"' : ''; ?>>Femenino (F)</option>
                </select>
            </div>

            <div class="campo-form">
                <label for="password">Contraseña (HashMagic):</label>
                <input type="password" id="password" name="password" minlength="6" required="required" />
            </div>

            <div class="campo-form">
                <label for="confirm_password">Confirmar contraseña:</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="6" required="required" />
            </div>

            <div class="acciones-form">
                <button type="submit">Registrar usuario</button>
                <a href="login.php">Volver al login</a>
            </div>
        </form>
    </div>
    <?php include("comunes/footer.php"); ?>
</div>
</body>
</html>