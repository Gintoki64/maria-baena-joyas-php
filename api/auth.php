<?php

$action = $m[1]; // login, logout, status

if ($action === 'login' && $method === 'POST') {
    initSession();
    $input = json_decode(file_get_contents('php://input'), true);
    $usuario = $input['usuario'] ?? '';
    $password = $input['password'] ?? '';

    $db = getDb();
    $stmt = $db->prepare("SELECT id, usuario, password_hash FROM admins WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $admin = $stmt->fetch();

    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        jsonResponse(['error' => 'Credenciales incorrectas'], 401);
    }

    $_SESSION['admin_id'] = $admin['id'];
    $_SESSION['admin_usuario'] = $admin['usuario'];

    jsonResponse(['mensaje' => 'Login exitoso', 'usuario' => $admin['usuario']]);
}

if ($action === 'logout' && $method === 'POST') {
    initSession();
    session_destroy();
    jsonResponse(['mensaje' => 'Sesión cerrada']);
}

if ($action === 'status' && $method === 'GET') {
    requireAuth();
    jsonResponse(['autenticado' => true, 'usuario' => $_SESSION['admin_usuario']]);
}

jsonResponse(['error' => 'Método no permitido'], 405);
