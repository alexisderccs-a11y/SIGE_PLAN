
<?php
require_once __DIR__ . '/../procesamiento/session_manager.php';
start_secure_session();

// Si ya está autenticado, no debe ver el formulario de login
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    header('Location: inicio_pa.php');
    exit;
}

$login_error = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Acceso al Sistema - SIGEPLAN</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <!-- Usando la hoja de estilos principal y unificada -->
  <link rel="stylesheet" href="estilos/styles_panel.css">
</head>
<body>

  <!-- Incluyendo el header: este ahora sólo mostrará el logo si el usuario no está autenticado -->
  <?php require_once __DIR__ . '/componentes/header.php'; ?>

  <main class="container-login">
    <div class="login-box">
      <h2>Acceso al Sistema</h2>
      <p class="subtitle">Por favor, inicie sesión para continuar</p>

      <?php if ($login_error): ?>
        <div class="error-banner mb-3"><?php echo htmlspecialchars($login_error); ?></div>
      <?php endif; ?>

      <form method="post" action="../procesamiento/login_action.php" autocomplete="off">
        <div class="form-group">
          <label for="username">Usuario</label>
          <input type="text" id="username" name="username" placeholder="nombre.apellido" required autofocus>
        </div>
        <div class="form-group">
          <label for="password">Contraseña</label>
          <input type="password" id="password" name="password" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn-primary w-100">Entrar</button>
      </form>
    </div>
  </main>

</body>
</html>
