<?php
require_once __DIR__ . "/HashInterface.php";

class PasswordHasher implements HashInterface {
    private $algo;
    private $options;

    public function __construct($algo = PASSWORD_BCRYPT, $options = ['cost' => 12]) {
        if (is_int($algo)) {
            $this->algo = $algo;
        } elseif (is_numeric($algo)) {
            $this->algo = (int)$algo;
        } else {
            $this->algo = PASSWORD_BCRYPT;
        }

        $this->options = is_array($options) ? $options : ['cost' => 12];
    }

    public function generarHash(string $clave): string {
        $hash = password_hash($clave, (int)$this->algo, (array)$this->options);
        if ($hash === false) {
            throw new RuntimeException("No se pudo generar el hash de la contraseña.");
        }
        return $hash;
    }

    public function validarHash(string $clave, string $hash): bool {
        if ($hash === '') {
            return false;
        }
        return password_verify($clave, $hash);
    }
}
?>