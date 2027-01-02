@extends('layouts.fits')

@section('title', 'Barang Temuan — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/barang-temuan.css') }}">
@endpush

{{-- Data dari TemuanController::index(): $kategori, $aktif, $kataKunci, $barang --}}

@section('page')
    @include('barang-temuan.partials.daftar')
@endsection
