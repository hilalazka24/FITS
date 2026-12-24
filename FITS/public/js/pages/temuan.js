// Halaman Lapor Temuan (PIC: Ahmad 'Aaqila Akbar)
// 1. Langkah 1: foto dari galeri atau langsung dari kamera.
// (Peta dan lokasi penemuan di langkah 2 ada di public/js/peta-lokasi.js.)
(() => {
    'use strict';

    /* ---------- 1. Foto barang ---------- */

    const form = document.querySelector('[data-photo-form]');

    // Kirim satu input foto saja ke LaporanTemuanController::unggah_foto().
    const kirimFoto = (inputDipakai) => {
        form.querySelectorAll('[data-photo-input]').forEach((input) => {
            input.disabled = input !== inputDipakai;
        });
        form.submit();
    };

    if (form) {
        // Foto dari galeri (atau kamera bawaan HP): langsung dikirim setelah dipilih.
        form.querySelectorAll('[data-photo-input]').forEach((input) => {
            input.addEventListener('change', () => {
                if (input.files[0]) {
                    kirimFoto(input);
                }
            });
        });

        const kotak = document.querySelector('[data-camera]');
        const video = kotak.querySelector('[data-camera-video]');
        const pratinjau = kotak.querySelector('[data-camera-preview]');
        const kosong = kotak.querySelector('[data-camera-empty]');
        const kontrol = kotak.querySelector('[data-camera-controls]');
        const status = document.querySelector('[data-camera-status]');
        const cadangan = form.querySelector('[data-camera-fallback]');
        let stream = null;
        let arahKamera = 'environment'; // kamera belakang

        const tampilkanStatus = (pesan) => {
            status.textContent = pesan;
            status.hidden = !pesan;
        };

        const matikanKamera = () => {
            if (stream) {
                stream.getTracks().forEach((track) => track.stop());
                stream = null;
            }
            video.hidden = true;
            kontrol.hidden = true;
            if (pratinjau.getAttribute('src')) {
                pratinjau.hidden = false;
            } else {
                kosong.hidden = false;
            }
        };

        const nyalakanKamera = async () => {
            // Kamera di halaman butuh HTTPS atau localhost. Jika tidak bisa, pakai kamera bawaan HP.
            if (!navigator.mediaDevices?.getUserMedia) {
                tampilkanStatus('Browser ini tidak bisa membuka kamera langsung. Membuka kamera bawaan...');
                cadangan.click();
                return;
            }

            try {
                matikanKamera();
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: arahKamera }, width: { ideal: 1280 }, height: { ideal: 960 } },
                    audio: false,
                });
                video.srcObject = stream;
                video.hidden = false;
                kontrol.hidden = false;
                pratinjau.hidden = true;
                kosong.hidden = true;
                tampilkanStatus('');
            } catch (error) {
                const pesan = error.name === 'NotAllowedError'
                    ? 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau pilih foto dari galeri.'
                    : 'Kamera tidak ditemukan atau sedang dipakai aplikasi lain.';
                tampilkanStatus(pesan);
                matikanKamera();
            }
        };

        // Ambil satu bingkai dari video, ubah jadi file JPG, lalu kirim seperti foto biasa.
        const jepret = () => {
            if (!stream || !video.videoWidth) {
                return;
            }

            const kanvas = document.createElement('canvas');
            kanvas.width = video.videoWidth;
            kanvas.height = video.videoHeight;
            kanvas.getContext('2d').drawImage(video, 0, 0);

            kanvas.toBlob((blob) => {
                const file = new File([blob], `kamera-${Date.now()}.jpg`, { type: 'image/jpeg' });
                const transfer = new DataTransfer();
                transfer.items.add(file);
                cadangan.files = transfer.files;

                pratinjau.src = URL.createObjectURL(blob);
                matikanKamera();
                tampilkanStatus('Mengunggah foto...');
                kirimFoto(cadangan);
            }, 'image/jpeg', 0.9);
        };

        form.querySelector('[data-camera-open]').addEventListener('click', nyalakanKamera);
        kotak.querySelector('[data-camera-shutter]').addEventListener('click', jepret);
        kotak.querySelector('[data-camera-close]').addEventListener('click', matikanKamera);
        kotak.querySelector('[data-camera-switch]').addEventListener('click', () => {
            arahKamera = arahKamera === 'environment' ? 'user' : 'environment';
            nyalakanKamera();
        });
        window.addEventListener('pagehide', matikanKamera);
    }
})();
