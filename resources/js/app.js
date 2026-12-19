import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';

window.bootstrap = bootstrap;
window.Alpine = Alpine;

// Toast thông báo: window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success'|'error', message: '...' } }))
Alpine.data('toasts', () => ({
    items: [],
    push(e) {
        const id = Date.now() + Math.random();
        this.items.push({ id, type: 'success', ...e.detail });
        setTimeout(() => (this.items = this.items.filter((t) => t.id !== id)), 5000);
    },
}));


// Modal xác nhận dùng chung: <form data-confirm="Bạn chắc chắn?">
document.addEventListener('submit', (event) => {
    const form = event.target;
    const message = form.dataset?.confirm;
    const modalEl = document.getElementById('confirmModal');
    if (!message || !modalEl || form.dataset.confirmed === '1') return;

    event.preventDefault();
    document.getElementById('confirmModalBody').textContent = message;
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const ok = document.getElementById('confirmModalOk');
    const handler = () => {
        form.dataset.confirmed = '1';
        modal.hide();
        form.requestSubmit();
    };
    ok.addEventListener('click', handler, { once: true });
    modalEl.addEventListener('hidden.bs.modal', () => ok.removeEventListener('click', handler), { once: true });
    modal.show();
});
// Ô chọn có data-autosubmit: đổi là gửi (onchange inline bị CSP chặn trên production).
document.addEventListener('change', (event) => {
    if (event.target.matches?.('[data-autosubmit]')) event.target.form.requestSubmit();
});

// Nút gửi form có data-loading: chuyển sang trạng thái đang xử lý để tránh bấm đúp.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    event.target.querySelectorAll('[data-loading]').forEach((btn) => {
        btn.disabled = true;
        btn.dataset.label = btn.textContent;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Đang xử lý...';
    });
});

// Ô chọn người (form quan hệ): tìm theo tên không dấu qua /members/search, hoặc tạo mới nhanh.
Alpine.data('personPicker', (cfg = {}) => ({
    mode: cfg.mode || 'existing',
    q: '',
    results: [],
    picked: null,
    loading: false,
    searched: false,
    timer: null,
    search() {
        clearTimeout(this.timer);
        if (this.q.trim().length < 2) {
            this.results = [];
            this.searched = false;
            return;
        }
        this.timer = setTimeout(async () => {
            this.loading = true;
            try {
                const url = `${cfg.url}?q=${encodeURIComponent(this.q)}&exclude=${encodeURIComponent(cfg.exclude || '')}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                this.results = res.ok ? await res.json() : [];
                this.searched = true;
            } finally {
                this.loading = false;
            }
        }, 250);
    },
    pick(person) {
        this.picked = person;
        this.results = [];
        this.q = '';
        this.searched = false;
    },
}));

// Modal dùng chung cho nhiều dòng: nút mở có data-action (đích form) và data-title (tiêu đề).
document.addEventListener('show.bs.modal', (event) => {
    const trigger = event.relatedTarget;
    if (!trigger) return;
    const form = event.target.querySelector('form[data-dynamic-action]');
    if (form && trigger.dataset.action) form.action = trigger.dataset.action;
    const title = event.target.querySelector('[data-modal-title]');
    if (title && trigger.dataset.title) title.textContent = trigger.dataset.title;
});
// Thu/mở sidebar (desktop): lưu bằng cookie để server dựng đúng trạng thái ngay từ đầu (không nhấp nháy).
document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => btn.addEventListener('click', () => {
    const shell = document.querySelector('.nh-shell');
    const collapsed = shell.classList.toggle('nh-collapsed');
    document.cookie = `nh_sidebar=${collapsed ? 1 : 0}; path=/; max-age=31536000; SameSite=Lax`;
    btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    const label = collapsed ? 'Mở rộng menu' : 'Thu gọn menu';
    btn.setAttribute('aria-label', label);
    btn.title = label;
    btn.querySelector('i').className = `bi ${collapsed ? 'bi-layout-sidebar' : 'bi-layout-sidebar-inset'}`;
    window.dispatchEvent(new Event('resize'));   // để cây gia phả tự vừa khung lại
}));

Alpine.start();

// Cây gia phả: nạp D3 riêng, chỉ ở trang có #nh-tree.
const treeRoot = document.getElementById('nh-tree');
if (treeRoot) {
    import('./tree.js').then((m) => m.initTree(treeRoot));
}
