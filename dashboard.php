<?php
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
if (!Auth::check()) { header('Location: login.php'); exit; }
$user = Auth::user();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Map Extractor - Dashboard</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <div class="logo">🗺️ <strong>Map Extractor</strong></div>
      <div>
        <span class="muted">Hola, <?= Helpers::e($user['name']) ?></span> ·
        <a class="logout" href="logout.php">Salir</a>
      </div>
    </div>

    <div class="card">
      <h2 class="title">Buscador</h2>
      <p class="subtitle">Palabra clave + País + Provincia + Departamento.</p>

      <form id="searchForm" class="filter-bar">
        <div class="grid g-12">
          <div class="cell span-4">
            <label>Palabra clave</label>
            <input name="keyword" class="input" placeholder="Ej: Barberías" required>
          </div>
          <div class="cell span-4">
            <label>Provincia</label>
            <select name="province" id="provinceSelect" class="input" required></select>
          </div>
          <div class="cell span-4">
            <label>Departamento</label>
            <select name="department" id="departmentSelect" class="input"></select>
          </div>
          <div class="cell span-1 actions">
            <button class="btn" type="submit">Buscar</button>
            <button class="btn btn-outline" id="exportBtn" type="button" disabled>Exportar</button>
          </div>
        </div>
      </form>

      <div style="margin-top:14px;">
        <span class="muted">Resultados: <strong id="totalCount">0</strong></span>
      </div>

      <div class="table-wrap">
        <table id="results">
          <thead>
            <tr>
              <th>Nombre del negocio</th>
              <th>Dirección</th><th>Teléfono</th>
              <th>Página web</th></tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
</div>
</div></div>
    </div>


</div>
<div class="footer">Powered by QARMY</div>
  </div>
  <script src="assets/js/geo.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
