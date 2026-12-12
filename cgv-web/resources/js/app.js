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
    document.querySelectorAll('[data-cgv-modal]').forEach((m) => {
      m.classList.add('hidden');
      m.classList.remove('flex');
    });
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
