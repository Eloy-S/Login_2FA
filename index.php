<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tokenPost    = $_POST["csrf_token"] ?? "";
    $tokenSession = $_SESSION["csrf_token"] ?? "";

    if (empty($tokenSession) || empty($tokenPost) || !hash_equals($tokenSession, $tokenPost)) {
        $_SESSION["emsg"] = 1;
        header("Location: login.php");
        exit;
    }

    // Consumir/rotar el token tras validarlo para evitar reutilización
    unset($_SESSION["csrf_token"]);
}
require_once "../vendor/autoload.php";
require_once "clases/mysql.inc.php";
require_once "clases/SanitizarEntrada.php";
require_once "comunes/loginfunciones.php";
require_once "clases/objLoginAdmin.php";

$db = new mod_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST["tolog"] ?? '') === "true") {
    $usuario  = $_POST['usuario'] ?? '';
    $clave    = $_POST['contrasena'] ?? '';
    $ipRemoto = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    $login = new ValidacionLogin($usuario, $clave, $ipRemoto, $db);

    if ($login->logger()) {
        $login->autenticar();
        $login->registrarIntentos();

        if ($login->getIntentoLogin()) {
            $_SESSION['2fa_usuario']    = $login->getUsuario();
            $_SESSION['2fa_verificado'] = false;
            header("Location: verificar_2fa.php");
            exit;
        }
    }

    $_SESSION["emsg"] = 1;
    header("Location: login.php");
    exit;
}

if (
    ($_SESSION['autenticado'] ?? '') === "SI" &&
    ($_SESSION['2fa_verificado'] ?? false) === true
) {
    header("Location: formularios/PanelControl.php");
    exit;
}

header("Location: login.php");
exit;
?>