<?php
session_start();
require_once __DIR__ . '/includes/bootstrap.php';
if (Auth::check()) { header('Location: dashboard.php'); exit; }
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (Auth::attempt($email, $password)) { header('Location: dashboard.php'); exit; }
    $error = 'Credenciales inválidas.';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ingresar — Map Extractor</title>
  <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="me-login-wrap">
  <div class="me-auth-card" role="main" aria-labelledby="title">
    <div class="me-brand">
      <div class="me-logo">ME</div>
      <div>
        <h1 id="title">Map Extractor</h1>
        <p class="me-sub">Iniciá sesión para continuar</p>
      </div>
    </div>

    <?php if (!empty($error)): ?>
      <div class="me-alert">
        <?= Helpers::e($error) ?>
      </div>
    <?php endif; ?>

    <form class="me-form" method="post" action="">
      <div class="me-field">
        <label for="email">Email</label>
        <input id="email" type="email" class="me-input" name="email" placeholder="usuario@ejemplo.com" required autofocus>
      </div>
      <div class="me-field">
        <label for="password">Contraseña</label>
        <input id="password" type="password" class="me-input" name="password" placeholder="Tu contraseña" required>
      </div>
      <div class="me-actions">
        <button class="me-btn-primary" type="submit">Ingresar</button>
      </div>
    </form>

    <div class="me-helper">
      <div><strong>Por defecto:</strong> admin@example.com / admin123</div>
      <div class="me-footer-note">(cambiá el usuario luego de importar el <code>schema.sql</code>)</div>
    </div>
  </div>
</body>
</html>
