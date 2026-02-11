<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth_middleware.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Auto-seed database on first request if it doesn't exist
$dbPath = __DIR__ . '/../database/app.db';
if (!file_exists($dbPath)) {
    require __DIR__ . '/../database/seed.php';
}

// Route matching
// Auth routes
if (preg_match('#^/api/auth/(login|logout|status)$#', $uri, $m)) {
    require __DIR__ . '/auth.php';
    exit;
}

// Materiales
if ($uri === '/api/materiales' && $method === 'GET') {
    require __DIR__ . '/materiales.php';
    exit;
}

// Tallas
if ($uri === '/api/tallas' && $method === 'GET') {
    require __DIR__ . '/tallas.php';
    exit;
}

// Admin productos - image endpoints (must match before general productos)
if (preg_match('#^/api/admin/productos/(\d+)/imagenes(?:/(\d+))?$#', $uri, $m)) {
    $_REQUEST['joya_id'] = (int) $m[1];
    $_REQUEST['imagen_id'] = isset($m[2]) ? (int) $m[2] : null;
    require __DIR__ . '/imagenes.php';
    exit;
}

// Public productos (no auth required)
if (preg_match('#^/api/productos(?:/(\d+))?$#', $uri, $m)) {
    $_REQUEST['id'] = isset($m[1]) ? (int) $m[1] : null;
    require __DIR__ . '/productos_public.php';
    exit;
}

// Admin productos
if (preg_match('#^/api/admin/productos(?:/(\d+))?$#', $uri, $m)) {
    $_REQUEST['id'] = isset($m[1]) ? (int) $m[1] : null;
    require __DIR__ . '/productos.php';
    exit;
}

// Not found
jsonResponse(['error' => 'Ruta no encontrada'], 404);
