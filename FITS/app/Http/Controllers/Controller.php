<?php

namespace App\Http\Controllers;

abstract class Controller
{
    // Id pengguna yang sedang login.
    // Login MyITS SSO belum dibuat, jadi sementara memakai akun uji nomor 1.
    protected function idPengguna(): int
    {
        return session('id_pengguna', 1);
    }

    // Ubah tanggal menjadi teks bahasa Indonesia, misalnya "3 Apr 2026".
    protected function tanggal($waktu, string $format = 'j M Y'): string
    {
        return $waktu ? $waktu->locale('id')->translatedFormat($format) : '-';
    }

    // Pesan validasi dalam bahasa Indonesia (dipakai di $request->validate).
    protected function pesanValidasi(): array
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
        ];
    }
}
