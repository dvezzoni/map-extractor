<?php
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$province = trim($_GET['province'] ?? '');
if (!$province) { echo json_encode(['items'=>[]]); exit; }

global $CONFIG;
$key = $CONFIG['google']['api_key'] ?? '';
$verify = $CONFIG['google']['curl_verify_ssl'] ?? true;
if (!$key){ echo json_encode(['items'=>[]]); exit; }

function do_http_json($url, $verify){
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => $verify ? 1 : 0,
    CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
    CURLOPT_HTTPHEADER => ['Accept: application/json']
  ]);
  $res = curl_exec($ch);
  if ($res === false){ curl_close($ch); return null; }
  curl_close($ch);
  $data = json_decode($res, true);
  return is_array($data) ? $data : null;
}

$prefixes = ['a','e','i','o','u','san','la','el','las','los','villa','general','san ']; // ampliar cobertura
$items = [];
$seen = [];

foreach ($prefixes as $pref){
  $input = $pref . ' ' . $province . ', Argentina';
  $params = [
    'input' => $input,
    'types' => '(regions)',
    'components' => 'country:AR',
    'key' => $key
  ];
  $url = 'https://maps.googleapis.com/maps/api/place/autocomplete/json?' . http_build_query($params);
  $payload = do_http_json($url, $verify);
  if (!$payload) continue;

  foreach (($payload['predictions'] ?? []) as $p){
    $desc = $p['description'] ?? '';
    if (!$desc) continue;
    if (stripos($desc, $province) === false) continue;
    if (stripos($desc, 'Argentina') === false) continue;
    if (strcasecmp(trim($desc), $province . ', Argentina') === 0) continue;

    // Normalizar nombre
    $name = $desc;
    $name = preg_replace('/^(Departamento|Partido|Comuna)\s+de\s+/i', '', $name);
    $name = preg_replace('/,\s*' . preg_quote($province, '/') . '.*$/i', '', $name);
    $name = trim($name);
    if ($name && empty($seen[mb_strtolower($name)])){
      $seen[mb_strtolower($name)] = true;
      $items[] = $name;
    }
  }
}

// Si no hay nada, al menos devolver vacío en orden
sort($items, SORT_NATURAL | SORT_FLAG_CASE);
echo json_encode(['items'=>$items], JSON_UNESCAPED_UNICODE);
