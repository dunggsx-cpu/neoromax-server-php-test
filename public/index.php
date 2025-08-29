<?php

declare(strict_types=1);

use App\Controllers\ProcessController;
use App\Utils\Response;
use Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);


header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    if ($uri === '/health') {
        Response::json(['status' => 'ok done']);
    } elseif ($uri === '/api/process' && $method === 'POST') {
        $controller = new ProcessController();
        $controller->process();
    } else {
        Response::json(['error' => 'Not Found'], 404);
    }
} catch (Throwable $e) {
    Response::json([
        'error' => 'Server Error',
        'message' => $e->getMessage(),
    ], 500);
}
