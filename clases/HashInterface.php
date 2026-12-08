<?php
interface HashInterface {
    public function generarHash(string $clave): string;
    public function validarHash(string $clave, string $hash): bool;
}
?>