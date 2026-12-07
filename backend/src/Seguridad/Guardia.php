<?php
declare(strict_types=1);

namespace App\Seguridad;

use App\Http\Respuesta;

/**
 * "Middleware" para endpoints protegidos: exige sesion valida y,
 * en metodos que modifican datos, un token CSRF correcto.
 */
final class Guardia
{
    private const METODOS_SEGUROS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(
        private readonly GestorSesion $sesion,
        private readonly Csrf $csrf,
    ) {}

    public function proteger(): array
    {
        $estado = $this->sesion->estado();
        if ($estado === GestorSesion::EXPIRADA) {
            Respuesta::error(401, 'SESION_EXPIRADA', 'Su sesion expiro. Inicie sesion nuevamente.');
        }
        if ($estado !== GestorSesion::ACTIVA) {
            Respuesta::error(401, 'NO_AUTENTICADO', 'Debe iniciar sesion para acceder a este recurso.');
        }

        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', self::METODOS_SEGUROS, true)) {
            $this->csrf->exigir();
        }
        $this->csrf->asegurarToken();

        return $this->sesion->usuario();
    }
}
