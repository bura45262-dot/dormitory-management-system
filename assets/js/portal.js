// BDU Dormitory Management System - Shared Portal Script

function escHtml(str) {
  const div = document.createElement('div');
  div.textContent = str == null ? '' : String(str);
  return div.innerHTML;
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  if (isNaN(d.getTime())) return escHtml(dateStr);
  return d.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function showToast(message, type = 'success') {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.className = `toast show toast-${type}`;
  clearTimeout(toast._timer);
  toast._timer = setTimeout(() => {
    toast.classList.remove('show');
  }, 3200);
}

function setupSidebarDrawer() {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  if (!toggle || !sidebar) return;

  const closeDrawer = () => {
    sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
  };

  toggle.addEventListener('click', () => {
    const isOpen = sidebar.classList.toggle('open');
    if (backdrop) backdrop.classList.toggle('open', isOpen);
  });

  if (backdrop) {
    backdrop.addEventListener('click', closeDrawer);
  }

  sidebar.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', () => {
      if (window.innerWidth <= 900) closeDrawer();
    });
  });
}

function updateHeaderUser(user) {
  const nameEl = document.getElementById('headerUserName');
  const roleEl = document.getElementById('headerUserRole');
  const avatarEl = document.getElementById('headerUserAvatar');
  const name = user.name || user.username || 'User';

  if (nameEl) nameEl.textContent = name;
  if (roleEl) roleEl.textContent = user.role || '';
  if (avatarEl) {
    if (user.profile_picture && user.profile_picture !== 'default.png') {
      avatarEl.innerHTML = `<img src="../../uploads/profile_pictures/${escHtml(user.profile_picture)}" alt="${escHtml(name)}" onerror="this.parentElement.textContent='${escHtml(name.charAt(0).toUpperCase())}'">`;
    } else {
      avatarEl.textContent = name.charAt(0).toUpperCase();
    }
  }
}

async function initPortal(expectedRole) {
  setupSidebarDrawer();

  const roleHome = {
    admin: '../admin/admin_dashboard.html',
    staff: '../staff/staff_dashboard.html',
    student: '../student/student_dashboard.html'
  };

  try {
    const res = await fetch('../../php/auth.php?action=me', { cache: 'no-store' });
    if (res.status === 401) {
      window.location.href = '../login.html';
      return null;
    }
    const data = await res.json();
    if (!data.authenticated || !data.user) {
      window.location.href = '../login.html';
      return null;
    }
    if (expectedRole && data.user.role !== expectedRole) {
      window.location.href = roleHome[data.user.role] || '../login.html';
      return null;
    }
    updateHeaderUser(data.user);
    return data.user;
  } catch (err) {
    return null;
  }
}
