<?php
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!Auth::check()) { http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit; }

$search_id = (int)($_GET['search_id'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = (int)($_GET['per_page'] ?? 25);
$allowed = [25,50,100,200,300,500];
if (!in_array($per_page, $allowed, true)) $per_page = 25;
$offset = ($page - 1) * $per_page;

if (!$search_id) { echo json_encode(['results'=>[], 'total'=>0, 'page'=>$page, 'per_page'=>$per_page]); exit; }

$pdo = DB::conn();

$stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM search_results WHERE search_id = ?");
$stmt->execute([$search_id]);
$row = $stmt->fetch();
$total = (int)($row['c'] ?? 0);

$sql = "SELECT p.name, p.address, p.phone, p.website
        FROM search_results sr
        JOIN places p ON p.id = sr.place_id_ref
        WHERE sr.search_id = ?
        ORDER BY p.name
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(1, $search_id, PDO::PARAM_INT);
$stmt->bindValue(2, $per_page, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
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

echo json_encode(['results'=>$out, 'total'=>$total, 'page'=>$page, 'per_page'=>$per_page], JSON_UNESCAPED_UNICODE);
