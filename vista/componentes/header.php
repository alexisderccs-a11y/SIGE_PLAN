<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    require_once __DIR__ . '/../../procesamiento/session_manager.php';
    start_secure_session();
}

// Determine si el usuario está autenticado
$authenticated = isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true;
$user_role = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : '';
?>
<header class="main-header">
    <div class="header-container">
        <div class="logo-container">
          <img src="/hello/vista/assets/unexca_logo_blanco.png" alt="Logo UNEXCA" class="logo-img">
            <div class="logo-text">
                <span class="logo-main">SIGEPLAN</span>
                <span class="logo-sub">Planificación Académica</span>
            </div>
        </div>
        <?php if ($authenticated): ?>
            <nav class="main-nav">
            <?php $current = basename($_SERVER['PHP_SELF']); ?>
            <?php
              $user_role_local = isset($_SESSION['rol']) ? strtolower($_SESSION['rol']) : '';
                    $is_prof = (strpos($user_role_local, 'profesor') !== false);
            ?>
            <?php if ($is_prof): ?>
              <a href="inicio_profesor.php" class="<?php echo $current === 'inicio_profesor.php' ? 'active' : ''; ?>">Dashboard</a>
            <?php else: ?>
              <a href="inicio_pa.php" class="<?php echo $current === 'inicio_pa.php' ? 'active' : ''; ?>">Dashboard</a>
            <?php endif; ?>
            <a href="planificaciones.php" class="<?php echo $current === 'planificaciones.php' ? 'active' : ''; ?>">Planificaciones</a>
            </nav>
            <div class="user-info">
                <span class="welcome-text">Bienvenido, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
                <a href="crear_planificacion.php" class="btn btn-primary" style="margin-right:15px;">Nueva Planificación</a>
                <a href="../procesamiento/logout.php" class="logout-btn">Salir</a>
            </div>
        <?php endif; ?>
    </div>
</header>

<!-- modal global (reutiliza estilos ya existentes) -->
<div id="global-confirm" class="modal-overlay">
  <div class="modal-box">
    <p class="modal-message"></p>
    <div class="modal-actions">
      <button class="btn btn-primary modal-yes">Sí</button>
      <button class="btn btn-secondary modal-no">No</button>
    </div>
  </div>
</div>

<script>
// script general de confirmaciones usando data-confirm
(function() {
  const modal = document.getElementById('global-confirm');
  const msgElem = modal.querySelector('.modal-message');
  const yesBtn = modal.querySelector('.modal-yes');
  const noBtn = modal.querySelector('.modal-no');
  let resolveFn;

  function showModal(message) {
    return new Promise((resolve) => {
      msgElem.textContent = message;
      modal.classList.add('visible');
      resolveFn = resolve;
    });
  }
  function hideModal() {
    modal.classList.remove('visible');
    resolveFn = null;
  }

  yesBtn.addEventListener('click', function() {
    hideModal();
    if (resolveFn) resolveFn(true);
  });
  noBtn.addEventListener('click', function() {
    hideModal();
    if (resolveFn) resolveFn(false);
  });

  document.addEventListener('click', function(e) {
    const target = e.target.closest('[data-confirm]');
    if (target) {
      e.preventDefault();
      const message = target.getAttribute('data-confirm');
      showModal(message).then((ans) => {
        if (ans) {
          if (target.tagName === 'A') {
            window.location = target.href;
          } else if (target.tagName === 'BUTTON' || target.tagName === 'INPUT') {
            target.closest('form').submit();
          }
        }
      });
    }
  });
})();
</script>
