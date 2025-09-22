// Funcionalidad del Dashboard
document.addEventListener('DOMContentLoaded', function() {
    // Simular datos de usuario (en una app real esto vendría de una API)
    const userData = {
        name: "Usuario Ejemplo",
        email: "usuario@ejemplo.com",
        avatar: "https://ui-avatars.com/api/?name=Usuario+Ejemplo&background=2563eb&color=fff"
    };
    
    // Actualizar la UI con los datos del usuario
    document.querySelector('.user-name').textContent = userData.name;
    document.querySelector('.user-avatar').src = userData.avatar;
    document.querySelector('.dashboard-hero h1').textContent = `Bienvenido de vuelta, ${userData.name}`;
    
    // Manejar el cierre de sesión
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function() {
            // Redirigir directamente a la página de inicio sin confirmación
            window.location.href = 'index.html';
        });
    }
    
    // Manejar la búsqueda de vuelos
    const searchForm = document.querySelector('.search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const origin = document.getElementById('origin').value;
            const destination = document.getElementById('destination').value;
            const departureDate = document.getElementById('departure-date').value;
            
            if (origin && destination && departureDate) {
                // Redirigir a la página de resultados de búsqueda
                window.location.href = 'busqueda-vuelos.html';
            } else {
                alert('Por favor, complete al menos los campos de origen, destino y fecha de ida');
            }
        });
    }
    
    // Simular interacción con las tarjetas de acción
    const actionCards = document.querySelectorAll('.action-card .btn');
    actionCards.forEach(card => {
        card.addEventListener('click', function() {
            const action = this.closest('.action-card').querySelector('h3').textContent;
            
            // Redirigir según la acción
            if (action === 'Buscar Vuelos') {
                window.location.href = 'busqueda-vuelos.html';
            } else if (action === 'Mis Reservas') {
                window.location.href = 'mis-reservas.html';
            } else if (action === 'Comprar Billetes') {
                window.location.href = 'comprar-billetes.html';
            }
        });
    });
    
    // Simular interacción con las reservas
    const bookingButtons = document.querySelectorAll('.booking-card .btn');
    bookingButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (this.textContent === 'Pagar Ahora') {
                window.location.href = 'pago.html';
            } else {
                window.location.href = 'detalles-reserva.html';
            }
        });
    });
});