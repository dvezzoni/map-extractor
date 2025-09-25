<?php
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

if (!Auth::check()) { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$keyword    = trim($_POST['keyword'] ?? '');
$province   = trim($_POST['province'] ?? '');
$department = trim($_POST['department'] ?? '');
$country    = trim($_POST['country'] ?? 'Argentina'); // UI no pide país; por defecto Argentina
$free_text  = trim($_POST['free_text'] ?? '');

if ($keyword === '') {
    echo json_encode(['error' => 'Palabra clave requerida', 'results' => [], 'search_id' => null, 'total' => 0], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = DB::conn();
    $pdo->beginTransaction();

    // Crear búsqueda
    $userId = Auth::id();
    $stmt = $pdo->prepare("INSERT INTO searches (user_id, keyword, country, province, department, free_text) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $keyword, $country, $province, $department, $free_text]);
    $search_id = (int)$pdo->lastInsertId();

    // Ejecutar extracción (Google)
    $results = GoogleAPI::searchAll($keyword, $province, $country, $free_text, $department);
    if (!is_array($results)) { $results = []; }

    // Upsert lugares y vincular a búsqueda
    $placeUp = $pdo->prepare("
        INSERT INTO places (place_id, name, address, primary_type, phone, website, opening_hours_json, rating, user_ratings_total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            name=VALUES(name), address=VALUES(address), primary_type=VALUES(primary_type),
            phone=VALUES(phone), website=VALUES(website), opening_hours_json=VALUES(opening_hours_json),
            rating=VALUES(rating), user_ratings_total=VALUES(user_ratings_total)
    ");
    $getId = $pdo->prepare("SELECT id FROM places WHERE place_id = ?");
    $link  = $pdo->prepare("INSERT INTO search_results (search_id, place_id_ref) VALUES (?, ?)");

    foreach ($results as $r) {
        $pid   = $r['place_id'] ?? null;
        $name  = $r['name'] ?? null;
        if (!$pid || !$name) continue;

        $opening = $r['opening_hours_json'] ?? null;
        $placeUp->execute([
            $pid,
            $name,
            $r['address'] ?? null,
            $r['primary_type'] ?? null,
            $r['phone'] ?? null,
            $r['website'] ?? null,
            $opening,
            $r['rating'] ?? null,
            $r['user_ratings_total'] ?? null
        ]);
        $getId->execute([$pid]);
        $row = $getId->fetch();
        if ($row && isset($row['id'])) {
            $link->execute([$search_id, (int)$row['id']]);
        }
    }

    $pdo->commit();

    // Devolver resultados
    $stmt = $pdo->prepare("
        SELECT p.name, p.address, p.phone, p.website
        FROM search_results sr
        JOIN places p ON p.id = sr.place_id_ref
        WHERE sr.search_id = ?
        ORDER BY p.name
    ");
    $stmt->execute([$search_id]);
    $rows = $stmt->fetchAll();

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'name' => $r['name'] ?? null,
            'address' => $r['address'] ?? null,
            'phone' => $r['phone'] ?? null,
            'website' => $r['website'] ?? null,
            ];
    }

    echo json_encode(['results' => $out, 'search_id' => $search_id, 'total' => count($out)], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('search.php error: ' . $e->getMessage());
    echo json_encode(['error' => 'Error interno', 'results' => [], 'search_id' => null, 'total' => 0], JSON_UNESCAPED_UNICODE);
}
