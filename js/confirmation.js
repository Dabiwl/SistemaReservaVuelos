// Funcionalidad de la página de confirmación
document.addEventListener('DOMContentLoaded', function() {
    // Cargar datos de la reserva
    const reservationData = JSON.parse(localStorage.getItem('reservationData'));
    
    if (reservationData) {
        populateConfirmationData(reservationData);
    } else {
        // Si no hay datos, redirigir al dashboard
        alert('No se encontraron datos de reserva. Serás redirigido al inicio.');
        window.location.href = 'dashboard.html';
    }
    
    // Botón para descargar e-ticket
    const downloadBtn = document.getElementById('download-ticket');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', function() {
            simulateDownload();
        });
    }
    
    // Botón para enviar por email
    const emailBtn = document.getElementById('email-ticket');
    if (emailBtn) {
        emailBtn.addEventListener('click', function() {
            simulateEmailSend();
        });
    }
    
    // Botón para nueva reserva
    const newBookingBtn = document.getElementById('new-booking');
    if (newBookingBtn) {
        newBookingBtn.addEventListener('click', function() {
            window.location.href = 'busqueda-vuelos.html';
        });
    }
    
    // Llenar datos de confirmación
    function populateConfirmationData(data) {
        // Formatear precio en pesos colombianos
        const formatPrice = (amount) => {
            return new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                minimumFractionDigits: 0
            }).format(amount);
        };
        
        // Número de reserva
        document.getElementById('reservation-number').textContent = data.reservationNumber;
        
        // Información del vuelo
        document.getElementById('confirmation-origin').textContent = data.flight.origin;
        document.getElementById('confirmation-destination').textContent = data.flight.destination;
        document.getElementById('confirmation-date').textContent = new Date(data.flight.date).toLocaleDateString('es-CO', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        
        // Logo de aerolínea
        const airlineLogo = document.getElementById('confirmation-airline-logo');
        switch(data.flight.airline) {
            case 'Avianca':
                airlineLogo.src = 'https://logo.clearbit.com/avianca.com';
                break;
            case 'LATAM':
                airlineLogo.src = 'https://logo.clearbit.com/latam.com';
                break;
            case 'Viva Air':
                airlineLogo.src = 'https://logo.clearbit.com/vivaair.com';
                break;
            case 'EasyFly':
                airlineLogo.src = 'https://logo.clearbit.com/easyfly.com.co';
                break;
        }
        
        document.getElementById('confirmation-airline').textContent = data.flight.airline;
        document.getElementById('confirmation-flight-number').textContent = data.flight.flightNumber;
        
        // Horarios
        document.getElementById('confirmation-departure-time').textContent = data.flight.departureTime;
        document.getElementById('confirmation-departure-place').textContent = data.flight.origin;
        document.getElementById('confirmation-arrival-time').textContent = data.flight.arrivalTime;
        document.getElementById('confirmation-arrival-place').textContent = data.flight.destination;
        
        // Calcular duración (simulada)
        const departure = new Date(`2000-01-01T${data.flight.departureTime}:00`);
        const arrival = new Date(`2000-01-01T${data.flight.arrivalTime}:00`);
        let diff = arrival - departure;
        if (diff < 0) {
            diff += 24 * 60 * 60 * 1000; // Add 24 hours if跨越午夜
        }
        const hours = Math.floor(diff / (1000 * 60 * 60));
        const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        document.getElementById('confirmation-duration').textContent = `${hours}h ${minutes}m`;
        
        // Pasajeros
        const passengersList = document.getElementById('passengers-list');
        passengersList.innerHTML = '';
        
        data.passengers.forEach((passenger, index) => {
            const seat = data.seats[`passenger${index + 1}`];
            const passengerItem = document.createElement('div');
            passengerItem.className = 'passenger-item';
            passengerItem.innerHTML = `
                <div class="passenger-info">
                    <strong>${passenger.name}</strong>
                    <span>Adulto · ${passenger.docType.toUpperCase()} ${passenger.docNumber}</span>
                    <span>Asiento: ${seat ? seat.number : 'No asignado'}</span>
                </div>
            `;
            passengersList.appendChild(passengerItem);
        });
        
        // Información de pago
        const basePrice = data.flight.price * data.passengers.length;
        let seatsPrice = 0;
        for (const passenger in data.seats) {
            if (data.seats[passenger]) {
                seatsPrice += data.seats[passenger].price;
            }
        }
        const taxes = 85000; // Impuestos fijos
        
        document.getElementById('payment-base').textContent = formatPrice(basePrice);
        document.getElementById('payment-seats').textContent = formatPrice(seatsPrice);
        document.getElementById('payment-taxes').textContent = formatPrice(taxes);
        document.getElementById('payment-total').textContent = formatPrice(data.totalPrice);
        
        // Fecha de pago
        const paymentDate = new Date(data.bookingDate);
        document.querySelector('.card-info small').textContent = 
            `Pagado el ${paymentDate.toLocaleDateString('es-CO')} a las ${paymentDate.toLocaleTimeString('es-CO', { 
                hour: '2-digit', 
                minute: '2-digit' 
            })}`;
    }
    
    // Simular descarga de e-ticket
    function simulateDownload() {
        const btn = document.getElementById('download-ticket');
        const originalText = btn.innerHTML;
        
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando ticket...';
        btn.disabled = true;
        
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-check"></i> ¡Ticket descargado!';
            btn.classList.add('btn-success');
            
            // Crear enlace de descarga simulado
            const link = document.createElement('a');
            link.href = 'data:text/plain;charset=utf-8,Este sería tu e-ticket en formato PDF';
            link.download = 'e-ticket.pdf';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                btn.classList.remove('btn-success');
            }, 2000);
        }, 1500);
    }
    
    // Simular envío por email
    function simulateEmailSend() {
        const btn = document.getElementById('email-ticket');
        const originalText = btn.innerHTML;
        
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
        btn.disabled = true;
        
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-check"></i> ¡Email enviado!';
            btn.classList.add('btn-success');
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                btn.classList.remove('btn-success');
            }, 2000);
        }, 1500);
    }
    
    // Agregar estilos para botones de éxito
    const style = document.createElement('style');
    style.textContent = `
        .btn-success {
            background-color: var(--success) !important;
            border-color: var(--success) !important;
        }
        
        .btn-success:hover {
            background-color: #0da371 !important;
            border-color: #0da371 !important;
        }
    `;
    document.head.appendChild(style);
});