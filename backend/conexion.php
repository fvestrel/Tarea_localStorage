<?php
require_once __DIR__ . '/bootstrap.php';

use App\Config\Configuracion;
use App\Http\Respuesta;

/**
 * Conexion a MySQL. Los datos ya NO estan escritos en el codigo:
 * se leen del archivo .env (ver .env.example).
 */
class Conexion {
    private static ?mysqli $compartida = null;

    public function conectar(): mysqli {
        if (self::$compartida !== null) {
            return self::$compartida;
        }
        $config = Configuracion::desdeEntorno();
        try {
            $conexion = new mysqli(
                $config->dbHost,
                $config->dbUsuario,
                $config->dbPassword,
                $config->dbNombre,
                $config->dbPuerto
            );
        } catch (mysqli_sql_exception $e) {
            error_log('Error de conexion MySQL: ' . $e->getMessage());
            // 500 = error del servidor, sin revelar detalles internos
            Respuesta::error(500, 'ERROR_BD', 'Error de conexion a la base de datos');
        }
        $conexion->set_charset("utf8mb4");
        return self::$compartida = $conexion;
    }
}
