/**
 * Sistema de notificaciones moderno y elegante
 * Reemplaza alert() y console.log con notificaciones visuales profesionales
 * Sin emojis, con iconos SVG
 */

class NotificationSystem {
  constructor() {
    this.container = null;
    this.initContainer();
  }

  initContainer() {
    // Crear contenedor si no existe
    if (!document.getElementById('notification-container')) {
      const container = document.createElement('div');
      container.id = 'notification-container';
      container.setAttribute('role', 'region');
      container.setAttribute('aria-live', 'polite');
      container.setAttribute('aria-atomic', 'true');
      document.body.appendChild(container);
    }
    this.container = document.getElementById('notification-container');
  }

  /**
   * SVG Icons (inline)
   */
  getIcon(type) {
    const icons = {
      success: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4L12 14.01l-3-3"/>
      </svg>`,
      error: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
      </svg>`,
      warning: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3.05h16.94a2 2 0 0 0 1.71-3.05L13.71 3.86a2 2 0 0 0-3.42 0z"/>
        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
      </svg>`,
      info: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
      </svg>`,
      loading: `<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" class="notify-spinner">
        <circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 10 10"/>
      </svg>`
    };
    return icons[type] || icons.info;
  }

  /**
   * Crear elemento notificación
   */
  createNotificationElement(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.setAttribute('role', 'alert');

    const colors = {
      success: '#10b981',
      error: '#ef4444',
      warning: '#f59e0b',
      info: '#3b82f6',
      loading: '#3b82f6'
    };

    const borderColor = colors[type] || colors.info;

    notification.innerHTML = `
      <div class="notification-icon" style="color: ${borderColor}">
        ${this.getIcon(type)}
      </div>
      <div class="notification-content">
        <p class="notification-message">${message}</p>
      </div>
      <button class="notification-close" aria-label="Cerrar notificaci\u00f3n">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2">
          <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
        </svg>
      </button>
    `;

    // Evento cerrar
    notification.querySelector('.notification-close').addEventListener('click', () => {
      notification.classList.add('notification-exit');
      setTimeout(() => notification.remove(), 300);
    });

    return notification;
  }

  /**
   * Mostrar notificación
   */
  show(message, type = 'info', duration = 5000) {
    const notification = this.createNotificationElement(message, type);
    this.container.appendChild(notification);

    // Trigger animation entrada
    requestAnimationFrame(() => {
      notification.classList.add('notification-enter');
    });

    // Auto-cerrar si duration > 0
    if (duration > 0 && type !== 'loading') {
      setTimeout(() => {
        if (notification.parentElement) {
          notification.classList.add('notification-exit');
          setTimeout(() => notification.remove(), 300);
        }
      }, duration);
    }

    return notification;
  }

  success(message, duration = 4000) {
    return this.show(message, 'success', duration);
  }

  error(message, duration = 5000) {
    return this.show(message, 'error', duration);
  }

  warning(message, duration = 4000) {
    return this.show(message, 'warning', duration);
  }

  info(message, duration = 4000) {
    return this.show(message, 'info', duration);
  }

  loading(message) {
    return this.show(message, 'loading', 0);
  }

  /**
   * Cerrar notificación específica
   */
  close(notification) {
    if (notification && notification.parentElement) {
      notification.classList.add('notification-exit');
      setTimeout(() => notification.remove(), 300);
    }
  }

  /**
   * Limpiar todas las notificaciones
   */
  clearAll() {
    const notifications = this.container.querySelectorAll('.notification');
    notifications.forEach(notif => {
      notif.classList.add('notification-exit');
      setTimeout(() => notif.remove(), 300);
    });
  }

  confirm(message, options = {}) {
    const {
      title = 'Confirmar acción',
      confirmText = 'Confirmar',
      cancelText = 'Cancelar',
      type = 'warning'
    } = options;

    return new Promise((resolve) => {
      const overlay = document.createElement('div');
      overlay.className = 'notify-dialog-overlay';

      const iconColor = type === 'danger' ? '#ef4444' : '#f59e0b';
      const buttonClass = type === 'danger' ? 'notify-dialog-confirm danger' : 'notify-dialog-confirm';

      overlay.innerHTML = `
        <div class="notify-dialog" role="dialog" aria-modal="true" aria-label="${title}">
          <div class="notify-dialog-icon" style="color:${iconColor}">
            ${this.getIcon(type === 'danger' ? 'error' : 'warning')}
          </div>
          <h3 class="notify-dialog-title">${title}</h3>
          <p class="notify-dialog-message">${message}</p>
          <div class="notify-dialog-actions">
            <button class="notify-dialog-cancel">${cancelText}</button>
            <button class="${buttonClass}">${confirmText}</button>
          </div>
        </div>
      `;

      const close = (result) => {
        overlay.classList.add('out');
        setTimeout(() => {
          overlay.remove();
          resolve(result);
        }, 180);
      };

      overlay.addEventListener('click', (event) => {
        if (event.target === overlay) close(false);
      });

      const cancelBtn = overlay.querySelector('.notify-dialog-cancel');
      const confirmBtn = overlay.querySelector('.notify-dialog-confirm');
      if (cancelBtn) cancelBtn.addEventListener('click', () => close(false));
      if (confirmBtn) confirmBtn.addEventListener('click', () => close(true));

      document.body.appendChild(overlay);
      requestAnimationFrame(() => overlay.classList.add('in'));
    });
  }
}

// Instancia global
const Notify = new NotificationSystem();

// Compatibilidad con código existente
window.Notify = Notify;
window.showToast = (message, type = 'success') => {
  const map = {
    success: 'success',
    error: 'error',
    warning: 'warning',
    info: 'info'
  };
  return Notify.show(message, map[type] || 'info');
};
