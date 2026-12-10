<?php
// Sesión del profesor. Una misma contraseña sirve para todos los juegos:
// si ya ha entrado en uno, en el otro entra directamente.
class Sesion
{
    public static function iniciar()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function esProfe()
    {
        self::iniciar();
        return !empty($_SESSION['profe']);
    }

    // Devuelve true si la contraseña es correcta
    public static function entrar($password)
    {
        self::iniciar();
        if (hash_equals(PASSWORD_PROFE, (string) $password)) {
            session_regenerate_id(true);
            $_SESSION['profe'] = true;
            return true;
        }
        return false;
    }

    public static function salir()
    {
        self::iniciar();
        $_SESSION = [];
        session_destroy();
    }
}
