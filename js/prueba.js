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
    
    // Inicializar objeto de asientos seleccionados
    passengers.forEach((passenger, index) => {
        selectedSeats[`passenger${index + 1}`] = null;
    });
    
    // Actualizar nombres de pasajeros en la interfaz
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
    
    // ... el resto del código permanece igual
});