<?php
declare(strict_types=1);

namespace App\Servicios;

use App\Config\Configuracion;
use App\Repositorios\UsuarioRepositorio;
use App\Seguridad\Csrf;
use App\Seguridad\GestorSesion;

/**
 * Reglas de negocio del inicio/cierre de sesion.
 * No conoce HTTP: devuelve un resultado que el controlador traduce a codigos.
 */
final class AuthServicio
{
    public const EXITO = 'EXITO';
    public const CREDENCIALES_INVALIDAS = 'CREDENCIALES_INVALIDAS';
    public const BLOQUEADO = 'BLOQUEADO';

    /** Hash ficticio para que un usuario inexistente tarde lo mismo (evita enumeracion por tiempo). */
    private const HASH_FICTICIO = '$2y$12$QqDj0Y.mKsVK6zz3PQYnAeXzFm.BVhrX3eHb9Co7TrqgPSVJKZg2G';

    public function __construct(
        private readonly UsuarioRepositorio $usuarios,
        private readonly GestorSesion $sesion,
        private readonly Csrf $csrf,
        private readonly Configuracion $config,
    ) {}

    /** @return array{tipo:string, usuario?:array, intentosRestantes?:int, segundosBloqueo?:int} */
    public function iniciarSesion(string $usuario, string $password): array
    {
        $registro = $this->usuarios->buscarPorUsuario($usuario);

        if ($registro === null) {
            password_verify($password, self::HASH_FICTICIO);
            return $this->falloUsuarioInexistente($usuario);
        }

        $segundosBloqueo = (int)$registro['segundos_bloqueo'];
        if ($segundosBloqueo > 0) {
            return ['tipo' => self::BLOQUEADO, 'segundosBloqueo' => $segundosBloqueo];
        }

        $id = (int)$registro['id'];
        if (!password_verify($password, $registro['password_hash'])) {
            $intentos = (int)$registro['intentos_fallidos'] + 1;
            if ($intentos >= $this->config->loginMaxIntentos) {
                $this->usuarios->actualizarIntentos($id, 0, $this->config->loginBloqueoMin);
                return ['tipo' => self::BLOQUEADO, 'segundosBloqueo' => $this->config->loginBloqueoMin * 60];
            }
            $this->usuarios->actualizarIntentos($id, $intentos);
            return [
                'tipo' => self::CREDENCIALES_INVALIDAS,
                'intentosRestantes' => $this->config->loginMaxIntentos - $intentos,
            ];
        }

        if (password_needs_rehash($registro['password_hash'], PASSWORD_DEFAULT)) {
            $this->usuarios->actualizarHash($id, password_hash($password, PASSWORD_DEFAULT));
        }
        $this->usuarios->registrarAccesoExitoso($id);

        $datosPublicos = ['id' => $id, 'usuario' => $registro['usuario'], 'nombre' => $registro['nombre']];
        $this->sesion->autenticar($datosPublicos);
        $this->csrf->rotar(); // token nuevo junto con el ID de sesion nuevo

        return ['tipo' => self::EXITO, 'usuario' => $datosPublicos];
    }

    public function cerrarSesion(): void
    {
        $this->sesion->destruir();
        $this->csrf->borrarCookie();
    }

    /**
     * Para un usuario que no existe se simula el mismo contador (en la sesion)
     * para no revelar si la cuenta existe.
     */
    private function falloUsuarioInexistente(string $usuario): array
    {
        $clave = 'fallos_' . hash('sha256', strtolower($usuario));
        $intentos = ($_SESSION[$clave] ?? 0) + 1;
        $_SESSION[$clave] = $intentos;
        $restantes = max($this->config->loginMaxIntentos - $intentos, 1);
        return ['tipo' => self::CREDENCIALES_INVALIDAS, 'intentosRestantes' => $restantes];
    }
}
