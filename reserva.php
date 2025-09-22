<?php
session_start();
require_once 'config/database.php';

// Redirigir si no está logueado
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Verificar si se envió el formulario de búsqueda
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['vuelo_id'])) {
    // Guardar datos de la reserva en sesión para el proceso
    $_SESSION['reserva_data'] = [
        'vuelo_id' => $_POST['vuelo_id'],
        'pasajeros' => $_POST['pasajeros'],
        'clase' => $_POST['clase'],
        'fecha_ida' => $_POST['fecha_ida']
    ];
}

// Si no hay datos de reserva, redirigir a búsqueda
if(!isset($_SESSION['reserva_data'])) {
    header("Location: busqueda-vuelos.php");
    exit;
}

// Conectar a la base de datos
$database = new Database();
$db = $database->getConnection();

// Obtener información del vuelo
$vuelo_id = $_SESSION['reserva_data']['vuelo_id'];
$vuelo_query = "SELECT v.*, 
                       al.nombre as aerolinea_nombre, al.logo_url,
                       aor.nombre as origen_nombre, aor.codigo_iata as origen_codigo, aor.ciudad as origen_ciudad,
                       ades.nombre as destino_nombre, ades.codigo_iata as destino_codigo, ades.ciudad as destino_ciudad
                FROM vuelos v
                INNER JOIN aerolineas al ON v.aerolinea_id = al.id
                INNER JOIN aeropuertos aor ON v.origen_id = aor.id
                INNER JOIN aeropuertos ades ON v.destino_id = ades.id
                WHERE v.id = :vuelo_id";

$vuelo_stmt = $db->prepare($vuelo_query);
$vuelo_stmt->bindParam(":vuelo_id", $vuelo_id);
$vuelo_stmt->execute();
$vuelo = $vuelo_stmt->fetch(PDO::FETCH_ASSOC);

if(!$vuelo) {
    // Si no existe el vuelo, redirigir
    unset($_SESSION['reserva_data']);
    header("Location: busqueda-vuelos.php");
    exit;
}

// Calcular precios
$multiplicadores_clase = [
    'economy' => 1.0,
    'premium' => 1.5,
    'business' => 2.0,
    'first' => 3.0
];

$precio_base = $vuelo['precio_base'];
$multiplicador = $multiplicadores_clase[$_SESSION['reserva_data']['clase']] ?? 1.0;
$precio_por_pasajero = $precio_base * $multiplicador;
$total_reserva = $precio_por_pasajero * $_SESSION['reserva_data']['pasajeros'];
$impuestos = $total_reserva * 0.13; // 13% de impuestos
$total_final = $total_reserva + $impuestos;

// Procesar formulario de pasajeros
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['passenger'])) {
    $passengers_data = [];
    $valid = true;
    
    // Validar datos de pasajeros
    for($i = 1; $i <= $_SESSION['reserva_data']['pasajeros']; $i++) {
        if(empty($_POST['passenger'.$i.'-firstname']) || empty($_POST['passenger'.$i.'-lastname']) || 
           empty($_POST['passenger'.$i.'-doc-type']) || empty($_POST['passenger'.$i.'-doc-number']) ||
           empty($_POST['passenger'.$i.'-dob']) || empty($_POST['passenger'.$i.'-email']) ||
           empty($_POST['passenger'.$i.'-phone'])) {
            $valid = false;
            break;
        }
        
        $passengers_data[] = [
            'firstname' => $_POST['passenger'.$i.'-firstname'],
            'lastname' => $_POST['passenger'.$i.'-lastname'],
            'doc_type' => $_POST['passenger'.$i.'-doc-type'],
            'doc_number' => $_POST['passenger'.$i.'-doc-number'],
            'dob' => $_POST['passenger'.$i.'-dob'],
            'email' => $_POST['passenger'.$i.'-email'],
            'phone' => $_POST['passenger'.$i.'-phone'],
            'gender' => $_POST['passenger'.$i.'-gender'] ?? ''
        ];
    }
    
    if($valid) {
        // Guardar datos de pasajeros en sesión
        $_SESSION['passengers_data'] = $passengers_data;
        header("Location: seleccion-asientos.php");
        exit;
    } else {
        $error = "Por favor, complete todos los campos obligatorios para cada pasajero.";
    }
}

// Formatear precios
function formatPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva de Vuelo - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/booking.css">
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
                    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
                    <li><a href="busqueda-vuelos.php"><i class="fas fa-search"></i> Vuelos</a></li>
                    <li><a href="mis-reservas.php"><i class="fas fa-ticket-alt"></i> Mis Reservas</a></li>
                    <li><a href="perfil.php"><i class="fas fa-user"></i> Mi Perfil</a></li>
                </ul>
            </nav>
            <div class="user-actions">
                <div class="user-info">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=2563eb&color=fff" alt="Usuario" class="user-avatar">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </div>
                <a href="logout.php" class="btn btn-outline btn-sm">Cerrar Sesión</a>
            </div>
        </header>

        <div class="booking-progress">
            <div class="progress-step active">
                <div class="step-number">1</div>
                <div class="step-label">Vuelo</div>
            </div>
            <div class="progress-step active">
                <div class="step-number">2</div>
                <div class="step-label">Pasajeros</div>
            </div>
            <div class="progress-step">
                <div class="step-number">3</div>
                <div class="step-label">Asientos</div>
            </div>
            <div class="progress-step">
                <div class="step-number">4</div>
                <div class="step-label">Confirmación</div>
            </div>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="booking-layout">
            <!-- Resumen del vuelo -->
            <aside class="booking-summary">
                <h3>Resumen de tu vuelo</h3>
                
                <div class="flight-summary">
                    <div class="route-summary">
                        <div class="cities">
                            <span class="city"><?php echo htmlspecialchars($vuelo['origen_ciudad'] . ' (' . $vuelo['origen_codigo'] . ')'); ?></span>
                            <i class="fas fa-long-arrow-alt-right"></i>
                            <span class="city"><?php echo htmlspecialchars($vuelo['destino_ciudad'] . ' (' . $vuelo['destino_codigo'] . ')'); ?></span>
                        </div>
                        <div class="date"><?php echo date('d M Y', strtotime($_SESSION['reserva_data']['fecha_ida'])); ?></div>
                    </div>
                    
                    <div class="flight-details-summary">
                        <div class="airline-info">
                            <img src="<?php echo htmlspecialchars($vuelo['logo_url']); ?>" alt="<?php echo htmlspecialchars($vuelo['aerolinea_nombre']); ?>" class="airline-logo">
                            <span><?php echo htmlspecialchars($vuelo['aerolinea_nombre'] . ' · ' . $vuelo['numero_vuelo']); ?></span>
                        </div>
                        
                        <div class="time-info">
                            <div class="time-block">
                                <div class="time"><?php echo date('H:i', strtotime($vuelo['hora_salida'])); ?></div>
                                <div class="place"><?php echo htmlspecialchars($vuelo['origen_codigo']); ?></div>
                            </div>
                            
                            <div class="duration">
                                <div class="duration-line"></div>
                                <div class="duration-text"><?php echo floor($vuelo['duracion'] / 60); ?>h <?php echo $vuelo['duracion'] % 60; ?>m</div>
                            </div>
                            
                            <div class="time-block">
                                <div class="time"><?php echo date('H:i', strtotime($vuelo['hora_llegada'])); ?></div>
                                <div class="place"><?php echo htmlspecialchars($vuelo['destino_codigo']); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="price-summary">
                        <div class="price-detail">
                            <span>Tarifa (<?php echo $_SESSION['reserva_data']['pasajeros']; ?> pasajeros)</span>
                            <span><?php echo formatPrecio($total_reserva); ?></span>
                        </div>
                        <div class="price-detail">
                            <span>Impuestos y tasas</span>
                            <span><?php echo formatPrecio($impuestos); ?></span>
                        </div>
                        <div class="price-total">
                            <span>Total</span>
                            <span><?php echo formatPrecio($total_final); ?></span>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Formulario de reserva -->
            <main class="booking-form-container">
                <h2>Información de los pasajeros</h2>
                
                <form id="passenger-form" method="POST">
                    <input type="hidden" name="passenger" value="1">
                    
                    <?php for($i = 1; $i <= $_SESSION['reserva_data']['pasajeros']; $i++): ?>
                        <div class="passenger-form">
                            <h3>Pasajero <?php echo $i; ?> - Adulto</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-type">Tipo</label>
                                    <select id="passenger<?php echo $i; ?>-type" disabled>
                                        <option value="adult" selected>Adulto</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-gender">Género</label>
                                    <select id="passenger<?php echo $i; ?>-gender" name="passenger<?php echo $i; ?>-gender">
                                        <option value="">Seleccionar...</option>
                                        <option value="male">Masculino</option>
                                        <option value="female">Femenino</option>
                                        <option value="other">Otro</option>
                                        <option value="unspecified">Prefiero no decir</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-firstname">Nombres*</label>
                                    <input type="text" id="passenger<?php echo $i; ?>-firstname" name="passenger<?php echo $i; ?>-firstname" required placeholder="Ej: Juan Carlos">
                                </div>
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-lastname">Apellidos*</label>
                                    <input type="text" id="passenger<?php echo $i; ?>-lastname" name="passenger<?php echo $i; ?>-lastname" required placeholder="Ej: Pérez García">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-dob">Fecha de nacimiento*</label>
                                    <input type="date" id="passenger<?php echo $i; ?>-dob" name="passenger<?php echo $i; ?>-dob" required max="<?php echo date('Y-m-d', strtotime('-2 years')); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-doc-type">Tipo de documento*</label>
                                    <select id="passenger<?php echo $i; ?>-doc-type" name="passenger<?php echo $i; ?>-doc-type" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="CC">Cédula de Ciudadanía</option>
                                        <option value="CE">Cédula de Extranjería</option>
                                        <option value="PASAPORTE">Pasaporte</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-doc-number">Número de documento*</label>
                                    <input type="text" id="passenger<?php echo $i; ?>-doc-number" name="passenger<?php echo $i; ?>-doc-number" required placeholder="Ej: 123456789">
                                </div>
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-email">Correo electrónico*</label>
                                    <input type="email" id="passenger<?php echo $i; ?>-email" name="passenger<?php echo $i; ?>-email" required placeholder="ejemplo@correo.com">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="passenger<?php echo $i; ?>-phone">Teléfono*</label>
                                    <input type="tel" id="passenger<?php echo $i; ?>-phone" name="passenger<?php echo $i; ?>-phone" required placeholder="Ej: 3001234567">
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                    
                    <div class="form-actions">
                        <a href="busqueda-vuelos.php" class="btn btn-outline">
                            <i class="fas fa-arrow-left"></i> Volver a búsqueda
                        </a>
                        <button type="submit" class="btn btn-primary">
                            Continuar a asientos <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Validar formulario
            const form = document.getElementById('passenger-form');
            form.addEventListener('submit', function(e) {
                let valid = true;
                
                // Validar todos los campos requeridos
                const requiredFields = form.querySelectorAll('[required]');
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        valid = false;
                        field.style.borderColor = 'var(--error)';
                        
                        field.addEventListener('input', function() {
                            this.style.borderColor = '';
                        });
                    }
                });
                
                if (!valid) {
                    e.preventDefault();
                    alert('Por favor, complete todos los campos obligatorios marcados con *.');
                }
            });
            
            // Formatear número de documento (solo números)
            const docInputs = document.querySelectorAll('input[id*="doc-number"]');
            docInputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^\d]/g, '');
                });
            });
            
            // Formatear teléfono (solo números)
            const phoneInputs = document.querySelectorAll('input[type="tel"]');
            phoneInputs.forEach(input => {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^\d]/g, '');
                });
            });
        });
    </script>
</body>
</html>