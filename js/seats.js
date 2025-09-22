// Funcionalidad de selección de asientos
document.addEventListener('DOMContentLoaded', function() {
    let selectedSeats = {};
    let currentPassenger = 1;
    let totalSeatsPrice = 0;
    
    // Cargar precio base y información de pasajeros
    const basePrice = parseInt(localStorage.getItem('basePrice')) || 655000;
    const passengers = JSON.parse(localStorage.getItem('passengers')) || [
        { name: 'Juan Pérez' },
        { name: 'María Rodríguez' }
    ];
    
    // Cargar datos del vuelo seleccionado
    const flightData = JSON.parse(localStorage.getItem('selectedFlight')) || {
        airline: 'Avianca',
        flightNumber: 'AV 1234',
        price: 285000,
        departureTime: '07:30',
        arrivalTime: '08:35',
        origin: 'Bogotá (BOG)',
        destination: 'Medellín (MDE)',
        date: '2023-11-15'
    };
    
    // Inicializar objeto de asientos seleccionados
    passengers.forEach((passenger, index) => {
        selectedSeats[`passenger${index + 1}`] = null;
    });
    
    // Actualizar nombres de pasajeros en la interfaz
    function updatePassengersInfo() {
        passengers.forEach((passenger, index) => {
            const passengerButton = document.querySelector(`[data-passenger="${index + 1}"]`);
            const passengerSummary = document.getElementById(`seat-passenger${index + 1}`);
            
            if (passengerButton) {
                passengerButton.querySelector('span:first-child').textContent = passenger.name;
            }
            
            if (passengerSummary) {
                passengerSummary.previousSibling.textContent = passenger.name + ':';
            }
        });
    }
    
    // Formatear precio en pesos colombianos
    function formatPrice(amount) {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0
        }).format(amount);
    }
    
    // Actualizar resumen de precios
    function updatePriceSummary() {
        const seatsPriceElement = document.getElementById('seats-price');
        const totalPriceElement = document.getElementById('total-price');
        
        if (seatsPriceElement && totalPriceElement) {
            seatsPriceElement.textContent = formatPrice(totalSeatsPrice);
            totalPriceElement.textContent = formatPrice(basePrice + totalSeatsPrice);
        }
    }
    
    // Actualizar display de asiento seleccionado
    function updateSelectedSeatDisplay(passengerNumber, seatNumber) {
        const seatElement = document.getElementById(`selected-seat-${passengerNumber}`);
        const summaryElement = document.getElementById(`seat-passenger${passengerNumber}`);
        
        if (seatElement && summaryElement) {
            seatElement.textContent = seatNumber;
            summaryElement.textContent = seatNumber;
        }
    }
    
    // Habilitar botón de confirmar si todos los pasajeros tienen asiento
    function updateConfirmButton() {
        const confirmButton = document.getElementById('confirm-seats');
        let allPassengersHaveSeats = true;
        
        // Verificar que todos los pasajeros tengan asiento asignado
        for (let i = 1; i <= passengers.length; i++) {
            if (!selectedSeats[`passenger${i}`]) {
                allPassengersHaveSeats = false;
                break;
            }
        }
        
        confirmButton.disabled = !allPassengersHaveSeats;
    }
    
    // Botones de selección de pasajero
    const passengerButtons = document.querySelectorAll('.passenger-btn');
    passengerButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Remover clase active de todos los botones
            passengerButtons.forEach(btn => btn.classList.remove('active'));
            
            // Agregar clase active al botón clickeado
            this.classList.add('active');
            
            // Actualizar pasajero actual
            currentPassenger = parseInt(this.dataset.passenger);
        });
    });
    
    // Selección de asientos
    const seats = document.querySelectorAll('.seat:not(.occupied)');
    seats.forEach(seat => {
        seat.addEventListener('click', function() {
            // Solo permitir selección si el asiento está disponible
            if (this.classList.contains('available')) {
                const seatNumber = this.dataset.seat;
                const seatPrice = parseInt(this.dataset.price) || 0;
                
                // Deseleccionar asiento anterior para este pasajero si existe
                if (selectedSeats[`passenger${currentPassenger}`]) {
                    const previousSeatNumber = selectedSeats[`passenger${currentPassenger}`].number;
                    const previousSeat = document.querySelector(`[data-seat="${previousSeatNumber}"]`);
                    
                    if (previousSeat) {
                        previousSeat.classList.remove('selected');
                        
                        // Restar el precio del asiento anterior
                        totalSeatsPrice -= selectedSeats[`passenger${currentPassenger}`].price;
                    }
                }
                
                // Si se hace clic en el mismo asiento, deseleccionarlo
                if (selectedSeats[`passenger${currentPassenger}`] && 
                    selectedSeats[`passenger${currentPassenger}`].number === seatNumber) {
                    selectedSeats[`passenger${currentPassenger}`] = null;
                    this.classList.remove('selected');
                } else {
                    // Seleccionar nuevo asiento
                    this.classList.add('selected');
                    selectedSeats[`passenger${currentPassenger}`] = {
                        number: seatNumber,
                        price: seatPrice
                    };
                    
                    // Sumar el precio del nuevo asiento
                    totalSeatsPrice += seatPrice;
                }
                
                // Actualizar interfaz
                if (selectedSeats[`passenger${currentPassenger}`]) {
                    updateSelectedSeatDisplay(currentPassenger, seatNumber);
                } else {
                    updateSelectedSeatDisplay(currentPassenger, '-');
                }
                
                updatePriceSummary();
                updateConfirmButton();
                
                // Guardar selección en localStorage
                localStorage.setItem('selectedSeats', JSON.stringify(selectedSeats));
                localStorage.setItem('totalSeatsPrice', totalSeatsPrice);
            }
        });
    });
    
    // Botón de confirmar asientos
    const confirmButton = document.getElementById('confirm-seats');
    if (confirmButton) {
        confirmButton.addEventListener('click', function() {
            // Guardar información completa de la reserva
            const reservationData = {
                flight: flightData,
                passengers: passengers,
                seats: selectedSeats,
                totalPrice: basePrice + totalSeatsPrice,
                bookingDate: new Date().toISOString(),
                reservationNumber: 'RSV-' + Math.random().toString(36).substr(2, 9).toUpperCase()
            };
            
            localStorage.setItem('reservationData', JSON.stringify(reservationData));
            
            // Redirigir a la página de confirmación
            window.location.href = 'confirmacion.html';
        });
    }
    
    // Botón para volver a pasajeros
    const backButton = document.getElementById('back-to-passengers');
    if (backButton) {
        backButton.addEventListener('click', function() {
            window.location.href = 'reserva.html';
        });
    }
    
    // Cargar selecciones previas si existen
    function loadPreviousSelections() {
        const savedSeats = JSON.parse(localStorage.getItem('selectedSeats'));
        const savedTotalPrice = parseInt(localStorage.getItem('totalSeatsPrice')) || 0;
        
        if (savedSeats) {
            selectedSeats = savedSeats;
            totalSeatsPrice = savedTotalPrice;
            
            // Restaurar selecciones visualmente
            for (const passenger in selectedSeats) {
                if (selectedSeats[passenger]) {
                    const seatElement = document.querySelector(`[data-seat="${selectedSeats[passenger].number}"]`);
                    if (seatElement) {
                        seatElement.classList.add('selected');
                    }
                    
                    // Actualizar displays
                    const passengerNumber = passenger.replace('passenger', '');
                    updateSelectedSeatDisplay(passengerNumber, selectedSeats[passenger].number);
                }
            }
            
            updatePriceSummary();
            updateConfirmButton();
        }
    }
    
    // Simular algunos asientos ocupados
    function simulateOccupiedSeats() {
        // Estos asientos ya estarán marcados como ocupados en el HTML
        // Podemos agregar lógica adicional si es necesario
        console.log('Asientos ocupados simulados');
    }
    
    // Inicializar
    updatePassengersInfo();
    updatePriceSummary();
    updateConfirmButton();
    loadPreviousSelections();
    simulateOccupiedSeats();
    
    // Agregar funcionalidad de tooltips para asientos
    seats.forEach(seat => {
        seat.addEventListener('mouseenter', function() {
            if (this.classList.contains('available')) {
                const seatNumber = this.dataset.seat;
                const seatPrice = parseInt(this.dataset.price) || 0;
                
                // Mostrar tooltip con información del asiento
                this.setAttribute('title', `Asiento ${seatNumber} - ${seatPrice > 0 ? formatPrice(seatPrice) : 'Sin costo adicional'}`);
            }
        });
    });
    
    // Agregar manejo de teclado para accesibilidad
    seats.forEach(seat => {
        seat.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                this.click();
            }
        });
        
        // Hacer los asientos focusables para accesibilidad
        seat.setAttribute('tabindex', '0');
    });
});