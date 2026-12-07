<?php
use App\Config\Configuracion;
use App\Http\Respuesta;
use App\Seguridad\Guardia;

// bootstrap: CORS (origen desde .env), cabeceras, manejo de errores y sesion
// con cookie HttpOnly + Secure + SameSite (ver src/Seguridad/GestorSesion.php)
$contenedor = require __DIR__ . '/bootstrap.php';
header("Content-Type: application/json; charset=UTF-8");

// RUTA PROTEGIDA: 401 si no hay sesion (o expiro), 403 si falta el token CSRF en POST/PUT/DELETE
$contenedor->obtener(Guardia::class)->proteger();
$config = $contenedor->obtener(Configuracion::class);

// variables de sesion

$_SESSION['contador'] = ($_SESSION['contador'] ?? 0) + 1;
$_SESSION['ultimo_metodo'] = $_SERVER['REQUEST_METHOD'];

$contadorCookie=intval($_COOKIE['contador'] ?? 0)+1;
setcookie('contador', (string)$contadorCookie, [
    'expires' => time() + 60*60*24*30,  // 30 dias
    'path' => '/',
    'httponly' => false, //Debe estar en false para que pueda leer angular
    'secure' => $config->cookieSecure,
    'samesite' => $config->cookieSameSite, //no se envia en peticiones de otros sitios (protege contra CSRF)
]);

header("X-Contador-Sesion: " . $_SESSION['contador']);
header("X-Contador-Cookie: " . $contadorCookie);

require_once "cliente.php";
$cliente = new Cliente();
$metodo = $_SERVER["REQUEST_METHOD"];
// Si no llega cuerpo (por ejemplo en GET), usamos un arreglo vacio en vez de null
$datos = json_decode(
    file_get_contents("php://input"), true
) ?? [];
$cliente->id = intval($_GET["id"] ?? 0);

// PUT y DELETE necesitan saber A QUIEN modificar
if (($metodo === "PUT" || $metodo === "DELETE") && $cliente->id <= 0) {
    http_response_code(400); // 400 = pedido mal hecho
    echo json_encode([
        "mensaje" => "Falta el id del cliente"
    ]);
    exit();
}

// POST y PUT: validacion de datos -> 400 con el detalle por campo
if ($metodo === "POST" || $metodo === "PUT") {
    $errores = [];
    foreach (["nombre", "apellido", "telefono"] as $campo) {
        if (!is_string($datos[$campo] ?? null) || trim($datos[$campo]) === "") {
            $errores[$campo] = "El campo $campo es requerido";
        }
    }
    if (!filter_var($datos["correo"] ?? "", FILTER_VALIDATE_EMAIL)) {
        $errores["correo"] = "El correo no tiene un formato valido";
    }
    if ($errores) {
        Respuesta::error(400, "DATOS_INVALIDOS", "Revise los datos del cliente.", ["errores" => $errores]);
    }
}

switch ($metodo) {
    case "GET":
        if ($cliente->id > 0) {
            echo json_encode($cliente->buscar());
        } else {
            echo json_encode($cliente->listar());
        }
        break;
    case "POST":
        $cliente->nombre = $datos["nombre"] ?? "";
        $cliente->apellido = $datos["apellido"] ?? "";
        $cliente->correo = $datos["correo"] ?? "";
        $cliente->telefono = $datos["telefono"] ?? "";
        $cliente->estado = intval($datos["estado"] ?? 1);
        $_SESSION['ultimo_cliente'] = $cliente->nombre . " " . $cliente->apellido;

        echo json_encode([
            "estado" => $cliente->insertar()
        ]);
        break;
    case "PUT":
        $cliente->nombre = $datos["nombre"] ?? "";
        $cliente->apellido = $datos["apellido"] ?? "";
        $cliente->correo = $datos["correo"] ?? "";
        $cliente->telefono = $datos["telefono"] ?? "";
        $cliente->estado = intval($datos["estado"] ?? 1);

        echo json_encode([
            "estado" => $cliente->actualizar()
        ]);
        break;
    case "DELETE":
        echo json_encode([
            "estado" => $cliente->eliminar()
        ]);
        break;
    default:
        http_response_code(405);
        echo json_encode([
            "mensaje" => "Método no permitido"
        ]);
}
