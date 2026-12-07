<?php
declare(strict_types=1);

namespace App;

use Closure;
use RuntimeException;

/**
 * Contenedor de inyeccion de dependencias minimo:
 * se registran fabricas y cada servicio se crea una sola vez (singleton).
 */
final class Contenedor
{
    /** @var array<string, Closure> */
    private array $fabricas = [];
    /** @var array<string, object> */
    private array $instancias = [];

    public function registrar(string $id, Closure $fabrica): void
    {
        $this->fabricas[$id] = $fabrica;
    }

    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function obtener(string $id): object
    {
        if (!isset($this->instancias[$id])) {
            if (!isset($this->fabricas[$id])) {
                throw new RuntimeException("Servicio no registrado: $id");
            }
            $this->instancias[$id] = ($this->fabricas[$id])($this);
        }
        return $this->instancias[$id];
    }
}
