// assets/js/app.js — EZS Bookkeeping Services

document.addEventListener('DOMContentLoaded', () => {

  // ── Password visibility toggles ──────────────────────────
  document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.closest('.password-wrap').querySelector('input');
      if (!input) return;
      const isText = input.type === 'text';
      input.type = isText ? 'password' : 'text';
      btn.querySelector('i').className = isText ? 'bi bi-eye' : 'bi bi-eye-slash';
    });
  });

  // ── Client-side form validation ──────────────────────────
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', e => {
      let valid = true;
      form.querySelectorAll('[required]').forEach(field => {
        const val = field.value.trim();
        if (!val) {
          showFieldError(field, 'This field is required.');
          valid = false;
        } else {
          clearFieldError(field);
          // Email format check
          if (field.type === 'email' && !isValidEmail(val)) {
            showFieldError(field, 'Enter a valid email address.');
            valid = false;
          }
          // File size check
          if (field.type === 'file' && field.files.length > 0) {
            const maxMB = parseInt(field.dataset.maxMb || '10', 10);
            if (field.files[0].size > maxMB * 1024 * 1024) {
              showFieldError(field, `File must be under ${maxMB} MB.`);
              valid = false;
            }
          }
        }
      });

      // Password confirm match
      const pw1 = form.querySelector('#password');
      const pw2 = form.querySelector('#confirm_password');
      if (pw1 && pw2 && pw1.value && pw1.value !== pw2.value) {
        showFieldError(pw2, 'Passwords do not match.');
        valid = false;
      }

      if (!valid) e.preventDefault();
    });
  });

  function showFieldError(field, msg) {
    field.classList.add('is-invalid');
    let fb = field.nextElementSibling;
    if (!fb || !fb.classList.contains('invalid-feedback')) {
      fb = document.createElement('div');
      fb.className = 'invalid-feedback';
      field.after(fb);
    }
    fb.textContent = msg;
  }
  function clearFieldError(field) {
    field.classList.remove('is-invalid');
    const fb = field.nextElementSibling;
    if (fb?.classList.contains('invalid-feedback')) fb.remove();
  }
  function isValidEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
  }

  // ── File upload drag-and-drop ────────────────────────────
  const zone = document.querySelector('.upload-zone');
  const fileInput = document.querySelector('.upload-zone-input');
  if (zone && fileInput) {
    zone.addEventListener('click', () => fileInput.click());
    ['dragenter','dragover'].forEach(ev =>
      zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag-over'); })
    );
    ['dragleave','drop'].forEach(ev =>
      zone.addEventListener(ev, () => zone.classList.remove('drag-over'))
    );
    zone.addEventListener('drop', e => {
      e.preventDefault();
      if (e.dataTransfer.files.length) {
        fileInput.files = e.dataTransfer.files;
        updateFilePreview(e.dataTransfer.files[0]);
      }
    });
    fileInput.addEventListener('change', () => {
      if (fileInput.files.length) updateFilePreview(fileInput.files[0]);
    });
  }
  function updateFilePreview(file) {
    const prev = document.querySelector('#file-preview');
    if (!prev) return;
    prev.innerHTML = `
      <div class="d-flex align-items-center gap-2 mt-2">
        <i class="bi bi-file-earmark-check text-success fs-5"></i>
        <div>
          <div class="small fw-semibold">${escHtml(file.name)}</div>
          <div class="x-small text-muted">${formatBytes(file.size)}</div>
        </div>
      </div>`;
  }

  // ── Confirm delete dialogs ───────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  // ── Auto-dismiss flash alerts ────────────────────────────
  document.querySelectorAll('.ezs-alert[data-autodismiss]').forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity .5s';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 500);
    }, 4000);
  });

  // ── Search filter (client-side table filtering) ──────────
  const searchInput = document.querySelector('#tableSearch');
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const query = searchInput.value.toLowerCase();
      document.querySelectorAll('.searchable-row').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(query) ? '' : 'none';
      });
    });
  }

  // ── Character counter for textareas ─────────────────────
  document.querySelectorAll('textarea[maxlength]').forEach(ta => {
    const counter = document.createElement('div');
    counter.className = 'x-small text-muted text-end mt-1';
    ta.after(counter);
    const update = () => {
      const left = ta.maxLength - ta.value.length;
      counter.textContent = `${ta.value.length} / ${ta.maxLength}`;
      counter.style.color = left < 50 ? 'var(--ezs-red)' : '';
    };
    ta.addEventListener('input', update);
    update();
  });

  // ── Utilities ─────────────────────────────────────────────
  function escHtml(str) {
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }
  function formatBytes(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    if (bytes >= 1024)    return (bytes / 1024).toFixed(1) + ' KB';
    return bytes + ' B';
  }
});
