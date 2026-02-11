<?php

require_once __DIR__ . '/../config/database.php';

$db = getDb();

// Create tables from schema
$schema = file_get_contents(__DIR__ . '/schema.sql');
$db->exec($schema);

// Check if already seeded
$count = $db->query("SELECT COUNT(*) FROM admins")->fetchColumn();
if ($count > 0) {
    echo "Database already seeded.\n";
    exit(0);
}

// Default admin (password: admin123)
$hash = password_hash('admin123', PASSWORD_BCRYPT);
$db->prepare("INSERT INTO admins (usuario, password_hash) VALUES (?, ?)")
   ->execute(['admin', $hash]);

// Seed materials
$materiales = ['Oro', 'Plata', 'Oro rosa', 'Acero'];
$stmtMat = $db->prepare("INSERT INTO materiales (nombre) VALUES (?)");
foreach ($materiales as $m) {
    $stmtMat->execute([$m]);
}

// Seed sizes
$tallas = ['XS', 'S', 'M', 'L', 'XL'];
$stmtTalla = $db->prepare("INSERT INTO tallas (nombre) VALUES (?)");
foreach ($tallas as $t) {
    $stmtTalla->execute([$t]);
}

// Seed sample jewelry
$joyas = [
    [
        'nombre' => 'Anillo Alma',
        'descripcion' => 'Un anillo delicado que captura la esencia de la elegancia moderna. Diseñado para quienes aprecian la belleza en la simplicidad.',
        'precio' => 89.00,
        'destacada' => 1,
        'activa' => 1,
        'materiales' => ['Plata'],
        'tallas' => ['S', 'M', 'L'],
    ],
    [
        'nombre' => 'Collar Eterno',
        'descripcion' => 'Una cadena fina con un colgante minimalista que habla de sofisticación. Perfecto para cualquier ocasión.',
        'precio' => 125.00,
        'destacada' => 1,
        'activa' => 1,
        'materiales' => ['Oro'],
        'tallas' => ['M'],
    ],
    [
        'nombre' => 'Pendientes Luna',
        'descripcion' => 'Pendientes inspirados en las fases lunares. Cada par es una pequeña obra de arte que enmarca tu rostro con luz.',
        'precio' => 65.00,
        'destacada' => 1,
        'activa' => 1,
        'materiales' => ['Oro rosa'],
        'tallas' => ['XS', 'S'],
    ],
    [
        'nombre' => 'Pulsera Brisa',
        'descripcion' => 'Una pulsera ligera como la brisa del mar. Diseñada para acompañarte en cada momento del día.',
        'precio' => 55.00,
        'destacada' => 0,
        'activa' => 1,
        'materiales' => ['Plata', 'Oro rosa'],
        'tallas' => ['S', 'M', 'L'],
    ],
];

$stmtJoya = $db->prepare("INSERT INTO joyas (nombre, descripcion, precio, destacada, activa) VALUES (?, ?, ?, ?, ?)");
$stmtJM = $db->prepare("INSERT INTO joya_material (joya_id, material_id) SELECT ?, id FROM materiales WHERE nombre = ?");
$stmtJT = $db->prepare("INSERT INTO joya_talla (joya_id, talla_id) SELECT ?, id FROM tallas WHERE nombre = ?");

foreach ($joyas as $j) {
    $stmtJoya->execute([$j['nombre'], $j['descripcion'], $j['precio'], $j['destacada'], $j['activa']]);
    $joyaId = $db->lastInsertId();

    foreach ($j['materiales'] as $mat) {
        $stmtJM->execute([$joyaId, $mat]);
    }
    foreach ($j['tallas'] as $tal) {
        $stmtJT->execute([$joyaId, $tal]);
    }
}

echo "Database seeded successfully.\n";
