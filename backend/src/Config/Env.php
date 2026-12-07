<?php
declare(strict_types=1);

namespace App\Config;

/**
 * Carga un archivo .env sencillo (CLAVE=valor) en memoria.
 * Las variables reales del entorno del servidor tienen prioridad.
 */
final class Env
{
    private static array $valores = [];

    public static function cargar(string $ruta): void
    {
        if (!is_readable($ruta)) {
            return;
        }
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || str_starts_with($linea, '#') || !str_contains($linea, '=')) {
                continue;
            }
            [$clave, $valor] = array_map('trim', explode('=', $linea, 2));
            self::$valores[$clave] = trim($valor, "\"'");
        }
    }

    public static function texto(string $clave, string $porDefecto = ''): string
    {
        $real = getenv($clave);
        if ($real !== false) {
            return $real;
        }
        return self::$valores[$clave] ?? $porDefecto;
    }

    public static function entero(string $clave, int $porDefecto): int
    {
        $valor = self::texto($clave, (string)$porDefecto);
        return is_numeric($valor) ? (int)$valor : $porDefecto;
    }

    public static function booleano(string $clave, bool $porDefecto): bool
    {
        $valor = strtolower(self::texto($clave, $porDefecto ? 'true' : 'false'));
        return in_array($valor, ['1', 'true', 'yes', 'on'], true);
    }
}
