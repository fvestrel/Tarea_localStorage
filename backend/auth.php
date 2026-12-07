<?php
declare(strict_types=1);

use App\Controladores\AuthControlador;

/** Endpoint de autenticacion: ver AuthControlador para las acciones. */
$contenedor = require __DIR__ . '/bootstrap.php';

$contenedor->obtener(AuthControlador::class)->manejar(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    (string)($_GET['accion'] ?? '')
);
