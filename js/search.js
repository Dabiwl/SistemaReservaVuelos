// Funcionalidad de Búsqueda de Vuelos
document.addEventListener('DOMContentLoaded', function() {
    // Actualizar precio seleccionado
    const priceRange = document.getElementById('price-range');
    const selectedPrice = document.getElementById('selected-price');
    
    if (priceRange && selectedPrice) {
        // Formatear precio en pesos colombianos
        const formatPrice = (amount) => {
            return new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                minimumFractionDigits: 0
            }).format(amount);
        };
        
        // Actualizar precio inicial
        selectedPrice.textContent = formatPrice(priceRange.value);
        
        priceRange.addEventListener('input', function() {
            selectedPrice.textContent = formatPrice(this.value);
        });
    }
    
    // Manejar envío del formulario de búsqueda
    const searchForm = document.getElementById('flight-search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const originSelect = document.getElementById('origin');
            const destinationSelect = document.getElementById('destination');
            const departureDate = document.getElementById('departure-date').value;
            
            const origin = originSelect.options[originSelect.selectedIndex].text;
            const destination = destinationSelect.options[destinationSelect.selectedIndex].text;
            
            if (origin && destination && departureDate) {
                // Simular búsqueda
                simulateSearch(origin, destination, departureDate);
            } else {
                alert('Por favor, complete los campos obligatorios: Origen, Destino y Fecha de Ida');
            }
        });
    }
    
    // Manejar botones de selección de vuelo
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('select-flight')) {
            e.preventDefault();
            
            // Obtener datos del vuelo seleccionado
            const flightData = {
                airline: e.target.dataset.airline,
                flightNumber: e.target.dataset.flightNumber,
                price: parseInt(e.target.dataset.price),
                departureTime: e.target.dataset.departureTime,
                arrivalTime: e.target.dataset.arrivalTime,
                origin: e.target.dataset.origin,
                destination: e.target.dataset.destination,
                date: e.target.dataset.date
            };
            
            // Guardar datos en localStorage para usarlos en la página de reserva
            localStorage.setItem('selectedFlight', JSON.stringify(flightData));
            
            // Redirigir a página de reserva
            window.location.href = 'reserva.html';
        }
    });
    
    // Simular búsqueda de vuelos
    function simulateSearch(origin, destination, departureDate) {
        const resultsHeader = document.querySelector('.results-header h2');
        
        if (resultsHeader) {
            resultsHeader.textContent = `Vuelos de ${origin} a ${destination} - ${formatDate(departureDate)}`;
        }
        
        // Mostrar animación de carga
        const flightList = document.querySelector('.flight-list');
        const originalContent = flightList.innerHTML;
        
        flightList.innerHTML = `
            <div class="loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Buscando vuelos...</p>
            </div>
        `;
        
        // Simular tiempo de búsqueda
        setTimeout(() => {
            flightList.innerHTML = originalContent;
            // Reasignar event listeners a los botones
            reassignEventListeners();
        }, 1500);
    }
    
    // Actualizar interfaz según tipo de búsqueda
    function updateSearchType(type) {
        const sortSelect = document.getElementById('sort-by');
        
        switch(type) {
            case 'schedule':
                sortSelect.innerHTML = `
                    <option value="departure">Hora de Salida</option>
                    <option value="arrival">Hora de Llegada</option>
                    <option value="duration">Duración</option>
                    <option value="price">Precio</option>
                `;
                break;
            case 'price':
                sortSelect.innerHTML = `
                    <option value="price">Precio (Menor a Mayor)</option>
                    <option value="duration">Duración</option>
                    <option value="departure">Hora de Salida</option>
                `;
                break;
            case 'info':
                // Para búsqueda por información de vuelo, mostrar formulario diferente
                alert('Para buscar por información específica de vuelo, necesitaremos el número de vuelo.');
                break;
        }
    }
    
    // Formatear fecha
    function formatDate(dateString) {
        const options = { day: 'numeric', month: 'long', year: 'numeric' };
        return new Date(dateString).toLocaleDateString('es-ES', options);
    }
    
    // Reasignar event listeners después de simular búsqueda
    function reassignEventListeners() {
        const buttons = document.querySelectorAll('.flight-card .btn');
        buttons.forEach(button => {
            button.addEventListener('click', function() {
                window.location.href = 'reserva.html';
            });
        });
    }
    
    // Aplicar filtros
    const applyFiltersBtn = document.getElementById('apply-filters');
    if (applyFiltersBtn) {
        applyFiltersBtn.addEventListener('click', function() {
            alert('Filtros aplicados correctamente');
            // Aquí iría la lógica real para filtrar los resultados
        });
    }
});