(() => {
  'use strict';

  document.documentElement.classList.remove('no-js');
  document.documentElement.classList.add('js');

  // Header scroll state
  const header = document.getElementById('site-header');
  if (header) {
    const syncHeader = () => header.classList.toggle('is-scrolled', window.scrollY > 12);
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
  }

  // Mobile navigation
  const navToggle = document.getElementById('nav-toggle');
  const primaryNav = document.getElementById('primary-nav');
  const navScrim = document.querySelector('[data-nav-close]');
  const supportsMobileNav = () => window.matchMedia('(max-width: 768px)').matches;

  function setNavOpen(open, { restoreFocus = false } = {}) {
    if (!primaryNav || !navToggle) return;
    primaryNav.classList.toggle('is-open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    document.body.classList.toggle('nav-open', open);
    if (navScrim) navScrim.hidden = !open;
    if (!open && restoreFocus) navToggle.focus();
  }

  if (navToggle && primaryNav) {
    navToggle.addEventListener('click', () => {
      setNavOpen(!primaryNav.classList.contains('is-open'));
    });
    primaryNav.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        if (supportsMobileNav()) setNavOpen(false);
      });
    });
    navScrim?.addEventListener('click', () => setNavOpen(false, { restoreFocus: true }));
    window.addEventListener('resize', () => {
      if (!supportsMobileNav() && primaryNav.classList.contains('is-open')) setNavOpen(false);
    });
  }

  // Subtle reveal on scroll
  const reveals = Array.from(document.querySelectorAll('.reveal'));
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reveals.length) {
    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
      reveals.forEach((el) => el.classList.add('is-visible'));
    } else {
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-visible');
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.12, rootMargin: '0px 0px -30px 0px' }
      );
      reveals.forEach((el) => observer.observe(el));
    }
  }

  // Toast helper
  window.showToast = function showToast(message) {
    const region = document.getElementById('toast-region');
    if (!region) return;
    const el = document.createElement('div');
    el.className = 'toast';
    el.textContent = message;
    region.appendChild(el);
    requestAnimationFrame(() => el.classList.add('is-visible'));
    setTimeout(() => {
      el.classList.remove('is-visible');
      setTimeout(() => el.remove(), 300);
    }, 2800);
  };

  // Persistent Like / Save toggle
  document.addEventListener('click', async (event) => {
    const btn = event.target.closest('[data-like-id]');
    if (!btn) return;
    event.preventDefault();
    event.stopPropagation();

    const artId = btn.dataset.likeId;
    if (!artId || !/^\d+$/.test(artId) || btn.dataset.busy === '1') return;
    btn.dataset.busy = '1';

    try {
      const body = new URLSearchParams({
        artId,
        csrf: window.GALLERY_CSRF || '',
      });
      const res = await fetch('update_likes.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body,
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || data.error) throw new Error(data.error || 'Request failed');

      document.querySelectorAll(`[data-like-id="${artId}"]`).forEach((b) => {
        b.classList.toggle('is-liked', !!data.liked);
        b.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
        b.title = data.liked ? 'Remove from saved works' : 'Save this artwork';
      });
      document.querySelectorAll(`[data-like-count="${artId}"]`).forEach((counter) => {
        counter.textContent = data.likes;
      });
      window.dispatchEvent(new CustomEvent('gallery:like-updated', {
        detail: { artId: Number(artId), liked: !!data.liked, likes: Number(data.likes) },
      }));
      window.showToast(data.liked ? 'Saved to your favorites' : 'Removed from favorites');
    } catch (err) {
      window.showToast('Could not update favorite right now');
    } finally {
      delete btn.dataset.busy;
    }
  });

  // Modal helpers (focus return, scroll lock, focus trap)
  const focusableSelector = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
  ].join(',');
  let lastFocusedElement = null;

  function getFocusable(container) {
    return Array.from(container.querySelectorAll(focusableSelector))
      .filter((el) => el.getClientRects().length > 0);
  }

  function openModal(modal, trigger = null) {
    if (!modal || modal.classList.contains('is-open')) return;
    lastFocusedElement = trigger || document.activeElement;
    modal.querySelectorAll('[data-form-status]').forEach((el) => { el.textContent = ''; });
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    const focusables = getFocusable(modal);
    (focusables[0] || modal).focus?.();
  }

  function closeModal(modal, { restoreFocus = true } = {}) {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    if (!document.querySelector('.modal-backdrop.is-open')) {
      document.body.classList.remove('modal-open');
    }
    if (restoreFocus && lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
      lastFocusedElement.focus();
    }
  }

  window.GalleryUI = { openModal, closeModal };

  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.setAttribute('aria-hidden', backdrop.classList.contains('is-open') ? 'false' : 'true');
    backdrop.addEventListener('click', (event) => {
      if (event.target === backdrop || event.target.closest('[data-close-modal]')) {
        closeModal(backdrop);
      }
    });
  });

  document.querySelectorAll('[data-open-modal]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      openModal(document.getElementById(trigger.dataset.openModal), trigger);
    });
  });

  document.addEventListener('keydown', (event) => {
    const openModalEl = document.querySelector('.modal-backdrop.is-open');

    if (event.key === 'Escape') {
      if (openModalEl) {
        closeModal(openModalEl);
        return;
      }
      if (primaryNav?.classList.contains('is-open')) {
        setNavOpen(false, { restoreFocus: true });
      }
      return;
    }

    if (event.key === 'Tab' && openModalEl) {
      const focusable = getFocusable(openModalEl);
      if (!focusable.length) {
        event.preventDefault();
        return;
      }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });

  // Async inquiry forms
  function setFormStatus(box, type, message) {
    if (!box) return;
    box.textContent = '';
    if (!message) return;
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.setAttribute('role', type === 'error' ? 'alert' : 'status');
    alert.textContent = message;
    box.appendChild(alert);
  }

  document.querySelectorAll('[data-inquiry-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submitBtn = form.querySelector('[type="submit"]');
      const statusBox = form.querySelector('[data-form-status]');
      const originalMarkup = submitBtn ? submitBtn.innerHTML : '';

      if (form.dataset.busy === '1') return;
      form.dataset.busy = '1';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Sending…';
      }
      setFormStatus(statusBox, 'error', '');

      try {
        const res = await fetch('submit_inquiry.php', {
          method: 'POST',
          body: new FormData(form),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.error) {
          throw new Error(data.error || 'Unable to send inquiry');
        }
        form.reset();
        setFormStatus(statusBox, 'success', data.message);
        window.showToast('Inquiry received — we will reply shortly');

        const modal = form.closest('.modal-backdrop');
        if (modal) {
          setTimeout(() => {
            setFormStatus(statusBox, 'success', '');
            closeModal(modal);
          }, 1400);
        }
      } catch (err) {
        setFormStatus(statusBox, 'error', err.message || 'Unable to send inquiry');
      } finally {
        delete form.dataset.busy;
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = originalMarkup;
        }
      }
    });
  });

  // Demo login helper
  document.querySelectorAll('[data-demo-fill]').forEach((button) => {
    button.addEventListener('click', () => {
      const form = button.closest('.auth-panel')?.querySelector('form');
      if (!form) return;
      const email = form.querySelector('input[name="email"]');
      const password = form.querySelector('input[name="password"]');
      if (email) email.value = 'demo@example.com';
      if (password) password.value = 'demo123';
      form.querySelector('button[type="submit"]')?.focus();
    });
  });

  // Artwork upload dropzone + preview
  const uploadForm = document.querySelector('[data-upload-form]');
  if (uploadForm) {
    const zone = uploadForm.querySelector('[data-upload-zone]');
    const input = uploadForm.querySelector('[data-upload-input]');
    const preview = uploadForm.querySelector('[data-upload-preview]');
    const previewImg = uploadForm.querySelector('[data-upload-preview-img]');
    const filenameEl = uploadForm.querySelector('[data-upload-filename]');
    const metaEl = uploadForm.querySelector('[data-upload-meta]');
    const errorEl = uploadForm.querySelector('[data-upload-error]');
    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxBytes = 6 * 1024 * 1024;
    let previewUrl = null;

    const formatSize = (bytes) => (bytes >= 1024 * 1024
      ? `${(bytes / (1024 * 1024)).toFixed(2)} MB`
      : `${Math.max(1, Math.round(bytes / 1024))} KB`);

    function setUploadError(message) {
      if (!errorEl) return;
      errorEl.textContent = message || '';
      errorEl.hidden = !message;
    }

    function clearPreview() {
      if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
      }
      if (preview) preview.hidden = true;
      if (previewImg) previewImg.removeAttribute('src');
      zone?.classList.remove('has-file');
    }

    function showUploadError(message) {
      if (input) input.value = '';
      clearPreview();
      setUploadError(message);
    }

    function showFile(file) {
      setUploadError('');
      if (!file) {
        clearPreview();
        return;
      }
      if (!allowedTypes.includes(file.type)) {
        showUploadError('Please choose a JPG, PNG, or WebP image.');
        return;
      }
      if (file.size > maxBytes) {
        showUploadError('That image is over 6 MB. Please choose a smaller file.');
        return;
      }
      clearPreview();
      previewUrl = URL.createObjectURL(file);
      if (previewImg) {
        previewImg.src = previewUrl;
        previewImg.alt = `Preview of ${file.name}`;
      }
      if (filenameEl) filenameEl.textContent = file.name;
      if (metaEl) metaEl.textContent = `${formatSize(file.size)} · ready to publish`;
      if (preview) preview.hidden = false;
      zone?.classList.add('has-file');
    }

    input?.addEventListener('change', () => showFile(input.files?.[0] || null));

    if (zone) {
      ['dragenter', 'dragover'].forEach((eventName) => {
        zone.addEventListener(eventName, (event) => {
          event.preventDefault();
          zone.classList.add('is-dragover');
        });
      });
      ['dragleave', 'drop'].forEach((eventName) => {
        zone.addEventListener(eventName, () => zone.classList.remove('is-dragover'));
      });
      zone.addEventListener('drop', (event) => {
        event.preventDefault();
        const files = event.dataTransfer?.files;
        if (!files || !files.length) return;
        try {
          const transfer = new DataTransfer();
          transfer.items.add(files[0]);
          input.files = transfer.files;
          showFile(input.files[0]);
        } catch (err) {
          showUploadError('Dropping files is not supported here — click to choose an image instead.');
        }
      });
    }

    // Dropping a file outside the zone should not navigate away from the page.
    ['dragover', 'drop'].forEach((eventName) => {
      document.addEventListener(eventName, (event) => {
        if (event.dataTransfer?.types?.includes('Files')) event.preventDefault();
      });
    });
  }
})();
