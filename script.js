// ============================================
// EASTCSO Web Portal - Main JavaScript
// ============================================

// DOM Elements
const hamburger = document.querySelector('.hamburger');
const navMenu = document.querySelector('.nav-menu');
const themeToggle = document.querySelector('.theme-toggle');
const backToTop = document.getElementById('backToTop');

// ============================================
// HAMBURGER MENU
// ============================================
function initHamburger() {
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });

        // Close menu when clicking a nav link
        document.querySelectorAll('.nav-menu a').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            });
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!hamburger.contains(e.target) && !navMenu.contains(e.target)) {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            }
        });
    }
}

// ============================================
// DARK/LIGHT MODE
// ============================================
function initTheme() {
    // Check for saved theme preference
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
        document.body.classList.add('dark-mode');
        if (themeToggle) themeToggle.textContent = '☀️';
    }

    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            themeToggle.textContent = isDark ? '☀️' : '🌙';
        });
    }
}

// ============================================
// ACTIVE NAV LINK
// ============================================
function initActiveNav() {
    const currentPage = window.location.pathname.split('/').pop() || 'index.html';
    document.querySelectorAll('.nav-menu a').forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPage || (currentPage === '' && href === 'index.html')) {
            link.classList.add('active');
        }
    });
}

// ============================================
// BACK TO TOP
// ============================================
function initBackToTop() {
    window.addEventListener('scroll', () => {
        if (window.scrollY > 300) {
            backToTop?.classList.add('visible');
        } else {
            backToTop?.classList.remove('visible');
        }
    });

    backToTop?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ============================================
// FORM VALIDATION
// ============================================
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validateRequired(fields) {
    let isValid = true;
    fields.forEach(field => {
        const input = document.getElementById(field);
        if (input && !input.value.trim()) {
            input.style.borderColor = '#dc3545';
            isValid = false;
        } else if (input) {
            input.style.borderColor = '';
        }
    });
    return isValid;
}

// ============================================
// CSRF TOKEN
// ============================================
let csrfToken = '';
let csrfPromise = null;

async function fetchCsrfToken() {
    if (csrfToken) return csrfToken;
    if (csrfPromise) return csrfPromise;
    csrfPromise = fetch('php/csrf.php')
        .then(res => res.json())
        .then(data => {
            if (data.csrf_token) {
                csrfToken = data.csrf_token;
            }
            return csrfToken;
        })
        .catch(() => {
            csrfPromise = null;
            return '';
        });
    return csrfPromise;
}

// ============================================
// AJAX HELPER
// ============================================
async function fetchData(url, method = 'GET', data = null) {
    const options = {
        method,
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    };

    if (data) {
        const params = new URLSearchParams(data);
        if (method === 'POST') {
            const token = await fetchCsrfToken();
            if (token) params.append('csrf_token', token);
        }
        options.body = params;
    }

    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error('Fetch error:', error);
        return { status: 'error', message: 'Network error' };
    }
}

function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    const container = document.querySelector('.container') || document.querySelector('main');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
        
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            setTimeout(() => alertDiv.remove(), 300);
        }, 4000);
    }
}

// ============================================
// ANIMATIONS ON SCROLL
// ============================================
function initScrollAnimations() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.card, .service-card, .sidebar-widget').forEach(el => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(20px)';
        el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
        observer.observe(el);
    });
}

// ============================================
// INITIALIZE
// ============================================
document.addEventListener('DOMContentLoaded', () => {
    initHamburger();
    initTheme();
    initActiveNav();
    initBackToTop();
    initScrollAnimations();
});

// ============================================
// SHARED UTILITIES FOR PAGES
// ============================================
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function updateStudentNav() {
    fetchCsrfToken().then(token => {
        const formData = new URLSearchParams();
        if (token) formData.append('csrf_token', token);
        fetch('php/crud.php?action=checkStudentAuth', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                const link = document.getElementById('studentNavLink');
                if (link) {
                    if (data && data.status === 'success') {
                        link.textContent = 'My Dashboard';
                        link.href = 'student/dashboard.php';
                    } else {
                        link.textContent = 'Student Login';
                        link.href = 'student-login.html';
                    }
                }
            }).catch(() => {});
    });
}

function showAlertInDiv(container, message, type) {
    if (container) {
        container.innerHTML = `<div class="alert alert-${type}">${escapeHtml(message)}</div>`;
    }
}
