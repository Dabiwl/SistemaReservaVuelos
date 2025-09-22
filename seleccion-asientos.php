<?php
session_start();
require_once 'config/database.php';

// Redirigir si no está logueado o no hay datos de reserva
if(!isset($_SESSION['user_id']) || !isset($_SESSION['reserva_data']) || !isset($_SESSION['passengers_data'])) {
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

// Obtener asientos disponibles
$asientos_query = "SELECT id, numero_asiento, clase, precio_extra, disponible 
                   FROM asientos 
                   WHERE vuelo_id = :vuelo_id 
                   ORDER BY 
                     CASE clase 
                       WHEN 'primera' THEN 1
                       WHEN 'ejecutiva' THEN 2
                       WHEN 'economica' THEN 3
                     END,
                     numero_asiento";

$asientos_stmt = $db->prepare($asientos_query);
$asientos_stmt->bindParam(":vuelo_id", $vuelo_id);
$asientos_stmt->execute();
$asientos = $asientos_stmt->fetchAll(PDO::FETCH_ASSOC);
// Obtener asientos disponibles
$asientos_query = "SELECT id, numero_asiento, clase, precio_extra, disponible 
                   FROM asientos 
                   WHERE vuelo_id = :vuelo_id 
                   ORDER BY 
                     CASE clase 
                       WHEN 'primera' THEN 1
                       WHEN 'ejecutiva' THEN 2
                       WHEN 'economica' THEN 3
                     END,
                     numero_asiento";

$asientos_stmt = $db->prepare($asientos_query);
$asientos_stmt->bindParam(":vuelo_id", $vuelo_id);
$asientos_stmt->execute();
$asientos = $asientos_stmt->fetchAll(PDO::FETCH_ASSOC);

// DEBUG: Verificar qué asientos se están obteniendo
echo "<!-- DEBUG: Vuelo ID: " . $vuelo_id . " -->";
echo "<!-- DEBUG: Número de asientos: " . count($asientos) . " -->";
foreach($asientos as $asiento) {
    echo "<!-- DEBUG: Asiento: " . $asiento['numero_asiento'] . " - Clase: " . $asiento['clase'] . " - Disponible: " . $asiento['disponible'] . " -->";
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
$impuestos = $total_reserva * 0.13;
$base_total = $total_reserva + $impuestos;

// Procesar selección de asientos
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirm_seats'])) {
    $selected_seats = [];
    $total_extra = 0;
    
    // Recoger asientos seleccionados
    for($i = 1; $i <= $_SESSION['reserva_data']['pasajeros']; $i++) {
        if(isset($_POST['asiento_pasajero_'.$i])) {
            $asiento_id = $_POST['asiento_pasajero_'.$i];
            $selected_seats[$i] = $asiento_id;
            
            // Buscar precio extra del asiento
            foreach($asientos as $asiento) {
                if($asiento['id'] == $asiento_id) {
                    $total_extra += $asiento['precio_extra'];
                    break;
                }
            }
        }
    }
    
    if(count($selected_seats) == $_SESSION['reserva_data']['pasajeros']) {
        // Guardar selección en sesión
        $_SESSION['selected_seats'] = $selected_seats;
        $_SESSION['total_extra'] = $total_extra;
        $_SESSION['total_final'] = $base_total + $total_extra;
        
        // Redirigir a confirmación
        header("Location: confirmacion.php");
        exit;
    } else {
        $error = "Debes seleccionar un asiento para cada pasajero.";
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
    <title>Selección de Asientos - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/booking.css">
    <link rel="stylesheet" href="css/components/seats.css">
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
            <div class="progress-step active">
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
                    
                    <div class="passenger-seats">
                        <h4>Asientos seleccionados</h4>
                        <div class="selected-seats">
                            <?php for($i = 1; $i <= $_SESSION['reserva_data']['pasajeros']; $i++): ?>
                                <div class="passenger-seat">
                                    <span><?php echo htmlspecialchars($_SESSION['passengers_data'][$i-1]['firstname'] . ' ' . $_SESSION['passengers_data'][$i-1]['lastname']); ?>:</span>
                                    <span class="seat-number" id="seat-passenger<?php echo $i; ?>">-</span>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    
                    <div class="price-summary">
                        <div class="price-detail">
                            <span>Tarifa base (<?php echo $_SESSION['reserva_data']['pasajeros']; ?> pasajeros)</span>
                            <span><?php echo formatPrecio($total_reserva); ?></span>
                        </div>
                        <div class="price-detail">
                            <span>Impuestos y tasas</span>
                            <span><?php echo formatPrecio($impuestos); ?></span>
                        </div>
                        <div class="price-detail">
                            <span>Suplemento por asientos</span>
                            <span id="seats-price">$0</span>
                        </div>
                        <div class="price-total">
                            <span>Total</span>
                            <span id="total-price"><?php echo formatPrecio($base_total); ?></span>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Selección de asientos -->
            <main class="seats-selection">
                <div class="seats-header">
                    <h2>Selección de Asientos</h2>
                    <p>Selecciona los asientos para cada pasajero. Los asientos con costo adicional están marcados.</p>
                </div>

                <div class="aircraft-model">
                    <?php
                    // Agrupar asientos por clase
                    $asientos_por_clase = [];
                    foreach($asientos as $asiento) {
                        $asientos_por_clase[$asiento['clase']][] = $asiento;
                    }
                    
                    $nombres_clase = [
                        'primera' => 'Primera Clase',
                        'ejecutiva' => 'Clase Ejecutiva', 
                        'economica' => 'Clase Económica'
                    ];
                    
                    foreach($asientos_por_clase as $clase => $asientos_clase):
                    ?>
                        <div class="aircraft-class <?php echo $clase; ?>-class">
                            <h3><?php echo $nombres_clase[$clase]; ?></h3>
                            <div class="seats-map">
                                <?php
                                // Agrupar asientos por fila
                                $asientos_por_fila = [];
                                foreach($asientos_clase as $asiento) {
                                    $fila = preg_replace('/[^0-9]/', '', $asiento['numero_asiento']);
                                    $asientos_por_fila[$fila][] = $asiento;
                                }
                                
                                ksort($asientos_por_fila);
                                
                                foreach($asientos_por_fila as $fila => $asientos_fila):
                                ?>
                                    <div class="row">
                                        <div class="row-number"><?php echo $fila; ?></div>
                                        <div class="seats">
                                            <?php foreach($asientos_fila as $asiento): ?>
                                                <div class="seat <?php echo $clase; ?>-seat <?php echo $asiento['disponible'] ? 'available' : 'occupied'; ?>" 
                                                     data-seat-id="<?php echo $asiento['id']; ?>"
                                                     data-seat-number="<?php echo $asiento['numero_asiento']; ?>"
                                                     data-price="<?php echo $asiento['precio_extra']; ?>">
                                                    <span><?php echo $asiento['numero_asiento']; ?></span>
                                                    <?php if($asiento['precio_extra'] > 0): ?>
                                                        <span class="seat-price">+<?php echo formatPrecio($asiento['precio_extra']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="passenger-selection">
                    <h3>Selecciona asientos para:</h3>
                    <div class="passenger-buttons">
                        <?php for($i = 1; $i <= $_SESSION['reserva_data']['pasajeros']; $i++): ?>
                            <button class="btn passenger-btn <?php echo $i == 1 ? 'active' : ''; ?>" 
                                    data-passenger="<?php echo $i; ?>">
                                <span><?php echo htmlspecialchars($_SESSION['passengers_data'][$i-1]['firstname']); ?></span>
                                <span class="selected-seat" id="selected-seat-<?php echo $i; ?>">-</span>
                            </button>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="seats-legend">
                    <h4>Leyenda:</h4>
                    <div class="legend-items">
                        <div class="legend-item">
                            <div class="seat-sample economica-seat"></div>
                            <span>Económica - Sin costo</span>
                        </div>
                        <div class="legend-item">
                            <div class="seat-sample ejecutiva-seat"></div>
                            <span>Ejecutiva - Con costo</span>
                        </div>
                        <div class="legend-item">
                            <div class="seat-sample primera-seat"></div>
                            <span>Primera Clase - Con costo</span>
                        </div>
                        <div class="legend-item">
                            <div class="seat-sample occupied"></div>
                            <span>Ocupado</span>
                        </div>
                        <div class="legend-item">
                            <div class="seat-sample selected"></div>
                            <span>Seleccionado</span>
                        </div>
                    </div>
                </div>

                <form method="POST" class="seats-actions">
                    <input type="hidden" name="confirm_seats" value="1">
                    <a href="reserva.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Volver a pasajeros
                    </a>
                    <button type="submit" class="btn btn-primary" id="confirm-seats">
                        Confirmar asientos <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
            </main>
        </div>
    </div>

    <script>
        // Funcionalidad de selección de asientos
        document.addEventListener('DOMContentLoaded', function() {
            let selectedSeats = {};
            let currentPassenger = 1;
            let totalSeatsPrice = 0;
            const baseTotal = <?php echo $base_total; ?>;
            
            // Botones de selección de pasajero
            const passengerButtons = document.querySelectorAll('.passenger-btn');
            passengerButtons.forEach(button => {
                button.addEventListener('click', function() {
                    passengerButtons.forEach(btn => btn.classList.remove('active'));
                    this.classList.add('active');
                    currentPassenger = parseInt(this.dataset.passenger);
                });
            });
            
            // Selección de asientos
            const seats = document.querySelectorAll('.seat.available');
            seats.forEach(seat => {
                seat.addEventListener('click', function() {
                    const seatId = this.dataset.seatId;
                    const seatNumber = this.dataset.seatNumber;
                    const seatPrice = parseInt(this.dataset.price) || 0;
                    
                    // Deseleccionar asiento anterior para este pasajero
                    if(selectedSeats[currentPassenger]) {
                        const previousSeat = document.querySelector(`[data-seat-id="${selectedSeats[currentPassenger].id}"]`);
                        if(previousSeat) {
                            previousSeat.classList.remove('selected');
                            totalSeatsPrice -= selectedSeats[currentPassenger].price;
                        }
                    }
                    
                    // Seleccionar nuevo asiento
                    this.classList.add('selected');
                    selectedSeats[currentPassenger] = {
                        id: seatId,
                        number: seatNumber,
                        price: seatPrice
                    };
                    
                    totalSeatsPrice += seatPrice;
                    
                    // Actualizar interfaz
                    updateSelectedSeatDisplay(currentPassenger, seatNumber);
                    updatePriceSummary();
                    updateConfirmButton();
                    
                    // Agregar campo hidden para el asiento seleccionado
                    updateHiddenFields();
                });
            });
            
            // Actualizar display de asiento seleccionado
            function updateSelectedSeatDisplay(passengerNumber, seatNumber) {
                const seatElement = document.getElementById(`selected-seat-${passengerNumber}`);
                const summaryElement = document.getElementById(`seat-passenger${passengerNumber}`);
                
                if(seatElement) seatElement.textContent = seatNumber;
                if(summaryElement) summaryElement.textContent = seatNumber;
            }
            
            // Actualizar resumen de precios
            function updatePriceSummary() {
                const seatsPriceElement = document.getElementById('seats-price');
                const totalPriceElement = document.getElementById('total-price');
                
                if(seatsPriceElement && totalPriceElement) {
                    seatsPriceElement.textContent = formatPrice(totalSeatsPrice);
                    totalPriceElement.textContent = formatPrice(baseTotal + totalSeatsPrice);
                }
            }
            
            // Habilitar botón de confirmar
            function updateConfirmButton() {
                const confirmButton = document.getElementById('confirm-seats');
                let allPassengersHaveSeats = true;
                
                for(let i = 1; i <= <?php echo $_SESSION['reserva_data']['pasajeros']; ?>; i++) {
                    if(!selectedSeats[i]) {
                        allPassengersHaveSeats = false;
                        break;
                    }
                }
                
                confirmButton.disabled = !allPassengersHaveSeats;
            }
            
            // Actualizar campos hidden
            function updateHiddenFields() {
                // Remover campos existentes
                document.querySelectorAll('input[name^="asiento_pasajero_"]').forEach(input => input.remove());
                
                // Agregar nuevos campos
                const form = document.querySelector('form');
                for(const passenger in selectedSeats) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `asiento_pasajero_${passenger}`;
                    input.value = selectedSeats[passenger].id;
                    form.appendChild(input);
                }
            }
            
            // Formatear precio
            function formatPrice(amount) {
                return '$' + amount.toLocaleString('es-CO');
            }
            
            // Inicializar
            updateConfirmButton();
        });
    </script>
</body>
</html>

