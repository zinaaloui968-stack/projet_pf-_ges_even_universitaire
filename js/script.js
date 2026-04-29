// script.js - JavaScript complet pour UniEvents

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('UniEvents - Application chargée');
    
    // Initialiser toutes les fonctionnalités
    initTooltips();
    initModals();
    initFormValidation();
    initConfirmationDialogs();
    initSearchAndFilters();
    initResponsiveMenu();
    initNotifications();
    initDatePickers();
    initFileUploads();
    initCountdownTimers();
    initInfiniteScroll();
    
    // Charger les notifications si l'utilisateur est connecté
    if (window.isLoggedIn) {
        loadNotifications();
    }
});

// ==================== TOOLTIPS ====================
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = e.target.getAttribute('data-tooltip');
    tooltip.style.position = 'absolute';
    tooltip.style.background = '#1f2937';
    tooltip.style.color = 'white';
    tooltip.style.padding = '0.5rem';
    tooltip.style.borderRadius = '0.25rem';
    tooltip.style.fontSize = '0.75rem';
    tooltip.style.zIndex = '1000';
    tooltip.style.whiteSpace = 'nowrap';
    
    const rect = e.target.getBoundingClientRect();
    tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
    tooltip.style.left = (rect.left + (rect.width - tooltip.offsetWidth) / 2) + 'px';
    
    document.body.appendChild(tooltip);
    e.target._tooltip = tooltip;
}

function hideTooltip(e) {
    if (e.target._tooltip) {
        e.target._tooltip.remove();
        e.target._tooltip = null;
    }
}

// ==================== MODALS ====================
function initModals() {
    // Créer la structure modale si elle n'existe pas
    if (!document.querySelector('.modal-overlay')) {
        const modalHTML = `
            <div class="modal-overlay" style="display:none;">
                <div class="modal-container">
                    <div class="modal-header">
                        <h3 class="modal-title"></h3>
                        <button class="modal-close-btn">&times;</button>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <button class="btn-secondary modal-cancel">Annuler</button>
                        <button class="btn-primary modal-confirm">Confirmer</button>
                    </div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
    
    const modal = document.querySelector('.modal-overlay');
    const closeBtn = document.querySelector('.modal-close-btn');
    const cancelBtn = document.querySelector('.modal-cancel');
    
    if (closeBtn) {
        closeBtn.addEventListener('click', () => closeModal());
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => closeModal());
    }
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
}

function openModal(options) {
    const modal = document.querySelector('.modal-overlay');
    const title = modal.querySelector('.modal-title');
    const body = modal.querySelector('.modal-body');
    const confirmBtn = modal.querySelector('.modal-confirm');
    
    title.textContent = options.title || 'Confirmation';
    body.innerHTML = options.message || 'Êtes-vous sûr ?';
    
    if (options.onConfirm) {
        const newConfirm = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newConfirm, confirmBtn);
        newConfirm.addEventListener('click', () => {
            options.onConfirm();
            closeModal();
        });
    }
    
    modal.style.display = 'flex';
}

function closeModal() {
    const modal = document.querySelector('.modal-overlay');
    if (modal) modal.style.display = 'none';
}

// ==================== FORM VALIDATION ====================
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', validateForm);
    });
}

function validateForm(e) {
    const form = e.target;
    let isValid = true;
    
    // Validation des champs requis
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'Ce champ est requis');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    // Validation email
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Email invalide');
            isValid = false;
        }
    });
    
    // Validation mot de passe
    const passwordFields = form.querySelectorAll('input[type="password"]');
    if (passwordFields.length >= 2) {
        const password = passwordFields[0].value;
        const confirm = passwordFields[1].value;
        if (password !== confirm) {
            showFieldError(passwordFields[1], 'Les mots de passe ne correspondent pas');
            isValid = false;
        }
    }
    
    // Validation date
    const dateFields = form.querySelectorAll('input[type="datetime-local"]');
    dateFields.forEach(field => {
        if (field.value && new Date(field.value) <= new Date()) {
            showFieldError(field, 'La date doit être dans le futur');
            isValid = false;
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        scrollToFirstError(form);
    }
}

function isValidEmail(email) {
    const re = /^[^\s@]+@([^\s@.,]+\.)+[^\s@.,]{2,}$/;
    return re.test(email);
}

function showFieldError(field, message) {
    field.classList.add('error');
    let errorDiv = field.parentNode.querySelector('.field-error');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        field.parentNode.appendChild(errorDiv);
    }
    errorDiv.textContent = message;
    errorDiv.style.color = '#ef4444';
    errorDiv.style.fontSize = '0.75rem';
    errorDiv.style.marginTop = '0.25rem';
}

function clearFieldError(field) {
    field.classList.remove('error');
    const errorDiv = field.parentNode.querySelector('.field-error');
    if (errorDiv) errorDiv.remove();
}

function scrollToFirstError(form) {
    const firstError = form.querySelector('.error');
    if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstError.focus();
    }
}

// ==================== CONFIRMATION DIALOGS ====================
function initConfirmationDialogs() {
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const message = btn.getAttribute('data-confirm') || 'Êtes-vous sûr ?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

// ==================== SEARCH AND FILTERS ====================
function initSearchAndFilters() {
    const searchInput = document.getElementById('search-input');
    const filterSelects = document.querySelectorAll('.filter-select');
    
    if (searchInput) {
        searchInput.addEventListener('input', debounce(applyFilters, 300));
    }
    
    filterSelects.forEach(select => {
        select.addEventListener('change', applyFilters);
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function applyFilters() {
    const searchTerm = document.getElementById('search-input')?.value.toLowerCase() || '';
    const category = document.getElementById('category-filter')?.value || '';
    const date = document.getElementById('date-filter')?.value || '';
    
    let url = window.location.pathname + '?';
    if (searchTerm) url += `search=${encodeURIComponent(searchTerm)}&`;
    if (category) url += `categorie=${encodeURIComponent(category)}&`;
    if (date) url += `date=${date}&`;
    
    window.location.href = url;
}

// ==================== RESPONSIVE MENU ====================
function initResponsiveMenu() {
    const menuToggle = document.getElementById('menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            navLinks.classList.toggle('show');
        });
    }
}

// ==================== NOTIFICATIONS ====================
function initNotifications() {
    // Marquer les notifications comme lues
    const notificationItems = document.querySelectorAll('.notification-item');
    notificationItems.forEach(item => {
        item.addEventListener('click', () => {
            const id = item.getAttribute('data-id');
            if (id) markAsRead(id);
        });
    });
}

function loadNotifications() {
    fetch('/api/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.notifications && data.notifications.length > 0) {
                updateNotificationBadge(data.unread_count);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        if (count > 0) {
            badge.textContent = count > 9 ? '9+' : count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

function markAsRead(notificationId) {
    fetch('/api/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const item = document.querySelector(`.notification-item[data-id="${notificationId}"]`);
            if (item) item.classList.remove('unread');
        }
    })
    .catch(error => console.error('Erreur:', error));
}

// ==================== DATE PICKERS ====================
function initDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="datetime-local"]');
    dateInputs.forEach(input => {
        // Définir la date minimale à aujourd'hui
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const hours = String(today.getHours()).padStart(2, '0');
        const minutes = String(today.getMinutes()).padStart(2, '0');
        input.min = `${yyyy}-${mm}-${dd}T${hours}:${minutes}`;
    });
}

// ==================== FILE UPLOADS ====================
function initFileUploads() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', (e) => {
            const fileName = e.target.files[0]?.name;
            const fileNameDisplay = input.parentNode.querySelector('.file-name');
            if (fileNameDisplay) {
                fileNameDisplay.textContent = fileName || 'Aucun fichier choisi';
            }
        });
    });
}

// ==================== COUNTDOWN TIMERS ====================
function initCountdownTimers() {
    const countdownElements = document.querySelectorAll('[data-countdown]');
    countdownElements.forEach(element => {
        const targetDate = new Date(element.getAttribute('data-countdown')).getTime();
        updateCountdown(element, targetDate);
        setInterval(() => updateCountdown(element, targetDate), 1000);
    });
}

function updateCountdown(element, targetDate) {
    const now = new Date().getTime();
    const distance = targetDate - now;
    
    if (distance < 0) {
        element.innerHTML = 'Événement passé';
        return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    element.innerHTML = `${days}j ${hours}h ${minutes}m ${seconds}s`;
}

// ==================== INFINITE SCROLL ====================
function initInfiniteScroll() {
    let loading = false;
    let page = 2;
    const container = document.querySelector('.infinite-scroll-container');
    
    if (!container) return;
    
    window.addEventListener('scroll', () => {
        if (loading) return;
        
        const scrollPosition = window.innerHeight + window.scrollY;
        const threshold = document.body.offsetHeight - 500;
        
        if (scrollPosition >= threshold) {
            loadMoreContent();
        }
    });
}

function loadMoreContent() {
    loading = true;
    const spinner = document.querySelector('.loading-spinner');
    if (spinner) spinner.style.display = 'block';
    
    // Simuler le chargement (à remplacer par un appel API réel)
    setTimeout(() => {
        if (spinner) spinner.style.display = 'none';
        loading = false;
    }, 1000);
}

// ==================== AUTO-SAVE FORM ====================
function initAutoSave() {
    const forms = document.querySelectorAll('[data-autosave]');
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            const key = `${form.id}_${input.name}`;
            const savedValue = localStorage.getItem(key);
            if (savedValue && !input.value) {
                if (input.type === 'checkbox') {
                    input.checked = savedValue === 'true';
                } else {
                    input.value = savedValue;
                }
            }
            
            input.addEventListener('input', debounce(() => {
                const value = input.type === 'checkbox' ? input.checked : input.value;
                localStorage.setItem(key, value);
            }, 500));
        });
    });
}

// ==================== DARK MODE TOGGLE ====================
function initDarkMode() {
    const darkModeToggle = document.getElementById('dark-mode-toggle');
    const isDarkMode = localStorage.getItem('darkMode') === 'true';
    
    if (isDarkMode) {
        document.body.classList.add('dark-mode');
    }
    
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        });
    }
}

// ==================== UTILITY FUNCTIONS ====================
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <span>${message}</span>
        <button class="toast-close">&times;</button>
    `;
    
    toastContainer.appendChild(toast);
    
    const closeBtn = toast.querySelector('.toast-close');
    closeBtn.addEventListener('click', () => toast.remove());
    
    setTimeout(() => toast.remove(), 5000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
    `;
    document.body.appendChild(container);
    return container;
}

function formatDate(date) {
    const d = new Date(date);
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return d.toLocaleDateString('fr-FR', options);
}

function formatRelativeDate(date) {
    const now = new Date();
    const diff = now - new Date(date);
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);
    
    if (minutes < 1) return 'À l\'instant';
    if (minutes < 60) return `Il y a ${minutes} minute${minutes > 1 ? 's' : ''}`;
    if (hours < 24) return `Il y a ${hours} heure${hours > 1 ? 's' : ''}`;
    if (days < 7) return `Il y a ${days} jour${days > 1 ? 's' : ''}`;
    
    return formatDate(date);
}
// script.js - JavaScript complet pour UniEvents

// Attendre que le DOM soit chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('UniEvents - Application chargée');
    
    // Initialiser toutes les fonctionnalités
    initTooltips();
    initModals();
    initFormValidation();
    initConfirmationDialogs();
    initSearchAndFilters();
    initResponsiveMenu();
    initNotifications();
    initDatePickers();
    initFileUploads();
    initCountdownTimers();
    initInfiniteScroll();
    
    // Charger les notifications si l'utilisateur est connecté
    if (window.isLoggedIn) {
        loadNotifications();
    }
});

// ==================== TOOLTIPS ====================
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = e.target.getAttribute('data-tooltip');
    tooltip.style.position = 'absolute';
    tooltip.style.background = '#1f2937';
    tooltip.style.color = 'white';
    tooltip.style.padding = '0.5rem';
    tooltip.style.borderRadius = '0.25rem';
    tooltip.style.fontSize = '0.75rem';
    tooltip.style.zIndex = '1000';
    tooltip.style.whiteSpace = 'nowrap';
    
    const rect = e.target.getBoundingClientRect();
    tooltip.style.top = (rect.top - tooltip.offsetHeight - 5) + 'px';
    tooltip.style.left = (rect.left + (rect.width - tooltip.offsetWidth) / 2) + 'px';
    
    document.body.appendChild(tooltip);
    e.target._tooltip = tooltip;
}

function hideTooltip(e) {
    if (e.target._tooltip) {
        e.target._tooltip.remove();
        e.target._tooltip = null;
    }
}

// ==================== MODALS ====================
function initModals() {
    // Créer la structure modale si elle n'existe pas
    if (!document.querySelector('.modal-overlay')) {
        const modalHTML = `
            <div class="modal-overlay" style="display:none;">
                <div class="modal-container">
                    <div class="modal-header">
                        <h3 class="modal-title"></h3>
                        <button class="modal-close-btn">&times;</button>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer">
                        <button class="btn-secondary modal-cancel">Annuler</button>
                        <button class="btn-primary modal-confirm">Confirmer</button>
                    </div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHTML);
    }
    
    const modal = document.querySelector('.modal-overlay');
    const closeBtn = document.querySelector('.modal-close-btn');
    const cancelBtn = document.querySelector('.modal-cancel');
    
    if (closeBtn) {
        closeBtn.addEventListener('click', () => closeModal());
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => closeModal());
    }
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
}

function openModal(options) {
    const modal = document.querySelector('.modal-overlay');
    const title = modal.querySelector('.modal-title');
    const body = modal.querySelector('.modal-body');
    const confirmBtn = modal.querySelector('.modal-confirm');
    
    title.textContent = options.title || 'Confirmation';
    body.innerHTML = options.message || 'Êtes-vous sûr ?';
    
    if (options.onConfirm) {
        const newConfirm = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newConfirm, confirmBtn);
        newConfirm.addEventListener('click', () => {
            options.onConfirm();
            closeModal();
        });
    }
    
    modal.style.display = 'flex';
}

function closeModal() {
    const modal = document.querySelector('.modal-overlay');
    if (modal) modal.style.display = 'none';
}

// ==================== FORM VALIDATION ====================
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', validateForm);
    });
}

function validateForm(e) {
    const form = e.target;
    let isValid = true;
    
    // Validation des champs requis
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'Ce champ est requis');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    // Validation email
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Email invalide');
            isValid = false;
        }
    });
    
    // Validation mot de passe
    const passwordFields = form.querySelectorAll('input[type="password"]');
    if (passwordFields.length >= 2) {
        const password = passwordFields[0].value;
        const confirm = passwordFields[1].value;
        if (password !== confirm) {
            showFieldError(passwordFields[1], 'Les mots de passe ne correspondent pas');
            isValid = false;
        }
    }
    
    // Validation date
    const dateFields = form.querySelectorAll('input[type="datetime-local"]');
    dateFields.forEach(field => {
        if (field.value && new Date(field.value) <= new Date()) {
            showFieldError(field, 'La date doit être dans le futur');
            isValid = false;
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        scrollToFirstError(form);
    }
}

function isValidEmail(email) {
    const re = /^[^\s@]+@([^\s@.,]+\.)+[^\s@.,]{2,}$/;
    return re.test(email);
}

function showFieldError(field, message) {
    field.classList.add('error');
    let errorDiv = field.parentNode.querySelector('.field-error');
    if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        field.parentNode.appendChild(errorDiv);
    }
    errorDiv.textContent = message;
    errorDiv.style.color = '#ef4444';
    errorDiv.style.fontSize = '0.75rem';
    errorDiv.style.marginTop = '0.25rem';
}

function clearFieldError(field) {
    field.classList.remove('error');
    const errorDiv = field.parentNode.querySelector('.field-error');
    if (errorDiv) errorDiv.remove();
}

function scrollToFirstError(form) {
    const firstError = form.querySelector('.error');
    if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstError.focus();
    }
}

// ==================== CONFIRMATION DIALOGS ====================
function initConfirmationDialogs() {
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    confirmButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const message = btn.getAttribute('data-confirm') || 'Êtes-vous sûr ?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

// ==================== SEARCH AND FILTERS ====================
function initSearchAndFilters() {
    const searchInput = document.getElementById('search-input');
    const filterSelects = document.querySelectorAll('.filter-select');
    
    if (searchInput) {
        searchInput.addEventListener('input', debounce(applyFilters, 300));
    }
    
    filterSelects.forEach(select => {
        select.addEventListener('change', applyFilters);
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function applyFilters() {
    const searchTerm = document.getElementById('search-input')?.value.toLowerCase() || '';
    const category = document.getElementById('category-filter')?.value || '';
    const date = document.getElementById('date-filter')?.value || '';
    
    let url = window.location.pathname + '?';
    if (searchTerm) url += `search=${encodeURIComponent(searchTerm)}&`;
    if (category) url += `categorie=${encodeURIComponent(category)}&`;
    if (date) url += `date=${date}&`;
    
    window.location.href = url;
}

// ==================== RESPONSIVE MENU ====================
function initResponsiveMenu() {
    const menuToggle = document.getElementById('menu-toggle');
    const navLinks = document.querySelector('.nav-links');
    
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            navLinks.classList.toggle('show');
        });
    }
}

// ==================== NOTIFICATIONS ====================
function initNotifications() {
    // Marquer les notifications comme lues
    const notificationItems = document.querySelectorAll('.notification-item');
    notificationItems.forEach(item => {
        item.addEventListener('click', () => {
            const id = item.getAttribute('data-id');
            if (id) markAsRead(id);
        });
    });
}

function loadNotifications() {
    fetch('/api/get_notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.notifications && data.notifications.length > 0) {
                updateNotificationBadge(data.unread_count);
            }
        })
        .catch(error => console.error('Erreur:', error));
}

function updateNotificationBadge(count) {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        if (count > 0) {
            badge.textContent = count > 9 ? '9+' : count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
    }
}

function markAsRead(notificationId) {
    fetch('/api/mark_notification_read.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: notificationId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const item = document.querySelector(`.notification-item[data-id="${notificationId}"]`);
            if (item) item.classList.remove('unread');
        }
    })
    .catch(error => console.error('Erreur:', error));
}

// ==================== DATE PICKERS ====================
function initDatePickers() {
    const dateInputs = document.querySelectorAll('input[type="datetime-local"]');
    dateInputs.forEach(input => {
        // Définir la date minimale à aujourd'hui
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const hours = String(today.getHours()).padStart(2, '0');
        const minutes = String(today.getMinutes()).padStart(2, '0');
        input.min = `${yyyy}-${mm}-${dd}T${hours}:${minutes}`;
    });
}

// ==================== FILE UPLOADS ====================
function initFileUploads() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(input => {
        input.addEventListener('change', (e) => {
            const fileName = e.target.files[0]?.name;
            const fileNameDisplay = input.parentNode.querySelector('.file-name');
            if (fileNameDisplay) {
                fileNameDisplay.textContent = fileName || 'Aucun fichier choisi';
            }
        });
    });
}

// ==================== COUNTDOWN TIMERS ====================
function initCountdownTimers() {
    const countdownElements = document.querySelectorAll('[data-countdown]');
    countdownElements.forEach(element => {
        const targetDate = new Date(element.getAttribute('data-countdown')).getTime();
        updateCountdown(element, targetDate);
        setInterval(() => updateCountdown(element, targetDate), 1000);
    });
}

function updateCountdown(element, targetDate) {
    const now = new Date().getTime();
    const distance = targetDate - now;
    
    if (distance < 0) {
        element.innerHTML = 'Événement passé';
        return;
    }
    
    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
    
    element.innerHTML = `${days}j ${hours}h ${minutes}m ${seconds}s`;
}

// ==================== INFINITE SCROLL ====================
function initInfiniteScroll() {
    let loading = false;
    let page = 2;
    const container = document.querySelector('.infinite-scroll-container');
    
    if (!container) return;
    
    window.addEventListener('scroll', () => {
        if (loading) return;
        
        const scrollPosition = window.innerHeight + window.scrollY;
        const threshold = document.body.offsetHeight - 500;
        
        if (scrollPosition >= threshold) {
            loadMoreContent();
        }
    });
}

function loadMoreContent() {
    loading = true;
    const spinner = document.querySelector('.loading-spinner');
    if (spinner) spinner.style.display = 'block';
    
    // Simuler le chargement (à remplacer par un appel API réel)
    setTimeout(() => {
        if (spinner) spinner.style.display = 'none';
        loading = false;
    }, 1000);
}

// ==================== AUTO-SAVE FORM ====================
function initAutoSave() {
    const forms = document.querySelectorAll('[data-autosave]');
    forms.forEach(form => {
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            const key = `${form.id}_${input.name}`;
            const savedValue = localStorage.getItem(key);
            if (savedValue && !input.value) {
                if (input.type === 'checkbox') {
                    input.checked = savedValue === 'true';
                } else {
                    input.value = savedValue;
                }
            }
            
            input.addEventListener('input', debounce(() => {
                const value = input.type === 'checkbox' ? input.checked : input.value;
                localStorage.setItem(key, value);
            }, 500));
        });
    });
}

// ==================== DARK MODE TOGGLE ====================
function initDarkMode() {
    const darkModeToggle = document.getElementById('dark-mode-toggle');
    const isDarkMode = localStorage.getItem('darkMode') === 'true';
    
    if (isDarkMode) {
        document.body.classList.add('dark-mode');
    }
    
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('darkMode', document.body.classList.contains('dark-mode'));
        });
    }
}

// ==================== UTILITY FUNCTIONS ====================
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <span>${message}</span>
        <button class="toast-close">&times;</button>
    `;
    
    toastContainer.appendChild(toast);
    
    const closeBtn = toast.querySelector('.toast-close');
    closeBtn.addEventListener('click', () => toast.remove());
    
    setTimeout(() => toast.remove(), 5000);
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = `
        position: fixed;
        bottom: 20px;
        right: 20px;
        z-index: 9999;
    `;
    document.body.appendChild(container);
    return container;
}

function formatDate(date) {
    const d = new Date(date);
    const options = { 
        weekday: 'long', 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    };
    return d.toLocaleDateString('fr-FR', options);
}

function formatRelativeDate(date) {
    const now = new Date();
    const diff = now - new Date(date);
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);
    
    if (minutes < 1) return 'À l\'instant';
    if (minutes < 60) return `Il y a ${minutes} minute${minutes > 1 ? 's' : ''}`;
    if (hours < 24) return `Il y a ${hours} heure${hours > 1 ? 's' : ''}`;
    if (days < 7) return `Il y a ${days} jour${days > 1 ? 's' : ''}`;
    
    return formatDate(date);
}

// Exporter les fonctions globales
window.showToast = showToast;
window.formatDate = formatDate;
window.formatRelativeDate = formatRelativeDate;
window.openModal = openModal;
window.closeModal = closeModal;
// Exporter les fonctions globales
window.showToast = showToast;
window.formatDate = formatDate;
window.formatRelativeDate = formatRelativeDate;
window.openModal = openModal;
window.closeModal = closeModal;