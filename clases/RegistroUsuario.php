<?php
require_once __DIR__ . "/SanitizarEntrada.php";
require_once __DIR__ . "/HashInterface.php";
require_once __DIR__ . "/PasswordHasher.php";

class RegistroUsuario {
    private PDO $pdo;
    private HashInterface $hasher;
    private array $errores = [];

    public function __construct(PDO $pdo, ?HashInterface $hasher = null) {
        $this->pdo    = $pdo;
        $this->hasher = $hasher ?? new PasswordHasher();
    }

    public function getErrores(): array {
        return $this->errores;
    }

    public function validarDatos(array $input): array {
        $this->errores = [];

        $nombre           = SanitizarEntrada::limpiarCadena($input["nombre"] ?? "");
        $apellido         = SanitizarEntrada::limpiarCadena($input["apellido"] ?? "");
        $correoLimpio     = SanitizarEntrada::sanitizarCorreo($input["correo"] ?? "");
        $usuarioLimpio    = SanitizarEntrada::sanitizarUsuario($input["usuario"] ?? ($correoLimpio ?: ""));
        $sexo             = SanitizarEntrada::validarSexo($input["sexo"] ?? "");
        $clave            = (string)($input["password"] ?? "");
        $confirmarClave   = (string)($input["confirm_password"] ?? "");

        if ($nombre === "" || $apellido === "") {
            $this->errores[] = "Nombre y apellido son obligatorios.";
        }

        if ($correoLimpio === false) {
            $this->errores[] = "Debe ingresar un correo electrónico válido.";
        }

        if ($usuarioLimpio === "" || strlen($usuarioLimpio) < 4) {
            $this->errores[] = "El nombre de usuario debe tener al menos 4 caracteres.";
        }

        if ($sexo === null) {
            $this->errores[] = "Debe seleccionar un sexo válido (M o F).";
        }

        if (strlen($clave) < 6) {
            $this->errores[] = "La contraseña debe tener al menos 6 caracteres.";
        }

        if ($clave !== $confirmarClave) {
            $this->errores[] = "Las contraseñas no coinciden.";
        }

        return [
            "nombre"   => $nombre,
            "apellido" => $apellido,
            "correo"   => $correoLimpio ?: "",
            "usuario"  => $usuarioLimpio,
            "sexo"     => $sexo ?? "",
            "clave"    => $clave,
        ];
    }

    public function existeDuplicado(string $usuario, string $correo): bool {
        $sql = "SELECT id FROM usuarios WHERE Usuario = :usuario OR Correo = :correo LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ":usuario" => $usuario,
            ":correo"  => $correo,
        ]);

        $duplicado = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
        if ($duplicado) {
            $this->errores[] = "El usuario o correo electrónico ya está registrado.";
        }

        return $duplicado;
    }

    public function crearHashClave(string $clave): string {
        return $this->hasher->generarHash($clave);
    }

    public function guardarUsuario(array $datosLimpios, string $hashMagic): bool {
        $sql = "INSERT INTO usuarios (Nombre, Apellido, Sexo, Usuario, Correo, HashMagic, secret_2fa)
                VALUES (:nombre, :apellido, :sexo, :usuario, :correo, :hash_magic, NULL)";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ":nombre"     => $datosLimpios["nombre"],
            ":apellido"   => $datosLimpios["apellido"],
            ":sexo"       => $datosLimpios["sexo"],
            ":usuario"    => $datosLimpios["usuario"],
            ":correo"     => $datosLimpios["correo"],
            ":hash_magic" => $hashMagic,
        ]);
    }

    public function registrar(array $input): bool {
        $datos = $this->validarDatos($input);
        if (!empty($this->errores)) {
            return false;
        }

        if ($this->existeDuplicado($datos["usuario"], $datos["correo"])) {
            return false;
        }

        $hashMagic = $this->crearHashClave($datos["clave"]);
        return $this->guardarUsuario($datos, $hashMagic);
    }
}