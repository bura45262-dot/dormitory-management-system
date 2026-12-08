// BDU DMS - Login Handler

document.getElementById('loginForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  clearErrors();
  
  const form = e.target;
  const data = new FormData(form);
  const username = data.get('username').trim();
  const password = data.get('password');
  
  let valid = true;
  if (!username) { showError('username', 'Username is required.'); valid = false; }
  if (!password) { showError('password', 'Password is required.'); valid = false; }
  if (!valid) return;
  
  setLoading(true, 'loginBtn');
  
  try {
    const res = await fetch('../php/login.php', { method: 'POST', body: data });
    const json = await res.json();
    
    if (json.success) {
      showAlert('Welcome, ' + json.name + '! Redirecting...', 'success');
      setTimeout(() => window.location.href = json.redirect, 800);
    } else {
      showAlert(json.message, 'danger');
      setLoading(false, 'loginBtn');
    }
  } catch (err) {
    showAlert('Network error. Please check your connection.', 'danger');
    setLoading(false, 'loginBtn');
  }
});

// Check for logout message
const params = new URLSearchParams(window.location.search);
if (params.get('logout') === '1') {
  showAlert('You have been logged out successfully.', 'info');
}
if (params.get('timeout') === '1') {
  showAlert('Your session has expired. Please login again.', 'warning');
}
