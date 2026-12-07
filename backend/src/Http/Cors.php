<?php
declare(strict_types=1);

namespace App\Http;

use App\Config\Configuracion;

/**
 * CORS con credenciales: solo se permite el origen exacto del frontend.
 */
final class Cors
{
    public function __construct(private readonly Configuracion $config) {}

    public function aplicar(): void
    {
        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
        header('Vary: Origin');
        $permitidos = array_map('trim', explode(',', $this->config->origenFrontend));
        if ($origen !== '' && in_array($origen, $permitidos, true)) {
            header('Access-Control-Allow-Origin: ' . $origen);
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, ' . $this->config->headerCsrf);
            header('Access-Control-Expose-Headers: X-Contador-Sesion, X-Contador-Cookie');
            header('Access-Control-Max-Age: 600');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            exit();
        }
    }
}
