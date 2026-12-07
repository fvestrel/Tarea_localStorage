<?php
declare(strict_types=1);

namespace App\Seguridad;

use App\Config\Configuracion;

/**
 * Encapsula la sesion PHP: cookie con nombre propio, HttpOnly, Secure, SameSite,
 * regeneracion del ID tras el login y expiracion por inactividad / tiempo maximo.
 */
final class GestorSesion
{
    public const ACTIVA = 'ACTIVA';
    public const ANONIMA = 'ANONIMA';
    public const EXPIRADA = 'EXPIRADA';

    public function __construct(private readonly Configuracion $config) {}

    public function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');   // rechaza IDs inventados por el cliente
        ini_set('session.use_only_cookies', '1');  // nunca aceptar el ID por URL
        ini_set('session.use_trans_sid', '0');
        ini_set('session.gc_maxlifetime', (string)$this->config->sesionMaximaSeg);

        session_name($this->config->cookieSesion);
        $parametros = $this->opcionesCookie(httpOnly: true);
        unset($parametros['expires']);
        session_set_cookie_params(['lifetime' => 0] + $parametros);
        session_start();
    }

    /** Opciones comunes para setcookie() (sesion y CSRF). */
    public function opcionesCookie(bool $httpOnly, int $expira = 0): array
    {
        return [
            'expires'  => $expira,
            'path'     => '/',
            'secure'   => $this->config->cookieSecure,
            'httponly' => $httpOnly,
            'samesite' => $this->config->cookieSameSite,
        ];
    }

    /** Devuelve ACTIVA, ANONIMA o EXPIRADA (y destruye la sesion si expiro). */
    public function estado(): string
    {
        if (empty($_SESSION['usuario'])) {
            return self::ANONIMA;
        }
        $ahora = time();
        $inactiva = $ahora - ($_SESSION['ultima_actividad'] ?? 0) > $this->config->sesionInactividadSeg;
        $vencida  = $ahora - ($_SESSION['inicio'] ?? 0) > $this->config->sesionMaximaSeg;
        if ($inactiva || $vencida) {
            $this->destruir();
            $this->iniciar(); // nueva sesion anonima limpia
            return self::EXPIRADA;
        }
        $_SESSION['ultima_actividad'] = $ahora;
        return self::ACTIVA;
    }

    public function usuario(): ?array
    {
        return $_SESSION['usuario'] ?? null;
    }

    /** Llamar SOLO despues de validar credenciales. */
    public function autenticar(array $usuario): void
    {
        session_regenerate_id(true); // evita fijacion de sesion
        $ahora = time();
        $_SESSION['usuario'] = $usuario;
        $_SESSION['inicio'] = $ahora;
        $_SESSION['ultima_actividad'] = $ahora;
    }

    /** Momento (epoch, segundos) en que vencera la sesion actual. */
    public function expiraEn(): int
    {
        return min(
            ($_SESSION['ultima_actividad'] ?? time()) + $this->config->sesionInactividadSeg,
            ($_SESSION['inicio'] ?? time()) + $this->config->sesionMaximaSeg
        );
    }

    public function destruir(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        setcookie($this->config->cookieSesion, '', $this->opcionesCookieBorrado(httpOnly: true));
        unset($_COOKIE[$this->config->cookieSesion]);
    }

    public function opcionesCookieBorrado(bool $httpOnly): array
    {
        return $this->opcionesCookie($httpOnly, time() - 3600);
    }
}
