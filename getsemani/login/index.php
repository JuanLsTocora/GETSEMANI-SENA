<?php
// /login/index.php
session_start();

// Si ya está logueado, lo enviamos al dashboard
if (isset($_SESSION['id_administrador'])) {
    header("Location: ../modules/dashboard/index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - GETSEMANÍ</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome para iconos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            background-color: #f8f9fa; /* Gris muy claro */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card-login {
            border: none;
            border-top: 4px solid #d4af37; /* Acento Dorado elegante */
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .btn-gold {
            background-color: #d4af37;
            color: #fff;
            border: none;
        }
        .btn-gold:hover {
            background-color: #c19b2e;
            color: #fff;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card card-login p-4">
                <div class="text-center mb-4">
                    <!-- Espacio para el logo -->
                    <h3 class="text-dark fw-bold">GETSEMANÍ</h3>
                    <p class="text-muted">Sistema Administrativo y POS</p>
                </div>
                
                <form action="procesar.php" method="POST">
                    <div class="mb-3">
                        <label for="usuario" class="form-label text-dark">Usuario</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-user text-muted"></i></span>
                            <input type="text" class="form-control" id="usuario" name="usuario" required autofocus placeholder="Ingrese su usuario">
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="password" class="form-label text-dark">Contraseña</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white"><i class="fa-solid fa-lock text-muted"></i></span>
                            <input type="password" class="form-control" id="password" name="password" required placeholder="Ingrese su contraseña">
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-gold btn-lg text-uppercase fw-bold fs-6">Ingresar</button>
                    </div>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.35;">
                        <i class="fa-solid fa-shield-halved text-warning me-1"></i>
                        Sistema protegido bajo la <strong>Ley 1273 de 2009</strong> (Delitos Informáticos) y <strong>Ley 1581 de 2012</strong>.<br>
                        Acceso exclusivo para personal autorizado.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Manejo de errores con SweetAlert2 -->
<?php if (isset($_SESSION['error_login'])): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Acceso Denegado',
            text: '<?php echo $_SESSION['error_login']; ?>',
            confirmButtonColor: '#212529' /* Negro */
        });
    </script>
    <?php unset($_SESSION['error_login']); // Limpiamos el error después de mostrarlo ?>
<?php endif; ?>

<!-- Botpress Webchat Flotante (Lily - Asistente POS Getsemaní) -->
<script src="https://cdn.botpress.cloud/webchat/v3.7/inject.js"></script>
<script src="https://files.bpcontent.cloud/2026/08/12/01/20260812011240-H8H750U4.js" defer></script>
</body>
</html>