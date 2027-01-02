<?php

namespace App\Http\Controllers;

use App\Models\KlaimBarang;
use App\Models\LaporanTemuan;
use App\Models\Notifikasi;
use App\Models\PertanyaanVerifikasi;
use App\Models\VerifikasiKlaimBarang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * klaim_controller (CDR Gambar 2.2)
 * Use case: Mengajukan klaim barang, Memverifikasi kepemilikan, Mengunggah bukti pendukung (FR-15 - FR-19)
 * PIC: Alwida Rahmat
 */
class KlaimController extends Controller
{
    /**
     * Batas klaim gagal untuk satu barang (mencegah menebak-nebak jawaban).
     */
    private const MAKS_GAGAL = 3;

    /**
     * CDR: ajukan(id_laporan: int, id_pengguna: int): view
     *
     * Fungsi: Memeriksa syarat klaim dan batas tiga kali gagal untuk barang yang sama (FR-15). Jika
     *         memenuhi syarat, pengguna melanjutkan klaim atau membuat klaim baru.
     *
     * Created by Alwida 5026241090
     */
    public function ajukan(Request $request): RedirectResponse
    {
        $request->validate(['id_laporan' => 'required|integer']);

        $temuan = LaporanTemuan::with('laporan')->findOrFail($request->id_laporan);
        $idPengguna = $this->id_pengguna();

        if ($temuan->status_klaim === 'Sudah Diklaim') {
            return back()->withErrors(['klaim' => 'Barang ini sudah diklaim oleh pemiliknya.']);
        }

        if ($temuan->laporan->id_pengguna === $idPengguna) {
            return back()->withErrors(['klaim' => 'Ini barang temuan yang kamu laporkan sendiri, jadi tidak bisa diklaim.']);
        }

        if ($this->daftar_pertanyaan($temuan->id_laporan)->isEmpty()) {
            return back()->withErrors(['klaim' => 'Barang ini belum punya pertanyaan verifikasi. Silakan datang ke pos untuk verifikasi langsung.']);
        }

        $jumlahGagal = KlaimBarang::where('id_laporan_temuan', $temuan->id_laporan)
            ->where('id_pengguna', $idPengguna)
            ->where('status', 'Gagal')
            ->count();

        if ($jumlahGagal >= self::MAKS_GAGAL) {
            return back()->withErrors(['klaim' => 'Kamu sudah '.self::MAKS_GAGAL.' kali gagal verifikasi. Silakan datang ke pos untuk verifikasi langsung.']);
        }

        // Pakai klaim lama yang masih menunggu, atau buat klaim baru di tabel klaim_barang.
        $klaim = KlaimBarang::firstOrCreate(
            ['id_laporan_temuan' => $temuan->id_laporan, 'id_pengguna' => $idPengguna, 'status' => 'Menunggu Verifikasi'],
            ['tanggal_klaim' => now()]
        );

        if ($klaim->verifikasi?->hasil === 'Berhasil') {
            return redirect()->route('unggah-bukti-verifikasi-klaim', $klaim->id_klaim);
        }

        return redirect()->route('verifikasi-klaim', $klaim->id_klaim);
    }

    /**
     * Tambahan (di luar CDR): langkah 1, tampilkan pertanyaan verifikasi.
     *
     * Fungsi: Menampilkan pertanyaan verifikasi untuk klaim yang masih berstatus Menunggu
     *         Verifikasi.
     *
     * Created by Alwida 5026241090
     */
    public function verifikasi(int $idKlaim): RedirectResponse|View
    {
        $klaim = $this->klaim_saya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        return view('klaim.verifikasi-klaim', [
            'klaim' => $klaim,
            'pertanyaan' => $this->daftar_pertanyaan($klaim->id_laporan_temuan)->pluck('pertanyaan'),
        ]);
    }

    /**
     * CDR: periksa_jawaban(id_klaim: int, jawaban: array): boolean
     *
     * Fungsi: Mencocokkan jawaban pengguna dengan jawaban pelapor dan menyimpan hasilnya (FR-16,
     *         FR-19). Jika cocok, pengguna diarahkan ke halaman unggah bukti. Jika tidak, klaim
     *         ditolak.
     *
     * Created by Alwida 5026241090
     */
    public function periksa_jawaban(Request $request, int $idKlaim): RedirectResponse
    {
        $klaim = $this->klaim_saya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $request->validate([
            'jawaban' => 'required|array',
            'jawaban.*' => 'required|max:255',
        ], $this->pesan_validasi());

        $jawabanBenar = $this->daftar_pertanyaan($klaim->id_laporan_temuan)->pluck('jawaban')->all();
        $cocok = $this->cocokkan_jawaban($request->jawaban, $jawabanBenar);

        VerifikasiKlaimBarang::updateOrCreate(
            ['id_klaim' => $klaim->id_klaim],
            ['jawaban' => implode('; ', $request->jawaban), 'hasil' => $cocok ? 'Berhasil' : 'Gagal']
        );

        if (! $cocok) {
            $klaim->update(['status' => 'Gagal']);

            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan)
                ->withErrors(['klaim' => 'Jawaban verifikasi belum cocok, klaim ditolak. Periksa lagi ciri barangmu lalu ajukan klaim ulang, atau datang ke pos untuk verifikasi langsung.']);
        }

        return redirect()->route('unggah-bukti-verifikasi-klaim', $klaim->id_klaim);
    }

    /**
     * Tambahan (di luar CDR): langkah 2, halaman unggah bukti pendukung.
     *
     * Fungsi: Menampilkan informasi barang dan formulir unggah bukti setelah pengguna berhasil
     *         menjawab pertanyaan verifikasi.
     *
     * Created by Alwida 5026241090
     */
    public function bukti(int $idKlaim): RedirectResponse|View
    {
        $klaim = $this->klaim_saya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi' || $klaim->verifikasi?->hasil !== 'Berhasil') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $temuan = $klaim->laporanTemuan;

        return view('klaim.unggah-bukti-verifikasi-klaim', [
            'klaim' => $klaim,
            'barang' => [
                'nama' => $temuan->laporan->nama_barang,
                'lokasi' => $temuan->lokasi_temuan,
                'ditemukan' => $this->tanggal($temuan->tanggal_temu, 'j F Y'),
                'foto' => $temuan->laporan->urlFoto(),
            ],
        ]);
    }

    /**
     * CDR: proses_klaim(id_klaim: int, bukti: uploaded_file = null): view
     *
     * Fungsi: Memeriksa persetujuan pengguna, menyimpan bukti jika ada (FR-17), dan menerbitkan kode
     *         klaim (FR-18). Barang ditandai sudah diklaim, laporannya menjadi Selesai, dan riwayatnya
     *         dicatat, lalu pemilik dan penemu menerima notifikasi (FR-25).
     *
     * Created by Alwida 5026241090
     */
    public function proses_klaim(Request $request, int $idKlaim): RedirectResponse
    {
        $klaim = $this->klaim_saya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi' || $klaim->verifikasi?->hasil !== 'Berhasil') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $request->validate([
            'bukti' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'pernyataan' => 'accepted',
        ], $this->pesan_validasi());

        $temuan = $klaim->laporanTemuan;
        if ($temuan->status_klaim === 'Sudah Diklaim') {
            return redirect()->route('ajukan-verifikasi-klaim', $temuan->id_laporan)
                ->withErrors(['klaim' => 'Maaf, barang ini baru saja diklaim orang lain. Silakan hubungi pos.']);
        }

        DB::transaction(function () use ($request, $klaim, $temuan) {
            if ($request->hasFile('bukti')) {
                $klaim->verifikasi->update(['bukti_pendukung' => $request->file('bukti')->store('bukti-klaim', 'public')]);
            }

            $kodeKlaim = $this->terbitkan_kode_klaim($klaim->id_klaim);

            $temuan->update(['status_klaim' => 'Sudah Diklaim']);

            // Laporan temuan dianggap selesai setelah barangnya berhasil diklaim.
            $temuan->laporan->update(['status' => 'Selesai']);

            $temuan->laporan->riwayat()->create([
                'status' => 'Barang Diklaim',
                'waktu' => now(),
                'keterangan' => 'Menunggu diambil pemilik dengan kode '.$kodeKlaim,
            ]);

            // Kabari pemilik barang dan penemu barang (FR-25).
            Notifikasi::kirim($klaim->id_pengguna, 'Klaim berhasil',
                'Ambil "'.$temuan->laporan->nama_barang.'" di pos dengan kode '.$kodeKlaim.'.');
            Notifikasi::kirim($temuan->laporan->id_pengguna, 'Barang temuanmu sudah diklaim',
                '"'.$temuan->laporan->nama_barang.'" sudah diverifikasi pemiliknya. Terima kasih!');
        });

        return redirect()->route('klaim-berhasil', $klaim->id_klaim);
    }

    /**
     * CDR: terbitkan_kode_klaim(id_klaim: int): string
     *
     * Fungsi: Membuat kode unik lima karakter dan menandai klaim sebagai berhasil. Batas pengambilan
     *         ditetapkan dua hari kemudian pukul 16.00.
     *
     * Created by Alwida 5026241090
     */
    public function terbitkan_kode_klaim(int $idKlaim): string
    {
        do {
            $kode = strtoupper(Str::random(5));
        } while (KlaimBarang::where('kode_klaim', $kode)->exists());

        KlaimBarang::whereKey($idKlaim)->update([
            'status' => 'Berhasil',
            'kode_klaim' => $kode,
            'batas_pengambilan' => now()->addDays(2)->setTime(16, 0),
        ]);

        return $kode;
    }

    /**
     * Tambahan (di luar CDR): langkah 3, tampilkan kode klaim dan instruksi pengambilan.
     *
     * Fungsi: Menampilkan kode klaim, nama pos, batas waktu pengambilan, dan kontak petugas setelah
     *         klaim berhasil.
     *
     * Created by Alwida 5026241090
     */
    public function berhasil(int $idKlaim): RedirectResponse|View
    {
        $klaim = $this->klaim_saya($idKlaim);

        if ($klaim->status !== 'Berhasil') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $pos = $klaim->laporanTemuan->lokasiPenyerahan;

        return view('klaim.klaim-berhasil', [
            'kodeKlaim' => '#'.$klaim->kode_klaim,
            'namaPos' => $pos?->nama_pos ?? 'pos drop-off',
            'batasWaktu' => $this->tanggal($klaim->batas_pengambilan, 'j M Y, H.i'),
            'petugas' => $pos?->kontak_petugas ?? '-',
        ]);
    }

    /**
     * Fungsi: Mengambil klaim milik pengguna yang sedang login beserta data laporan, lokasi
     *         penyerahan, dan hasil verifikasi.
     *
     * Created by Alwida 5026241090
     */
    private function klaim_saya(int $idKlaim): KlaimBarang
    {
        return KlaimBarang::with(['laporanTemuan.laporan', 'laporanTemuan.lokasiPenyerahan', 'verifikasi'])
            ->where('id_pengguna', $this->id_pengguna())
            ->findOrFail($idKlaim);
    }

    /**
     * Fungsi: Mengambil pertanyaan verifikasi untuk satu laporan temuan dan mengurutkannya
     *         berdasarkan ID pertanyaan.
     *
     * Created by Alwida 5026241090
     *
     * @return Collection<int, PertanyaanVerifikasi>
     */
    private function daftar_pertanyaan(int $idLaporan): Collection
    {
        return PertanyaanVerifikasi::where('id_laporan', $idLaporan)->orderBy('id_pertanyaan')->get();
    }

    /**
     * Fungsi: Memeriksa apakah setiap jawaban pengguna sama dengan atau memuat jawaban pelapor.
     *         Perbedaan huruf besar dan kecil serta spasi berlebih diabaikan.
     *
     * Created by Alwida 5026241090
     *
     * @param  array<int, string>  $jawaban
     * @param  array<int, string>  $jawabanBenar
     */
    private function cocokkan_jawaban(array $jawaban, array $jawabanBenar): bool
    {
        foreach ($jawabanBenar as $i => $benar) {
            $benar = Str::of($benar)->lower()->squish()->value();
            $isian = Str::of($jawaban[$i] ?? '')->lower()->squish()->value();

            // Cocok jika sama persis, atau jawaban pengguna memuat jawaban yang benar.
            if ($isian !== $benar && ! ($benar !== '' && Str::contains($isian, $benar))) {
                return false;
            }
        }

        return true;
    }
}
