<?php
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
if (!Auth::check()) { http_response_code(401); exit('Unauthorized'); }

$search_id = (int)($_GET['search_id'] ?? 0);
if (!$search_id) { http_response_code(400); exit('Bad request'); }

$pdo = DB::conn();
$sql = "SELECT p.name, p.address, p.phone, p.website
        FROM search_results sr
        JOIN places p ON p.id = sr.place_id_ref
        WHERE sr.search_id = ?
        ORDER BY p.name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$search_id]);
$rows = $stmt->fetchAll();


// CSV fallback if ZipArchive (php-zip) is not enabled
if (!class_exists('ZipArchive')) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="map-extractor-resultados.csv"');
    $out = fopen('php://output', 'w');
    // BOM for Excel compatibility with UTF-8
    fprintf($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Nombre del negocio','Dirección','Teléfono','Página web']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['name'] ?? '',
            $r['address'] ?? '',
            $r['phone'] ?? '',
            $r['website'] ?? ''
        ]);
    }
    fclose($out);
    exit;
}

$xlsx = new SimpleXLSXBuilder();
$xlsx->setSheetName('Resultados');
$xlsx->addRow(['Nombre del negocio','Dirección','Teléfono','Página web']);
foreach ($rows as $r) {
    $xlsx->addRow([
        $r['name'] ?? '',
        $r['address'] ?? '',
        $r['phone'] ?? '',
        $r['website'] ?? ''
    ]);
}
$xlsx->output('map-extractor-resultados.xlsx');
