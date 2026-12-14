const BTN = 'inline-flex items-center justify-center rounded-lg px-4 py-2 text-sm font-medium cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-surface';
const BTN_PRIMARY = BTN + ' bg-primary text-white hover:bg-[#117ec2] focus-visible:ring-primary/50';
const BTN_DANGER  = BTN + ' bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500/50';
const BTN_CANCEL  = BTN + ' border border-line-strong bg-surface text-fg hover:bg-surface-muted focus-visible:ring-primary/40';

const classes = (danger = false) => ({
    popup: 'rounded-2xl! bg-surface! text-fg! border! border-line! shadow-2xl! p-6! w-[24rem]! max-w-[calc(100vw-2rem)]!',
    title: 'text-base! font-semibold! text-fg! p-0! text-center!',
    htmlContainer: 'text-sm! text-fg-soft! m-0! mt-2! p-0! text-center! leading-relaxed!',
    actions: 'w-full! mt-6! gap-2! justify-center! flex-col-reverse! sm:flex-row!',
    confirmButton: (danger ? BTN_DANGER : BTN_PRIMARY) + ' w-full sm:w-auto',
    cancelButton: BTN_CANCEL + ' w-full sm:w-auto',
});

if (window.Swal) {
    const themed = window.Swal.mixin({
        buttonsStyling: false,
        reverseButtons: true,
        heightAuto: false,
        backdrop: 'rgba(15, 23, 42, .5)',
        customClass: classes(false),
    });
    window.Swal = themed;

    window.appConfirm = (opts = {}) => themed.fire({
        icon: opts.danger ? 'warning' : 'question',
        title: opts.title ?? 'Apakah Anda yakin?',
        text: opts.text ?? '',
        showCancelButton: true,
        focusCancel: !!opts.danger,
        confirmButtonText: opts.confirmText ?? 'Ya, lanjutkan',
        cancelButtonText: opts.cancelText ?? 'Batal',
        customClass: classes(!!opts.danger),
    }).then(result => result.isConfirmed);
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm], .delete-form')) return;

    const isDelete = form.classList.contains('delete-form');
    const danger = isDelete || form.dataset.confirmVariant === 'danger';
    const text = form.dataset.confirm || form.dataset.text
        || (isDelete ? 'Data yang dihapus tidak dapat dikembalikan.' : '');

    if (!window.appConfirm) {               // fallback kalau CDN SweetAlert gagal dimuat
        if (!window.confirm(text || 'Lanjutkan?')) e.preventDefault();
        return;
    }

    e.preventDefault();
    window.appConfirm({
        title: form.dataset.confirmTitle || form.dataset.title,
        text,
        danger,
        confirmText: form.dataset.confirmButton || (isDelete ? 'Ya, hapus' : 'Ya, lanjutkan'),
    }).then(ok => { if (ok) form.submit(); });
});
