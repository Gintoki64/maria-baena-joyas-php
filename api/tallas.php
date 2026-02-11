<?php

$db = getDb();
$tallas = $db->query("SELECT id, nombre FROM tallas ORDER BY id")->fetchAll();

$result = array_map(fn($t) => [
    'id' => (int) $t['id'],
    'nombre' => $t['nombre'],
], $tallas);

jsonResponse($result);
