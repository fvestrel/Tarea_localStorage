<?php
declare(strict_types=1);

namespace App\Repositorios;

use mysqli;

/**
 * Acceso a datos de la tabla usuarios (solo SQL, sin reglas de negocio).
 */
final class UsuarioRepositorio
{
    public function __construct(private readonly mysqli $db) {}

    public function buscarPorUsuario(string $usuario): ?array
    {
        $sql = "SELECT id, usuario, nombre, password_hash, intentos_fallidos,
                       GREATEST(TIMESTAMPDIFF(SECOND, NOW(), bloqueado_hasta), 0) AS segundos_bloqueo
                FROM usuarios WHERE usuario = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('s', $usuario);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function actualizarIntentos(int $id, int $intentos, int $bloqueoMinutos = 0): void
    {
        if ($bloqueoMinutos > 0) {
            $sql = "UPDATE usuarios SET intentos_fallidos = ?,
                    bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('iii', $intentos, $bloqueoMinutos, $id);
        } else {
            $sql = "UPDATE usuarios SET intentos_fallidos = ?, bloqueado_hasta = NULL WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param('ii', $intentos, $id);
        }
        $stmt->execute();
    }

    public function registrarAccesoExitoso(int $id): void
    {
        $stmt = $this->db->prepare(
            "UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL, ultimo_acceso = NOW() WHERE id = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
    }

    public function actualizarHash(int $id, string $hash): void
    {
        $stmt = $this->db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
        $stmt->bind_param('si', $hash, $id);
        $stmt->execute();
    }
}
