// assets/js/app.js — Florea Inventory System

// ── Modal helpers ────────────────────────────────────────────
function openModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.add('open');
}
function closeModal(id) {
  const el = document.getElementById(id);
  if (el) el.classList.remove('open');
}

document.addEventListener('click', function (e) {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// ── Image viewer ─────────────────────────────────────────────
function openImageViewer(src) {
  const viewer = document.getElementById('img-viewer');
  const img    = document.getElementById('img-viewer-img');
  if (!viewer || !img) return;
  img.src = src;
  viewer.classList.add('open');
}
document.addEventListener('click', function(e) {
  const viewer = document.getElementById('img-viewer');
  if (viewer && (e.target === viewer || e.target.id === 'img-viewer-img')) {
    viewer.classList.remove('open');
  }
});

// ── Upload preview ───────────────────────────────────────────
function initUploadZone(inputId, previewId) {
  const input   = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  if (!input || !preview) return;

  input.addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    // Validate type
    if (!['image/jpeg','image/png','image/webp','image/gif'].includes(file.type)) {
      alert('Please upload a JPG, PNG, WEBP, or GIF image.');
      this.value = '';
      return;
    }
    // 10MB limit
    if (file.size > 10 * 1024 * 1024) {
      alert('Image is too large. Maximum size is 10MB.');
      this.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
      preview.src = e.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });
}

// ── Hex color preview ─────────────────────────────────────────
function initHexPreview(inputId, previewId) {
  const input   = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  if (!input || !preview) return;
  input.addEventListener('input', function () {
    const val = this.value.trim();
    if (/^#[0-9A-Fa-f]{6}$/.test(val)) preview.style.background = val;
  });
}

// ── Auto-dismiss alerts ───────────────────────────────────────
window.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity 0.5s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 500);
    }, 3500);
  });

  // Confirm deletes
  document.querySelectorAll('[data-confirm]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      if (!confirm(btn.dataset.confirm)) e.preventDefault();
    });
  });

  // Init hex previews
  initHexPreview('hex_color', 'hex-preview');
  initHexPreview('edit-hex', 'hex-preview-edit');

  // Init upload zones
  initUploadZone('photo-file', 'photo-preview');
  initUploadZone('photo-file-quick', 'photo-preview-quick');
});