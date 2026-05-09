/**
 * TransitHub — Main JavaScript
 * Handles navigation, form validation, modals, and UI interactions
 */

document.addEventListener('DOMContentLoaded', () => {

  /* ---- Navbar scroll effect ---- */
  const nav = document.getElementById('mainNav');
  if (nav) {
    window.addEventListener('scroll', () => {
      nav.classList.toggle('scrolled', window.scrollY > 40);
    });
  }

  /* ---- Mobile menu toggle ---- */
  const toggle = document.getElementById('navToggle');
  const menu = document.getElementById('navMenu');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      toggle.classList.toggle('active');
      menu.classList.toggle('open');
    });
    // Mobile dropdown toggles
    document.querySelectorAll('.nav-dropdown > .nav-link').forEach(link => {
      link.addEventListener('click', (e) => {
        if (window.innerWidth <= 768) {
          e.preventDefault();
          link.parentElement.classList.toggle('open');
        }
      });
    });
  }

  /* ---- Auto-dismiss flash messages ---- */
  const flash = document.getElementById('flashMessage');
  if (flash) {
    setTimeout(() => { flash.style.opacity = '0'; setTimeout(() => flash.remove(), 400); }, 4000);
  }

  /* ---- Form validation ---- */
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', (e) => {
      let valid = true;
      // Clear previous errors
      form.querySelectorAll('.form-error').forEach(el => el.remove());
      form.querySelectorAll('[required]').forEach(input => {
        input.style.borderColor = '';
        if (!input.value.trim()) {
          valid = false;
          input.style.borderColor = 'var(--error)';
          const err = document.createElement('span');
          err.className = 'form-error';
          err.textContent = 'This field is required';
          input.parentElement.appendChild(err);
        }
      });
      // Phone validation
      form.querySelectorAll('input[data-type="phone"]').forEach(input => {
        if (input.value && !/^[\d\s\-\+\(\)]{7,20}$/.test(input.value)) {
          valid = false;
          input.style.borderColor = 'var(--error)';
          const err = document.createElement('span');
          err.className = 'form-error';
          err.textContent = 'Enter a valid phone number';
          input.parentElement.appendChild(err);
        }
      });
      // Number validation
      form.querySelectorAll('input[type="number"]').forEach(input => {
        if (input.value && (isNaN(input.value) || (input.min && Number(input.value) < Number(input.min)))) {
          valid = false;
          input.style.borderColor = 'var(--error)';
          const err = document.createElement('span');
          err.className = 'form-error';
          err.textContent = input.min ? `Minimum value is ${input.min}` : 'Enter a valid number';
          input.parentElement.appendChild(err);
        }
      });
      if (!valid) e.preventDefault();
    });
  });

  /* ---- Delete confirmation modal ---- */
  window.confirmDelete = function(url, name) {
    const overlay = document.getElementById('deleteModal');
    if (!overlay) return;
    document.getElementById('deleteName').textContent = name || 'this record';
    document.getElementById('deleteLink').href = url;
    overlay.classList.add('active');
  };
  const closeModal = document.getElementById('closeModal');
  if (closeModal) {
    closeModal.addEventListener('click', () => {
      document.getElementById('deleteModal').classList.remove('active');
    });
  }
  const deleteOverlay = document.getElementById('deleteModal');
  if (deleteOverlay) {
    deleteOverlay.addEventListener('click', (e) => {
      if (e.target === deleteOverlay) deleteOverlay.classList.remove('active');
    });
  }

  /* ---- Animate elements on scroll ---- */
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.card, .form-card, .table-wrapper').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(el);
  });

  /* ---- Search filter for tables ---- */
  const searchInput = document.getElementById('tableSearch');
  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      const q = e.target.value.toLowerCase();
      const table = document.querySelector('.data-table');
      if (!table) return;
      table.querySelectorAll('tbody tr').forEach(row => {
        // If there's a specific target for search in this row, only search that
        const target = row.querySelector('.search-target');
        const text = target ? target.textContent.toLowerCase() : row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
      });
    });
  }
});
