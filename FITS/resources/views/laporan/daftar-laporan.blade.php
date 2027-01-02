@extends('layouts.fits')

@section('title', 'Laporan Saya — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/laporan.css') }}">
@endpush

{{-- Data dari LaporanController@index: $laporan --}}

@section('page')
    @include('laporan.partials.daftar', ['aktif' => 'semua', 'laporan' => $laporan])
@endsection
