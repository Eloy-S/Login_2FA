<?php
require_once __DIR__ . "/HashInterface.php";
require_once __DIR__ . "/PasswordHasher.php";

final class ValidacionLogin {

    private $id;
    private $usuario;
    private $contrasena;
    private $hastGenerado;
    private $loginExitoso;
    private $ip;
    private $pdo;
    private HashInterface $hasher;

    public function __construct($usuario, $contrasena, $ipRemoto, $pdo, ?HashInterface $hasher = null) {
        $this->usuario    = SanitizarEntrada::limpiarCadena($usuario);
        $this->contrasena = (string)$contrasena;
        $this->ip         = $ipRemoto;
        $this->pdo        = $pdo;
        $this->hasher = $hasher ?? new PasswordHasher();
    }

    public function logger() {
        $usuariologueado = $this->pdo->log($this->usuario);

        if ($usuariologueado) {
            $this->id           = $usuariologueado->id;
            $this->hastGenerado = $usuariologueado->HashMagic;
            return true;
        }
        return false;
    }

    public function autenticar() {
        if ($this->hasher->validarHash($this->contrasena, (string)$this->hastGenerado)) {
            $this->loginExitoso = 1;
        } else {
            $this->loginExitoso = 0;
        }
    }

    public function getIntentoLogin() {
        return $this->loginExitoso;
    }

    public function getUsuario() {
        return $this->usuario;
    }

    public function getContrasena() {
        return $this->contrasena;
    }

    public function getHashGenerado() {
        return $this->hastGenerado;
    }

    public function registrarIntentos() {
        $data = array(
            "Usuario"            => $this->usuario,
            "ip_remoto"          => $this->ip,
            "deteccion_anomalia" => (string)$this->loginExitoso
        );
        $this->pdo->insertSeguro("intentos_login", $data);
    }
}
?>