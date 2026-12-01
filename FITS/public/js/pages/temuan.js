(() => {
    'use strict';

    // Saat foto dipilih (Galeri atau Kamera), langsung kirim ke server.
    // Foto disimpan oleh LaporanTemuanController@unggahFoto, lalu halaman menampilkan pratinjaunya.
    document.querySelectorAll('[data-photo-input]').forEach((input) => {
        input.addEventListener('change', () => {
            if (!input.files[0]) {
                return;
            }

            // Hanya kirim input yang dipakai (input lain dinonaktifkan supaya tidak ikut terkirim kosong).
            input.form.querySelectorAll('[data-photo-input]').forEach((lain) => {
                lain.disabled = lain !== input;
            });
            input.form.submit();
        });
    });
})();
