import './bootstrap';

window.loadChartJs = async function () {
    if (window.Chart) return window.Chart;
    const mod = await import('chart.js/auto');
    window.Chart = mod.default;
    return window.Chart;
};

window.parseRupiah = function (val) {
    if (typeof val === 'number') return Math.round(val);
    const str = String(val ?? '').trim();
    if (!str) return 0;
    const neg = str.startsWith('-');
    const digits = str.replace(/[^0-9]/g, '');
    const num = digits ? parseInt(digits, 10) : 0;
    return neg ? -num : num;
};

window.formatRupiah = function (num, withPrefix = true) {
    const n = Math.round(Number(num) || 0);
    const formatted = Math.abs(n).toLocaleString('id-ID');
    if (!withPrefix) return n < 0 ? '-' + formatted : formatted;
    return (n < 0 ? '-Rp ' : 'Rp ') + formatted;
};

function bindRupiahInputs(root = document) {
    root.querySelectorAll('[data-rupiah-input]').forEach((input) => {
        if (input.dataset.rupiahBound) return;
        input.dataset.rupiahBound = '1';

        const formatSelf = () => {
            const allowNeg = input.dataset.allowNegative === 'true';
            const raw = input.value.trim();
            if (raw === '' || (allowNeg && raw === '-')) return;
            const neg = allowNeg && raw.startsWith('-');
            const digits = raw.replace(/[^0-9]/g, '');
            if (!digits) {
                input.value = neg ? '-' : '';
                return;
            }
            const formatted = parseInt(digits, 10).toLocaleString('id-ID');
            input.value = neg ? '-' + formatted : formatted;
        };

        input.addEventListener('input', formatSelf);
        input.addEventListener('blur', formatSelf);
        if (input.value) formatSelf();
    });
}

window.bindRupiahInputs = bindRupiahInputs;

window.toggleRinoTheme = function () {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('rinonet_theme', isDark ? 'dark' : 'light');
    window.dispatchEvent(new CustomEvent('rinonet-theme-changed', { detail: { isDark } }));
};

document.addEventListener('DOMContentLoaded', () => {
    bindRupiahInputs(document);
});
