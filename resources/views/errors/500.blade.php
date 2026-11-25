@extends('errors.Layout')

@section('code', '500')
@section('title', 'Ada yang rusak di markas')
@section('message', 'Terjadi kesalahan di server kami, bukan di perangkatmu. Coba muat ulang dalam beberapa saat. Kalau masalahnya terus muncul, hubungi admin.')

@section('actions')
    <button type="button" class="btn btn-sky" onclick="location.reload()">Muat ulang</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-ghost">Ke Beranda</a>
@endsection