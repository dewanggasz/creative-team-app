@extends('errors.Layout')

@section('code', '429')
@section('title', 'Pelan-pelan dulu')
@section('message', 'Ada terlalu banyak permintaan dalam waktu singkat. Tunggu sekitar satu menit, lalu coba lagi.')

@section('actions')
    <button type="button" class="btn btn-sky" onclick="location.reload()">Coba lagi</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-ghost">Ke Beranda</a>
@endsection