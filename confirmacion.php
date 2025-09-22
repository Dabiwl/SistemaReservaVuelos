<?php
session_start();
require_once 'config/database.php';

// Redirigir si no hay datos completos de reserva
if(!isset($_SESSION['user_id']) || !isset($_SESSION['reserva_data']) || 
   !isset($_SESSION['passengers_data']) || !isset($_SESSION['selected_seats'])) {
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

// Generar número de reserva único
$reserva_number = 'RSV-' . strtoupper(substr(uniqid(), -8)) . '-' . strtoupper(substr(uniqid(), -4));

// Calcular precios finales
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
$impuestos = $total_reserva * 0.13;
$total_final = $total_reserva + $impuestos + $_SESSION['total_extra'];

// Procesar confirmación de reserva
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_booking'])) {
    try {
        $db->beginTransaction();
        
        // 1. Insertar reserva principal
        $reserva_query = "INSERT INTO reservas 
                         (codigo_reserva, usuario_id, vuelo_id, fecha_vuelo, total_pagado, estado, metodo_pago)
                         VALUES (:codigo, :usuario_id, :vuelo_id, :fecha_vuelo, :total_pagado, 'confirmada', 'tarjeta_credito')";
        
        $reserva_stmt = $db->prepare($reserva_query);
        $reserva_stmt->bindParam(":codigo", $reserva_number);
        $reserva_stmt->bindParam(":usuario_id", $_SESSION['user_id']);
        $reserva_stmt->bindParam(":vuelo_id", $vuelo_id);
        $reserva_stmt->bindParam(":fecha_vuelo", $_SESSION['reserva_data']['fecha_ida']);
        $reserva_stmt->bindParam(":total_pagado", $total_final);
        
        if(!$reserva_stmt->execute()) {
            throw new Exception("Error al crear la reserva");
        }
        
        $reserva_id = $db->lastInsertId();
        
        // 2. Insertar pasajeros
        foreach($_SESSION['passengers_data'] as $index => $passenger) {
            $asiento_id = $_SESSION['selected_seats'][$index + 1];
            
            $pasajero_query = "INSERT INTO reserva_pasajeros 
                              (reserva_id, nombre, apellido, tipo_documento, numero_documento, fecha_nacimiento, asiento_id, precio_pagado)
                              VALUES (:reserva_id, :nombre, :apellido, :tipo_documento, :numero_documento, :fecha_nacimiento, :asiento_id, :precio_pagado)";
            
            $pasajero_stmt = $db->prepare($pasajero_query);
            $pasajero_stmt->bindParam(":reserva_id", $reserva_id);
            $pasajero_stmt->bindParam(":nombre", $passenger['firstname']);
            $pasajero_stmt->bindParam(":apellido", $passenger['lastname']);
            $pasajero_stmt->bindParam(":tipo_documento", $passenger['doc_type']);
            $pasajero_stmt->bindParam(":numero_documento", $passenger['doc_number']);
            $pasajero_stmt->bindParam(":fecha_nacimiento", $passenger['dob']);
            $pasajero_stmt->bindParam(":asiento_id", $asiento_id);
            $pasajero_stmt->bindParam(":precio_pagado", $precio_por_pasajero);
            
            if(!$pasajero_stmt->execute()) {
                throw new Exception("Error al insertar pasajero");
            }
            
            // 3. Marcar asiento como ocupado
            $update_asiento_query = "UPDATE asientos SET disponible = 0 WHERE id = :asiento_id";
            $update_asiento_stmt = $db->prepare($update_asiento_query);
            $update_asiento_stmt->bindParam(":asiento_id", $asiento_id);
            $update_asiento_stmt->execute();
        }
        
        // 4. Insertar pago
        $pago_query = "INSERT INTO pagos 
                      (reserva_id, monto, metodo_pago, estado, transaccion_id)
                      VALUES (:reserva_id, :monto, 'tarjeta_credito', 'completado', :transaccion_id)";
        
        $transaccion_id = 'TXN-' . strtoupper(uniqid());
        $pago_stmt = $db->prepare($pago_query);
        $pago_stmt->bindParam(":reserva_id", $reserva_id);
        $pago_stmt->bindParam(":monto", $total_final);
        $pago_stmt->bindParam(":transaccion_id", $transaccion_id);
        
        if(!$pago_stmt->execute()) {
            throw new Exception("Error al registrar el pago");
        }
        
        $db->commit();
        
        // Guardar ID de reserva para mostrar en la página
        $_SESSION['last_reserva_id'] = $reserva_id;
        $_SESSION['last_reserva_number'] = $reserva_number;
        
        // Limpiar datos de sesión de reserva
        unset($_SESSION['reserva_data']);
        unset($_SESSION['passengers_data']);
        unset($_SESSION['selected_seats']);
        unset($_SESSION['total_extra']);
        unset($_SESSION['total_final']);
        
        // Redirigir para evitar reenvío del formulario
        header("Location: confirmacion.php?success=1");
        exit;
        
    } catch(Exception $e) {
        $db->rollBack();
        $error = "Error al procesar la reserva: " . $e->getMessage();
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
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmación de Reserva - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/booking.css">
    <link rel="stylesheet" href="css/components/confirmation.css">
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
            <div class="progress-step">
                <div class="step-number">1</div>
                <div class="step-label">Vuelo</div>
            </div>
            <div class="progress-step">
                <div class="step-number">2</div>
                <div class="step-label">Pasajeros</div>
            </div>
            <div class="progress-step">
                <div class="step-number">3</div>
                <div class="step-label">Asientos</div>
            </div>
            <div class="progress-step active">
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

        <?php if(isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="confirmation-container">
                <div class="confirmation-header">
                    <div class="confirmation-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h1>¡Reserva Confirmada!</h1>
                    <p>Tu vuelo ha sido reservado exitosamente. Abajo encontrarás todos los detalles de tu reserva.</p>
                    <div class="reservation-number">
                        <strong>Número de reserva:</strong>
                        <span><?php echo $_SESSION['last_reserva_number']; ?></span>
                    </div>
                </div>

                <div class="confirmation-content">
                    <!-- Secciones de confirmación (vuelo, pasajeros, pago) -->
                    <!-- ... (código similar al anterior pero con datos reales) ... -->
                </div>

                <div class="confirmation-actions">
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="fas fa-home"></i> Volver al Dashboard
                    </a>
                    <a href="mis-reservas.php" class="btn btn-outline">
                        <i class="fas fa-ticket-alt"></i> Ver Mis Reservas
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="confirmation-container">
                <div class="confirmation-header">
                    <h1>Confirmar Reserva</h1>
                    <p>Revisa los detalles de tu reserva antes de confirmar</p>
                </div>

                <div class="confirmation-content">
                    <!-- Resumen del Vuelo -->
                    <section class="confirmation-section">
                        <h2><i class="fas fa-plane"></i> Detalles del Vuelo</h2>
                        <div class="flight-summary-detailed">
                            <!-- ... (mostrar detalles del vuelo) ... -->
                        </div>
                    </section>

                    <!-- Información de Pasajeros -->
                    <section class="confirmation-section">
                        <h2><i class="fas fa-users"></i> Pasajeros</h2>
                        <div class="passengers-list">
                            <?php foreach($_SESSION['passengers_data'] as $index => $passenger): ?>
                                <div class="passenger-item">
                                    <div class="passenger-info">
                                        <strong><?php echo htmlspecialchars($passenger['firstname'] . ' ' . $passenger['lastname']); ?></strong>
                                        <span><?php echo htmlspecialchars($passenger['doc_type'] . ' ' . $passenger['doc_number']); ?></span>
                                        <span>Asiento: <?php echo $_SESSION['selected_seats'][$index + 1]; ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <!-- Detalles de Pago -->
                    <section class="confirmation-section">
                        <h2><i class="fas fa-credit-card"></i> Detalles de Pago</h2>
                        <div class="payment-details">
                            <div class="payment-summary">
                                <div class="payment-item">
                                    <span>Tarifa base (<?php echo $_SESSION['reserva_data']['pasajeros']; ?> pasajeros)</span>
                                    <span><?php echo formatPrecio($total_reserva); ?></span>
                                </div>
                                <div class="payment-item">
                                    <span>Suplemento por asientos</span>
                                    <span><?php echo formatPrecio($_SESSION['total_extra']); ?></span>
                                </div>
                                <div class="payment-item">
                                    <span>Impuestos y tasas</span>
                                    <span><?php echo formatPrecio($impuestos); ?></span>
                                </div>
                                <div class="payment-total">
                                    <span>Total a pagar</span>
                                    <span><?php echo formatPrecio($total_final); ?></span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Información Importante -->
                    <section class="confirmation-section important-info">
                        <h2><i class="fas fa-info-circle"></i> Información Importante</h2>
                        <!-- ... (información importante) ... -->
                    </section>
                </div>

                <form method="POST" class="confirmation-actions">
                    <input type="hidden" name="confirm_booking" value="1">
                    <a href="seleccion-asientos.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Volver a asientos
                    </a>
                    <button type="submit" class="btn btn-primary btn-large">
                        <i class="fas fa-check"></i> Confirmar y Pagar
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>