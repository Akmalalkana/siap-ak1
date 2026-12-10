/**
 * SIPENTAKER Global Helpers & Readonly Calendar/Month Pickers (Alpine.js v3)
 */
window.sipentakerFetch = async (url, options = {}) => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken,
        ...(options.headers || {}),
    };

    if (options.body && !(options.body instanceof FormData) && typeof options.body === 'object') {
        headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(options.body);
    }

    const response = await fetch(url, { ...options, headers });
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const error = new Error(data.message || `Permintaan gagal (HTTP ${response.status}).`);
        error.status = response.status;
        error.errors = data.errors || {};
        throw error;
    }

    return data;
};

window.siapConfirm = function (options = {}) {
    window.dispatchEvent(new CustomEvent('siap-dialog-open', {
        detail: {
            mode: 'confirm',
            title: options.title || 'Konfirmasi Penghapusan',
            message: options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            confirmText: options.confirmText || 'Ya, Hapus',
            onConfirm: typeof options.onConfirm === 'function' ? options.onConfirm : null,
        },
    }));
};

window.siapConfirmForm = function (formEl, message, title = 'Konfirmasi Hapus Data') {
    if (!formEl) return;
    window.siapConfirm({
        title,
        message,
        confirmText: 'Ya, Hapus',
        onConfirm: () => {
            HTMLFormElement.prototype.submit.call(formEl);
        },
    });
};

window.siapAlert = function (message, title = 'Informasi Sistem') {
    window.dispatchEvent(new CustomEvent('siap-dialog-open', {
        detail: {
            mode: 'alert',
            title,
            message: String(message || 'Terjadi kesalahan pada permintaan.'),
            confirmText: 'OK',
            onConfirm: null,
        },
    }));
};

window.siapDialogModal = function () {
    return {
        open: false,
        mode: 'confirm',
        title: '',
        message: '',
        confirmText: 'Ya, Hapus',
        busy: false,
        onConfirmCallback: null,

        showDialog(detail = {}) {
            this.mode = detail.mode || 'confirm';
            this.title = detail.title || 'Konfirmasi';
            this.message = detail.message || '';
            this.confirmText = detail.confirmText || 'Ya, Hapus';
            this.onConfirmCallback = detail.onConfirm || null;
            this.busy = false;
            this.open = true;
        },

        closeDialog() {
            if (this.busy) return;
            this.open = false;
            this.onConfirmCallback = null;
        },

        async confirmAction() {
            if (this.busy) return;
            const cb = this.onConfirmCallback;
            if (!cb) {
                this.open = false;
                return;
            }
            this.busy = true;
            try {
                await cb();
                this.open = false;
                this.onConfirmCallback = null;
            } finally {
                this.busy = false;
            }
        },
    };
};

window.sipentakerDatePicker = function (config = {}) {
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const pad = (n) => String(n).padStart(2, '0');
    const today = new Date();
    const todayIso = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;

    let initYear = today.getFullYear();
    let initMonth = today.getMonth();
    let initialVal = (config.value || '').trim();

    if (/^\d{4}-\d{2}-\d{2}$/.test(initialVal)) {
        const [y, m] = initialVal.split('-').map(Number);
        initYear = y;
        initMonth = m - 1;
    } else {
        initialVal = todayIso;
    }

    return {
        open: false,
        value: initialVal,
        viewYear: initYear,
        viewMonth: initMonth,
        monthNames,
        dayHeaders: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],

        get displayValue() {
            if (!this.value || !/^\d{4}-\d{2}-\d{2}$/.test(this.value)) return '';
            const [y, m, d] = this.value.split('-');
            return `${d}-${m}-${y}`;
        },

        get yearOptions() {
            const current = new Date().getFullYear();
            const years = [];
            for (let y = current - 15; y <= current + 5; y++) {
                years.push(y);
            }
            if (!years.includes(this.viewYear)) {
                years.push(this.viewYear);
                years.sort((a, b) => a - b);
            }
            return years;
        },

        get daysGrid() {
            const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay();
            const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
            const cells = [];

            for (let i = 0; i < firstDay; i++) {
                cells.push({ empty: true, key: `e-${i}` });
            }

            for (let d = 1; d <= daysInMonth; d++) {
                const iso = `${this.viewYear}-${pad(this.viewMonth + 1)}-${pad(d)}`;
                cells.push({
                    empty: false,
                    key: iso,
                    day: d,
                    iso,
                    isToday: iso === todayIso,
                    isSelected: iso === this.value,
                });
            }

            return cells;
        },

        toggle() {
            this.open = !this.open;
            if (this.open && /^\d{4}-\d{2}-\d{2}$/.test(this.value)) {
                const [y, m] = this.value.split('-').map(Number);
                this.viewYear = y;
                this.viewMonth = m - 1;
            }
        },

        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        selectDate(iso) {
            this.value = iso;
            this.open = false;
        },

        selectToday() {
            const now = new Date();
            this.viewYear = now.getFullYear();
            this.viewMonth = now.getMonth();
            this.value = `${this.viewYear}-${pad(this.viewMonth + 1)}-${pad(now.getDate())}`;
            this.open = false;
        },
    };
};

window.sipentakerMonthPicker = function (config = {}) {
    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const shortMonths = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    const pad = (n) => String(n).padStart(2, '0');
    const now = new Date();
    const currentYm = `${now.getFullYear()}-${pad(now.getMonth() + 1)}`;

    let initYear = now.getFullYear();
    let initialVal = (config.value || '').trim();

    if (/^\d{4}-\d{2}$/.test(initialVal)) {
        initYear = Number(initialVal.split('-')[0]);
    } else {
        initialVal = currentYm;
    }

    return {
        open: false,
        value: initialVal,
        viewYear: initYear,
        shortMonths,

        get displayValue() {
            if (!this.value || !/^\d{4}-\d{2}$/.test(this.value)) return '';
            const [y, m] = this.value.split('-').map(Number);
            return `${monthNames[m - 1] || ''} ${y}`;
        },

        toggle() {
            this.open = !this.open;
            if (this.open && /^\d{4}-\d{2}$/.test(this.value)) {
                this.viewYear = Number(this.value.split('-')[0]);
            }
        },

        isSelected(monthIndex) {
            return this.value === `${this.viewYear}-${pad(monthIndex + 1)}`;
        },

        isCurrentMonth(monthIndex) {
            return currentYm === `${this.viewYear}-${pad(monthIndex + 1)}`;
        },

        selectMonth(monthIndex) {
            this.value = `${this.viewYear}-${pad(monthIndex + 1)}`;
            this.open = false;
        },

        selectThisMonth() {
            const d = new Date();
            this.viewYear = d.getFullYear();
            this.value = `${this.viewYear}-${pad(d.getMonth() + 1)}`;
            this.open = false;
        },
    };
};
