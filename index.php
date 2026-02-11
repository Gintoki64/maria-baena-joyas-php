<?php

// Front controller: routes API requests and serves static files

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// API routes
if (str_starts_with($uri, '/api/')) {
    require_once __DIR__ . '/api/router.php';
    exit;
}

// Serve static files (CSS, JS, images)
$staticExtensions = ['css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'woff', 'woff2', 'ttf'];
$ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));

if (in_array($ext, $staticExtensions)) {
    $filePath = __DIR__ . $uri;
    if (file_exists($filePath)) {
        $mimeTypes = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
        ];
        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        readfile($filePath);
        exit;
    }
}

// Serve HTML files
if (str_ends_with($uri, '.html') || str_starts_with($uri, '/admin')) {
    $filePath = __DIR__ . $uri;
    if (is_dir($filePath) || $uri === '/admin' || $uri === '/admin/') {
        $filePath = __DIR__ . '/admin/index.html';
    }
    if (file_exists($filePath)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($filePath);
        exit;
    }
}

// Root redirect to admin
if ($uri === '/' || $uri === '') {
    header('Location: /catalogo.html');
    exit;
}

// 404
http_response_code(404);
echo '404 Not Found';
