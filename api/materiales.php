<?php

$db = getDb();
$materiales = $db->query("SELECT id, nombre FROM materiales ORDER BY id")->fetchAll();

$result = array_map(fn($m) => [
    'id' => (int) $m['id'],
    'nombre' => $m['nombre'],
], $materiales);

jsonResponse($result);
