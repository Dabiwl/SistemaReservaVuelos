// Funcionalidad de la página de reserva
document.addEventListener('DOMContentLoaded', function() {
    // Manejar envío del formulario de pasajeros
    const passengerForm = document.getElementById('passenger-form');
    if (passengerForm) {
        passengerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validar formulario
            if (validatePassengerForm()) {
                // Redirigir a la página de selección de asientos
                window.location.href = 'seleccion-asientos.html';
            }
        });
    }
    
    // Botón para volver a la búsqueda de vuelos
    const backButton = document.getElementById('back-to-flights');
    if (backButton) {
        backButton.addEventListener('click', function() {
            window.location.href = 'busqueda-vuelos.html';
        });
    }
    
    // Validar formulario de pasajeros
    function validatePassengerForm() {
        let isValid = true;
        const requiredFields = document.querySelectorAll('#passenger-form [required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.style.borderColor = 'var(--error)';
                
                // Remover el estilo de error cuando el usuario comience a escribir
                field.addEventListener('input', function() {
                    this.style.borderColor = '';
                });
            }
        });
        
        if (!isValid) {
            alert('Por favor, complete todos los campos obligatorios marcados con *.');
            return false;
        }
        
        // Validar formato de email
        const emailFields = document.querySelectorAll('input[type="email"]');
        for (let field of emailFields) {
            if (!isValidEmail(field.value)) {
                alert('Por favor, ingrese una dirección de correo electrónico válida.');
                field.style.borderColor = 'var(--error)';
                field.focus();
                return false;
            }
        }
        
        // Validar formato de teléfono (solo números y espacios)
        const phoneFields = document.querySelectorAll('input[type="tel"]');
        for (let field of phoneFields) {
            if (!isValidPhone(field.value)) {
                alert('Por favor, ingrese un número de teléfono válido (solo números y espacios).');
                field.style.borderColor = 'var(--error)';
                field.focus();
                return false;
            }
        }
        
        return true;
    }
    
    // Validar formato de email
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    // Validar formato de teléfono
    function isValidPhone(phone) {
        const phoneRegex = /^[\d\s\+\(\)\-]+$/;
        return phoneRegex.test(phone);
    }
    
    // Establecer fechas mínimas para fecha de nacimiento (mayores de 2 años)
    const dobFields = document.querySelectorAll('input[type="date"][id*="dob"]');
    const today = new Date();
    const minDate = new Date(today.getFullYear() - 2, today.getMonth(), today.getDate());
    
    dobFields.forEach(field => {
        field.max = minDate.toISOString().split('T')[0];
        
        // Establecer un valor por defecto para adultos (30 años)
        const defaultDob = new Date(today.getFullYear() - 30, today.getMonth(), today.getDate());
        field.value = defaultDob.toISOString().split('T')[0];
    });
    
    // Formatear números de documento (solo números)
    const docNumberFields = document.querySelectorAll('input[id*="doc-number"]');
    docNumberFields.forEach(field => {
        field.addEventListener('input', function() {
            this.value = this.value.replace(/[^\d]/g, '');
        });
    });
    
    // Formatear números de teléfono
    const phoneFields = document.querySelectorAll('input[type="tel"]');
    phoneFields.forEach(field => {
        field.addEventListener('input', function() {
            // Permitir solo números, espacios, +, ( y )
            this.value = this.value.replace(/[^\d\s\+\(\)\-]/g, '');
        });
    });
});
// Al enviar el formulario, guardar información de pasajeros para usarla en selección de asientos
if (passengerForm) {
    passengerForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validar formulario
        if (validatePassengerForm()) {
            // Guardar información de pasajeros
            const passengers = [
                {
                    name: document.getElementById('passenger1-firstname').value + ' ' + document.getElementById('passenger1-lastname').value,
                    docType: document.getElementById('passenger1-doc-type').value,
                    docNumber: document.getElementById('passenger1-doc-number').value
                },
                {
                    name: document.getElementById('passenger2-firstname').value + ' ' + document.getElementById('passenger2-lastname').value,
                    docType: document.getElementById('passenger2-doc-type').value,
                    docNumber: document.getElementById('passenger2-doc-number').value
                }
            ];
            
            localStorage.setItem('passengers', JSON.stringify(passengers));
            
            // Redirigir a la página de selección de asientos
            window.location.href = 'seleccion-asientos.html';
        }
    });
}