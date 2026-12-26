<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * login_controller (CDR Gambar 2.2)
 * Use case: Masuk melalui MyITS SSO (FR-01) dan Keluar dari akun (FR-23)
 * PIC: Miftahul Arifin Sofyan
 *
 * Ada dua mode:
 * 1. MyITS SSO asli : dipakai jika MYITS_CLIENT_ID di .env sudah diisi (dari DPTSI ITS).
 * 2. Mode simulasi  : dipakai selama MYITS_CLIENT_ID kosong. Halaman login tiruan MyITS
 *                     menerima NRP/email akun yang sudah ada di tabel akun_pengguna.
 */
class LoginController extends Controller
{
    /**
     * CDR: mulai_login_sso(): redirect_response
     * GET /login: arahkan pengguna ke halaman masuk MyITS.
     */
    public function mulai_login_sso(Request $request): RedirectResponse|View
    {
        if ($request->session()->has('id_pengguna')) {
            return redirect()->route('beranda');
        }

        if (! $this->sso_aktif()) {
            return view('halamanlogin', ['simulasi' => true]);
        }

        // "state" acak untuk memastikan callback benar-benar berasal dari permintaan kita.
        $state = Str::random(40);
        session(['sso_state' => $state]);

        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.myits.client_id'),
            'redirect_uri' => route('login.callback'),
            'scope' => config('services.myits.scope'),
            'state' => $state,
        ]);

        return redirect()->away(config('services.myits.authorize_url').'?'.$query);
    }

    /**
     * Tambahan (di luar CDR): POST /login, hanya untuk mode simulasi.
     * Periksa NRP/email lalu lanjut ke callback seperti SSO asli.
     */
    public function masuk_simulasi(Request $request): RedirectResponse
    {
        abort_if($this->sso_aktif(), 404);

        $request->validate([
            'identity' => 'required',
            'password' => 'required',
        ], $this->pesanValidasi(), ['identity' => 'NRP / Email ITS']);

        $akun = AkunPengguna::where('nrp', $request->identity)
            ->orWhere('email', $request->identity)
            ->first();

        if (! $akun) {
            return back()->withErrors(['identity' => 'NRP atau email belum terdaftar.'])->onlyInput('identity');
        }

        $kode = Str::random(40);
        session(['sso_simulasi' => ['kode' => $kode, 'id_pengguna' => $akun->id_pengguna]]);

        return redirect()->route('login.callback', ['code' => $kode]);
    }

    /**
     * CDR: proses_callback(data_autentikasi: array): redirect_response
     * GET /login/callback?code=...: MyITS mengirim kode otorisasi ke sini setelah login berhasil.
     */
    public function proses_callback(Request $request): RedirectResponse
    {
        $kodeOtorisasi = $request->query('code');

        $dataAkun = $this->sso_aktif()
            ? $this->ambil_data_dari_sso($request, $kodeOtorisasi)
            : $this->ambil_data_simulasi($kodeOtorisasi);

        if (! $dataAkun) {
            return redirect()->route('login')->withErrors(['identity' => 'Login gagal. Silakan coba lagi.']);
        }

        $akun = $this->simpan_data_pengguna($dataAkun);

        $this->buat_sesi_login($akun);

        // Kembali ke halaman yang tadi ingin dibuka, atau ke beranda.
        return redirect()->intended(route('beranda'));
    }

    /**
     * CDR: simpan_data_pengguna(data_akun: array): akun_pengguna
     * Simpan atau perbarui data akun dari MyITS ke tabel akun_pengguna.
     *
     * @param  array{nrp: string, nama: string, email: string, departemen: ?string}  $dataAkun
     */
    public function simpan_data_pengguna(array $dataAkun): AkunPengguna
    {
        return AkunPengguna::updateOrCreate(['nrp' => $dataAkun['nrp']], $dataAkun);
    }

    /**
     * CDR: buat_sesi_login(akun: akun_pengguna): void
     * Simpan pengguna yang login ke session.
     */
    public function buat_sesi_login(AkunPengguna $akun): void
    {
        session()->regenerate(); // cegah session fixation
        session(['id_pengguna' => $akun->id_pengguna]);
    }

    /**
     * CDR: keluar(): redirect_response
     * POST /logout: tombol "Keluar" di dialog keluar akun.
     */
    public function keluar(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function sso_aktif(): bool
    {
        return filled(config('services.myits.client_id'));
    }

    /**
     * Mode SSO asli: tukar kode otorisasi dengan token, lalu ambil data pengguna.
     *
     * @return array{nrp: string, nama: string, email: string, departemen: ?string}|null
     */
    private function ambil_data_dari_sso(Request $request, ?string $kodeOtorisasi): ?array
    {
        if (! $kodeOtorisasi || $request->query('state') !== session()->pull('sso_state')) {
            return null;
        }

        $token = Http::asForm()->post(config('services.myits.token_url'), [
            'grant_type' => 'authorization_code',
            'code' => $kodeOtorisasi,
            'redirect_uri' => route('login.callback'),
            'client_id' => config('services.myits.client_id'),
            'client_secret' => config('services.myits.client_secret'),
        ]);

        if ($token->failed()) {
            return null;
        }

        $user = Http::withToken($token->json('access_token'))
            ->get(config('services.myits.userinfo_url'))
            ->json();

        // Nama field dari MyITS disesuaikan lagi setelah melihat data aslinya.
        $nrp = $user['reg_id'] ?? $user['nrp'] ?? $user['preferred_username'] ?? $user['sub'] ?? null;
        if (! $nrp) {
            return null;
        }

        return [
            'nrp' => $nrp,
            'nama' => $user['name'] ?? $nrp,
            'email' => $user['email'] ?? $nrp.'@student.its.ac.id',
            'departemen' => $user['department'] ?? $user['unit'] ?? null,
        ];
    }

    /**
     * Mode simulasi: ambil akun yang disimpan oleh masuk_simulasi().
     *
     * @return array{nrp: string, nama: string, email: string, departemen: ?string}|null
     */
    private function ambil_data_simulasi(?string $kodeOtorisasi): ?array
    {
        $simulasi = session()->pull('sso_simulasi');

        if (! $simulasi || ! $kodeOtorisasi || $simulasi['kode'] !== $kodeOtorisasi) {
            return null;
        }

        $akun = AkunPengguna::find($simulasi['id_pengguna']);

        return $akun?->only(['nrp', 'nama', 'email', 'departemen']);
    }
}
