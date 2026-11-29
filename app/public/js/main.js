/**
 * Short.io — Frontend Application Script
 * Apple-inspired interactions, URL shortening engine & telemetry preview
 */

document.addEventListener('DOMContentLoaded', () => {
  // Elements
  const shortenForm = document.getElementById('shortenForm');
  const urlInput = document.getElementById('urlInput');
  const customSlugInput = document.getElementById('customSlugInput');
  const shortenBtn = document.getElementById('shortenBtn');
  const btnText = document.getElementById('btnText');
  const btnSpinner = document.getElementById('btnSpinner');
  const optionsToggle = document.getElementById('optionsToggle');
  const advancedOptions = document.getElementById('advancedOptions');
  const resultCard = document.getElementById('resultCard');
  const shortenedUrlText = document.getElementById('shortenedUrlText');
  const originalUrlPreview = document.getElementById('originalUrlPreview');
  const copyBtn = document.getElementById('copyBtn');
  const qrBtn = document.getElementById('qrBtn');
  const qrImage = document.getElementById('qrImage');
  const qrModalTargetUrl = document.getElementById('qrModalTargetUrl');
  const downloadQrBtn = document.getElementById('downloadQrBtn');

  // Toggle Advanced Options
  if (optionsToggle && advancedOptions) {
    optionsToggle.addEventListener('click', () => {
      const isHidden = advancedOptions.classList.contains('d-none');
      if (isHidden) {
        advancedOptions.classList.remove('d-none');
        optionsToggle.innerHTML = '<i class="bi bi-sliders2-vertical"></i> Hide options <i class="bi bi-chevron-up"></i>';
      } else {
        advancedOptions.classList.add('d-none');
        optionsToggle.innerHTML = '<i class="bi bi-sliders2"></i> Advanced options <i class="bi bi-chevron-down"></i>';
      }
    });
  }

  // Quick Sample Link Fillers
  document.querySelectorAll('.quick-fill-pill').forEach(pill => {
    pill.addEventListener('click', (e) => {
      e.preventDefault();
      const sample = pill.getAttribute('data-url');
      if (sample && urlInput) {
        urlInput.value = sample;
        urlInput.focus();
      }
    });
  });

  // Base62 Character set for client-side generation
  const BASE62_CHARS = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
  function generateRandomSlug(length = 6) {
    let result = '';
    for (let i = 0; i < length; i++) {
      result += BASE62_CHARS.charAt(Math.floor(Math.random() * BASE62_CHARS.length));
    }
    return result;
  }

  // URL Validator
  function isValidUrl(string) {
    try {
      const url = new URL(string);
      return url.protocol === 'http:' || url.protocol === 'https:';
    } catch (_) {
      return false;
    }
  }

  // Handle URL Shortening
  if (shortenForm) {
    shortenForm.addEventListener('submit', (e) => {
      e.preventDefault();

      let inputVal = urlInput.value.trim();
      if (!inputVal) {
        urlInput.focus();
        return;
      }

      // Prepend https:// if user didn't enter protocol
      if (!/^https?:\/\//i.test(inputVal)) {
        inputVal = 'https://' + inputVal;
        urlInput.value = inputVal;
      }

      if (!isValidUrl(inputVal)) {
        showToast('Please enter a valid URL with http:// or https://', 'danger');
        urlInput.classList.add('is-invalid');
        return;
      }

      urlInput.classList.remove('is-invalid');

      // Set Loading State
      setButtonLoading(true);

      // Simulate network request latency (500ms)
      setTimeout(() => {
        setButtonLoading(false);

        // Generate slug
        const customSlug = customSlugInput ? customSlugInput.value.trim() : '';
        const slug = customSlug.length > 0 ? customSlug.replace(/[^a-zA-Z0-9_-]/g, '') : generateRandomSlug(6);

        // Use window.location.origin if available, fallback to linkly.io for standalone preview
        const origin = (window.location.origin && window.location.origin !== 'null' && window.location.origin !== 'file://')
          ? window.location.origin.replace(/\/$/, '')
          : 'https://linkly.io';
        const shortUrl = `${origin}/${slug}`;

        // Render Result Box
        if (shortenedUrlText) {
          shortenedUrlText.textContent = shortUrl;
          shortenedUrlText.href = shortUrl;
        }
        if (originalUrlPreview) {
          originalUrlPreview.textContent = inputVal;
          originalUrlPreview.title = inputVal;
        }
        if (resultCard) {
          resultCard.classList.remove('d-none');
          // Smooth scroll to result
          resultCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        // Update QR modal info
        const qrApiUrl = `https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=${encodeURIComponent(shortUrl)}`;
        if (qrImage) {
          qrImage.src = qrApiUrl;
        }
        if (qrModalTargetUrl) {
          qrModalTargetUrl.textContent = shortUrl;
        }
        if (downloadQrBtn) {
          downloadQrBtn.href = qrApiUrl;
        }

        showToast('Short link created successfully!', 'success');
      }, 500);
    });
  }

  // Copy to Clipboard
  if (copyBtn && shortenedUrlText) {
    copyBtn.addEventListener('click', () => {
      const textToCopy = shortenedUrlText.textContent;
      if (!textToCopy) return;

      navigator.clipboard.writeText(textToCopy).then(() => {
        const originalHtml = copyBtn.innerHTML;
        copyBtn.innerHTML = '<i class="bi bi-check2"></i> Copied';
        copyBtn.classList.add('btn-action-copy-success');

        setTimeout(() => {
          copyBtn.innerHTML = originalHtml;
          copyBtn.classList.remove('btn-action-copy-success');
        }, 2200);
      }).catch(() => {
        showToast('Failed to copy. Please manually copy the URL.', 'warning');
      });
    });
  }

  // Helper: Button Loading State
  function setButtonLoading(isLoading) {
    if (!shortenBtn) return;
    if (isLoading) {
      shortenBtn.disabled = true;
      if (btnSpinner) btnSpinner.classList.remove('d-none');
      if (btnText) btnText.textContent = 'Generating...';
    } else {
      shortenBtn.disabled = false;
      if (btnSpinner) btnSpinner.classList.add('d-none');
      if (btnText) btnText.textContent = 'Shorten URL';
    }
  }

  // Dynamic Toast Notification Helper (Apple Capsule Style)
  function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) return;

    const toastEl = document.createElement('div');
    toastEl.className = 'toast toast-apple border-0 shadow d-flex align-items-center mb-2';
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');

    const icon = type === 'danger' ? 'bi-exclamation-circle text-danger' : 'bi-check-circle-fill text-success';

    toastEl.innerHTML = `
      <div class="d-flex align-items-center w-100 gap-2">
        <i class="bi ${icon} fs-6"></i>
        <div class="toast-body p-0 fw-medium">
          ${message}
        </div>
        <button type="button" class="btn-close btn-close-white ms-auto p-1" data-bs-dismiss="toast" aria-label="Close" style="font-size: 0.65rem;"></button>
      </div>
    `;

    toastContainer.appendChild(toastEl);
    if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
      const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
      toast.show();
      toastEl.addEventListener('hidden.bs.toast', () => {
        toastEl.remove();
      });
    } else {
      setTimeout(() => toastEl.remove(), 3500);
    }
  }

  // Analytics Segmented Control Mock Toggle
  const segmentedButtons = document.querySelectorAll('.segmented-btn');
  const metricTotalClicks = document.getElementById('metricTotalClicks');
  const metricUniqueVisitors = document.getElementById('metricUniqueVisitors');
  const metricAvgLatency = document.getElementById('metricAvgLatency');

  const mockTimeData = {
    'live': { clicks: '24,582', unique: '19,104', latency: '9.4 ms', delta: '+18.4%' },
    '24h': { clicks: '84,120', unique: '62,890', latency: '9.2 ms', delta: '+14.2%' },
    '7d': { clicks: '542,800', unique: '389,120', latency: '9.5 ms', delta: '+21.7%' },
    '30d': { clicks: '2,180,450', unique: '1,540,200', latency: '9.7 ms', delta: '+29.3%' }
  };

  if (segmentedButtons.length > 0) {
    segmentedButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        segmentedButtons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const period = btn.getAttribute('data-period');
        if (period && mockTimeData[period]) {
          if (metricTotalClicks) metricTotalClicks.textContent = mockTimeData[period].clicks;
          if (metricUniqueVisitors) metricUniqueVisitors.textContent = mockTimeData[period].unique;
          if (metricAvgLatency) metricAvgLatency.textContent = mockTimeData[period].latency;
        }
      });
    });
  }

  // Smooth Scrolling for Internal Hash Links
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const targetId = this.getAttribute('href');
      if (targetId === '#' || targetId === '') return;

      const targetEl = document.querySelector(targetId);
      if (targetEl) {
        e.preventDefault();
        targetEl.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });
});
