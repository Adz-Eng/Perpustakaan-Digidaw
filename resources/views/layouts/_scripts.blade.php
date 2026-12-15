<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script>
    /* Cegah kirim ganda + tampilkan SweetAlert loading pada semua form POST */
    (function () {
        let sedangKirim = false;
        let pewaktu = null;

        function tokenBaru() {
            if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
            return Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
        }

        function isiToken() {
            document.querySelectorAll('form').forEach(function (f) {
                if ((f.getAttribute('method') || '').toLowerCase() !== 'post') return;
                let h = f.querySelector('input[name="_form_token"]');
                if (!h) {
                    h = document.createElement('input');
                    h.type = 'hidden';
                    h.name = '_form_token';
                    f.appendChild(h);
                }
                h.value = tokenBaru();
            });
        }

        function tampilkanLoading(teks) {
            Swal.fire({
                title: teks,
                text: 'Mohon tunggu sebentar...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: function () { Swal.showLoading(); }
            });
        }

        function pulihkan() {
            sedangKirim = false;
            clearTimeout(pewaktu);
            if (Swal.isVisible() && Swal.isLoading()) Swal.close();
            isiToken();
        }

        document.addEventListener('DOMContentLoaded', isiToken);

        // Tombol "kembali" browser bisa memulihkan halaman dari cache dalam keadaan loading
        window.addEventListener('pageshow', function (e) { if (e.persisted) pulihkan(); });

        // Dialog konfirmasi SweetAlert untuk form/tombol ber-atribut data-confirm
        function konfirmasi(form, pemicu, lanjut) {
            const sumber = (pemicu && pemicu.dataset.confirm) ? pemicu : form;
            const spoof = form.querySelector('input[name="_method"]');
            const hapus = spoof && spoof.value.toUpperCase() === 'DELETE';
            const tambahan = sumber.dataset.confirmText || (hapus ? 'Data yang dihapus tidak dapat dikembalikan!' : '');

            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: (sumber.dataset.confirm + ' ' + tambahan).trim(),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: sumber.dataset.confirmTone === 'success' ? '#198754' : '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: sumber.dataset.confirmOk || (hapus ? 'Ya, hapus!' : 'Ya, lanjutkan!'),
                cancelButtonText: 'Batal'
            }).then(function (hasil) {
                if (hasil.isConfirmed) lanjut(); // setelah konfirmasi barulah loading ditampilkan
            });
        }

        document.addEventListener('submit', function (e) {
            const f = e.target;
            if (!(f instanceof HTMLFormElement)) return;
            if ((f.getAttribute('method') || '').toLowerCase() !== 'post') return;
            if (f.hasAttribute('data-no-loading')) return;
            if (e.defaultPrevented) return;

            if (sedangKirim) { e.preventDefault(); return; } // klik berulang diabaikan

            // Langkah 1: minta konfirmasi dulu bila form/tombol meminta
            const pemicu = e.submitter || null;
            const perluKonfirmasi = (pemicu && pemicu.dataset.confirm) || f.dataset.confirm;

            if (perluKonfirmasi && !f.__terkonfirmasi) {
                e.preventDefault();
                if (Swal.isVisible()) return;
                konfirmasi(f, pemicu, function () {
                    f.__terkonfirmasi = true;
                    try {
                        if (f.requestSubmit) f.requestSubmit(pemicu || undefined); else f.submit();
                    } finally {
                        f.__terkonfirmasi = false; // event submit dikirim sinkron, jadi aman direset
                    }
                });
                return;
            }

            // Langkah 2: kirim dengan SweetAlert loading
            sedangKirim = true;

            const spoof = f.querySelector('input[name="_method"]');
            tampilkanLoading(spoof && spoof.value.toUpperCase() === 'DELETE' ? 'Menghapus...' : 'Menyimpan...');

            pewaktu = setTimeout(function () {
                pulihkan();
                Swal.fire({ icon: 'error', title: 'Tidak ada respons', text: 'Server tidak merespons. Silakan coba lagi.' });
            }, 120000);
        });
    })();
</script>
@if (session('success') || session('error'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: @json(session('success')),
                    timer: 2800,
                    timerProgressBar: true,
                    showConfirmButton: false
                });
            @elseif (session('error'))
                Swal.fire({ icon: 'error', title: 'Gagal', text: @json(session('error')) });
            @endif
        });
    </script>
@endif