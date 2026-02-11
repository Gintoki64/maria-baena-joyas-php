<?php

$db = getDb();
$id = $_REQUEST['id'] ?? null;

// GET /api/productos - List active jewelry with optional filters
if ($method === 'GET' && $id === null) {
    $where = ['j.activa = 1'];
    $params = [];

    // Filter by material
    $materialId = $_GET['materialId'] ?? null;
    if ($materialId) {
        $where[] = 'EXISTS (SELECT 1 FROM joya_material jm WHERE jm.joya_id = j.id AND jm.material_id = ?)';
        $params[] = (int) $materialId;
    }

    // Search by name
    $busqueda = trim($_GET['busqueda'] ?? '');
    if ($busqueda !== '') {
        $where[] = 'j.nombre LIKE ?';
        $params[] = '%' . $busqueda . '%';
    }

    $sql = "SELECT j.* FROM joyas j WHERE " . implode(' AND ', $where) . " ORDER BY j.fecha_creacion DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $joyas = $stmt->fetchAll();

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
            'imagenPrincipal' => $imagenPrincipal,
            'materiales' => $materiales,
        ];
    }, $joyas);

    jsonResponse($result);
}

// GET /api/productos/{id} - Detail of active jewelry
if ($method === 'GET' && $id !== null) {
    $stmt = $db->prepare("SELECT * FROM joyas WHERE id = ? AND activa = 1");
    $stmt->execute([$id]);
    $joya = $stmt->fetch();

    if (!$joya) {
        jsonResponse(['error' => 'Joya no encontrada'], 404);
    }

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

    jsonResponse([
        'id' => (int) $joya['id'],
        'nombre' => $joya['nombre'],
        'descripcion' => $joya['descripcion'],
        'precio' => (float) $joya['precio'],
        'imagenes' => $imagenes,
        'materiales' => $materiales,
        'tallas' => $tallas,
    ]);
}

jsonResponse(['error' => 'Método no permitido'], 405);
