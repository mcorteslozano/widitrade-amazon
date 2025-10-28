(function() {
    'use strict';

    /**
     * Inicializar la funcionalidad de los acordeones
     */
    function initAccordions() {
        // Obtener todos los elementos de los acordeones
        const accordions = document.querySelectorAll('[data-accordion]');

        accordions.forEach(accordion => {
            const toggle = accordion.querySelector('.link-mostrar-mas');

            if (!toggle) return;

            // Establecer los atributos ARIA iniciales
            const accordionId = 'accordion-' + Math.random().toString(36).substr(2, 9);
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-controls', accordionId);

            // Añadir el evento click al botón de mostrar más
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                toggleAccordion(accordion);
            });

            // Añadir soporte para el teclado
            toggle.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggleAccordion(accordion);
                }
            });
        });
    }

    /**
     * Alternar el estado de apertura/cierre del acordeón
     * @param {HTMLElement} accordion - The accordion element to toggle
     */
    function toggleAccordion(accordion) {
        const isActive = accordion.classList.contains('active');
        const toggle = accordion.querySelector('.link-mostrar-mas');

        if (isActive) {
            // Cerrar este acordeón
            closeAccordion(accordion);
        } else {
            // Cerrar todos los otros acordeones (opcional: eliminar esto para permitir múltiples abiertos)
            closeAllAccordions();

            // Abrir este acordeón
            openAccordion(accordion);
        }

        // Actualizar el atributo ARIA
        if (toggle) {
            toggle.setAttribute('aria-expanded', !isActive);
            toggle.setAttribute('aria-label', isActive ? 'Mostrar más' : 'Mostrar menos');
        }
    }

    /**
     * Abrir un acordeón
     * @param {HTMLElement} accordion - The accordion element to open
     */
    function openAccordion(accordion) {
        accordion.classList.add('active');

        // Desplazamiento suave al acordeón si está por debajo de la ventana
        setTimeout(() => {
            const rect = accordion.getBoundingClientRect();
            const isFullyVisible = rect.top >= 0 && rect.bottom <= window.innerHeight;

            if (!isFullyVisible) {
                accordion.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            }
        }, 100);
    }

    /**
     * Cerrar un acordeón
     * @param {HTMLElement} accordion - The accordion element to close
     */
    function closeAccordion(accordion) {
        accordion.classList.remove('active');
    }

    /**
     * Cerrar todos los acordeones
     */
    function closeAllAccordions() {
        const accordions = document.querySelectorAll('[data-accordion].active');
        accordions.forEach(accordion => {
            closeAccordion(accordion);
            const trigger = accordion.querySelector('[data-accordion-trigger]');
            if (trigger) {
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /**
     * Inicializar cuando el DOM esté listo
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAccordions);
    } else {
        initAccordions();
    }

    // Re-inicializar si se añade contenido dinámicamente
    window.reinitAccordions = initAccordions;
})();
