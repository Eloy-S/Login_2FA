<?php
session_start();

if (!isset($_SESSION['autenticado']) || $_SESSION['autenticado'] !== "SI") {
    unset($_SESSION['Usuario'], $_SESSION['2fa_verificado']);
    header("Location: ../login.php");
    exit();
}

if (!isset($_SESSION['2fa_verificado']) || $_SESSION['2fa_verificado'] !== true) {
    $_SESSION['2fa_usuario'] = $_SESSION['Usuario'] ?? ($_SESSION['2fa_usuario'] ?? null);
    header("Location: ../verificar_2fa.php");
    exit();
}

function nvl(&$var, $default = "") {
    return isset($var) ? $var : $default;
}

?>