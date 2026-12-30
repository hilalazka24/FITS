// Halaman AI Filter: kenali jenis dan warna barang dari foto (PIC: Athallah Hilman Hilalazka)
//
// Model computer vision (MobileCLIP-S0) dijalankan di browser dengan ONNX Runtime Web.
// Foto TIDAK dikirim ke server, dan tidak ada API AI berbayar.
// Cara kerja: foto diubah menjadi vektor, lalu dibandingkan dengan vektor nama barang dan
// warna di public/js/ai-label.json. Yang paling mirip dipakai untuk mencari.
(() => {
    'use strict';

    const kotakFoto = document.querySelector('[data-ai-foto]');
    if (!kotakFoto) {
        return;
    }

    const ORT = 'https://cdn.jsdelivr.net/npm/onnxruntime-web@1.31.1/dist/';
    const ORT_INTEGRITY = 'sha384-tNxIwEqSlcdvKtUte98AsccPbDKM958LBXB/+3BLS42TTihXHKTWgdqPqXI/lot8';
    const MODEL = 'https://huggingface.co/Xenova/mobileclip_s0/resolve/757d59c9c6870a76a4b0306f05f5061bca15c39f/onnx/vision_model_fp16.onnx';
    const NAMA_CACHE = 'fits-ai-model-v1';
    const UKURAN = 256; // ukuran gambar yang diminta model
    const BATAS_YAKIN = 0.4; // di bawah ini pengguna diminta memeriksa tebakan

    const form = kotakFoto.closest('form');
    const ambil = (nama) => kotakFoto.querySelector(`[data-${nama}]`);
    const pratinjau = ambil('camera-preview');
    const video = ambil('camera-video');
    const kosong = ambil('camera-empty');
    const kontrol = ambil('camera-controls');
    const status = ambil('ai-status');
    const hasil = ambil('ai-hasil');
    const kameraBawaan = ambil('camera-fallback');
    const jenis = form.querySelector('[name="jenis"]');
    const ciri = form.querySelector('[name="ciri"]');

    const tampilkanStatus = (pesan) => {
        status.textContent = pesan;
        status.hidden = !pesan;
    };

    /* ---------- 1. Model (diunduh saat foto pertama dipilih) ---------- */

    const muatSkrip = (src, integrity) => new Promise((selesai, gagal) => {
        const skrip = document.createElement('script');
        skrip.src = src;
        skrip.integrity = integrity;
        skrip.crossOrigin = 'anonymous';
        skrip.onload = selesai;
        skrip.onerror = () => gagal(new Error('ONNX Runtime gagal dimuat'));
        document.head.append(skrip);
    });

    // Unduh model sekali, lalu simpan di browser supaya pencarian berikutnya cepat.
    const unduhModel = async () => {
        const cache = 'caches' in window ? await caches.open(NAMA_CACHE).catch(() => null) : null;
        const tersimpan = await cache?.match(MODEL);
        if (tersimpan) {
            return tersimpan.arrayBuffer();
        }

        const respons = await fetch(MODEL);
        if (!respons.ok) {
            throw new Error(`Model gagal diunduh (${respons.status})`);
        }

        const total = Number(respons.headers.get('Content-Length')) || 22876479;
        const pembaca = respons.body.getReader();
        const potongan = [];
        let diterima = 0;
        for (;;) {
            const { done, value } = await pembaca.read();
            if (done) {
                break;
            }
            potongan.push(value);
            diterima += value.length;
            tampilkanStatus(`Mengunduh model AI (sekali saja, 23 MB)... ${Math.min(100, Math.round(diterima / total * 100))}%`);
        }

        const berkas = new Blob(potongan);
        await cache?.put(MODEL, new Response(berkas)).catch(() => {});
        return berkas.arrayBuffer();
    };

    const keVektor = (base64) => normalkan(Float32Array.from(atob(base64), (huruf) => (huruf.charCodeAt(0) << 24) >> 24));

    const normalkan = (vektor) => {
        const panjang = Math.hypot(...vektor);
        return vektor.map((nilai) => nilai / panjang);
    };

    let siap = null;
    const siapkanModel = () => {
        siap ??= (async () => {
            const [label, model] = await Promise.all([
                fetch(kotakFoto.dataset.label).then((respons) => {
                    if (!respons.ok) {
                        throw new Error('ai-label.json tidak ditemukan');
                    }
                    return respons.json();
                }),
                unduhModel(),
                window.ort ? null : muatSkrip(`${ORT}ort.wasm.min.js`, ORT_INTEGRITY),
            ]);
            window.ort.env.wasm.wasmPaths = ORT;
            window.ort.env.wasm.numThreads = 1;

            const siapkanLabel = (daftar) => daftar.map(({ nama, vektor }) => ({ nama, vektor: keVektor(vektor) }));
            return {
                sesi: await window.ort.InferenceSession.create(model),
                barang: siapkanLabel(label.barang),
                warna: siapkanLabel(label.warna),
            };
        })().catch((error) => {
            siap = null; // boleh dicoba lagi
            throw error;
        });
        return siap;
    };

    /* ---------- 2. Kenali foto ---------- */

    // Bagian tengah foto → 256x256 → angka 0-1 dengan urutan merah, hijau, biru.
    const keTensor = (gambar) => {
        const kanvas = document.createElement('canvas');
        kanvas.width = UKURAN;
        kanvas.height = UKURAN;
        const konteks = kanvas.getContext('2d', { willReadFrequently: true });
        konteks.fillStyle = '#fff';
        konteks.fillRect(0, 0, UKURAN, UKURAN);
        konteks.imageSmoothingQuality = 'high';
        const sisi = Math.min(gambar.width, gambar.height);
        konteks.drawImage(gambar, (gambar.width - sisi) / 2, (gambar.height - sisi) / 2, sisi, sisi, 0, 0, UKURAN, UKURAN);

        const piksel = konteks.getImageData(0, 0, UKURAN, UKURAN).data;
        const luas = UKURAN * UKURAN;
        const data = new Float32Array(3 * luas);
        for (let i = 0; i < luas; i++) {
            data[i] = piksel[i * 4] / 255;
            data[i + luas] = piksel[i * 4 + 1] / 255;
            data[i + 2 * luas] = piksel[i * 4 + 2] / 255;
        }
        return new window.ort.Tensor('float32', data, [1, 3, UKURAN, UKURAN]);
    };

    // Urutkan label dari yang paling mirip, dengan peluang 0-1.
    const urutkan = (daftar, vektorFoto) => {
        const nilai = daftar.map(({ nama, vektor }) => ({
            nama,
            bobot: Math.exp(100 * vektor.reduce((jumlah, angka, i) => jumlah + angka * vektorFoto[i], 0)),
        }));
        const total = nilai.reduce((jumlah, { bobot }) => jumlah + bobot, 0);
        return nilai
            .map(({ nama, bobot }) => ({ nama, peluang: bobot / total }))
            .sort((a, b) => b.peluang - a.peluang);
    };

    const kenali = async (berkas) => {
        const { sesi, barang, warna } = await siapkanModel();
        const gambar = await createImageBitmap(berkas);
        tampilkanStatus('Mengenali barang...');
        const keluaran = await sesi.run({ [sesi.inputNames[0]]: keTensor(gambar) });
        gambar.close();
        const vektorFoto = normalkan(Float32Array.from(keluaran[sesi.outputNames[0]].data));
        return { barang: urutkan(barang, vektorFoto), warna: urutkan(warna, vektorFoto) };
    };

    /* ---------- 3. Tampilkan pilihan jenis dan warna ---------- */

    const buatPilihan = (wadah, daftar, saatDipilih) => {
        wadah.replaceChildren(...daftar.map(({ nama }, urutan) => {
            const tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'ai-foto__pilihan';
            tombol.textContent = nama;
            tombol.setAttribute('aria-pressed', String(urutan === 0));
            tombol.addEventListener('click', () => {
                wadah.querySelectorAll('button').forEach((lain) => lain.setAttribute('aria-pressed', String(lain === tombol)));
                saatDipilih(nama);
            });
            return tombol;
        }));
        saatDipilih(daftar[0].nama);
    };

    let nomorFoto = 0;
    const prosesFoto = async (berkas) => {
        const nomor = ++nomorFoto; // hasil foto lama diabaikan jika foto diganti
        if (pratinjau.src.startsWith('blob:')) {
            URL.revokeObjectURL(pratinjau.src);
        }
        pratinjau.src = URL.createObjectURL(berkas);
        matikanKamera();
        hasil.hidden = true;
        tampilkanStatus('Menyiapkan model AI...');

        try {
            const { barang, warna } = await kenali(berkas);
            if (nomor !== nomorFoto) {
                return;
            }
            buatPilihan(ambil('ai-barang'), barang.slice(0, 5), (nama) => { jenis.value = nama; });
            buatPilihan(ambil('ai-warna'), warna.slice(0, 3), (nama) => { ciri.value = nama; });
            hasil.hidden = false;
            tampilkanStatus(barang[0].peluang < BATAS_YAKIN
                ? 'AI kurang yakin dengan foto ini. Periksa pilihan di bawah, atau foto ulang barangnya dari dekat.'
                : '');
        } catch (error) {
            console.error(error);
            if (nomor === nomorFoto) {
                tampilkanStatus('Foto tidak bisa dikenali. Periksa koneksi internet, lalu pilih fotonya lagi.');
            }
        }
    };

    /* ---------- 4. Kamera dan galeri ---------- */

    let stream = null;
    let arahKamera = 'environment'; // kamera belakang

    const matikanKamera = () => {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.hidden = true;
        kontrol.hidden = true;
        const adaFoto = Boolean(pratinjau.getAttribute('src'));
        pratinjau.hidden = !adaFoto;
        kosong.hidden = adaFoto;
    };

    const nyalakanKamera = async () => {
        // Kamera di halaman butuh HTTPS atau localhost. Jika tidak bisa, pakai kamera bawaan HP.
        if (!navigator.mediaDevices?.getUserMedia) {
            kameraBawaan.click();
            return;
        }

        matikanKamera();
        try {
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
            tampilkanStatus(error.name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau pilih foto dari galeri.'
                : 'Kamera tidak ditemukan atau sedang dipakai aplikasi lain.');
        }
    };

    const jepret = () => {
        if (!stream || !video.videoWidth) {
            return;
        }
        const kanvas = document.createElement('canvas');
        kanvas.width = video.videoWidth;
        kanvas.height = video.videoHeight;
        kanvas.getContext('2d').drawImage(video, 0, 0);
        kanvas.toBlob(prosesFoto, 'image/jpeg', 0.9);
    };

    ambil('camera-open').addEventListener('click', nyalakanKamera);
    ambil('camera-shutter').addEventListener('click', jepret);
    ambil('camera-close').addEventListener('click', matikanKamera);
    ambil('camera-switch').addEventListener('click', () => {
        arahKamera = arahKamera === 'environment' ? 'user' : 'environment';
        nyalakanKamera();
    });
    window.addEventListener('pagehide', matikanKamera);

    kotakFoto.querySelectorAll('input[type="file"]').forEach((input) => {
        input.addEventListener('change', () => {
            if (input.files[0]) {
                prosesFoto(input.files[0]);
            }
            input.value = ''; // foto yang sama boleh dipilih lagi
        });
    });
})();
