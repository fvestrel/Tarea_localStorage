<?php
declare(strict_types=1);

namespace App\Http;

/**
 * Respuestas JSON uniformes: { ok, codigo?, mensaje?, ...datos }.
 */
final class Respuesta
{
    public static function json(int $estado, array $cuerpo): never
    {
        http_response_code($estado);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public static function ok(array $datos = []): never
    {
        self::json(200, ['ok' => true] + $datos);
    }

    public static function error(int $estado, string $codigo, string $mensaje, array $extra = []): never
    {
        self::json($estado, ['ok' => false, 'codigo' => $codigo, 'mensaje' => $mensaje] + $extra);
    }

    /** Lee el cuerpo JSON; si no es JSON valido responde 400. */
    public static function cuerpoJson(): array
    {
        $crudo = file_get_contents('php://input');
        if ($crudo === '' || $crudo === false) {
            return [];
        }
        $datos = json_decode($crudo, true);
        if (!is_array($datos)) {
            self::error(400, 'JSON_INVALIDO', 'El cuerpo de la peticion no es JSON valido.');
        }
        return $datos;
    }
}
