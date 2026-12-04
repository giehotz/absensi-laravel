<script>
(() => {
    if (window.__neoDialogsInitialized) return;
    window.__neoDialogsInitialized = true;

    const TONE_MAP = {
        danger: { icon: 'warning', btnColor: '#FF6B6B', confirmText: 'Ya, Lanjutkan', title: 'Konfirmasi Hapus / Reset' },
        primary: { icon: 'question', btnColor: '#5294FF', confirmText: 'Ya, Simpan', title: 'Konfirmasi Tindakan' },
        success: { icon: 'question', btnColor: '#20C997', confirmText: 'Ya, Lanjutkan', title: 'Konfirmasi' },
        warning: { icon: 'warning', btnColor: '#FFD43B', confirmText: 'Mengerti', title: 'Perhatian' },
        error: { icon: 'error', btnColor: '#FF6B6B', confirmText: 'Tutup', title: 'Terjadi Kesalahan' },
        info: { icon: 'info', btnColor: '#5294FF', confirmText: 'OK', title: 'Informasi' },
    };

    const SWAL_CLASSES = {
        popup: 'border-4 border-black rounded-xl shadow-[6px_6px_0px_0px_#000]',
        title: 'font-black text-slate-900 text-base',
        htmlContainer: 'text-xs font-semibold text-slate-700',
        confirmButton: 'border-2 border-black rounded-lg font-black text-xs px-4 py-2 shadow-[2px_2px_0px_0px_#000]',
        cancelButton: 'border-2 border-black rounded-lg font-black text-xs px-4 py-2',
    };

    window.neoConfirm = async function neoConfirm(messageOrOpts, maybeOpts = {}) {
        const opts = typeof messageOrOpts === 'string'
            ? { text: messageOrOpts, ...maybeOpts }
            : (messageOrOpts || {});
        const tone = TONE_MAP[opts.tone || 'danger'] || TONE_MAP.danger;

        if (typeof window.Swal === 'undefined') {
            return window.confirm(opts.text || 'Lanjutkan tindakan ini?');
        }

        const result = await window.Swal.fire({
            icon: opts.icon || tone.icon,
            title: opts.title || tone.title,
            text: opts.text || '',
            showCancelButton: true,
            confirmButtonText: opts.confirmText || tone.confirmText,
            cancelButtonText: opts.cancelText || 'Batal',
            confirmButtonColor: tone.btnColor,
            cancelButtonColor: '#E2E8F0',
            reverseButtons: true,
            focusCancel: (opts.tone || 'danger') === 'danger',
            customClass: {
                ...SWAL_CLASSES,
                confirmButton: `${SWAL_CLASSES.confirmButton} ${(opts.tone === 'warning' || opts.tone === 'success') ? 'text-black' : 'text-white'}`,
                cancelButton: `${SWAL_CLASSES.cancelButton} text-slate-900`,
            },
        });

        return Boolean(result.isConfirmed);
    };

    window.neoAlert = async function neoAlert(message, toneOrOpts = 'warning', maybeTitle = null) {
        const opts = typeof toneOrOpts === 'string'
            ? { tone: toneOrOpts, title: maybeTitle }
            : (toneOrOpts || {});
        const tone = TONE_MAP[opts.tone || 'warning'] || TONE_MAP.warning;

        if (typeof window.Swal === 'undefined') {
            window.alert(message);
            return;
        }

        await window.Swal.fire({
            icon: opts.icon || tone.icon,
            title: opts.title || tone.title,
            text: String(message || ''),
            confirmButtonText: opts.confirmText || tone.confirmText,
            confirmButtonColor: tone.btnColor,
            customClass: {
                ...SWAL_CLASSES,
                confirmButton: `${SWAL_CLASSES.confirmButton} ${opts.tone === 'warning' ? 'text-black' : 'text-white'}`,
            },
        });
    };

    // Intercept <form data-confirm="...">
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const message = form.dataset.confirm;
        if (!message || form.dataset.confirmBypass === '1') return;

        event.preventDefault();
        const confirmed = await window.neoConfirm({
            text: message,
            title: form.dataset.confirmTitle || undefined,
            confirmText: form.dataset.confirmOk || undefined,
            tone: form.dataset.confirmTone || 'danger',
        });

        if (confirmed) {
            form.dataset.confirmBypass = '1';
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }
    });

    // Intercept <button data-confirm="..."> (e.g., external form="...")
    document.addEventListener('click', async (event) => {
        const btn = event.target instanceof Element ? event.target.closest('button[data-confirm]') : null;
        if (!btn) return;
        if (btn.dataset.confirmBypass === '1') {
            delete btn.dataset.confirmBypass;
            return;
        }

        event.preventDefault();
        const confirmed = await window.neoConfirm({
            text: btn.dataset.confirm,
            title: btn.dataset.confirmTitle || undefined,
            confirmText: btn.dataset.confirmOk || undefined,
            tone: btn.dataset.confirmTone || 'danger',
        });

        if (confirmed) {
            const targetFormId = btn.getAttribute('form');
            const targetForm = targetFormId ? document.getElementById(targetFormId) : btn.closest('form');
            if (targetForm) {
                targetForm.dataset.confirmBypass = '1';
                if (typeof targetForm.requestSubmit === 'function') {
                    targetForm.requestSubmit();
                } else {
                    targetForm.submit();
                }
            }
        }
    });
})();
</script>
