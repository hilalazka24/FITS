<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

// Use case: Masuk melalui MyITS SSO
//
// Ada dua mode:
// 1. MyITS SSO asli  : dipakai jika MYITS_CLIENT_ID di .env sudah diisi (dari DPTSI ITS).
// 2. Mode simulasi   : dipakai selama MYITS_CLIENT_ID kosong. Halaman login tiruan MyITS
//                      menerima NRP/email akun yang sudah ada di tabel akun_pengguna.
class LoginController extends Controller
{
    // GET /login: arahkan pengguna ke halaman masuk MyITS.
    public function redirectSSO(Request $request)
    {
        if ($request->session()->has('id_pengguna')) {
            return redirect()->route('beranda');
        }

        if (! $this->ssoAktif()) {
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

    // POST /login (hanya mode simulasi): periksa NRP/email lalu lanjut ke callback seperti SSO asli.
    public function masukSimulasi(Request $request)
    {
        abort_if($this->ssoAktif(), 404);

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

    // GET /login/callback?code=...: MyITS mengirim kode otorisasi ke sini setelah login berhasil.
    public function callbackSSO(Request $request)
    {
        $kodeOtorisasi = $request->query('code');

        $dataAkun = $this->ssoAktif()
            ? $this->ambilDataDariSSO($request, $kodeOtorisasi)
            : $this->ambilDataSimulasi($kodeOtorisasi);

        if (! $dataAkun) {
            return redirect()->route('login')->withErrors(['identity' => 'Login gagal. Silakan coba lagi.']);
        }

        // Simpan atau perbarui data akun dari MyITS.
        $akun = AkunPengguna::updateOrCreate(['nrp' => $dataAkun['nrp']], $dataAkun);

        $this->buatSesi($request, $akun);

        // Kembali ke halaman yang tadi ingin dibuka, atau ke beranda.
        return redirect()->intended(route('beranda'));
    }

    // POST /logout: tombol "Keluar" di dialog keluar akun.
    public function logout(Request $request)
    {
        $this->hapusSesi($request);

        return redirect()->route('login');
    }

    // Simpan pengguna yang login ke session.
    private function buatSesi(Request $request, AkunPengguna $akun): void
    {
        $request->session()->regenerate(); // cegah session fixation
        session(['id_pengguna' => $akun->id_pengguna]);
    }

    // Hapus semua data session pengguna.
    private function hapusSesi(Request $request): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function ssoAktif(): bool
    {
        return filled(config('services.myits.client_id'));
    }

    // Mode SSO asli: tukar kode otorisasi dengan token, lalu ambil data pengguna.
    private function ambilDataDariSSO(Request $request, ?string $kodeOtorisasi): ?array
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

    // Mode simulasi: ambil akun yang disimpan oleh masukSimulasi().
    private function ambilDataSimulasi(?string $kodeOtorisasi): ?array
    {
        $simulasi = session()->pull('sso_simulasi');

        if (! $simulasi || ! $kodeOtorisasi || $simulasi['kode'] !== $kodeOtorisasi) {
            return null;
        }

        $akun = AkunPengguna::find($simulasi['id_pengguna']);

        return $akun?->only(['nrp', 'nama', 'email', 'departemen']);
    }
}
