<?php
session_start();
require_once 'config/database.php';

// Redirigir si no está logueado
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if(!isset($_GET['codigo'])) {
    header("Location: mis-reservas.php");
    exit;
}

// Conectar a la base de datos
$database = new Database();
$db = $database->getConnection();

// Obtener detalles de la reserva
$codigo_reserva = $_GET['codigo'];
$user_id = $_SESSION['user_id'];

$reserva_query = "SELECT r.*, 
                         v.numero_vuelo, v.hora_salida, v.hora_llegada, v.duracion,
                         al.nombre as aerolinea_nombre, al.logo_url,
                         aor.nombre as origen_nombre, aor.codigo_iata as origen_codigo, aor.ciudad as origen_ciudad,
                         ades.nombre as destino_nombre, ades.codigo_iata as destino_codigo, ades.ciudad as destino_ciudad,
                         p.monto as pago_monto, p.fecha_pago, p.transaccion_id
                  FROM reservas r
                  INNER JOIN vuelos v ON r.vuelo_id = v.id
                  INNER JOIN aerolineas al ON v.aerolinea_id = al.id
                  INNER JOIN aeropuertos aor ON v.origen_id = aor.id
                  INNER JOIN aeropuertos ades ON v.destino_id = ades.id
                  LEFT JOIN pagos p ON r.id = p.reserva_id
                  WHERE r.codigo_reserva = :codigo AND r.usuario_id = :user_id";

$reserva_stmt = $db->prepare($reserva_query);
$reserva_stmt->bindParam(":codigo", $codigo_reserva);
$reserva_stmt->bindParam(":user_id", $user_id);
$reserva_stmt->execute();
$reserva = $reserva_stmt->fetch(PDO::FETCH_ASSOC);

if(!$reserva) {
    header("Location: mis-reservas.php");
    exit;
}

// Obtener pasajeros de la reserva
$pasajeros_query = "SELECT rp.*, a.numero_asiento
                    FROM reserva_pasajeros rp
                    INNER JOIN asientos a ON rp.asiento_id = a.id
                    WHERE rp.reserva_id = :reserva_id";

$pasajeros_stmt = $db->prepare($pasajeros_query);
$pasajeros_stmt->bindParam(":reserva_id", $reserva['id']);
$pasajeros_stmt->execute();
$pasajeros = $pasajeros_stmt->fetchAll(PDO::FETCH_ASSOC);

// Formatear precios
function formatPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}

// Formatear fecha en español
function formatFecha($fecha) {
    $meses = [
        'January' => 'enero', 'February' => 'febrero', 'March' => 'marzo',
        'April' => 'abril', 'May' => 'mayo', 'June' => 'junio',
        'July' => 'julio', 'August' => 'agosto', 'September' => 'septiembre',
        'October' => 'octubre', 'November' => 'noviembre', 'December' => 'diciembre'
    ];
    
    $fecha_obj = new DateTime($fecha);
    $mes = $meses[$fecha_obj->format('F')];
    
    return $fecha_obj->format('j') . ' de ' . $mes . ' de ' . $fecha_obj->format('Y');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalles de Reserva - SkyReserve Colombia</title>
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

        <div class="reservation-details">
            <div class="details-header">
                <a href="mis-reservas.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Volver a Mis Reservas
                </a>
                <h1>Detalles de Reserva</h1>
                <div class="reservation-number">
                    <strong>Número:</strong> <?php echo $reserva['codigo_reserva']; ?>
                </div>
            </div>

            <div class="details-content">
                <!-- Sección de Vuelo -->
                <section class="details-section">
                    <h2><i class="fas fa-plane"></i> Información del Vuelo</h2>
                    <div class="flight-details-card">
                        <div class="airline-info">
                            <img src="<?php echo $reserva['logo_url']; ?>" alt="<?php echo $reserva['aerolinea_nombre']; ?>" class="airline-logo">
                            <div>
                                <h3><?php echo $reserva['aerolinea_nombre']; ?></h3>
                                <p>Vuelo <?php echo $reserva['numero_vuelo']; ?></p>
                            </div>
                        </div>
                        
                        <div class="route-details">
                            <div class="city">
                                <strong><?php echo $reserva['origen_ciudad']; ?> (<?php echo $reserva['origen_codigo']; ?>)</strong>
                                <span><?php echo date('H:i', strtotime($reserva['hora_salida'])); ?></span>
                                <span><?php echo formatFecha($reserva['fecha_vuelo']); ?></span>
                            </div>
                            
                            <div class="duration">
                                <div class="line"></div>
                                <span><?php echo floor($reserva['duracion'] / 60); ?>h <?php echo $reserva['duracion'] % 60; ?>m</span>
                            </div>
                            
                            <div class="city">
                                <strong><?php echo $reserva['destino_ciudad']; ?> (<?php echo $reserva['destino_codigo']; ?>)</strong>
                                <span><?php echo date('H:i', strtotime($reserva['hora_llegada'])); ?></span>
                                <span><?php echo formatFecha($reserva['fecha_vuelo']); ?></span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Sección de Pasajeros -->
                <section class="details-section">
                    <h2><i class="fas fa-users"></i> Pasajeros</h2>
                    <div class="passengers-grid">
                        <?php foreach($pasajeros as $pasajero): ?>
                            <div class="passenger-card">
                                <h4><?php echo $pasajero['nombre'] . ' ' . $pasajero['apellido']; ?></h4>
                                <div class="passenger-info">
                                    <span><strong>Documento:</strong> <?php echo $pasajero['tipo_documento'] . ' ' . $pasajero['numero_documento']; ?></span>
                                    <span><strong>Asiento:</strong> <?php echo $pasajero['numero_asiento']; ?></span>
                                    <span><strong>Fecha Nac.:</strong> <?php echo formatFecha($pasajero['fecha_nacimiento']); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Sección de Pago -->
                <section class="details-section">
                    <h2><i class="fas fa-credit-card"></i> Información de Pago</h2>
                    <div class="payment-card">
                        <div class="payment-info">
                            <div class="payment-item">
                                <span>Estado:</span>
                                <span class="status <?php echo $reserva['estado']; ?>">
                                    <?php
                                    $estados = [
                                        'confirmada' => 'Confirmada',
                                        'pendiente' => 'Pendiente',
                                        'cancelada' => 'Cancelada',
                                        'completada' => 'Completada'
                                    ];
                                    echo $estados[$reserva['estado']] ?? $reserva['estado'];
                                    ?>
                                </span>
                            </div>
                            <div class="payment-item">
                                <span>Total Pagado:</span>
                                <span class="price"><?php echo formatPrecio($reserva['pago_monto']); ?></span>
                            </div>
                            <div class="payment-item">
                                <span>Fecha de Pago:</span>
                                <span><?php echo formatFecha($reserva['fecha_pago']); ?></span>
                            </div>
                            <div class="payment-item">
                                <span>Transacción:</span>
                                <span><?php echo $reserva['transaccion_id']; ?></span>
                            </div>
                            <div class="payment-item">
                                <span>Método de Pago:</span>
                                <span>Tarjeta de Crédito</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Sección de Acciones -->
                <section class="details-section">
                    <h2><i class="fas fa-cog"></i> Acciones</h2>
                    <div class="actions-grid">
                        <?php if($reserva['estado'] == 'confirmada'): ?>
                            <button class="btn btn-primary">
                                <i class="fas fa-download"></i> Descargar E-ticket
                            </button>
                            <button class="btn btn-outline">
                                <i class="fas fa-envelope"></i> Enviar por Email
                            </button>
                            
                            <?php
                            $hoy = new DateTime();
                            $fecha_vuelo = new DateTime($reserva['fecha_vuelo']);
                            $diferencia = $hoy->diff($fecha_vuelo);
                            ?>
                            
                            <?php if($diferencia->days >= 2): ?>
                                <form method="POST" action="mis-reservas.php" style="grid-column: span 2;">
                                    <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                    <input type="hidden" name="cancel_reserva" value="1">
                                    <button type="submit" class="btn btn-outline btn-danger" 
                                            onclick="return confirm('¿Estás seguro de que quieres cancelar esta reserva?')">
                                        <i class="fas fa-times"></i> Cancelar Reserva
                                    </button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
</body>
</html>