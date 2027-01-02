<?php

namespace App\Http\Controllers;

use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Induk semua controller FITS. Berisi helper yang dipakai bersama.
 *
 * Penamaan method di semua controller mengikuti CDR (Gambar 2.2 Class Diagram - Kelas Controller),
 * yaitu huruf kecil dengan garis bawah, misalnya mulai_login_sso() dan ambil_ringkasan_aktivitas().
 */
abstract class Controller
{
    /**
     * Id pengguna yang sedang login (disimpan oleh LoginController::buat_sesi_login()).
     *
     * Parameter "id_pengguna" pada CDR diambil dari sini, bukan dari URL,
     * supaya pengguna tidak bisa membuka data milik orang lain.
     */
    protected function id_pengguna(): int
    {
        return (int) session('id_pengguna');
    }

    /**
     * Ubah tanggal menjadi teks bahasa Indonesia, misalnya "3 Apr 2026".
     */
    protected function tanggal(?CarbonInterface $waktu, string $format = 'j M Y'): string
    {
        return $waktu ? $waktu->locale('id')->translatedFormat($format) : '-';
    }

    /**
     * Pesan validasi dalam bahasa Indonesia (dipakai di $request->validate).
     *
     * @return array<string, string>
     */
    protected function pesan_validasi(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max' => ':Attribute terlalu panjang atau terlalu besar.',
            'image' => ':Attribute harus berupa gambar.',
            'mimes' => ':Attribute harus berupa gambar atau PDF.',
            'date' => ':Attribute bukan tanggal yang benar.',
            'before_or_equal' => ':Attribute tidak boleh melewati hari ini.',
            'exists' => ':Attribute tidak ditemukan di database.',
            'accepted' => ':Attribute wajib dicentang.',
            'integer' => ':Attribute tidak valid.',
        ];
    }

    /**
     * Pasangkan pertanyaan dengan jawabannya. Minimal 2 pertanyaan harus lengkap (FR-06).
     * Dipakai oleh laporan kehilangan dan laporan temuan.
     *
     * @param  array<int, ?string>  $pertanyaan
     * @param  array<int, ?string>  $jawaban
     * @return list<array{pertanyaan: string, jawaban: string}>
     */
    protected function pasangkan_pertanyaan(array $pertanyaan, array $jawaban): array
    {
        $hasil = [];

        foreach ($pertanyaan as $i => $teks) {
            $teks = trim($teks ?? '');
            $isi = trim($jawaban[$i] ?? '');

            if ($teks === '' && $isi === '') {
                continue; // pertanyaan tambahan yang dikosongkan
            }

            if ($teks === '' || $isi === '') {
                throw ValidationException::withMessages([
                    'pertanyaan' => 'Pertanyaan '.($i + 1).' harus punya pertanyaan dan jawaban.',
                ]);
            }

            $hasil[] = ['pertanyaan' => $teks, 'jawaban' => $isi];
        }

        if (count($hasil) < 2) {
            throw ValidationException::withMessages([
                'pertanyaan' => 'Isi minimal 2 pertanyaan verifikasi beserta jawabannya.',
            ]);
        }

        return $hasil;
    }

    /**
     * Tambahan (di luar CDR): kirim foto yang sudah diunggah sementara (storage/app/public)
     * ke Supabase Storage, lalu kembalikan URL publiknya untuk disimpan di foto_barang_terlapor.url_foto.
     *
     * Jika SUPABASE_URL/SUPABASE_SERVICE_KEY di .env kosong, path lokal dikembalikan apa adanya
     * (foto tetap disimpan di laptop seperti sebelumnya).
     */
    protected function unggah_foto_ke_supabase(string $pathLokal): string
    {
        $url = rtrim((string) config('services.supabase.url'), '/');
        $kunci = (string) config('services.supabase.service_key');
        $bucket = (string) config('services.supabase.bucket');

        if ($url === '' || $kunci === '') {
            return $pathLokal;
        }

        $disk = Storage::disk('public');
        $namaObjek = 'laporan/'.basename($pathLokal);

        try {
            Http::withToken($kunci)
                ->withHeaders(['apikey' => $kunci, 'x-upsert' => 'true'])
                ->withBody($disk->get($pathLokal), $disk->mimeType($pathLokal) ?: 'image/jpeg')
                ->timeout(30)
                ->post("{$url}/storage/v1/object/{$bucket}/{$namaObjek}")
                ->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::error('Unggah foto ke Supabase gagal: '.$e->getMessage());

            throw ValidationException::withMessages([
                'foto' => 'Foto gagal dikirim ke server. Periksa koneksi internet lalu coba lagi.',
            ]);
        }

        return "{$url}/storage/v1/object/public/{$bucket}/{$namaObjek}";
    }
}
