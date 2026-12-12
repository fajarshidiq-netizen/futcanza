<script>
document.addEventListener('DOMContentLoaded', () => {
    // Konfirmasi aksi berbahaya (batal / nonaktifkan / hapus)
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const pesan = form.getAttribute('data-confirm') || 'Apakah Anda yakin melanjutkan tindakan ini?';
            if (!window.confirm(pesan)) {
                e.preventDefault();
                e.stopImmediatePropagation();
            }
        });
    });

    // Indikator loading & cegah double submit pada form
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) {
                return;
            }
            const tombol = form.querySelector('button[data-loading-btn]');
            if (tombol) {
                if (tombol.disabled) {
                    e.preventDefault();
                    return;
                }
                const teksLoading = tombol.getAttribute('data-loading-text') || 'Memproses...';
                tombol.disabled = true;
                tombol.innerHTML = `<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg><span>${teksLoading}</span>`;
            }
        });
    });
});
</script>
