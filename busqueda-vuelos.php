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

// Obtener parámetros de búsqueda
$origen = $_GET['origen'] ?? '';
$destino = $_GET['destino'] ?? '';
$fecha_ida = $_GET['fecha_ida'] ?? '';
$fecha_vuelta = $_GET['fecha_vuelta'] ?? '';
$pasajeros = $_GET['pasajeros'] ?? 1;
$clase = $_GET['clase'] ?? 'economy';

// Obtener aeropuertos para los selects
$aeropuertos_query = "SELECT codigo_iata, nombre, ciudad FROM aeropuertos ORDER BY ciudad";
$aeropuertos_stmt = $db->prepare($aeropuertos_query);
$aeropuertos_stmt->execute();
$aeropuertos = $aeropuertos_stmt->fetchAll(PDO::FETCH_ASSOC);

// Buscar vuelos si hay parámetros de búsqueda
$vuelos = [];
if(!empty($origen) && !empty($destino) && !empty($fecha_ida)) {
    $search_query = "SELECT v.*, 
                            al.nombre as aerolinea_nombre, al.logo_url,
                            aor.nombre as origen_nombre, aor.ciudad as origen_ciudad,
                            ades.nombre as destino_nombre, ades.ciudad as destino_ciudad
                     FROM vuelos v
                     INNER JOIN aerolineas al ON v.aerolinea_id = al.id
                     INNER JOIN aeropuertos aor ON v.origen_id = aor.id
                     INNER JOIN aeropuertos ades ON v.destino_id = ades.id
                     WHERE aor.codigo_iata = :origen 
                     AND ades.codigo_iata = :destino
                     AND v.activo = 1";
    
    $search_stmt = $db->prepare($search_query);
    $search_stmt->bindParam(":origen", $origen);
    $search_stmt->bindParam(":destino", $destino);
    $search_stmt->execute();
    $vuelos = $search_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Cerrar conexión
$db = null;

// Formatear precio en pesos colombianos
function formatPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}

// Calcular precio según clase
function calcularPrecioClase($precio_base, $clase) {
    $multiplicadores = [
        'economy' => 1.0,
        'premium' => 1.5,
        'business' => 2.0,
        'first' => 3.0
    ];
    
    return $precio_base * ($multiplicadores[$clase] ?? 1.0);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Búsqueda de Vuelos - SkyReserve Colombia</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/components/header.css">
    <link rel="stylesheet" href="css/components/search.css">
    <link rel="stylesheet" href="css/components/flight-list.css">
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
                    <li><a href="busqueda-vuelos.php" class="active"><i class="fas fa-search"></i> Vuelos</a></li>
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

        <section class="search-hero">
            <h1>Encuentra tu próximo destino</h1>
            <p>Busca entre miles de vuelos y encuentra las mejores opciones para tu viaje</p>
        </section>

        <div class="search-layout">
            <!-- Panel de filtros -->
            <aside class="filters-panel">
                <h3>Filtros de Búsqueda</h3>
                
                <div class="filter-group">
                    <h4>Escalas</h4>
                    <div class="filter-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="stops" value="direct" checked>
                            <span>Vuelos Directos</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="stops" value="1stop" checked>
                            <span>1 Escala</span>
                        </label>
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Aerolíneas</h4>
                    <div class="filter-options">
                        <label class="checkbox-label">
                            <input type="checkbox" name="airline" value="avianca" checked>
                            <span>Avianca</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="airline" value="latam" checked>
                            <span>LATAM</span>
                        </label>
                        <label class="checkbox-label">
                            <input type="checkbox" name="airline" value="viva" checked>
                            <span>Viva Air</span>
                        </label>
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Precio (COP)</h4>
                    <div class="price-range">
                        <input type="range" min="50000" max="1000000" value="300000" class="slider" id="price-range">
                        <div class="price-labels">
                            <span>$50.000</span>
                            <span id="selected-price">$300.000</span>
                            <span>$1.000.000</span>
                        </div>
                    </div>
                </div>

                <button class="btn btn-primary" id="apply-filters">Aplicar Filtros</button>
            </aside>

            <!-- Contenido principal -->
            <main class="search-results">
                <div class="search-form-container">
                    <form class="search-form" method="GET" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="origin">Origen</label>
                                <select id="origin" name="origen" required>
                                    <option value="">Seleccionar origen</option>
                                    <?php foreach($aeropuertos as $aeropuerto): ?>
                                        <option value="<?php echo $aeropuerto['codigo_iata']; ?>" 
                                            <?php echo ($origen == $aeropuerto['codigo_iata']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($aeropuerto['ciudad'] . ' (' . $aeropuerto['codigo_iata'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="destination">Destino</label>
                                <select id="destination" name="destino" required>
                                    <option value="">Seleccionar destino</option>
                                    <?php foreach($aeropuertos as $aeropuerto): ?>
                                        <option value="<?php echo $aeropuerto['codigo_iata']; ?>" 
                                            <?php echo ($destino == $aeropuerto['codigo_iata']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($aeropuerto['ciudad'] . ' (' . $aeropuerto['codigo_iata'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="departure-date">Fecha Ida</label>
                                <input type="date" id="departure-date" name="fecha_ida" 
                                       value="<?php echo htmlspecialchars($fecha_ida); ?>" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="return-date">Fecha Vuelta (opcional)</label>
                                <input type="date" id="return-date" name="fecha_vuelta" 
                                       value="<?php echo htmlspecialchars($fecha_vuelta); ?>" 
                                       min="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="passengers">Pasajeros</label>
                                <select id="passengers" name="pasajeros">
                                    <?php for($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?php echo $i; ?>" 
                                            <?php echo ($pasajeros == $i) ? 'selected' : ''; ?>>
                                            <?php echo $i . ' pasajero' . ($i > 1 ? 's' : ''); ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="class">Clase</label>
                                <select id="class" name="clase">
                                    <option value="economy" <?php echo ($clase == 'economy') ? 'selected' : ''; ?>>Económica</option>
                                    <option value="premium" <?php echo ($clase == 'premium') ? 'selected' : ''; ?>>Premium Economy</option>
                                    <option value="business" <?php echo ($clase == 'business') ? 'selected' : ''; ?>>Business</option>
                                    <option value="first" <?php echo ($clase == 'first') ? 'selected' : ''; ?>>Primera Clase</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary btn-large">Buscar Vuelos</button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php if(!empty($origen) && !empty($destino)): ?>
                    <div class="results-header">
                        <h2>Vuelos de <?php echo htmlspecialchars($origen); ?> a <?php echo htmlspecialchars($destino); ?> 
                            <?php if(!empty($fecha_ida)): ?>
                                - <?php echo date('d M Y', strtotime($fecha_ida)); ?>
                            <?php endif; ?>
                        </h2>
                        <div class="sort-options">
                            <span>Ordenar por:</span>
                            <select id="sort-by">
                                <option value="price">Precio (Menor a Mayor)</option>
                                <option value="duration">Duración</option>
                                <option value="departure">Hora de Salida</option>
                            </select>
                        </div>
                    </div>

                    <div class="flight-list">
                        <?php if(count($vuelos) > 0): ?>
                            <?php foreach($vuelos as $vuelo): ?>
                                <?php
                                $precio_final = calcularPrecioClase($vuelo['precio_base'], $clase);
                                $precio_total = $precio_final * $pasajeros;
                                ?>
                                <div class="flight-card">
                                    <div class="flight-header">
                                        <div class="airline-info">
                                            <img src="<?php echo htmlspecialchars($vuelo['logo_url']); ?>" 
                                                 alt="<?php echo htmlspecialchars($vuelo['aerolinea_nombre']); ?>" 
                                                 class="airline-logo">
                                            <div class="airline-name"><?php echo htmlspecialchars($vuelo['aerolinea_nombre']); ?></div>
                                            <div class="flight-number"><?php echo htmlspecialchars($vuelo['numero_vuelo']); ?></div>
                                        </div>
                                        <div class="flight-price">
                                            <div class="price"><?php echo formatPrecio($precio_final); ?></div>
                                            <span class="price-per-person">por persona</span>
                                            <form method="POST" action="reserva.php" style="display: inline;">
                                                <input type="hidden" name="vuelo_id" value="<?php echo $vuelo['id']; ?>">
                                                <input type="hidden" name="pasajeros" value="<?php echo $pasajeros; ?>">
                                                <input type="hidden" name="clase" value="<?php echo $clase; ?>">
                                                <input type="hidden" name="fecha_ida" value="<?php echo $fecha_ida; ?>">
                                                <button type="submit" class="btn btn-primary">Seleccionar</button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="flight-details">
                                        <div class="time-info">
                                            <div class="departure">
                                                <div class="time"><?php echo date('H:i', strtotime($vuelo['hora_salida'])); ?></div>
                                                <div class="city"><?php echo htmlspecialchars($vuelo['origen_ciudad'] . ' (' . $origen . ')'); ?></div>
                                            </div>
                                            <div class="duration">
                                                <div class="duration-text"><?php echo floor($vuelo['duracion'] / 60); ?>h <?php echo $vuelo['duracion'] % 60; ?>m</div>
                                                <div class="connection-line">
                                                    <div class="line"></div>
                                                    <div class="plane-icon">➞</div>
                                                </div>
                                                <div class="stops">Directo</div>
                                            </div>
                                            <div class="arrival">
                                                <div class="time"><?php echo date('H:i', strtotime($vuelo['hora_llegada'])); ?></div>
                                                <div class="city"><?php echo htmlspecialchars($vuelo['destino_ciudad'] . ' (' . $destino . ')'); ?></div>
                                            </div>
                                        </div>
                                        <div class="flight-info">
                                            <div class="info-item">
                                                <i class="fas fa-chair"></i>
                                                <span>Asientos disponibles: <?php echo rand(5, 20); ?></span>
                                            </div>
                                            <div class="info-item">
                                                <i class="fas fa-suitcase"></i>
                                                <span><?php echo $vuelo['equipaje_incluido'] ? 'Equipaje incluido: ' . $vuelo['equipaje_peso'] . 'kg' : 'Equipaje: Pago adicional'; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-flights">
                                <i class="fas fa-plane-slash"></i>
                                <h3>No se encontraron vuelos</h3>
                                <p>No hay vuelos disponibles para la ruta seleccionada. Intenta con otras fechas o rutas.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="search-prompt">
                        <i class="fas fa-search"></i>
                        <h3>Busca tu próximo vuelo</h3>
                        <p>Completa el formulario de búsqueda para encontrar los mejores vuelos disponibles</p>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script src="js/search.js"></script>
</body>
</html>