<?php
class SanitizarEntrada {

    // 1. Sanitiza texto general eliminando espacios y etiquetas HTML
    public static function limpiarCadena($cadena) {
        return trim(strip_tags((string)$cadena));
    }

    // 2. Sanitiza y valida formato de correo electrónico
    public static function sanitizarCorreo($correo) {
        $limpio = filter_var(trim((string)$correo), FILTER_SANITIZE_EMAIL);
        if (filter_var($limpio, FILTER_VALIDATE_EMAIL)) {
            return $limpio;
        }
        return false;
    }

    // 3. Sanitiza nombre de usuario permitiendo solo letras, números y guion bajo
    public static function sanitizarUsuario($usuario) {
        $limpio = trim((string)$usuario);
        return preg_replace('/[^a-zA-Z0-9_]/', '', $limpio);
    }

    // Extra útil para la guía: valida Sexo (M, F, Otro)
    public static function validarSexo($sexo) {
        $valor = strtoupper(trim((string)$sexo));
        $permitidos = ['M', 'F', 'OTRO'];
        return in_array($valor, $permitidos, true) ? $valor : null;
    }
}