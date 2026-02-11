<?php

requireAuth();

$db = getDb();
$id = $_REQUEST['id'] ?? null;

// GET /api/admin/productos - List all
if ($method === 'GET' && $id === null) {
    $joyas = $db->query("SELECT * FROM joyas ORDER BY fecha_creacion DESC")->fetchAll();

    $result = array_map(function ($j) use ($db) {
        $img = $db->prepare("SELECT ruta_archivo FROM imagenes_joya WHERE joya_id = ? ORDER BY orden LIMIT 1");
        $img->execute([$j['id']]);
        $imagenPrincipal = $img->fetchColumn() ?: null;

        $mats = $db->prepare("SELECT m.nombre FROM materiales m JOIN joya_material jm ON m.id = jm.material_id WHERE jm.joya_id = ?");
        $mats->execute([$j['id']]);
        $materiales = $mats->fetchAll(PDO::FETCH_COLUMN);

        return [
            'id' => (int) $j['id'],
            'nombre' => $j['nombre'],
            'precio' => (float) $j['precio'],
            'destacada' => (bool) $j['destacada'],
            'activa' => (bool) $j['activa'],
            'imagenPrincipal' => $imagenPrincipal,
            'materiales' => $materiales,
        ];
    }, $joyas);

    jsonResponse($result);
}

// GET /api/admin/productos/{id} - Detail
if ($method === 'GET' && $id !== null) {
    $stmt = $db->prepare("SELECT * FROM joyas WHERE id = ?");
    $stmt->execute([$id]);
    $joya = $stmt->fetch();

    if (!$joya) {
        jsonResponse(['error' => 'Joya no encontrada'], 404);
    }

    jsonResponse(buildDetalleResponse($db, $joya));
}

// POST /api/admin/productos - Create
if ($method === 'POST' && $id === null) {
    $nombre = $_POST['Nombre'] ?? '';
    $descripcion = $_POST['Descripcion'] ?? '';
    $precio = (float) ($_POST['Precio'] ?? 0);
    $destacada = filter_var($_POST['Destacada'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    $activa = filter_var($_POST['Activa'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    $materialIds = $_POST['MaterialIds'] ?? [];
    $tallaIds = $_POST['TallaIds'] ?? [];

    if (!is_array($materialIds)) $materialIds = [$materialIds];
    if (!is_array($tallaIds)) $tallaIds = [$tallaIds];

    if (empty($nombre)) {
        jsonResponse(['error' => 'El nombre es obligatorio'], 400);
    }

    $stmt = $db->prepare("INSERT INTO joyas (nombre, descripcion, precio, destacada, activa) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nombre, $descripcion, $precio, $destacada, $activa]);
    $joyaId = (int) $db->lastInsertId();

    // Materials
    $stmtMat = $db->prepare("INSERT INTO joya_material (joya_id, material_id) VALUES (?, ?)");
    foreach ($materialIds as $matId) {
        $stmtMat->execute([$joyaId, (int) $matId]);
    }

    // Sizes
    $stmtTalla = $db->prepare("INSERT INTO joya_talla (joya_id, talla_id) VALUES (?, ?)");
    foreach ($tallaIds as $tallaId) {
        $stmtTalla->execute([$joyaId, (int) $tallaId]);
    }

    // Images
    guardarImagenes($db, $joyaId);

    $stmt = $db->prepare("SELECT * FROM joyas WHERE id = ?");
    $stmt->execute([$joyaId]);
    $joya = $stmt->fetch();

    http_response_code(201);
    jsonResponse(buildDetalleResponse($db, $joya));
}

// POST /api/admin/productos/{id} - Edit (POST instead of PUT for FormData)
if ($method === 'POST' && $id !== null) {
    $stmt = $db->prepare("SELECT * FROM joyas WHERE id = ?");
    $stmt->execute([$id]);
    $joya = $stmt->fetch();

    if (!$joya) {
        jsonResponse(['error' => 'Joya no encontrada'], 404);
    }

    $nombre = $_POST['Nombre'] ?? $joya['nombre'];
    $descripcion = $_POST['Descripcion'] ?? $joya['descripcion'];
    $precio = (float) ($_POST['Precio'] ?? $joya['precio']);
    $destacada = filter_var($_POST['Destacada'] ?? false, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    $activa = filter_var($_POST['Activa'] ?? true, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    $materialIds = $_POST['MaterialIds'] ?? [];
    $tallaIds = $_POST['TallaIds'] ?? [];

    if (!is_array($materialIds)) $materialIds = [$materialIds];
    if (!is_array($tallaIds)) $tallaIds = [$tallaIds];

    $stmt = $db->prepare("UPDATE joyas SET nombre = ?, descripcion = ?, precio = ?, destacada = ?, activa = ? WHERE id = ?");
    $stmt->execute([$nombre, $descripcion, $precio, $destacada, $activa, $id]);

    // Replace materials
    $db->prepare("DELETE FROM joya_material WHERE joya_id = ?")->execute([$id]);
    $stmtMat = $db->prepare("INSERT INTO joya_material (joya_id, material_id) VALUES (?, ?)");
    foreach ($materialIds as $matId) {
        $stmtMat->execute([$id, (int) $matId]);
    }

    // Replace sizes
    $db->prepare("DELETE FROM joya_talla WHERE joya_id = ?")->execute([$id]);
    $stmtTalla = $db->prepare("INSERT INTO joya_talla (joya_id, talla_id) VALUES (?, ?)");
    foreach ($tallaIds as $tallaId) {
        $stmtTalla->execute([$id, (int) $tallaId]);
    }

    // New images
    guardarImagenes($db, $id);

    $stmt = $db->prepare("SELECT * FROM joyas WHERE id = ?");
    $stmt->execute([$id]);
    $joya = $stmt->fetch();

    jsonResponse(buildDetalleResponse($db, $joya));
}

// DELETE /api/admin/productos/{id}
if ($method === 'DELETE' && $id !== null) {
    $stmt = $db->prepare("SELECT * FROM joyas WHERE id = ?");
    $stmt->execute([$id]);
    $joya = $stmt->fetch();

    if (!$joya) {
        jsonResponse(['error' => 'Joya no encontrada'], 404);
    }

    // Delete image files
    $imgs = $db->prepare("SELECT ruta_archivo FROM imagenes_joya WHERE joya_id = ?");
    $imgs->execute([$id]);
    foreach ($imgs->fetchAll(PDO::FETCH_COLUMN) as $ruta) {
        eliminarArchivoImagen($ruta);
    }

    $db->prepare("DELETE FROM joyas WHERE id = ?")->execute([$id]);

    http_response_code(204);
    exit;
}

jsonResponse(['error' => 'Método no permitido'], 405);

// === Helper functions ===

function buildDetalleResponse(PDO $db, array $joya): array {
    $imgs = $db->prepare("SELECT id, ruta_archivo, orden FROM imagenes_joya WHERE joya_id = ? ORDER BY orden");
    $imgs->execute([$joya['id']]);
    $imagenes = array_map(fn($i) => [
        'id' => (int) $i['id'],
        'rutaArchivo' => $i['ruta_archivo'],
        'orden' => (int) $i['orden'],
    ], $imgs->fetchAll());

    $mats = $db->prepare("SELECT m.id, m.nombre FROM materiales m JOIN joya_material jm ON m.id = jm.material_id WHERE jm.joya_id = ?");
    $mats->execute([$joya['id']]);
    $materiales = array_map(fn($m) => [
        'id' => (int) $m['id'],
        'nombre' => $m['nombre'],
    ], $mats->fetchAll());

    $tals = $db->prepare("SELECT t.id, t.nombre FROM tallas t JOIN joya_talla jt ON t.id = jt.talla_id WHERE jt.joya_id = ?");
    $tals->execute([$joya['id']]);
    $tallas = array_map(fn($t) => [
        'id' => (int) $t['id'],
        'nombre' => $t['nombre'],
    ], $tals->fetchAll());

    return [
        'id' => (int) $joya['id'],
        'nombre' => $joya['nombre'],
        'descripcion' => $joya['descripcion'],
        'precio' => (float) $joya['precio'],
        'destacada' => (bool) $joya['destacada'],
        'activa' => (bool) $joya['activa'],
        'fechaCreacion' => $joya['fecha_creacion'],
        'imagenes' => $imagenes,
        'materiales' => $materiales,
        'tallas' => $tallas,
    ];
}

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

function eliminarArchivoImagen(string $ruta): void {
    $fullPath = __DIR__ . '/..' . $ruta;
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }
}
