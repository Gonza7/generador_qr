<?php
require_once 'includes/db.php';

$code = mysqli_real_escape_string($conn, trim($_GET['code'] ?? ''));
$person = null;

if ($code) {
    $person = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM v_certifications WHERE qr_code = '$code' AND enabled = 1"
    ));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sistema QR - Verificación de título</title>
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/bootstrap-icons.min.css">
  <link rel="stylesheet" href="css/app.css">
</head>
<body class="bg-body-secondary min-vh-100 d-flex flex-column">

  <nav class="navbar navbar-gqr py-2 px-3">
    <span class="text-white fw-semibold">
      <img src="assets/img/logo.png" alt="Logo UTN" height="36">
    </span>
  </nav>

  <main class="flex-grow-1 d-flex align-items-center justify-content-center p-3">
    <div style="max-width:520px; width:100%;">

      <?php if ($code && $person): ?>
        <!-- QR válido: mostrar datos -->
        <div class="card shadow-sm">
          <div class="card-header bg-success text-white text-center fw-semibold">
            <i class="bi bi-patch-check me-2"></i>Título verificado correctamente
          </div>
          <div class="card-body">
            <table class="table table-bordered table-sm mb-0">
              <tr><th style="width:40%">Apellido y nombre</th>
                  <td><?= htmlspecialchars($person['last_name'] . ', ' . $person['first_name']) ?></td></tr>
              <tr><th>DNI</th>
                  <td><?= htmlspecialchars($person['dni']) ?></td></tr>
              <tr><th>Título</th>
                  <td><?= htmlspecialchars($person['course']) ?></td></tr>
              <tr><th>Tipo</th>
                  <td><?= htmlspecialchars($person['course_type']) ?></td></tr>
              <tr><th>Fecha de certificación</th>
                  <td><?= htmlspecialchars($person['certification_date']) ?></td></tr>
            </table>
          </div>
          <div class="card-footer text-center">
            <a href="scan.php" class="btn btn-outline-dark btn-sm">
              <i class="bi bi-camera me-1"></i>Escanear otro QR
            </a>
          </div>
        </div>

      <?php elseif ($code && !$person): ?>
        <!-- Código inválido -->
        <div class="card shadow-sm">
          <div class="card-header bg-danger text-white text-center fw-semibold">
            <i class="bi bi-x-circle me-2"></i>Código QR inválido
          </div>
          <div class="card-body text-center text-muted">
            El código escaneado no corresponde a ningún título registrado.
          </div>
          <div class="card-footer text-center">
            <a href="scan.php" class="btn btn-outline-dark btn-sm">
              <i class="bi bi-camera me-1"></i>Intentar de nuevo
            </a>
          </div>
        </div>

      <?php else: ?>
        <!-- Sin código: mostrar lector de cámara -->
        <div class="card shadow-sm">
          <div class="card-header bg-dark text-white text-center fw-semibold">
            <i class="bi bi-camera me-2"></i>Escanear código QR
          </div>
          <div class="card-body p-0 position-relative">
            <video id="video" class="w-100 d-block" style="max-height:340px; object-fit:cover;"
                   autoplay playsinline></video>
            <canvas id="canvas" class="d-none"></canvas>

            <!-- Marco visual centrado sobre el video -->
            <div class="position-absolute top-50 start-50 translate-middle"
                 style="width:200px; height:200px; border:3px solid #0d6efd;
                        border-radius:8px; box-shadow:0 0 0 9999px rgba(0,0,0,.4);">
            </div>
          </div>
          <div class="card-footer text-center" id="scanStatus">
            <span class="text-muted small">
              <i class="bi bi-arrow-repeat me-1"></i>Apuntá la cámara al código QR...
            </span>
          </div>
        </div>

        <div id="scanError" class="alert alert-danger mt-3 d-none"></div>
      <?php endif; ?>

    </div>
  </main>

  <footer class="text-center text-muted small py-2 border-top bg-white">
    Universidad Tecnológica Nacional — Facultad Regional Tierra del Fuego
  </footer>

  <?php if (!$code): ?>
  <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
  <script>
    const video    = document.getElementById('video');
    const canvas   = document.getElementById('canvas');
    const ctx      = canvas.getContext('2d');
    const status   = document.getElementById('scanStatus');
    const errBox   = document.getElementById('scanError');
    let scanning   = true;

    // Solicitar acceso a la cámara
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
      .then(stream => {
          video.srcObject = stream;
          video.play();
          requestAnimationFrame(tick);
      })
      .catch(err => {
          errBox.classList.remove('d-none');
          if (err.name === 'NotAllowedError') {
              errBox.textContent = 'Permiso de cámara denegado. Habilitalo desde la configuración del navegador.';
          } else if (err.name === 'NotFoundError') {
              errBox.textContent = 'No se encontró ninguna cámara en este dispositivo.';
          } else {
              errBox.textContent = 'No se pudo acceder a la cámara: ' + err.message;
          }
      });

    // Analizar cada frame buscando un QR
    function tick() {
        if (!scanning) return;

        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width  = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code      = jsQR(imageData.data, imageData.width, imageData.height, {
                inversionAttempts: 'dontInvert'
            });

            if (code) {
                scanning = false;

                // Verificar que la URL pertenece a este sistema
                const url = code.data;
                if (url.includes('scan.php?code=')) {
                    status.innerHTML = '<span class="text-success fw-bold"><i class="bi bi-check-lg me-1"></i>QR detectado, verificando...</span>';

                    // Detener la cámara
                    video.srcObject.getTracks().forEach(t => t.stop());

                    // Redirigir a la URL del QR
                    window.location.href = url;
                } else {
                    status.innerHTML = '<span class="text-danger"><i class="bi bi-x-lg me-1"></i>El QR no corresponde a este sistema.</span>';
                    setTimeout(() => {
                        scanning = true;
                        status.innerHTML = '<span class="text-muted small"><i class="bi bi-arrow-repeat me-1"></i>Apuntá la cámara al código QR...</span>';
                        requestAnimationFrame(tick);
                    }, 2000);
                }
            }
        }

        if (scanning) requestAnimationFrame(tick);
    }
  </script>
  <?php endif; ?>

</body>
</html>