import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const rupiah = (n) => (Number(n) < 0 ? '-' : '') + 'Rp ' + Math.round(Math.abs(Number(n) || 0)).toLocaleString('id-ID');
const number = (n) => (Number(n) || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
const compact = (n) => {
    const v = Math.abs(Number(n) || 0);
    const s = Number(n) < 0 ? '-' : '';
    if (v >= 1e9) return s + (v / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    if (v >= 1e6) return s + (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (v >= 1e3) return s + (v / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    return s + v.toLocaleString('id-ID');
};
window.fmtRupiah = rupiah;
window.fmtNumber = number;
window.fmtCompact = compact;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/* ------------------------------------------------------------------ tema gelap/terang */
Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try { localStorage.setItem('theme', this.dark ? 'dark' : 'light'); } catch (e) {}
        window.dispatchEvent(new CustomEvent('theme-changed'));
    },
});

/* ------------------------------------------------------------------ dialog konfirmasi (form[data-confirm]) */
Alpine.data('confirmDialog', () => ({
    open: false, title: '', message: '', button: 'Ya, lanjutkan', danger: true, form: null,
    init() {
        document.addEventListener('submit', (e) => {
            const f = e.target;
            if (f.dataset && f.dataset.confirm && !f.dataset.confirmed) {
                e.preventDefault();
                this.form = f;
                this.title = f.dataset.confirmTitle || 'Konfirmasi';
                this.message = f.dataset.confirm;
                this.button = f.dataset.confirmButton || 'Ya, lanjutkan';
                this.danger = f.dataset.confirmTone !== 'primary';
                this.open = true;
            }
        }, true);
    },
    accept() {
        this.open = false;
        this.form.dataset.confirmed = '1';
        this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit();
    },
}));

/* ------------------------------------------------------------------ toast */
Alpine.data('toasts', (initial = []) => ({
    items: [],
    init() { initial.forEach((t) => this.push(t.type, t.message)); },
    push(type, message) {
        const id = Date.now() + Math.random();
        this.items.push({ id, type, message });
        setTimeout(() => this.remove(id), type === 'error' ? 7000 : 4500);
    },
    remove(id) { this.items = this.items.filter((t) => t.id !== id); },
}));

/* ------------------------------------------------------------------ notifikasi real-time (polling) */
Alpine.data('notifBell', (url, interval = 45) => ({
    open: false, unread: 0, items: [], loaded: false,
    init() {
        this.load();
        setInterval(() => this.load(), interval * 1000);
    },
    async load() {
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const d = await r.json();
            this.unread = d.unread; this.items = d.items; this.loaded = true;
        } catch (e) {}
    },
}));

/* ------------------------------------------------------------------ KPI real-time dasbor */
Alpine.data('liveKpi', (url, seconds = 60) => ({
    time: '', loading: false, timer: null,
    init() {
        this.timer = setInterval(() => this.refresh(), seconds * 1000);
        this.time = new Date().toLocaleTimeString('id-ID');
    },
    async refresh() {
        if (document.hidden) return;
        this.loading = true;
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' } });
            const d = await r.json();
            Object.entries(d.kpi).forEach(([k, v]) => {
                document.querySelectorAll(`[data-kpi="${k}"]`).forEach((el) => {
                    el.textContent = el.dataset.format === 'int' ? number(v) : rupiah(v);
                });
            });
            this.time = d.time;
        } catch (e) {}
        this.loading = false;
    },
}));

/* ------------------------------------------------------------------ chart generik */
function chartTheme() {
    const dark = document.documentElement.classList.contains('dark');
    return { grid: dark ? 'rgba(255,255,255,.07)' : 'rgba(15,23,42,.06)', text: dark ? '#94a3b8' : '#64748b', card: dark ? '#101626' : '#ffffff' };
}
const PALETTE = ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#0ea5e9', '#8b5cf6', '#f97316', '#14b8a6'];

/** cfg: { type: 'line'|'bar'|'doughnut'|'hbar', labels, datasets:[{label,data,color}], money:true, stacked:false, legend:true } */
Alpine.data('chartCard', (cfg) => ({
    chart: null,
    init() {
        this.build();
        window.addEventListener('theme-changed', () => { this.chart?.destroy(); this.build(); });
    },
    build() {
        const t = chartTheme();
        const ctx = this.$refs.canvas.getContext('2d');
        const fmt = cfg.money === false ? number : rupiah;
        const isDonut = cfg.type === 'doughnut';
        const horizontal = cfg.type === 'hbar';
        const type = horizontal ? 'bar' : cfg.type;
        const gradient = (color) => { const g = ctx.createLinearGradient(0, 0, 0, 300); g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00'); return g; };

        const datasets = isDonut
            ? [{ data: cfg.datasets[0].data, backgroundColor: (cfg.colors || PALETTE), borderColor: t.card, borderWidth: 3, hoverOffset: 6 }]
            : cfg.datasets.map((d, i) => {
                const color = d.color || PALETTE[i % PALETTE.length];
                const base = { label: d.label, data: d.data, borderColor: color, backgroundColor: color };
                if (type === 'line') return { ...base, backgroundColor: gradient(color), fill: d.fill !== false, tension: 0.4, borderWidth: 2.5, pointRadius: 0, pointHoverRadius: 5 };
                return { ...base, backgroundColor: d.colors || color, borderRadius: 6, borderSkipped: false, maxBarThickness: 34 };
            });

        this.chart = new Chart(ctx, {
            type,
            data: { labels: cfg.labels, datasets },
            options: {
                responsive: true, maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
                interaction: { mode: isDonut ? 'nearest' : 'index', intersect: false },
                cutout: isDonut ? '68%' : undefined,
                plugins: {
                    legend: { display: cfg.legend !== false && !isDonut && cfg.datasets.length > 1, position: 'top', align: 'end', labels: { color: t.text, usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16, font: { size: 12 } } },
                    tooltip: { backgroundColor: '#0f172a', padding: 10, cornerRadius: 10, callbacks: { label: (c) => ` ${c.dataset.label ? c.dataset.label + ': ' : (c.label + ': ')}${fmt(isDonut ? c.parsed : (horizontal ? c.parsed.x : c.parsed.y))}` } },
                },
                scales: isDonut ? {} : {
                    x: { stacked: !!cfg.stacked, grid: { display: horizontal, color: t.grid }, border: { display: false },
                        ticks: { color: t.text, ...(horizontal ? { maxTicksLimit: 6, callback: (v) => (cfg.money === false ? number(v) : compact(v)) } : { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 }) } },
                    y: { stacked: !!cfg.stacked, beginAtZero: true, grid: { display: !horizontal, color: t.grid }, border: { display: false },
                        ticks: { color: t.text, ...(horizontal ? {} : { callback: (v) => (cfg.money === false ? number(v) : compact(v)) }) } },
                },
            },
        });
    },
}));

/* ------------------------------------------------------------------ form dokumen multi-barang */
Alpine.data('docForm', (cfg) => ({
    ...cfg,
    items: cfg.items || [], q: '', results: [], open: false, loading: false, timer: null, hi: 0, scan: '', scanMsg: '', scanOk: true, warehouseId: cfg.warehouseId || '',
    init() {
        this.$watch('warehouseId', () => this.refreshStocks());
        if (this.items.length) this.refreshStocks();
    },
    fmt: rupiah, num: number,
    get subtotal() { return this.items.reduce((s, i) => s + this.line(i), 0); },
    get tax() { return this.withTax ? this.items.reduce((s, i) => s + (i.taxable ? this.line(i) * this.taxRate / 100 : 0), 0) : 0; },
    get total() { return this.subtotal + this.tax; },
    line(i) { return (Number(i.qty) || 0) * (Number(i.price) || 0) * (1 - (Number(i.disc) || 0) / 100); },
    diff(i) { return (Number(i.qty) || 0) - (Number(i.stock) || 0); },
    over(i) { return (this.type === 'transfer') && i.stock !== null && (Number(i.qty) || 0) > (Number(i.stock) || 0); },
    search() {
        clearTimeout(this.timer);
        this.timer = setTimeout(async () => {
            this.loading = true;
            try {
                const r = await fetch(`${this.urls.search}?q=${encodeURIComponent(this.q)}&warehouse_id=${this.warehouseId || ''}&mode=${this.goodsOnly ? 'goods' : ''}`, { headers: { Accept: 'application/json' } });
                this.results = await r.json(); this.hi = 0;
            } catch (e) { this.results = []; }
            this.loading = false; this.open = true;
        }, 160);
    },
    add(p) {
        const ex = this.items.find((i) => i.product_id === p.id);
        if (ex) { if (!this.adjust) ex.qty = Number(ex.qty) + 1; }
        else {
            this.items.push({
                product_id: p.id, sku: p.sku, name: p.name, unit: p.unit, type: p.type, stock: p.stock, taxable: p.taxable,
                qty: this.adjust ? (p.stock ?? 0) : 1, price: p[this.priceField] ?? 0, disc: 0,
            });
        }
        this.q = ''; this.results = []; this.open = false;
    },
    pickHighlighted() { if (this.results[this.hi]) this.add(this.results[this.hi]); },
    async scanEnter() {
        const code = this.scan.trim();
        if (!code) return;
        try {
            const r = await fetch(`${this.urls.lookup}?code=${encodeURIComponent(code)}&warehouse_id=${this.warehouseId || ''}`, { headers: { Accept: 'application/json' } });
            if (r.ok) { const p = await r.json(); this.add(p); this.scanMsg = `+ ${p.name}`; this.scanOk = true; }
            else { this.scanMsg = `Kode "${code}" tidak ditemukan`; this.scanOk = false; }
        } catch (e) { this.scanMsg = 'Gagal mencari produk'; this.scanOk = false; }
        this.scan = '';
        setTimeout(() => (this.scanMsg = ''), 3000);
        this.$refs.scan?.focus();
    },
    remove(i) { this.items.splice(i, 1); },
    async refreshStocks() {
        for (const it of this.items) {
            if (it.type === 'service') continue;
            try {
                const r = await fetch(`${this.urls.lookup}?code=${encodeURIComponent(it.sku)}&warehouse_id=${this.warehouseId || ''}`, { headers: { Accept: 'application/json' } });
                if (r.ok) { const p = await r.json(); it.stock = p.stock; }
            } catch (e) {}
        }
    },
}));

/* ------------------------------------------------------------------ form jurnal manual */
Alpine.data('journalForm', (initial = []) => ({
    lines: initial.length ? initial : [{ account_id: '', debit: '', credit: '', memo: '' }, { account_id: '', debit: '', credit: '', memo: '' }],
    fmt: rupiah,
    get debit() { return this.lines.reduce((s, l) => s + (Number(l.debit) || 0), 0); },
    get credit() { return this.lines.reduce((s, l) => s + (Number(l.credit) || 0), 0); },
    get diff() { return Math.round((this.debit - this.credit) * 100) / 100; },
    get balanced() { return this.debit > 0 && this.diff === 0; },
    add() { this.lines.push({ account_id: '', debit: '', credit: '', memo: '' }); },
    remove(i) { if (this.lines.length > 2) this.lines.splice(i, 1); },
    balance(i) { const l = this.lines[i]; const d = this.diff; if (d > 0) { l.credit = (Number(l.credit) || 0) + d; l.debit = ''; } else if (d < 0) { l.debit = (Number(l.debit) || 0) - d; l.credit = ''; } },
}));

/* ------------------------------------------------------------------ kanban CRM (drag & drop) */
Alpine.data('kanban', (cfg) => ({
    dragging: null, over: null,
    start(id, e) { this.dragging = id; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(id)); },
    async drop(stage) {
        const id = this.dragging;
        this.dragging = null; this.over = null;
        if (!id) return;
        const card = document.querySelector(`[data-lead="${id}"]`);
        if (!card || card.closest('[data-stage]').dataset.stage === stage) return;
        let reason = '';
        if (stage === 'lost') { reason = window.prompt('Alasan lead ini kalah / batal?', '') ?? ''; }
        const body = new FormData(); body.append('stage', stage); body.append('lost_reason', reason); body.append('_token', csrf());
        const r = await fetch(cfg.stageUrl.replace('__ID__', id), { method: 'POST', body, headers: { Accept: 'application/json' } });
        if (r.ok) window.location.reload();
    },
}));

Alpine.start();
