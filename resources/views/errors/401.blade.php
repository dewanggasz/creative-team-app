@extends('errors.Layout')

@section('code', '401')
@section('title', 'Kamu perlu masuk dulu')
@section('message', 'Halaman ini khusus untuk anggota tim. Masuk dengan akunmu untuk melanjutkan.')

@section('actions')
    <a href="{{ url('/login') }}" class="btn btn-sky">Masuk</a>
    <a href="{{ url('/') }}" class="btn btn-ghost">Halaman awal</a>
@endsection