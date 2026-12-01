@extends('layouts.fits')

@section('title', 'Laporan Aktif — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/laporan.css') }}">
@endpush

{{-- Data dari LaporanController@index: $laporan --}}

@section('page')
    @include('laporan.partials.daftar', ['aktif' => 'aktif', 'laporan' => $laporan])
@endsection
