<?php
declare(strict_types=1);

namespace App\Config;

/**
 * Configuracion tipada de la aplicacion, construida a partir del .env.
 */
final class Configuracion
{
    public function __construct(
        public readonly bool $debug,
        public readonly string $origenFrontend,
        public readonly string $dbHost,
        public readonly int $dbPuerto,
        public readonly string $dbNombre,
        public readonly string $dbUsuario,
        public readonly string $dbPassword,
        public readonly string $cookieSesion,
        public readonly string $cookieCsrf,
        public readonly string $headerCsrf,
        public readonly bool $cookieSecure,
        public readonly string $cookieSameSite,
        public readonly int $sesionInactividadSeg,
        public readonly int $sesionMaximaSeg,
        public readonly int $loginMaxIntentos,
        public readonly int $loginBloqueoMin,
    ) {}

    public static function desdeEntorno(): self
    {
        $sameSite = ucfirst(strtolower(Env::texto('COOKIE_SAMESITE', 'Strict')));
        if (!in_array($sameSite, ['Strict', 'Lax', 'None'], true)) {
            $sameSite = 'Strict';
        }

        return new self(
            debug: Env::booleano('APP_DEBUG', false),
            origenFrontend: Env::texto('FRONTEND_ORIGIN', 'http://localhost:4200'),
            dbHost: Env::texto('DB_HOST', 'localhost'),
            dbPuerto: Env::entero('DB_PORT', 3306),
            dbNombre: Env::texto('DB_NAME', 'sexto'),
            dbUsuario: Env::texto('DB_USER', 'root'),
            dbPassword: Env::texto('DB_PASSWORD', ''),
            cookieSesion: Env::texto('SESSION_COOKIE_NAME', 'SEXTO_SESION'),
            cookieCsrf: Env::texto('CSRF_COOKIE_NAME', 'XSRF-TOKEN'),
            headerCsrf: Env::texto('CSRF_HEADER_NAME', 'X-XSRF-TOKEN'),
            cookieSecure: Env::booleano('COOKIE_SECURE', true),
            cookieSameSite: $sameSite,
            sesionInactividadSeg: Env::entero('SESSION_IDLE_MINUTES', 15) * 60,
            sesionMaximaSeg: Env::entero('SESSION_MAX_MINUTES', 480) * 60,
            loginMaxIntentos: Env::entero('LOGIN_MAX_INTENTOS', 5),
            loginBloqueoMin: Env::entero('LOGIN_BLOQUEO_MINUTOS', 5),
        );
    }
}
