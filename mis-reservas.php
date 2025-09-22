<?php
session_start();
require_once 'config/database.php';

// Redirigir si no está logueado
if(!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Conectar a la base de datos
$database = new Database();
$db = $database->getConnection();

// Obtener reservas del usuario
$user_id = $_SESSION['user_id'];
$reservas_query = "SELECT r.id, r.codigo_reserva, r.fecha_vuelo, r.total_pagado, r.estado, r.fecha_reserva,
                          v.numero_vuelo, v.hora_salida, v.hora_llegada,
                          al.nombre as aerolinea_nombre, al.logo_url,
                          aor.codigo_iata as origen_codigo, aor.ciudad as origen_ciudad,
                          ades.codigo_iata as destino_codigo, ades.ciudad as destino_ciudad,
                          COUNT(rp.id) as num_pasajeros
                   FROM reservas r
                   INNER JOIN vuelos v ON r.vuelo_id = v.id
                   INNER JOIN aerolineas al ON v.aerolinea_id = al.id
                   INNER JOIN aeropuertos aor ON v.origen_id = aor.id
                   INNER JOIN aeropuertos ades ON v.destino_id = ades.id
                   LEFT JOIN reserva_pasajeros rp ON r.id = rp.reserva_id
                   WHERE r.usuario_id = :user_id
                   GROUP BY r.id
                   ORDER BY r.fecha_reserva DESC";

$reservas_stmt = $db->prepare($reservas_query);
$reservas_stmt->bindParam(":user_id", $user_id);
$reservas_stmt->execute();
$reservas = $reservas_stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar cancelación de reserva
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancel_reserva'])) {
    $reserva_id = $_POST['reserva_id'];
    
    // Verificar que la reserva pertenece al usuario
    $check_query = "SELECT id, estado FROM reservas WHERE id = :reserva_id AND usuario_id = :user_id";
    $check_stmt = $db->prepare($check_query);
    $check_stmt->bindParam(":reserva_id", $reserva_id);
    $check_stmt->bindParam(":user_id", $user_id);
    $check_stmt->execute();
    $reserva_check = $check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if($reserva_check && $reserva_check['estado'] == 'confirmada') {
        // Actualizar estado de la reserva
        $update_query = "UPDATE reservas SET estado = 'cancelada' WHERE id = :reserva_id";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->bindParam(":reserva_id", $reserva_id);
        
        if($update_stmt->execute()) {
            // Liberar asientos
            $asientos_query = "UPDATE asientos a
                              INNER JOIN reserva_pasajeros rp ON a.id = rp.asiento_id
                              SET a.disponible = 1
                              WHERE rp.reserva_id = :reserva_id";
            $asientos_stmt = $db->prepare($asientos_query);
            $asientos_stmt->bindParam(":reserva_id", $reserva_id);
            $asientos_stmt->execute();
            
            $success = "Reserva cancelada exitosamente.";
            // Recargar la página para ver los cambios
            header("Location: mis-reservas.php?success=1");
            exit;
        } else {
            $error = "Error al cancelar la reserva.";
        }
    } else {
        $error = "No se puede cancelar esta reserva.";
    }
}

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

// Determinar si una reserva se puede cancelar
function puedeCancelar($fecha_vuelo, $estado) {
    if($estado != 'confirmada') return false;
    
    $hoy = new DateTime();
    $fecha_vuelo_obj = new DateTime($fecha_vuelo);
    $diferencia = $hoy->diff($fecha_vuelo_obj);
    
    return $diferencia->days >= 2; // Se puede cancelar hasta 2 días antes
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservas - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/reservations.css">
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
                    <li><a href="mis-reservas.php" class="active"><i class="fas fa-ticket-alt"></i> Mis Reservas</a></li>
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

        <div class="reservations-header">
            <h1>Mis Reservas</h1>
            <p>Gestiona y revisa todas tus reservas de vuelos anteriores y futuros</p>
            
            <div class="reservations-filter">
                <button class="filter-btn active" data-filter="all">Todas</button>
                <button class="filter-btn" data-filter="upcoming">Próximas</button>
                <button class="filter-btn" data-filter="completed">Completadas</button>
                <button class="filter-btn" data-filter="cancelled">Canceladas</button>
            </div>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Reserva cancelada exitosamente.
            </div>
        <?php endif; ?>

        <div class="reservations-container">
            <?php if(count($reservas) > 0): ?>
                <?php foreach($reservas as $reserva): ?>
                    <?php
                    $categoria = 'upcoming';
                    $hoy = new DateTime();
                    $fecha_vuelo = new DateTime($reserva['fecha_vuelo']);
                    
                    if($reserva['estado'] == 'cancelada') {
                        $categoria = 'cancelled';
                    } elseif($reserva['estado'] == 'completada' || $fecha_vuelo < $hoy) {
                        $categoria = 'completed';
                    }
                    ?>
                    
                    <div class="reservation-card <?php echo $categoria; ?>" data-category="<?php echo $categoria; ?>">
                        <div class="reservation-status">
                            <span class="status-badge <?php echo $reserva['estado']; ?>">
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
                            <span class="reservation-number"><?php echo $reserva['codigo_reserva']; ?></span>
                        </div>
                        
                        <div class="reservation-content">
                            <div class="flight-info">
                                <div class="route">
                                    <div class="cities">
                                        <span class="city"><?php echo $reserva['origen_ciudad'] . ' (' . $reserva['origen_codigo'] . ')'; ?></span>
                                        <i class="fas fa-long-arrow-alt-right"></i>
                                        <span class="city"><?php echo $reserva['destino_ciudad'] . ' (' . $reserva['destino_codigo'] . ')'; ?></span>
                                    </div>
                                    <div class="date"><?php echo formatFecha($reserva['fecha_vuelo']); ?></div>
                                </div>
                                
                                <div class="flight-details">
                                    <div class="airline">
                                        <img src="<?php echo $reserva['logo_url']; ?>" alt="<?php echo $reserva['aerolinea_nombre']; ?>" class="airline-logo">
                                        <span><?php echo $reserva['aerolinea_nombre'] . ' · ' . $reserva['numero_vuelo']; ?></span>
                                    </div>
                                    
                                    <div class="times">
                                        <div class="time-block">
                                            <div class="time"><?php echo date('H:i', strtotime($reserva['hora_salida'])); ?></div>
                                            <div class="place"><?php echo $reserva['origen_codigo']; ?></div>
                                        </div>
                                        <div class="duration"><?php echo date('H:i', strtotime($reserva['hora_llegada'])); ?></div>
                                        <div class="time-block">
                                            <div class="time"><?php echo date('H:i', strtotime($reserva['hora_llegada'])); ?></div>
                                            <div class="place"><?php echo $reserva['destino_codigo']; ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="passengers-info">
                                <h4>Pasajeros</h4>
                                <div class="passengers-list">
                                    <span><?php echo $reserva['num_pasajeros'] . ' pasajero' . ($reserva['num_pasajeros'] > 1 ? 's' : ''); ?></span>
                                </div>
                            </div>
                            
                            <div class="reservation-actions">
                                <div class="price"><?php echo formatPrecio($reserva['total_pagado']); ?></div>
                                <div class="actions">
                                    <a href="detalles-reserva.php?codigo=<?php echo urlencode($reserva['codigo_reserva']); ?>" class="btn btn-outline btn-sm">
                                        Ver Detalles
                                    </a>
                                    
                                    <?php if($reserva['estado'] == 'confirmada' && puedeCancelar($reserva['fecha_vuelo'], $reserva['estado'])): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="reserva_id" value="<?php echo $reserva['id']; ?>">
                                            <input type="hidden" name="cancel_reserva" value="1">
                                            <button type="submit" class="btn btn-outline btn-sm btn-cancel" 
                                                    onclick="return confirm('¿Estás seguro de que quieres cancelar esta reserva?')">
                                                Cancelar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if($reserva['estado'] == 'confirmada' && $fecha_vuelo->modify('-48 hours') > $hoy): ?>
                                        <button class="btn btn-primary btn-sm check-in-btn">
                                            Check-in
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-reservations">
                    <div class="empty-state">
                        <i class="fas fa-ticket-alt"></i>
                        <h3>No tienes reservas</h3>
                        <p>Cuando hagas una reserva, aparecerá aquí</p>
                        <a href="busqueda-vuelos.php" class="btn btn-primary">Buscar Vuelos</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Funcionalidad de filtros
        document.addEventListener('DOMContentLoaded', function() {
            const filterButtons = document.querySelectorAll('.filter-btn');
            const reservationCards = document.querySelectorAll('.reservation-card');
            
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remover clase active de todos los botones
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    
                    // Agregar clase active al botón clickeado
                    this.classList.add('active');
                    
                    // Filtrar reservas
                    const filter = this.dataset.filter;
                    filterReservations(filter);
                });
            });
            
            // Filtrar reservas
            function filterReservations(filter) {
                reservationCards.forEach(card => {
                    if(filter === 'all') {
                        card.style.display = 'flex';
                    } else {
                        const category = card.dataset.category;
                        card.style.display = category === filter ? 'flex' : 'none';
                    }
                });
            }
            
            // Simular check-in
            document.addEventListener('click', function(e) {
                if(e.target.classList.contains('check-in-btn')) {
                    e.preventDefault();
                    alert('El check-in estará disponible 48 horas antes del vuelo. Te enviaremos un recordatorio por email.');
                }
            });
        });
    </script>
</body>
</html>