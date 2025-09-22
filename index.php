<?php
session_start();
require_once 'config/database.php';

// Redirigir si ya está logueado
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

// Procesar login
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    if(!empty($email) && !empty($password)) {
        $database = new Database();
        $db = $database->getConnection();
        
        $query = "SELECT id, password_hash, nombre, apellido FROM usuarios WHERE email = :email AND activo = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(":email", $email);
        
        if($stmt->execute()) {
            if($stmt->rowCount() == 1) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if(password_verify($password, $row['password_hash'])) {
                    // Iniciar sesión
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['user_name'] = $row['nombre'] . ' ' . $row['apellido'];
                    $_SESSION['user_email'] = $email;
                    
                    // Actualizar último login
                    $update_query = "UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->bindParam(":id", $row['id']);
                    $update_stmt->execute();
                    
                    // Redirigir al dashboard
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Contraseña incorrecta.";
                }
            } else {
                $error = "No existe una cuenta con este email.";
            }
        } else {
            $error = "Error en el servidor. Intenta nuevamente.";
        }
    } else {
        $error = "Por favor, completa todos los campos.";
    }
}

// Procesar registro
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $email = trim($_POST['new-email']);
    $password = trim($_POST['new-password']);
    $confirm_password = trim($_POST['confirm-password']);
    
    if($password !== $confirm_password) {
        $error = "Las contraseñas no coinciden.";
    } else if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Por favor, ingresa un email válido.";
    } else if(strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        $database = new Database();
        $db = $database->getConnection();
        
        // Verificar si el email ya existe
        $check_query = "SELECT id FROM usuarios WHERE email = :email";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->bindParam(":email", $email);
        $check_stmt->execute();
        
        if($check_stmt->rowCount() > 0) {
            $error = "Este email ya está registrado.";
        } else {
            // Crear nuevo usuario
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $nombre = "Usuario"; // Nombre por defecto
            $apellido = "Nuevo"; // Apellido por defecto
            
            $insert_query = "INSERT INTO usuarios (email, password_hash, nombre, apellido, fecha_registro) 
                             VALUES (:email, :password_hash, :nombre, :apellido, NOW())";
            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->bindParam(":email", $email);
            $insert_stmt->bindParam(":password_hash", $password_hash);
            $insert_stmt->bindParam(":nombre", $nombre);
            $insert_stmt->bindParam(":apellido", $apellido);
            
            if($insert_stmt->execute()) {
                $success = "¡Cuenta creada exitosamente! Ahora puedes iniciar sesión.";
            } else {
                $error = "Error al crear la cuenta. Intenta nuevamente.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Reserva de Vuelos - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/auth.css">
    <link rel="stylesheet" href="css/components/features.css">
    <link rel="stylesheet" href="css/components/footer.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="logo">
                <i class="fas fa-plane"></i>
                <span>SkyReserve Colombia</span>
            </div>
            <nav>
                <ul>
                    <li><a href="#" class="active">Inicio</a></li>
                    <li><a href="#">Vuelos</a></li>
                    <li><a href="#">Destinos</a></li>
                    <li><a href="#">Contacto</a></li>
                </ul>
            </nav>
        </header>

        <section class="hero">
            <h1>Sistema de Reserva de Vuelos</h1>
            <p>Bienvenido a nuestro sistema de reservas. Consulta y reserva vuelos, compra tus billetes aéreos de forma remota, todo en un solo lugar.</p>
        </section>

        <!-- Mostrar mensajes de error o éxito -->
        <?php if(!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if(!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <section class="auth-container">
            <div class="auth-box">
                <div class="auth-header">
                    <h2>Iniciar Sesión</h2>
                    <p>Accede a tu cuenta existente</p>
                </div>
                <form id="login-form" method="POST" action="">
                    <input type="hidden" name="login" value="1">
                    <div class="form-group">
                        <label for="email">Correo electrónico</label>
                        <input type="email" id="email" name="email" required placeholder="tu@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" required placeholder="Tu contraseña">
                    </div>
                    <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
                </form>
                <div class="auth-footer">
                    <p><a href="#">¿Olvidaste tu contraseña?</a></p>
                </div>
            </div>

            <div class="auth-box">
                <div class="auth-header">
                    <h2>Registrarse</h2>
                    <p>Crea una nueva cuenta</p>
                </div>
                <form id="register-form" method="POST" action="">
                    <input type="hidden" name="register" value="1">
                    <div class="form-group">
                        <label for="new-email">Correo electrónico</label>
                        <input type="email" id="new-email" name="new-email" required placeholder="tu@email.com" value="<?php echo isset($_POST['new-email']) ? htmlspecialchars($_POST['new-email']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="new-password">Contraseña</label>
                        <input type="password" id="new-password" name="new-password" required placeholder="Crea una contraseña">
                    </div>
                    <div class="form-group">
                        <label for="confirm-password">Confirmar Contraseña</label>
                        <input type="password" id="confirm-password" name="confirm-password" required placeholder="Repite tu contraseña">
                    </div>
                    <button type="submit" class="btn btn-primary">Crear Cuenta</button>
                </form>
            </div>
        </section>

        <section class="features">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3>Consulta de Vuelos</h3>
                <p>Busca vuelos por horario, tarifas o información específica de cada vuelo.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <h3>Reserva de Vuelos</h3>
                <p>Reserva tus vuelos favoritos con solo unos clics.</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3>Compra de Billetes</h3>
                <p>Compra tus billetes de forma segura y recíbelos por email.</p>
            </div>
        </section>

        <footer>
            <p>&copy; 2023 SkyReserve - Sistema de Reserva de Vuelos. Todos los derechos reservados.</p>
        </footer>
    </div>

    <script>
        // Funcionalidad básica para demostración
        document.addEventListener('DOMContentLoaded', function() {
            // Limpiar mensajes después de 5 segundos
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.display = 'none';
                });
            }, 5000);
        });
    </script>
</body>
</html>