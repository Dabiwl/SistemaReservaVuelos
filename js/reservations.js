// Funcionalidad de la página Mis Reservas
document.addEventListener('DOMContentLoaded', function() {
    // Cargar reservas desde localStorage
    loadReservations();
    
    // Filtros
    const filterButtons = document.querySelectorAll('.filter-btn');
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
    
    // Botones de ver detalles
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('view-details')) {
            const reservationCard = e.target.closest('.reservation-card');
            const reservationNumber = reservationCard.querySelector('.reservation-number').textContent;
            showReservationDetails(reservationNumber);
        }
        
        if (e.target.classList.contains('check-in')) {
            e.preventDefault();
            simulateCheckIn();
        }
        
        if (e.target.classList.contains('rate-flight')) {
            e.preventDefault();
            simulateRating();
        }
        
        if (e.target.classList.contains('rebook')) {
            e.preventDefault();
            simulateRebook();
        }
    });
    
    // Cerrar modal
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal') || e.target.classList.contains('close-modal')) {
            closeModal();
        }
    });
    
    // Cargar reservas desde localStorage
    function loadReservations() {
        const reservations = JSON.parse(localStorage.getItem('userReservations')) || [];
        const newReservation = JSON.parse(localStorage.getItem('reservationData'));
        
        // Agregar nueva reserva si existe
        if (newReservation && !reservations.some(r => r.reservationNumber === newReservation.reservationNumber)) {
            reservations.unshift(newReservation);
            localStorage.setItem('userReservations', JSON.stringify(reservations));
            localStorage.removeItem('reservationData');
        }
        
        // Mostrar u ocultar estado vacío
        const emptyState = document.querySelector('.no-reservations');
        const reservationsContainer = document.querySelector('.reservations-container');
        
        if (reservations.length === 0) {
            emptyState.style.display = 'block';
            reservationsContainer.style.display = 'none';
        } else {
            emptyState.style.display = 'none';
            reservationsContainer.style.display = 'flex';
        }
    }
    
    // Filtrar reservas
    function filterReservations(filter) {
        const reservations = document.querySelectorAll('.reservation-card');
        
        reservations.forEach(reservation => {
            if (filter === 'all') {
                reservation.style.display = 'flex';
            } else {
                const category = reservation.dataset.category;
                reservation.style.display = category === filter ? 'flex' : 'none';
            }
        });
    }
    
    // Mostrar detalles de reserva
    function showReservationDetails(reservationNumber) {
        // Aquí iría la lógica para cargar los detalles completos de la reserva
        // Por ahora mostramos un modal simulado
        
        const modal = document.createElement('div');
        modal.className = 'modal';
        modal.innerHTML = `
            <div class="modal-content">
                <span class="close-modal">&times;</span>
                <h2>Detalles de Reserva</h2>
                <p>Número: ${reservationNumber}</p>
                <p>Aquí se mostrarían todos los detalles completos de la reserva...</p>
            </div>
        `;
        
        document.body.appendChild(modal);
        modal.style.display = 'block';
    }
    
    // Cerrar modal
    function closeModal() {
        const modal = document.querySelector('.modal');
        if (modal) {
            modal.style.display = 'none';
            modal.remove();
        }
    }
    
    // Simular check-in
    function simulateCheckIn() {
        alert('El check-in estará disponible 48 horas antes del vuelo. Te enviaremos un recordatorio por email.');
    }
    
    // Simular calificación
    function simulateRating() {
        alert('¡Gracias por tu interés en calificar tu vuelo! Esta funcionalidad estará disponible pronto.');
    }
    
    // Simular nueva reserva
    function simulateRebook() {
        alert('Redirigiendo a la búsqueda de vuelos para la misma ruta...');
        window.location.href = 'busqueda-vuelos.html';
    }
    
    // Agregar reserva de ejemplo si no hay ninguna
    function addSampleReservations() {
        const reservations = JSON.parse(localStorage.getItem('userReservations'));
        
        if (!reservations || reservations.length === 0) {
            const sampleReservations = [
                {
                    reservationNumber: 'RSV-COL-789012',
                    status: 'upcoming',
                    flight: {
                        airline: 'LATAM',
                        flightNumber: 'LA 2345',
                        origin: 'Bogotá (BOG)',
                        destination: 'Cartagena (CTG)',
                        departureTime: '14:30',
                        arrivalTime: '16:45',
                        date: '2023-12-20'
                    },
                    passengers: [
                        { name: 'Juan Pérez', seat: '7A' },
                        { name: 'María Rodríguez', seat: '7B' }
                    ],
                    totalPrice: 820000
                },
                {
                    reservationNumber: 'RSV-COL-567890',
                    status: 'completed',
                    flight: {
                        airline: 'Avianca',
                        flightNumber: 'AV 1234',
                        origin: 'Medellín (MDE)',
                        destination: 'Bogotá (BOG)',
                        departureTime: '07:30',
                        arrivalTime: '08:35',
                        date: '2023-11-15'
                    },
                    passengers: [
                        { name: 'Juan Pérez', seat: '7A' }
                    ],
                    totalPrice: 385000
                }
            ];
            
            localStorage.setItem('userReservations', JSON.stringify(sampleReservations));
            loadReservations();
        }
    }
    
    // Inicializar
    addSampleReservations();
});