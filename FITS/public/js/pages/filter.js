// Halaman Filter Barang Temuan (PIC: Athallah Hilman Hilalazka)
// - Angka di tombol "Terapkan Filter (n)" = jumlah filter yang sedang dipilih.
// - Tombol "Reset" mengosongkan semua pilihan.
(() => {
    'use strict';

    const form = document.getElementById('filter-form');
    const jumlah = document.getElementById('filter-count');

    if (!form || !jumlah) {
        return;
    }

    const hitung = () => {
        let total = 0;
        form.querySelectorAll('[data-count]').forEach((input) => {
            const dipilih = input.type === 'checkbox' || input.type === 'radio' ? input.checked : input.value !== '';
            if (dipilih) {
                total += 1;
            }
        });
        jumlah.textContent = total;
    };

    form.addEventListener('change', hitung);

    form.addEventListener('reset', (event) => {
        event.preventDefault();
        form.querySelectorAll('input').forEach((input) => {
            if (input.type === 'checkbox' || input.type === 'radio') {
                input.checked = input.name === 'kategori' && input.value === '';
            } else {
                input.value = '';
            }
        });
        hitung();
    });

    // Jangan kirim isian kosong supaya alamat hasil filter tetap rapi.
    form.addEventListener('submit', () => {
        form.querySelectorAll('input').forEach((input) => {
            if ((input.type === 'date' || input.type === 'radio') && input.value === '') {
                input.disabled = true;
            }
        });
    });

    hitung();
})();
