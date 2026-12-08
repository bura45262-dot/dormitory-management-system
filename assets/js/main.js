// BDU Dormitory Management System - Main JS

// Sidebar Toggle
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }

  // Close sidebar on outside click (mobile)
  document.addEventListener('click', (e) => {
    if (window.innerWidth <= 768) {
      if (sidebar && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    }
  });
});

// Password Toggle
function togglePassword(fieldId) {
  const field = document.getElementById(fieldId);
  const icon = document.getElementById(fieldId + 'Icon');
  if (field.type === 'password') {
    field.type = 'text';
    if (icon) icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    field.type = 'password';
    if (icon) icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
}

// Loading State
function setLoading(isLoading, btnId) {
  const btn = document.getElementById(btnId);
  if (!btn) return;
  const text = btn.querySelector('.btn-text');
  const loader = btn.querySelector('.btn-loader');
  if (isLoading) {
    btn.disabled = true;
    if (text) text.classList.add('hidden');
    if (loader) loader.classList.remove('hidden');
  } else {
    btn.disabled = false;
    if (text) text.classList.remove('hidden');
    if (loader) loader.classList.add('hidden');
  }
}

// Show Alert
function showAlert(message, type = 'info', elementId = 'alertBox') {
  const el = document.getElementById(elementId);
  if (!el) return;
  el.textContent = message;
  el.className = `alert alert-${type}`;
  setTimeout(() => el.className = 'alert hidden', 5000);
}

// Clear Errors
function clearErrors() {
  document.querySelectorAll('.field-error').forEach(el => el.textContent = '');
}

// Show Field Error
function showError(fieldName, message) {
  const el = document.getElementById(fieldName + 'Error');
  if (el) el.textContent = message;
}

// Email Validation
function validateEmail(email) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// Escape HTML
function escHtml(str) {
  const div = document.createElement('div');
  div.textContent = str || '';
  return div.innerHTML;
}

// Format Date
function formatDate(dateStr) {
  if (!dateStr) return '-';
  const d = new Date(dateStr);
  return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

// Format Currency
function formatCurrency(amount) {
  return 'ETB ' + parseFloat(amount).toFixed(2);
}

// Confirm Action
function confirmAction(message) {
  return confirm(message);
}

// Close Modal
function closeModal(modalId = 'modal') {
  const modal = document.getElementById(modalId);
  if (modal) modal.classList.add('hidden');
}

// Open Modal
function openModal(modalId = 'modal') {
  const modal = document.getElementById(modalId);
  if (modal) modal.classList.remove('hidden');
}

// Debounce Function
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

// Check Session
async function checkSession() {
  try {
    const res = await fetch('../php/auth.php');
    if (!res.ok) window.location.href = '../html/login.html';
  } catch (e) {
    console.error('Session check failed:', e);
  }
}

// Logout
function logout() {
  if (confirm('Are you sure you want to logout?')) {
    window.location.href = '../../logout.php';
  }
}

console.log('BDU DMS - System Ready');
