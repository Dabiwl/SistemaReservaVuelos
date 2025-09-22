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
    
});