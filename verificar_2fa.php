<?php
session_start();
require_once "../vendor/autoload.php";
require_once "clases/mysql.inc.php";

use Sonata\GoogleAuthenticator\GoogleAuthenticator;

if (empty($_SESSION["2fa_usuario"])) {
    header("Location: login.php");
    exit;
}

$db      = new mod_db();
$pdo     = $db->getConexion();
$g       = new GoogleAuthenticator();
$usuario = $_SESSION["2fa_usuario"];

$stmt = $pdo->prepare("SELECT Correo, secret_2fa FROM usuarios WHERE Usuario = :usuario LIMIT 1");
$stmt->execute([":usuario" => $usuario]);
$fila = $stmt->fetch(PDO::FETCH_OBJ);

if (!$fila) {
    header("Location: login.php");
    exit;
}

$correo = !empty($fila->Correo) ? $fila->Correo : ($usuario . "@utp.ac.pa");
$secret = $fila->secret_2fa;

if (empty($secret)) {
    $secret = $g->generateSecret();
    $upd = $pdo->prepare("UPDATE usuarios SET secret_2fa = :secret WHERE Usuario = :usuario");
    $upd->execute([
        ":secret"  => $secret,
        ":usuario" => $usuario
    ]);
}

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["codigo"])) {
    $codigo = trim($_POST["codigo"]);

    if ($g->checkCode($secret, $codigo)) {
        $_SESSION["autenticado"]    = "SI";
        $_SESSION["Usuario"]        = $usuario;
        $_SESSION["2fa_verificado"] = true;
        unset($_SESSION["2fa_usuario"]);
        header("Location: formularios/PanelControl.php");
        exit;
    }

    $mensaje = "<p style='color:red;'>Código incorrecto, intenta de nuevo.</p>";
}

$appLimpia    = "UTP2FA";
$correoLimpio = preg_replace('/\s+/', '', $correo);
$otpauthUrl   = "otpauth://totp/" . rawurlencode($appLimpia . ":" . $correoLimpio)
    . "?secret=" . rawurlencode($secret)
    . "&issuer=" . rawurlencode($appLimpia);
$qrUrl        = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($otpauthUrl);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verificación 2FA</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; margin-top: 40px;">
    <h2>Verificación en dos pasos (2FA)</h2>
    <p>Usuario: <strong><?php echo htmlspecialchars($usuario); ?></strong></p>

    <p>Escanea este código QR con <strong>Google Authenticator</strong>:</p>
    <img src="<?php echo htmlspecialchars($qrUrl); ?>" alt="Código QR 2FA">
    <p><small>Clave secreta: <?php echo htmlspecialchars($secret); ?></small></p>

    <?php echo $mensaje; ?>

    <form method="POST" action="verificar_2fa.php" style="margin-top: 20px;">
        <label for="codigo">Código de 6 dígitos:</label><br><br>
        <input type="text" id="codigo" name="codigo" maxlength="6" required autofocus><br><br>
        <button type="submit">Verificar código</button>
    </form>
</body>
</html>