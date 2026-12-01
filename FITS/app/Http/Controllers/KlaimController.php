<?php

namespace App\Http\Controllers;

use App\Models\KlaimBarang;
use App\Models\LaporanTemuan;
use App\Models\Notifikasi;
use App\Models\PertanyaanVerifikasi;
use App\Models\VerifikasiKlaimBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Use case: Mengajukan Klaim Barang
class KlaimController extends Controller
{
    // Batas klaim gagal untuk satu barang (mencegah menebak-nebak jawaban).
    private const MAKS_GAGAL = 3;

    // Tombol "Ajukan Klaim" di halaman detail barang.
    public function ajukan(Request $request)
    {
        $request->validate(['id_laporan' => 'required|integer']);

        $temuan = LaporanTemuan::findOrFail($request->id_laporan);

        if ($temuan->status_klaim === 'Sudah Diklaim') {
            return back()->withErrors(['klaim' => 'Barang ini sudah diklaim oleh pemiliknya.']);
        }

        if ($this->daftarPertanyaan($temuan->id_laporan)->isEmpty()) {
            return back()->withErrors(['klaim' => 'Barang ini belum punya pertanyaan verifikasi. Silakan datang ke pos untuk verifikasi langsung.']);
        }

        $jumlahGagal = KlaimBarang::where('id_laporan_temuan', $temuan->id_laporan)
            ->where('id_pengguna', $this->idPengguna())
            ->where('status', 'Gagal')
            ->count();

        if ($jumlahGagal >= self::MAKS_GAGAL) {
            return back()->withErrors(['klaim' => 'Kamu sudah ' . self::MAKS_GAGAL . ' kali gagal verifikasi. Silakan datang ke pos untuk verifikasi langsung.']);
        }

        // Pakai klaim lama yang masih menunggu, atau buat klaim baru.
        $klaim = KlaimBarang::firstOrCreate(
            ['id_laporan_temuan' => $temuan->id_laporan, 'id_pengguna' => $this->idPengguna(), 'status' => 'Menunggu Verifikasi'],
            ['tanggal_klaim' => now()]
        );

        if ($klaim->verifikasi?->hasil === 'Berhasil') {
            return redirect()->route('unggah-bukti-verifikasi-klaim', $klaim->id_klaim);
        }

        return redirect()->route('verifikasi-klaim', $klaim->id_klaim);
    }

    // Langkah 1: tampilkan pertanyaan verifikasi.
    public function verifikasi($idKlaim)
    {
        $klaim = $this->klaimSaya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        return view('klaim.verifikasi-klaim', [
            'klaim' => $klaim,
            'pertanyaan' => $this->daftarPertanyaan($klaim->id_laporan_temuan)->pluck('pertanyaan'),
        ]);
    }

    // Langkah 1 dikirim: cocokkan jawaban dengan jawaban yang benar.
    public function periksaJawaban(Request $request, $idKlaim)
    {
        $klaim = $this->klaimSaya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $request->validate([
            'jawaban' => 'required|array',
            'jawaban.*' => 'required|max:255',
        ], $this->pesanValidasi());

        $jawabanBenar = $this->daftarPertanyaan($klaim->id_laporan_temuan)->pluck('jawaban')->all();
        $cocok = $this->cocokkanJawaban($request->jawaban, $jawabanBenar);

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

    // Langkah 2: halaman unggah bukti pendukung.
    public function bukti($idKlaim)
    {
        $klaim = $this->klaimSaya($idKlaim);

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

    // Langkah 2 dikirim: simpan bukti, buat kode klaim, dan tandai barang sudah diklaim.
    public function prosesKlaim(Request $request, $idKlaim)
    {
        $klaim = $this->klaimSaya($idKlaim);

        if ($klaim->status !== 'Menunggu Verifikasi' || $klaim->verifikasi?->hasil !== 'Berhasil') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $request->validate([
            'bukti' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'pernyataan' => 'accepted',
        ], $this->pesanValidasi());

        $temuan = $klaim->laporanTemuan;
        if ($temuan->status_klaim === 'Sudah Diklaim') {
            return redirect()->route('ajukan-verifikasi-klaim', $temuan->id_laporan)
                ->withErrors(['klaim' => 'Maaf, barang ini baru saja diklaim orang lain. Silakan hubungi pos.']);
        }

        DB::transaction(function () use ($request, $klaim, $temuan) {
            if ($request->hasFile('bukti')) {
                $klaim->verifikasi->update(['bukti_pendukung' => $request->file('bukti')->store('bukti-klaim', 'public')]);
            }

            $klaim->update([
                'status' => 'Berhasil',
                'kode_klaim' => $this->buatKodeKlaim(),
                'batas_pengambilan' => now()->addDays(2)->setTime(16, 0),
            ]);

            $temuan->update(['status_klaim' => 'Sudah Diklaim']);

            $temuan->laporan->riwayat()->create([
                'status' => 'Barang Diklaim',
                'waktu' => now(),
                'keterangan' => 'Menunggu diambil pemilik dengan kode ' . $klaim->kode_klaim,
            ]);

            // Kabari pemilik barang dan penemu barang.
            Notifikasi::create([
                'id_pengguna' => $klaim->id_pengguna,
                'judul' => 'Klaim berhasil',
                'pesan' => 'Ambil "' . $temuan->laporan->nama_barang . '" di pos dengan kode ' . $klaim->kode_klaim . '.',
                'waktu' => now(),
            ]);
            Notifikasi::create([
                'id_pengguna' => $temuan->laporan->id_pengguna,
                'judul' => 'Barang temuanmu sudah diklaim',
                'pesan' => '"' . $temuan->laporan->nama_barang . '" sudah diverifikasi pemiliknya. Terima kasih!',
                'waktu' => now(),
            ]);
        });

        return redirect()->route('klaim-berhasil', $klaim->id_klaim);
    }

    // Langkah 3: tampilkan kode klaim dan instruksi pengambilan.
    public function berhasil($idKlaim)
    {
        $klaim = $this->klaimSaya($idKlaim);

        if ($klaim->status !== 'Berhasil') {
            return redirect()->route('ajukan-verifikasi-klaim', $klaim->id_laporan_temuan);
        }

        $pos = $klaim->laporanTemuan->lokasiPenyerahan;

        return view('klaim.klaim-berhasil', [
            'kodeKlaim' => '#' . $klaim->kode_klaim,
            'namaPos' => $pos?->nama_pos ?? 'pos drop-off',
            'batasWaktu' => $this->tanggal($klaim->batas_pengambilan, 'j M Y, H.i'),
            'petugas' => $pos?->kontak_petugas ?? '-',
        ]);
    }

    // Klaim milik pengguna yang sedang login (pengguna lain tidak bisa membukanya).
    private function klaimSaya($idKlaim): KlaimBarang
    {
        return KlaimBarang::with(['laporanTemuan.laporan', 'laporanTemuan.lokasiPenyerahan', 'verifikasi'])
            ->where('id_pengguna', $this->idPengguna())
            ->findOrFail($idKlaim);
    }

    // Pertanyaan verifikasi milik laporan temuan, selalu dengan urutan yang sama.
    private function daftarPertanyaan($idLaporan)
    {
        return PertanyaanVerifikasi::where('id_laporan', $idLaporan)->orderBy('id_pertanyaan')->get();
    }

    // Semua jawaban harus cocok (huruf besar/kecil dan spasi berlebih diabaikan).
    private function cocokkanJawaban(array $jawaban, array $jawabanBenar): bool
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

    // Kode klaim 5 huruf/angka yang belum pernah dipakai, contoh: C4F2A
    private function buatKodeKlaim(): string
    {
        do {
            $kode = strtoupper(Str::random(5));
        } while (KlaimBarang::where('kode_klaim', $kode)->exists());

        return $kode;
    }
}
