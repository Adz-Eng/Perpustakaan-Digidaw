{{-- SweetAlert saat form belum diisi / ada isian yang salah. Disertakan setelah SweetAlert dimuat. --}}
<script>
    (function () {
        let kolomSalah = [];

        function namaKolom(el) {
            let label = el.id ? el.form.querySelector('label[for="' + el.id + '"]') : null;
            if (!label) {
                const wadah = el.closest('.mb-3, .mb-4, [class*="col-"]');
                label = wadah ? wadah.querySelector('label') : null;
            }
            return (label ? label.textContent : el.name).replace(/\*/g, '').replace(/\s+/g, ' ').trim();
        }

        function daftar(baris) {
            const ul = document.createElement('ul');
            ul.className = 'text-start mb-0';
            baris.forEach(function (teks) {
                const li = document.createElement('li');
                li.textContent = teks;
                ul.appendChild(li);
            });
            return ul;
        }

        function tampilkan() {
            const salah = kolomSalah;
            kolomSalah = [];
            const semuaKosong = salah.every(function (el) { return el.validity.valueMissing; });
            const baris = salah.map(function (el) {
                return namaKolom(el) + (el.validity.valueMissing ? ' belum diisi' : ': ' + el.validationMessage);
            });

            Swal.fire({
                icon: 'warning',
                title: semuaKosong ? 'Form belum diisi' : 'Periksa kembali isian',
                html: daftar(Array.from(new Set(baris))),
                confirmButtonText: 'Oke',
                returnFocus: false,
                didClose: function () {
                    const pertama = salah[0];
                    if (pertama.tomselect) pertama.tomselect.focus(); else pertama.focus();
                }
            });
        }

        // Peristiwa "invalid" muncul saat browser menolak mengirim form
        document.addEventListener('invalid', function (e) {
            const el = e.target;
            const form = el.form;
            if (!form || (form.getAttribute('method') || '').toLowerCase() !== 'post' || form.hasAttribute('data-no-loading')) return;

            e.preventDefault(); // gelembung bawaan browser diganti SweetAlert
            el.classList.add('is-invalid');
            el.addEventListener('input', function () { el.classList.remove('is-invalid'); }, { once: true });
            el.addEventListener('change', function () { el.classList.remove('is-invalid'); }, { once: true });

            if (kolomSalah.length === 0) setTimeout(tampilkan, 0);
            kolomSalah.push(el);
        }, true);
    })();
</script>
@if ($errors->any())
    <script>
        // Pesan validasi dari server
        document.addEventListener('DOMContentLoaded', function () {
            const ul = document.createElement('ul');
            ul.className = 'text-start mb-0';
            @json($errors->all()).forEach(function (pesan) {
                const li = document.createElement('li');
                li.textContent = pesan;
                ul.appendChild(li);
            });
            Swal.fire({ icon: 'warning', title: 'Periksa kembali isian', html: ul, confirmButtonText: 'Oke' });
        });
    </script>
@endif