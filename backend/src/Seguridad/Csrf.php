<?php
declare(strict_types=1);

namespace App\Seguridad;

use App\Config\Configuracion;
use App\Http\Respuesta;

/**
 * Proteccion CSRF/XSRF con token sincronizado:
 *  - El token vive en la sesion (servidor).
 *  - Se entrega en la cookie XSRF-TOKEN (legible por Angular, NO HttpOnly).
 *  - Angular lo reenvia en la cabecera X-XSRF-TOKEN en POST/PUT/DELETE.
 *  - El servidor compara cabecera vs sesion con hash_equals.
 */
final class Csrf
{
    public function __construct(
        private readonly Configuracion $config,
        private readonly GestorSesion $sesion,
    ) {}

    /** Garantiza que exista un token y que la cookie este emitida. */
    public function asegurarToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            return $this->rotar();
        }
        if (($_COOKIE[$this->config->cookieCsrf] ?? '') !== $_SESSION['csrf']) {
            $this->emitirCookie($_SESSION['csrf']);
        }
        return $_SESSION['csrf'];
    }

    public function rotar(): string
    {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $this->emitirCookie($_SESSION['csrf']);
        return $_SESSION['csrf'];
    }

    public function esValido(): bool
    {
        $clave = 'HTTP_' . strtoupper(str_replace('-', '_', $this->config->headerCsrf));
        $enviado = $_SERVER[$clave] ?? '';
        $esperado = $_SESSION['csrf'] ?? '';
        return $esperado !== '' && is_string($enviado) && hash_equals($esperado, $enviado);
    }

    /** Responde 403 si el token no coincide. */
    public function exigir(): void
    {
        if (!$this->esValido()) {
            Respuesta::error(403, 'CSRF_INVALIDO', 'Token de seguridad invalido o vencido. Recargue e intente de nuevo.');
        }
    }

    public function borrarCookie(): void
    {
        setcookie($this->config->cookieCsrf, '', $this->sesion->opcionesCookieBorrado(httpOnly: false));
    }

    private function emitirCookie(string $token): void
    {
        setcookie($this->config->cookieCsrf, $token, $this->sesion->opcionesCookie(httpOnly: false));
    }
}
