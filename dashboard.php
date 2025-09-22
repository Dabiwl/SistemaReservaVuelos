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

// Obtener información del usuario
$user_id = $_SESSION['user_id'];
$user_query = "SELECT nombre, apellido, email, fecha_registro FROM usuarios WHERE id = :id";
$user_stmt = $db->prepare($user_query);
$user_stmt->bindParam(":id", $user_id);
$user_stmt->execute();
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Obtener reservas recientes del usuario
$reservas_query = "SELECT r.codigo_reserva, r.fecha_vuelo, r.total_pagado, r.estado, 
                          v.numero_vuelo, aor.nombre as origen_nombre, aor.codigo_iata as origen_codigo,
                          ades.nombre as destino_nombre, ades.codigo_iata as destino_codigo,
                          al.nombre as aerolinea_nombre
                   FROM reservas r
                   INNER JOIN vuelos v ON r.vuelo_id = v.id
                   INNER JOIN aeropuertos aor ON v.origen_id = aor.id
                   INNER JOIN aeropuertos ades ON v.destino_id = ades.id
                   INNER JOIN aerolineas al ON v.aerolinea_id = al.id
                   WHERE r.usuario_id = :user_id
                   ORDER BY r.fecha_reserva DESC
                   LIMIT 2";

$reservas_stmt = $db->prepare($reservas_query);
$reservas_stmt->bindParam(":user_id", $user_id);
$reservas_stmt->execute();
$reservas = $reservas_stmt->fetchAll(PDO::FETCH_ASSOC);

// Cerrar conexión
$db = null;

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

// Formatear precio en pesos colombianos
function formatPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/dashboard.css">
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
                    <li><a href="#" class="active"><i class="fas fa-home"></i> Inicio</a></li>
                    <li><a href="busqueda-vuelos.php"><i class="fas fa-search"></i> Buscar Vuelos</a></li>
                    <li><a href="mis-reservas.php"><i class="fas fa-ticket-alt"></i> Mis Reservas</a></li>
                    <li><a href="perfil.php"><i class="fas fa-user"></i> Mi Perfil</a></li>
                </ul>
            </nav>
            <div class="user-actions">
                <div class="user-info">
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['nombre'] . ' ' . $user['apellido']); ?>&background=2563eb&color=fff" alt="Usuario" class="user-avatar">
                    <span class="user-name"><?php echo htmlspecialchars($user['nombre'] . ' ' . $user['apellido']); ?></span>
                </div>
                <a href="logout.php" class="btn btn-outline btn-sm">Cerrar Sesión</a>
            </div>
        </header>

        <section class="dashboard-hero">
            <h1>Bienvenido de vuelta, <?php echo htmlspecialchars($user['nombre']); ?></h1>
            <p>Gestiona tus reservas, busca nuevos vuelos y planifica tu próximo viaje.</p>
        </section>

        <section class="quick-actions">
            <h2>Acciones Rápidas</h2>
            <div class="action-cards">
                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>Buscar Vuelos</h3>
                    <p>Encuentra el vuelo perfecto para tu próximo viaje</p>
                    <a href="busqueda-vuelos.php" class="btn btn-primary">Buscar Ahora</a>
                </div>
                
                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-ticket-alt"></i>
                    </div>
                    <h3>Mis Reservas</h3>
                    <p>Gestiona tus reservas existentes</p>
                    <a href="mis-reservas.php" class="btn btn-primary">Ver Reservas</a>
                </div>
                
                <div class="action-card">
                    <div class="action-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <h3>Comprar Billetes</h3>
                    <p>Finaliza tu compra y recibe tus billetes</p>
                    <a href="busqueda-vuelos.php" class="btn btn-primary">Comprar</a>
                </div>
            </div>
        </section>

        <section class="recent-bookings">
            <h2>Tus Reservas Recientes</h2>
            
            <?php if(count($reservas) > 0): ?>
                <div class="bookings-list">
                    <?php foreach($reservas as $reserva): ?>
                        <div class="booking-card">
                            <div class="booking-info">
                                <div class="flight-route">
                                    <span class="city"><?php echo htmlspecialchars($reserva['origen_codigo']); ?></span>
                                    <i class="fas fa-long-arrow-alt-right"></i>
                                    <span class="city"><?php echo htmlspecialchars($reserva['destino_codigo']); ?></span>
                                </div>
                                <div class="flight-details">
                                    <div class="detail">
                                        <span class="label">Fecha:</span>
                                        <span class="value"><?php echo formatFecha($reserva['fecha_vuelo']); ?></span>
                                    </div>
                                    <div class="detail">
                                        <span class="label">Vuelo:</span>
                                        <span class="value"><?php echo htmlspecialchars($reserva['aerolinea_nombre'] . ' ' . $reserva['numero_vuelo']); ?></span>
                                    </div>
                                    <div class="detail">
                                        <span class="label">Reserva:</span>
                                        <span class="value"><?php echo htmlspecialchars($reserva['codigo_reserva']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="booking-status">
                                <span class="status <?php echo htmlspecialchars($reserva['estado']); ?>">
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
                                <span class="price"><?php echo formatPrecio($reserva['total_pagado']); ?></span>
                                <a href="detalles-reserva.php?codigo=<?php echo urlencode($reserva['codigo_reserva']); ?>" class="btn btn-outline">Ver Detalles</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-bookings">
                    <i class="fas fa-ticket-alt"></i>
                    <h3>No tienes reservas aún</h3>
                    <p>Cuando hagas una reserva, aparecerá aquí</p>
                    <a href="busqueda-vuelos.php" class="btn btn-primary">Buscar Vuelos</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="flight-search-preview">
            <h2>¿Planificando un nuevo viaje?</h2>
            <div class="search-form">
                <form action="busqueda-vuelos.php" method="GET">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="origin">Origen</label>
                            <select id="origin" name="origen" required>
                                <option value="">Seleccionar origen</option>
                                <option value="BOG">Bogotá (BOG)</option>
                                <option value="MDE">Medellín (MDE)</option>
                                <option value="CTG">Cartagena (CTG)</option>
                                <option value="CLO">Cali (CLO)</option>
                                <option value="BAQ">Barranquilla (BAQ)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="destination">Destino</label>
                            <select id="destination" name="destino" required>
                                <option value="">Seleccionar destino</option>
                                <option value="BOG">Bogotá (BOG)</option>
                                <option value="MDE">Medellín (MDE)</option>
                                <option value="CTG">Cartagena (CTG)</option>
                                <option value="CLO">Cali (CLO)</option>
                                <option value="BAQ">Barranquilla (BAQ)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="departure-date">Fecha de ida</label>
                            <input type="date" id="departure-date" name="fecha_ida" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="return-date">Fecha de vuelta (opcional)</label>
                            <input type="date" id="return-date" name="fecha_vuelta" min="<?php echo date('Y-m-d'); ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="passengers">Pasajeros</label>
                            <select id="passengers" name="pasajeros">
                                <option value="1">1 pasajero</option>
                                <option value="2" selected>2 pasajeros</option>
                                <option value="3">3 pasajeros</option>
                                <option value="4">4 pasajeros</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="class">Clase</label>
                            <select id="class" name="clase">
                                <option value="economy" selected>Económica</option>
                                <option value="premium">Premium Economy</option>
                                <option value="business">Business</option>
                                <option value="first">Primera Clase</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary btn-large">Buscar Vuelos</button>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <footer>
            <p>&copy; 2023 SkyReserve - Sistema de Reserva de Vuelos. Todos los derechos reservados.</p>
        </footer>
    </div>

    <script>
        // Establecer fecha mínima para los inputs de fecha
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('departure-date').min = today;
            document.getElementById('return-date').min = today;
            
            // Prevenir fechas de vuelta anteriores a la de ida
            document.getElementById('departure-date').addEventListener('change', function() {
                document.getElementById('return-date').min = this.value;
            });
        });
    </script>
</body>
</html>