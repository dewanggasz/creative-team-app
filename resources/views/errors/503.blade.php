@extends('errors.Layout')

@section('code', '503')
@section('title', 'Sedang dalam perawatan')
@section('message', 'Creativly sedang dirapikan sebentar supaya makin nyaman dipakai. Silakan kembali beberapa saat lagi.')

@section('actions')
    <button type="button" class="btn btn-sky" onclick="location.reload()">Cek lagi</button>
@endsection