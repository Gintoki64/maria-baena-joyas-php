<?php

requireAuth();

$db = getDb();
$joyaId = $_REQUEST['joya_id'];
$imagenId = $_REQUEST['imagen_id'];

// POST /api/admin/productos/{id}/imagenes - Add images
if ($method === 'POST' && $imagenId === null) {
    $stmt = $db->prepare("SELECT id FROM joyas WHERE id = ?");
    $stmt->execute([$joyaId]);
    if (!$stmt->fetch()) {
        jsonResponse(['error' => 'Joya no encontrada'], 404);
    }

    guardarImagenes($db, $joyaId);

    $imgs = $db->prepare("SELECT id, ruta_archivo, orden FROM imagenes_joya WHERE joya_id = ? ORDER BY orden");
    $imgs->execute([$joyaId]);
    $result = array_map(fn($i) => [
        'id' => (int) $i['id'],
        'rutaArchivo' => $i['ruta_archivo'],
        'orden' => (int) $i['orden'],
    ], $imgs->fetchAll());

    jsonResponse($result);
}

// DELETE /api/admin/productos/{id}/imagenes/{imgId}
if ($method === 'DELETE' && $imagenId !== null) {
    $stmt = $db->prepare("SELECT id, ruta_archivo FROM imagenes_joya WHERE id = ? AND joya_id = ?");
    $stmt->execute([$imagenId, $joyaId]);
    $imagen = $stmt->fetch();

    if (!$imagen) {
        jsonResponse(['error' => 'Imagen no encontrada'], 404);
    }

    eliminarArchivoImagen($imagen['ruta_archivo']);
    $db->prepare("DELETE FROM imagenes_joya WHERE id = ?")->execute([$imagenId]);

    http_response_code(204);
    exit;
}

jsonResponse(['error' => 'Método no permitido'], 405);

// Reuse helper from productos if not already defined
if (!function_exists('guardarImagenes')) {
    function guardarImagenes(PDO $db, int $joyaId): void {
        if (empty($_FILES['imagenes']['name'][0])) return;

        $uploadDir = __DIR__ . '/../img/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $stmtOrden = $db->prepare("SELECT COALESCE(MAX(orden), 0) FROM imagenes_joya WHERE joya_id = ?");
        $stmtOrden->execute([$joyaId]);
        $maxOrden = (int) $stmtOrden->fetchColumn();

        $files = $_FILES['imagenes'];
        $count = is_array($files['name']) ? count($files['name']) : 1;

        for ($i = 0; $i < $count; $i++) {
            $tmpName = is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'];
            $origName = is_array($files['name']) ? $files['name'][$i] : $files['name'];
            $size = is_array($files['size']) ? $files['size'][$i] : $files['size'];

            if ($size == 0) continue;

            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowed)) continue;

            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            $destPath = $uploadDir . '/' . $filename;

            if (move_uploaded_file($tmpName, $destPath)) {
                $maxOrden++;
                $stmt = $db->prepare("INSERT INTO imagenes_joya (joya_id, ruta_archivo, orden) VALUES (?, ?, ?)");
                $stmt->execute([$joyaId, '/img/uploads/' . $filename, $maxOrden]);
            }
        }
    }
}

if (!function_exists('eliminarArchivoImagen')) {
    function eliminarArchivoImagen(string $ruta): void {
        $fullPath = __DIR__ . '/..' . $ruta;
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }
}
