import './bootstrap';

// Sonner-equivalent lightweight toast notification system
window.cgvToast = function (message, type = 'info') {
  const container = document.getElementById('cgv-toast-container');
  if (!container) return;

  const toneStyles = {
    success: 'bg-[#141620] text-emerald-300 border-emerald-500/35',
    error: 'bg-[#141620] text-rose-300 border-rose-500/35',
    warning: 'bg-[#141620] text-amber-300 border-amber-500/35',
    info: 'bg-[#141620] text-slate-100 border-white/15',
  };

  const dotColors = {
    success: 'bg-emerald-400',
    error: 'bg-rose-400',
    warning: 'bg-amber-400',
    info: 'bg-[#D92D43]',
  };

  const toast = document.createElement('div');
  toast.className = `pointer-events-auto flex items-center gap-2.5 rounded-xl border px-4 py-3 text-xs font-medium shadow-2xl transition-all duration-300 translate-y-2 opacity-0 ${toneStyles[type] || toneStyles.info}`;
  toast.innerHTML = `<span class="size-2 rounded-full shrink-0 ${dotColors[type] || dotColors.info}"></span><span>${String(message).replace(/[<>&"]/g, c => ({'<':'&lt;','>':'&gt;','&':'&amp;','"':'&quot;'}[c]))}</span>`;
  container.appendChild(toast);

  requestAnimationFrame(() => {
    toast.classList.remove('translate-y-2', 'opacity-0');
  });

  setTimeout(() => {
    toast.classList.add('opacity-0', '-translate-y-1');
    setTimeout(() => toast.remove(), 300);
  }, 3400);
};

// Dialog modal open / close helpers
window.cgvOpenModal = function (id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.remove('hidden');
  el.classList.add('flex');
};

window.cgvCloseModal = function (id) {
  const el = document.getElementById(id);
  if (!el) return;
  el.classList.add('hidden');
  el.classList.remove('flex');
};

window.cgvOpenSystemModal = function (kind) {
  document.querySelectorAll('[data-system-modal-item]').forEach((node) => {
    node.classList.toggle('hidden', node.getAttribute('data-system-modal-item') !== kind);
  });
  window.cgvOpenModal('cgv-system-modal-overlay');
};

window.cgvFormatVnd = function (amount) {
  return Number(amount || 0).toLocaleString('vi-VN') + ' đ';
};

window.cgvPostJson = async function (url, payload) {
  const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const res = await fetch(url, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': token,
    },
    body: JSON.stringify(payload),
  });
  return res.json();
};

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    if (typeof window.cgvCloseTrailer === 'function') {
      window.cgvCloseTrailer();
    }
    document.querySelectorAll('[data-cgv-modal]').forEach((m) => {
      m.classList.add('hidden');
      m.classList.remove('flex');
    });
  }
});

window.cgvCloseTrailer = function () {
  const modal = document.getElementById('cgv-trailer-modal');
  const iframe = document.getElementById('cgv-trailer-iframe');
  const video = document.getElementById('cgv-trailer-video');
  if (iframe) {
    iframe.src = '';
    iframe.classList.add('hidden');
  }
  if (video) {
    video.pause();
    video.removeAttribute('src');
    video.load();
    video.classList.add('hidden');
  }
  if (modal) {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
  }
};

window.cgvOpenTrailer = function (payload) {
  if (!payload || !payload.src) return;
  const titleEl = document.getElementById('trailer-modal-title');
  const subEl = document.getElementById('trailer-modal-sub');
  const iframe = document.getElementById('cgv-trailer-iframe');
  const video = document.getElementById('cgv-trailer-video');
  if (!iframe || !video) return;

  if (titleEl) titleEl.textContent = `${payload.title || 'Phim CGV'} — Trailer chính thức`;
  if (subEl) {
    const parts = [payload.genre, payload.duration ? `${payload.duration} phút` : null, payload.age ? `Nhãn ${payload.age}` : null, payload.trailerDuration].filter(Boolean);
    subEl.textContent = parts.join(' · ');
  }

  window.cgvCloseTrailer();
  if (payload.type === 'iframe') {
    iframe.src = payload.src;
    iframe.classList.remove('hidden');
  } else {
    video.src = payload.src;
    video.classList.remove('hidden');
    video.play().catch(() => {});
  }
  window.cgvOpenModal('cgv-trailer-modal');
};

document.addEventListener('click', (e) => {
  const target = e.target;
  if (target && target.closest && target.closest('[data-trailer-close]')) {
    window.cgvCloseTrailer();
  }
});

document.addEventListener('click', (e) => {
  const target = e.target;
  if (target && target.hasAttribute('data-cgv-backdrop')) {
    const parent = target.closest('[data-cgv-modal]');
    if (parent) {
      parent.classList.add('hidden');
      parent.classList.remove('flex');
    }
  }
});

// PayOS VietQR payment polling helper
window.cgvStopPayosPoll = function () {
  if (window.__cgvPayosPollTimer) {
    clearInterval(window.__cgvPayosPollTimer);
    window.__cgvPayosPollTimer = null;
  }
};

window.cgvStartPayosPoll = function (orderCode, statusUrlTemplate, onPaid) {
  window.cgvStopPayosPoll();
  if (!orderCode || !statusUrlTemplate) return;

  const url = statusUrlTemplate.replace('__ORDER__', encodeURIComponent(String(orderCode)));
  window.__cgvPayosPollTimer = setInterval(async () => {
    try {
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await res.json();
      if (data?.paid) {
        window.cgvStopPayosPoll();
        if (typeof onPaid === 'function') {
          onPaid(data);
        }
      } else if (data?.status === 'CANCELLED' || data?.status === 'EXPIRED') {
        window.cgvStopPayosPoll();
      }
    } catch (_) {
      // Ignore transient network errors during background poll
    }
  }, 4000);
};

window.cgvBindPayosWorkspace = function ({
  prefix,
  selectId,
  createUrl,
  statusUrlTemplate,
  waitingHint,
  onPaidMessage,
  buildPayload,
}) {
  const selectEl = document.getElementById(selectId);
  const panelEl = document.getElementById(`${prefix}-payos-panel`);
  const genBtn = document.getElementById(`${prefix}-payos-generate`);
  const resultEl = document.getElementById(`${prefix}-payos-result`);
  const hintEl = document.getElementById(`${prefix}-payos-hint`);

  selectEl?.addEventListener('change', () => {
    const isQr = selectEl.value === 'QR / Ví điện tử';
    panelEl?.classList.toggle('hidden', !isQr);
    if (!isQr) window.cgvStopPayosPoll();
  });

  genBtn?.addEventListener('click', async () => {
    const payload = typeof buildPayload === 'function' ? buildPayload() : null;
    if (!payload) return;

    const res = await window.cgvPostJson(createUrl, payload);
    if (res?.ok && res.data) {
      resultEl?.classList.remove('hidden');
      document.getElementById(`${prefix}-payos-qr-svg`).innerHTML = res.data.qrSvg || '';
      document.getElementById(`${prefix}-payos-bank`).textContent = res.data.bankName || 'Ngân hàng payOS';
      document.getElementById(`${prefix}-payos-account`).textContent = `${res.data.accountNumber || ''} · ${res.data.accountName || ''}`;
      document.getElementById(`${prefix}-payos-desc`).textContent = `ND: ${res.data.description || ''}`;
      document.getElementById(`${prefix}-payos-link`).href = res.data.checkoutUrl || '#';
      if (hintEl && waitingHint) hintEl.textContent = waitingHint;
      window.cgvStartPayosPoll(res.data.orderCode, statusUrlTemplate, (done) => {
        window.cgvToast(onPaidMessage || 'Đã nhận chuyển khoản payOS!', 'success');
        if (done.redirectUrl) window.location.href = done.redirectUrl;
      });
    } else {
      resultEl?.classList.add('hidden');
      if (hintEl) hintEl.textContent = res?.message || 'Chưa tạo được mã VietQR payOS.';
      window.cgvToast(res?.message || 'Chưa tạo được mã VietQR payOS.', 'warning');
    }
  });
};
