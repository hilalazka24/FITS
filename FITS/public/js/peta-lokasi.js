// Peta OpenStreetMap untuk memilih lokasi (tanpa library tambahan).
// Dipakai lewat resources/views/partials/peta-lokasi.blade.php dan halaman Pos Penyerahan.
//
// Cara kerja:
// - Peta digambar dari potongan gambar (tile) OpenStreetMap, bisa digeser dan diperbesar/diperkecil.
// - Ketuk/klik peta -> penanda dipasang -> koordinat diubah menjadi nama tempat (OpenStreetMap Nominatim)
//   -> kolom lokasi (data-target) terisi otomatis. Kolom tetap bisa diubah manual.
// - Tombol "Gunakan lokasi saya" memakai GPS browser lalu melakukan hal yang sama.
// - Sebaliknya, lokasi yang DIKETIK di kolom dicari di peta (sekitar kampus ITS) lalu ditandai dengan pin.
// - data-hanya-lihat: peta hanya untuk dilihat (tidak mengisi kolom), misalnya di halaman Pos Penyerahan.
// Koordinat tidak disimpan ke database; yang disimpan hanya teks nama lokasi.
(() => {
    'use strict';

    const UKURAN_TILE = 256;
    const ZOOM_MIN = 13;
    const ZOOM_MAKS = 19;

    // Rumus proyeksi Web Mercator: koordinat <-> piksel dunia pada zoom tertentu.
    const keX = (lng, z) => ((lng + 180) / 360) * UKURAN_TILE * 2 ** z;
    const keY = (lat, z) => {
        const rad = (lat * Math.PI) / 180;
        return ((1 - Math.log(Math.tan(rad) + 1 / Math.cos(rad)) / Math.PI) / 2) * UKURAN_TILE * 2 ** z;
    };
    const keLng = (x, z) => (x / (UKURAN_TILE * 2 ** z)) * 360 - 180;
    const keLat = (y, z) => {
        const n = Math.PI - (2 * Math.PI * y) / (UKURAN_TILE * 2 ** z);
        return (180 / Math.PI) * Math.atan(Math.sinh(n));
    };

    // Ubah koordinat menjadi nama tempat, misalnya "Perpustakaan ITS, Jalan Teknik Kimia".
    let permintaanTerakhir = null;
    const namaTempat = async (lat, lng) => {
        permintaanTerakhir?.abort();
        permintaanTerakhir = new AbortController();
        const url = `https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=id&lat=${lat}&lon=${lng}`;
        const respons = await fetch(url, { headers: { Accept: 'application/json' }, signal: permintaanTerakhir.signal });
        if (!respons.ok) {
            throw new Error('Nama tempat tidak ditemukan');
        }

        // Susunan: tempat spesifik (kantin, gedung, dll.), nama jalan, lalu kampus/kawasan.
        // Contoh: "Kantin Studi Pembangunan ITS, Lorong Lingpus" atau
        // "Jalan Teknik Komputer V, Institut Teknologi Sepuluh Nopember" jika titiknya bukan di gedung tertentu.
        const data = await respons.json();
        const alamat = data.address ?? {};
        const kawasanLuas = ['university', 'college', 'school', 'residential', 'suburb', 'neighbourhood'].includes(data.type);
        const bagian = kawasanLuas
            ? [alamat.road, data.name]
            : [data.name, alamat.road];
        if (!bagian.some(Boolean)) {
            bagian.push(alamat.village ?? alamat.suburb, alamat.city);
        }

        return [...new Set(bagian.filter(Boolean))].join(', ');
    };

    // Batas pencarian: kawasan kampus ITS Sukolilo dan sekitarnya.
    const BATAS_KAMPUS = '112.775,-7.265,112.815,-7.300';

    // Singkatan yang sering dipakai mahasiswa -> nama di OpenStreetMap.
    const SINGKATAN = {
        dsi: 'Sistem Informasi',
        perpus: 'Perpustakaan ITS',
        masjid: 'Masjid Manarul Ilmi',
        mmi: 'Masjid Manarul Ilmi',
        if: 'Teknik Informatika',
        informatika: 'Teknik Informatika',
    };

    // Ubah teks bebas menjadi paling banyak 3 kata kunci, yang paling mungkin ditemukan lebih dulu.
    // Contoh: "DSI Lantai 2" -> ["Sistem Informasi", "DSI", "DSI Lantai 2"].
    const kataKunciDari = (teks) => {
        const bersih = teks
            .split(',')[0]
            .replace(/\b(lantai|lt\.?)\s*\w+/gi, ' ')
            .replace(/\b(ruang(an)?|r\.|kelas)\b\s*[\w-]*/gi, ' ')
            .replace(/\b(gedung|departemen|dept\.?|jurusan)\b/gi, ' ')
            .replace(/\b\d+\b/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        const ganti = bersih.split(' ').map((kata) => {
            const nama = SINGKATAN[kata.toLowerCase()];
            return nama && !bersih.toLowerCase().includes(nama.toLowerCase()) ? nama : kata;
        }).join(' ');

        return [...new Set([ganti, bersih, teks.trim()])].filter((k) => k.length >= 3).slice(0, 3);
    };

    // Cari koordinat dari teks (OpenStreetMap Nominatim), hanya di sekitar kampus.
    const cariTempat = async (teks, signal) => {
        for (const [i, kata] of kataKunciDari(teks).entries()) {
            if (i > 0) {
                await new Promise((selesai) => setTimeout(selesai, 1100)); // batas Nominatim: 1 permintaan/detik
            }
            const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&accept-language=id&bounded=1&viewbox=${BATAS_KAMPUS}&q=${encodeURIComponent(kata)}`;
            const respons = await fetch(url, { headers: { Accept: 'application/json' }, signal });
            const hasil = respons.ok ? await respons.json() : [];
            if (hasil.length) {
                return { lat: Number(hasil[0].lat), lng: Number(hasil[0].lon), nama: hasil[0].name || kata };
            }
        }

        return null;
    };

    const buatPeta = (wadah) => {
        const kanvas = wadah.querySelector('[data-peta-kanvas]');
        const lapisTile = document.createElement('div');
        lapisTile.className = 'peta-lokasi__tiles';
        kanvas.append(lapisTile);

        const hanyaLihat = wadah.hasAttribute('data-hanya-lihat');
        const input = document.getElementById(wadah.dataset.target ?? '');
        const status = document.querySelector(`[data-peta-status="${wadah.dataset.target}"]`);
        const tombolGps = wadah.querySelector('[data-peta-gps]');
        const labelGps = wadah.querySelector('[data-peta-gps-label]');

        const keadaan = {
            lat: Number(wadah.dataset.lat ?? -7.282),
            lng: Number(wadah.dataset.lng ?? 112.795),
            zoom: Number(wadah.dataset.zoom ?? 16),
            penanda: null,
            posisiSaya: null,
        };
        const tiles = new Map();

        const buatTitik = (kelas) => {
            const titik = document.createElement('span');
            titik.className = kelas;
            titik.hidden = true;
            kanvas.append(titik);
            return titik;
        };
        const penanda = buatTitik('peta-lokasi__penanda');
        const titikSaya = buatTitik('peta-lokasi__saya');

        const tampilkanStatus = (pesan) => {
            if (status) {
                status.textContent = pesan;
            }
        };

        const gambar = () => {
            const lebar = kanvas.clientWidth;
            const tinggi = kanvas.clientHeight;
            const z = keadaan.zoom;
            const kiri = keX(keadaan.lng, z) - lebar / 2;
            const atas = keY(keadaan.lat, z) - tinggi / 2;
            const jumlah = 2 ** z;
            const dipakai = new Set();

            for (let ty = Math.floor(atas / UKURAN_TILE); ty <= Math.floor((atas + tinggi) / UKURAN_TILE); ty++) {
                for (let tx = Math.floor(kiri / UKURAN_TILE); tx <= Math.floor((kiri + lebar) / UKURAN_TILE); tx++) {
                    if (ty < 0 || ty >= jumlah) {
                        continue;
                    }
                    const kunci = `${z}/${((tx % jumlah) + jumlah) % jumlah}/${ty}`;
                    dipakai.add(kunci);
                    let img = tiles.get(kunci);
                    if (!img) {
                        img = new Image(UKURAN_TILE, UKURAN_TILE);
                        img.alt = '';
                        img.draggable = false;
                        img.src = `https://tile.openstreetmap.org/${kunci}.png`;
                        tiles.set(kunci, img);
                        lapisTile.append(img);
                    }
                    img.style.transform = `translate(${Math.round(tx * UKURAN_TILE - kiri)}px, ${Math.round(ty * UKURAN_TILE - atas)}px)`;
                }
            }

            tiles.forEach((img, kunci) => {
                if (!dipakai.has(kunci)) {
                    img.remove();
                    tiles.delete(kunci);
                }
            });

            const letakkan = (titik, posisi) => {
                titik.hidden = !posisi;
                if (posisi) {
                    titik.style.transform = `translate(${Math.round(keX(posisi.lng, z) - kiri)}px, ${Math.round(keY(posisi.lat, z) - atas)}px)`;
                }
            };
            letakkan(penanda, keadaan.penanda);
            letakkan(titikSaya, keadaan.posisiSaya);
        };

        const ubahZoom = (selisih) => {
            keadaan.zoom = Math.min(ZOOM_MAKS, Math.max(ZOOM_MIN, keadaan.zoom + selisih));
            gambar();
        };

        // Pasang penanda lalu isi kolom lokasi dengan nama tempat.
        const pilihLokasi = async (lat, lng, keterangan = '') => {
            if (hanyaLihat || !input) {
                return;
            }
            keadaan.penanda = { lat, lng };
            gambar();
            tampilkanStatus('Mencari nama tempat...');

            let teks = '';
            try {
                teks = await namaTempat(lat, lng);
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
            }

            input.value = (teks || `Titik ${lat.toFixed(5)}, ${lng.toFixed(5)}`).slice(0, 150);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            tampilkanStatus(`Lokasi terisi${keterangan}. Tambahkan lantai atau ruang jika perlu.`);
        };

        // Geser peta dengan jari/mouse; ketukan tanpa geser = pilih lokasi.
        let tekan = null;
        kanvas.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) {
                return;
            }
            kanvas.setPointerCapture(event.pointerId);
            tekan = { x: event.clientX, y: event.clientY, geser: false };
        });
        kanvas.addEventListener('pointermove', (event) => {
            if (!tekan) {
                return;
            }
            const dx = event.clientX - tekan.x;
            const dy = event.clientY - tekan.y;
            if (!tekan.geser && Math.hypot(dx, dy) < 5) {
                return;
            }
            tekan.geser = true;
            const z = keadaan.zoom;
            keadaan.lng = keLng(keX(keadaan.lng, z) - dx, z);
            keadaan.lat = keLat(keY(keadaan.lat, z) - dy, z);
            tekan.x = event.clientX;
            tekan.y = event.clientY;
            kanvas.classList.add('is-geser');
            gambar();
        });
        const lepas = (event) => {
            if (tekan && !tekan.geser && event.type === 'pointerup') {
                const kotak = kanvas.getBoundingClientRect();
                const z = keadaan.zoom;
                const x = keX(keadaan.lng, z) - kotak.width / 2 + (event.clientX - kotak.left);
                const y = keY(keadaan.lat, z) - kotak.height / 2 + (event.clientY - kotak.top);
                pilihLokasi(keLat(y, z), keLng(x, z));
            }
            tekan = null;
            kanvas.classList.remove('is-geser');
        };
        kanvas.addEventListener('pointerup', lepas);
        kanvas.addEventListener('pointercancel', lepas);
        kanvas.addEventListener('dblclick', (event) => {
            event.preventDefault();
            ubahZoom(1);
        });

        // Keyboard: panah = geser, +/- = zoom, Enter = pilih titik tengah peta.
        kanvas.addEventListener('keydown', (event) => {
            const langkah = 60;
            const z = keadaan.zoom;
            const geser = { ArrowLeft: [-langkah, 0], ArrowRight: [langkah, 0], ArrowUp: [0, -langkah], ArrowDown: [0, langkah] }[event.key];
            if (geser) {
                keadaan.lng = keLng(keX(keadaan.lng, z) + geser[0], z);
                keadaan.lat = keLat(keY(keadaan.lat, z) + geser[1], z);
                gambar();
            } else if (event.key === '+' || event.key === '=') {
                ubahZoom(1);
            } else if (event.key === '-') {
                ubahZoom(-1);
            } else if (event.key === 'Enter') {
                pilihLokasi(keadaan.lat, keadaan.lng);
            } else {
                return;
            }
            event.preventDefault();
        });

        wadah.querySelectorAll('[data-peta-zoom]').forEach((tombol) => {
            tombol.addEventListener('click', () => ubahZoom(Number(tombol.dataset.petaZoom)));
        });

        tombolGps?.addEventListener('click', () => {
            if (!navigator.geolocation) {
                tampilkanStatus('Browser ini tidak mendukung GPS. Ketuk peta atau isi lokasi secara manual.');
                return;
            }
            tombolGps.disabled = true;
            if (labelGps) {
                labelGps.textContent = 'Mencari lokasi...';
            }

            navigator.geolocation.getCurrentPosition((posisi) => {
                const { latitude: lat, longitude: lng, accuracy } = posisi.coords;
                keadaan.lat = lat;
                keadaan.lng = lng;
                keadaan.zoom = Math.max(keadaan.zoom, 17);
                keadaan.posisiSaya = { lat, lng };
                gambar();
                pilihLokasi(lat, lng, ` (akurasi ±${Math.round(accuracy)} m)`);
                tombolGps.disabled = false;
                if (labelGps) {
                    labelGps.textContent = 'Perbarui lokasi';
                }
            }, (error) => {
                tampilkanStatus(error.code === error.PERMISSION_DENIED
                    ? 'Izin lokasi ditolak. Ketuk peta untuk memilih lokasi, atau isi secara manual.'
                    : 'Lokasi GPS belum bisa didapat. Ketuk peta untuk memilih lokasi, atau isi secara manual.');
                tombolGps.disabled = false;
                if (labelGps) {
                    labelGps.textContent = 'Gunakan lokasi saya';
                }
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
        });

        // Dari teks ke peta: setelah pengguna berhenti mengetik +-1 detik, cari lokasinya lalu pasang pin.
        // Hanya ketikan pengguna (event.isTrusted) yang dicari, bukan teks yang diisi otomatis dari peta.
        if (!hanyaLihat && input) {
            let jeda = null;
            let pencarian = null;

            const tandaiDariTeks = async () => {
                const teks = input.value.trim();
                pencarian?.abort();
                if (teks.length < 3) {
                    return;
                }
                pencarian = new AbortController();
                tampilkanStatus('Mencari lokasi di peta...');

                try {
                    const tempat = await cariTempat(teks, pencarian.signal);
                    if (!tempat) {
                        tampilkanStatus('Lokasi ini belum ada di peta. Ketuk peta untuk menandai titiknya; tulisanmu tetap dipakai.');
                        return;
                    }
                    keadaan.lat = tempat.lat;
                    keadaan.lng = tempat.lng;
                    keadaan.zoom = Math.max(keadaan.zoom, 17);
                    keadaan.penanda = { lat: tempat.lat, lng: tempat.lng };
                    gambar();
                    tampilkanStatus(`Ditandai di peta: ${tempat.nama}. Jika kurang tepat, ketuk titik yang benar.`);
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        tampilkanStatus('Peta belum bisa mencari lokasi. Ketuk peta atau lanjutkan dengan tulisanmu.');
                    }
                }
            };

            input.addEventListener('input', (event) => {
                if (!event.isTrusted) {
                    return;
                }
                clearTimeout(jeda);
                jeda = setTimeout(tandaiDariTeks, 1000);
            });

            // Isian lama (misalnya kembali dari langkah berikutnya) langsung ditandai.
            if (input.value.trim()) {
                tandaiDariTeks();
            }
        }

        new ResizeObserver(gambar).observe(kanvas);
        gambar();
    };

    document.querySelectorAll('[data-peta]').forEach(buatPeta);
})();
