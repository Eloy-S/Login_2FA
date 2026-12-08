<?php
session_start();
$emsg = $_SESSION["emsg"] ?? null;
session_destroy();

// Nueva sesión limpia para guardar el token Anti-CSRF
session_start();
if ($emsg !== null) {
    $_SESSION["emsg"] = $emsg;
}
$_SESSION["csrf_token"] = bin2hex(random_bytes(32));

include("login_form.php");
?>