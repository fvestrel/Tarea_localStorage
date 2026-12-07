<?php
declare(strict_types=1);

/**
 * Punto de arranque comun: autoload, .env, manejo de errores, contenedor DI,
 * CORS y sesion. Lo incluyen api.php y auth.php.
 */

if (defined('APP_BOOTSTRAP')) {
    return $GLOBALS['contenedor'];
}
define('APP_BOOTSTRAP', true);

spl_autoload_register(function (string $clase): void {
    if (str_starts_with($clase, 'App\\')) {
        $archivo = __DIR__ . '/src/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($archivo)) {
            require $archivo;
        }
    }
});

use App\Config\Configuracion;
use App\Config\Env;
use App\Contenedor;
use App\Controladores\AuthControlador;
use App\Http\Cors;
use App\Http\Respuesta;
use App\Repositorios\UsuarioRepositorio;
use App\Seguridad\Csrf;
use App\Seguridad\GestorSesion;
use App\Seguridad\Guardia;
use App\Servicios\AuthServicio;

Env::cargar(__DIR__ . '/.env');
$config = Configuracion::desdeEntorno();

// --- Errores: siempre JSON, sin filtrar detalles salvo en modo debug ---
ini_set('display_errors', '0');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $e) use ($config): void {
    error_log((string)$e);
    $extra = $config->debug ? ['detalle' => $e->getMessage()] : [];
    if (!headers_sent()) {
        Respuesta::error(500, 'ERROR_INTERNO', 'Ocurrio un error inesperado en el servidor.', $extra);
    }
});
set_error_handler(function (int $nivel, string $mensaje, string $archivo, int $linea): bool {
    if (!(error_reporting() & $nivel)) {
        return false;
    }
    throw new ErrorException($mensaje, 0, $nivel, $archivo, $linea);
});

// --- Contenedor de dependencias ---
$contenedor = new Contenedor();
$contenedor->registrar(Configuracion::class, fn() => $config);
$contenedor->registrar(mysqli::class, function () {
    require_once __DIR__ . '/conexion.php';
    return (new Conexion())->conectar();
});
$contenedor->registrar(GestorSesion::class, fn(Contenedor $c) => new GestorSesion($c->obtener(Configuracion::class)));
$contenedor->registrar(Csrf::class, fn(Contenedor $c) => new Csrf($c->obtener(Configuracion::class), $c->obtener(GestorSesion::class)));
$contenedor->registrar(Guardia::class, fn(Contenedor $c) => new Guardia($c->obtener(GestorSesion::class), $c->obtener(Csrf::class)));
$contenedor->registrar(UsuarioRepositorio::class, fn(Contenedor $c) => new UsuarioRepositorio($c->obtener(mysqli::class)));
$contenedor->registrar(AuthServicio::class, fn(Contenedor $c) => new AuthServicio(
    $c->obtener(UsuarioRepositorio::class),
    $c->obtener(GestorSesion::class),
    $c->obtener(Csrf::class),
    $c->obtener(Configuracion::class),
));
$contenedor->registrar(AuthControlador::class, fn(Contenedor $c) => new AuthControlador(
    $c->obtener(AuthServicio::class),
    $c->obtener(GestorSesion::class),
    $c->obtener(Csrf::class),
));

// --- Cabeceras de seguridad, CORS y sesion ---
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
if (PHP_SAPI !== 'cli') {
    (new Cors($config))->aplicar();
    $contenedor->obtener(GestorSesion::class)->iniciar();
}

$GLOBALS['contenedor'] = $contenedor;
return $contenedor;
