<?php
declare(strict_types=1);

namespace App\Controladores;

use App\Http\Respuesta;
use App\Seguridad\Csrf;
use App\Seguridad\GestorSesion;
use App\Servicios\AuthServicio;

/**
 * Traduce peticiones HTTP de autenticacion a llamadas al servicio
 * y los resultados a codigos 200 / 400 / 401 / 403 / 405.
 *
 *   GET  auth.php?accion=csrf    -> emite la cookie XSRF-TOKEN
 *   GET  auth.php?accion=sesion  -> 200 con el usuario | 401
 *   POST auth.php?accion=login   -> 200 | 400 | 401 | 403
 *   POST auth.php?accion=logout  -> 200
 */
final class AuthControlador
{
    public function __construct(
        private readonly AuthServicio $auth,
        private readonly GestorSesion $sesion,
        private readonly Csrf $csrf,
    ) {}

    public function manejar(string $metodo, string $accion): never
    {
        match ("$metodo $accion") {
            'GET csrf'     => $this->csrf(),
            'GET sesion'   => $this->sesionActual(),
            'POST login'   => $this->login(),
            'POST logout'  => $this->logout(),
            default        => Respuesta::error(405, 'NO_PERMITIDO', 'Metodo o accion no permitida.'),
        };
    }

    private function csrf(): never
    {
        $this->csrf->asegurarToken();
        Respuesta::ok();
    }

    private function sesionActual(): never
    {
        $estado = $this->sesion->estado();
        $this->csrf->asegurarToken();
        if ($estado === GestorSesion::EXPIRADA) {
            Respuesta::error(401, 'SESION_EXPIRADA', 'Su sesion expiro. Inicie sesion nuevamente.');
        }
        if ($estado !== GestorSesion::ACTIVA) {
            Respuesta::error(401, 'NO_AUTENTICADO', 'No hay una sesion activa.');
        }
        Respuesta::ok(['usuario' => $this->publico($this->sesion->usuario()), 'expiraEn' => $this->sesion->expiraEn()]);
    }

    private function login(): never
    {
        $this->csrf->exigir();

        $datos = Respuesta::cuerpoJson();
        $usuario = is_string($datos['usuario'] ?? null) ? trim($datos['usuario']) : '';
        $password = is_string($datos['password'] ?? null) ? $datos['password'] : '';

        $errores = [];
        if ($usuario === '' || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) {
            $errores['usuario'] = 'Ingrese un usuario valido (3 a 50 caracteres: letras, numeros, . _ -).';
        }
        if ($password === '' || strlen($password) > 128) {
            $errores['password'] = 'Ingrese su contrasena.';
        }
        if ($errores) {
            Respuesta::error(400, 'DATOS_INVALIDOS', 'Revise los datos ingresados.', ['errores' => $errores]);
        }

        $resultado = $this->auth->iniciarSesion($usuario, $password);

        match ($resultado['tipo']) {
            AuthServicio::EXITO => Respuesta::ok([
                'usuario' => $this->publico($resultado['usuario']),
                'expiraEn' => $this->sesion->expiraEn(),
            ]),
            AuthServicio::BLOQUEADO => Respuesta::error(
                403,
                'CUENTA_BLOQUEADA',
                'Demasiados intentos fallidos. Intente de nuevo en ' . (int)ceil($resultado['segundosBloqueo'] / 60) . ' minuto(s).',
                ['segundosBloqueo' => $resultado['segundosBloqueo']]
            ),
            default => Respuesta::error(
                401,
                'CREDENCIALES_INVALIDAS',
                'Usuario o contrasena incorrectos.',
                ['intentosRestantes' => $resultado['intentosRestantes']]
            ),
        };
    }

    private function logout(): never
    {
        // Si hay una sesion activa se exige CSRF (evita cerrar sesion desde otro sitio).
        if ($this->sesion->usuario() !== null) {
            $this->csrf->exigir();
        }
        $this->auth->cerrarSesion();
        Respuesta::ok(['mensaje' => 'Sesion cerrada.']);
    }

    private function publico(array $usuario): array
    {
        return ['usuario' => $usuario['usuario'], 'nombre' => $usuario['nombre']];
    }
}
