@extends('errors.Layout')

@section('code', '419')
@section('title', 'Sesimu sudah kedaluwarsa')
@section('message', 'Halaman ini terlalu lama dibiarkan terbuka, jadi demi keamanan sesinya ditutup. Muat ulang halaman, lalu coba lagi.')

@section('actions')
    <button type="button" class="btn btn-sky" onclick="history.length > 1 ? history.back() : location.reload()">Muat ulang</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-ghost">Ke Beranda</a>
@endsection