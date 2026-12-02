@extends('layouts.cbt')

@section('title', 'Buat Bank Soal')
@section('heading', 'Buat Bank Soal CBT')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div>
        <a href="{{ route('cbt.manage.bank-soal.index') }}" class="text-xs font-bold text-blue-700 hover:underline">&larr; Kembali ke daftar bank soal</a>
        <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight mt-1">Buat Bank Soal</h1>
        <p class="text-sm font-medium text-slate-600 mt-1">Tentukan identitas, kelas tujuan, serta kuota dan bobot tiap tipe soal.</p>
    </div>

    @include('cbt.bank-soal._form')
</div>
@endsection
