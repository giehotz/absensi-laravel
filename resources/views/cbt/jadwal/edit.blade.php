@extends('layouts.cbt')
@section('title', 'Edit Jadwal CBT')
@section('heading', 'Edit Jadwal CBT')

@section('content')
<div class="max-w-4xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="font-heading text-2xl font-black">Edit Jadwal CBT</h1>
        <a href="{{ route('cbt.manage.jadwal.index') }}" class="neo-btn bg-white px-4 py-2 text-xs">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('cbt.manage.jadwal.update', $jadwal) }}" class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-6 space-y-6">
        @csrf
        @method('PUT')
        @include('cbt.jadwal._form')
        <div class="flex justify-end gap-2 pt-3 border-t-2 border-black/10">
            <a href="{{ route('cbt.manage.jadwal.index') }}" class="neo-btn bg-white px-4 py-2 text-xs">Batal</a>
            <button type="submit" class="neo-btn bg-[#FFD43B] text-black px-5 py-2 text-xs font-black">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
