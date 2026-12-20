(function () {
  function addWhatsAppSupport() {
    if (!document.body || document.getElementById('gora-whatsapp-support')) return;

    const style = document.createElement('style');
    style.textContent = `
      #gora-whatsapp-support {
        position: fixed;
        right: 20px;
        bottom: calc(20px + env(safe-area-inset-bottom, 0px));
        z-index: 1200;
        display: flex;
        width: 56px;
        height: 56px;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background: #25d366;
        box-shadow: 0 4px 14px rgba(0, 0, 0, .3);
        color: #fff;
        transition: background-color .2s ease, transform .2s ease;
      }
      #gora-whatsapp-support:hover {
        transform: translateY(-2px);
        background: #20bd5a;
      }
      #gora-whatsapp-support:focus-visible {
        outline: 3px solid #fff;
        outline-offset: 3px;
      }
      #gora-whatsapp-support svg {
        width: 32px;
        height: 32px;
        fill: currentColor;
      }
    `;

    const link = document.createElement('a');
    link.id = 'gora-whatsapp-support';
    link.href = 'https://wa.me/573117592209';
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.setAttribute('aria-label', 'Contactar soporte de GORA por WhatsApp');
    link.title = 'Soporte por WhatsApp';
    link.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.52 3.45A11.9 11.9 0 0 0 12.05 0C5.46 0 .1 5.33.1 11.89c0 2.1.55 4.14 1.6 5.95L0 24l6.34-1.65a12 12 0 0 0 5.71 1.45h.01c6.58 0 11.94-5.34 11.95-11.9a11.85 11.85 0 0 0-3.49-8.45ZM12.05 21.8h-.01c-1.77 0-3.51-.48-5.03-1.38l-.36-.21-3.74.97 1-3.63-.24-.37a9.86 9.86 0 0 1-1.52-5.27c0-5.45 4.46-9.88 9.95-9.88a9.85 9.85 0 0 1 7.02 2.9 9.83 9.83 0 0 1 2.91 7c0 5.45-4.46 9.87-9.98 9.87Z"/><path d="M17.51 14.39c-.3-.15-1.77-.87-2.05-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.95 1.17-.17.2-.35.22-.65.08-.3-.15-1.27-.47-2.41-1.49-.89-.79-1.49-1.77-1.67-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51l-.57-.01c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.88 1.22 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.26.49 1.69.63.71.23 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.42.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35Z"/></svg>';

    document.head.appendChild(style);
    document.body.appendChild(link);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', addWhatsAppSupport, { once: true });
  } else {
    addWhatsAppSupport();
  }
})();
