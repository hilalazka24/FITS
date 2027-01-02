// Perilaku kecil yang dipakai di banyak halaman FITS.
(() => {
    'use strict';

    // Input tanggal: kalender pop-up muncul saat kolom atau ikon kalender diklik.
    // Kolom memakai <input type="date">, jadi nilai yang dikirim selalu berformat YYYY-MM-DD.
    const bukaKalender = (input) => {
        if (typeof input.showPicker === 'function') {
            try {
                input.showPicker();
            } catch (error) {
                // showPicker() hanya boleh dipanggil dari klik pengguna; abaikan jika ditolak browser.
            }
        }
    };

    document.querySelectorAll('[data-date-input]').forEach((input) => {
        input.type = 'date';
        // Ikon kalender di sebelah kolom tidak menangkap klik (pointer-events: none), jadi klik ikon juga membuka kalender.
        input.addEventListener('click', () => bukaKalender(input));
    });

    // Chip kategori yang aktif digeser supaya terlihat (misalnya "Kunci" di ujung kanan).
    document.querySelectorAll('.chip-group--scroll .is-active').forEach((chip) => {
        chip.parentElement.scrollLeft = chip.offsetLeft - chip.parentElement.offsetLeft - 16;
    });

    // Kotak unggah: tampilkan pratinjau gambar atau nama file yang dipilih.
    document.querySelectorAll('[data-file-preview]').forEach((box) => {
        const input = box.querySelector('input[type="file"]');
        const label = box.querySelector('[data-file-label]');

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) {
                return;
            }

            if (file.type.startsWith('image/')) {
                let img = box.querySelector('img');
                if (!img) {
                    img = document.createElement('img');
                    img.alt = 'Pratinjau foto barang';
                    box.prepend(img);
                }
                img.src = URL.createObjectURL(file);
                box.querySelectorAll('.icon').forEach((icon) => {
                    icon.hidden = true;
                });
            }

            if (label) {
                label.textContent = file.name;
            }
        });
    });
})();
