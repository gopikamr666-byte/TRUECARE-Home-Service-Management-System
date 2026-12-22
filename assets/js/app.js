/**
 * TrueCare Interactive Frontend Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
  // Public mobile menu toggle
  const header = document.querySelector('.site-header');
  const navToggle = document.getElementById('navToggle');
  if (header && navToggle) {
    navToggle.addEventListener('click', () => {
      header.classList.toggle('nav-open');
    });
  }

  // Portal sidebar toggle
  const sidebar = document.getElementById('portalSidebar');
  const sidebarToggle = document.getElementById('sidebarToggle');
  if (sidebar && sidebarToggle) {
    sidebarToggle.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 820 && sidebar.classList.contains('open')) {
        if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
          sidebar.classList.remove('open');
        }
      }
    });
  }

  // Dismissible alerts
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      btn.closest('.alert')?.remove();
    });
  });

  // Confirmation modal for forms or links with data-confirm
  const modal = document.getElementById('confirmModal');
  const modalMsg = document.getElementById('confirmModalMessage');
  const modalYes = document.getElementById('confirmModalYes');
  const modalNo = document.getElementById('confirmModalNo');
  let pendingAction = null;

  if (modal && modalMsg && modalYes && modalNo) {
    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-confirm]');
      if (!trigger) return;

      e.preventDefault();
      modalMsg.textContent = trigger.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      modal.classList.add('open');

      if (trigger.tagName === 'A') {
        pendingAction = () => { window.location.href = trigger.href; };
      } else if (trigger.form) {
        pendingAction = () => {
          trigger.removeAttribute('data-confirm');
          if (trigger.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = trigger.name;
            hidden.value = trigger.value || '1';
            trigger.form.appendChild(hidden);
          }
          trigger.form.submit();
        };
      }
    });

    modalYes.addEventListener('click', () => {
      modal.classList.remove('open');
      if (typeof pendingAction === 'function') pendingAction();
      pendingAction = null;
    });

    modalNo.addEventListener('click', () => {
      modal.classList.remove('open');
      pendingAction = null;
    });
  }

  // Loading indicator on submit forms
  document.querySelectorAll('form[data-loading]').forEach((form) => {
    form.addEventListener('submit', () => {
      const btn = form.querySelector('button[type="submit"]');
      if (btn && !btn.hasAttribute('data-confirm')) {
        btn.disabled = true;
        btn.dataset.origText = btn.textContent;
        btn.textContent = 'Processing...';
      }
    });
  });
});
