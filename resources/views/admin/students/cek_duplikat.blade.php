@extends('layouts.admin')

@section('title', 'Pengecekan Duplikat NIS & Verifikasi Manual')
@section('page-title', 'Pengecekan Duplikat NIS Siswa')

@section('content')
<style>
    .dup-heading { text-wrap: balance; }
    .dup-prose { text-wrap: pretty; }

    .dup-table-wrapper {
        overflow: auto;
        max-inline-size: 100%;
        container-type: inline-size;
    }

    .dup-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        --label-1: "Profil Siswa";
        --label-2: "Kelas / Rombel";
        --label-3: "NIS Saat Ini";
        --label-4: "NISN";
        --label-5: "NIK";
        --label-6: "Status & Catatan";
        --label-7: "Aksi Verifikasi";
    }

    .dup-table thead th {
        position: sticky;
        inset-block-start: 0;
        z-index: 1;
        border-bottom: 2px solid #000;
    }

    .dup-table thead th + th,
    .dup-table tbody td + td {
        border-left: 2px solid #000;
    }

    .dup-table tbody tr + tr td {
        border-top: 2px solid #000;
    }

    @container (width < 680px) {
        .dup-table,
        .dup-table thead,
        .dup-table tbody,
        .dup-table tr,
        .dup-table th,
        .dup-table td {
            display: block;
        }

        .dup-table thead {
            display: none;
        }

        .dup-table tbody tr {
            margin: 0.75rem;
            border: 2px solid #000;
            box-shadow: 3px 3px 0px #000;
            background: #fff;
        }

        .dup-table tbody tr + tr td {
            border-top: 1px solid #cbd5e1;
        }

        .dup-table tbody td + td {
            border-left: none;
        }

        .dup-table tbody td {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.625rem 0.75rem;
            text-align: right;
        }

        .dup-table tbody td::before {
            font-weight: 800;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            text-align: left;
        }

        .dup-table tbody td:nth-child(1)::before { content: var(--label-1) ": "; }
        .dup-table tbody td:nth-child(2)::before { content: var(--label-2) ": "; }
        .dup-table tbody td:nth-child(3)::before { content: var(--label-3) ": "; }
        .dup-table tbody td:nth-child(4)::before { content: var(--label-4) ": "; }
        .dup-table tbody td:nth-child(5)::before { content: var(--label-5) ": "; }
        .dup-table tbody td:nth-child(6)::before { content: var(--label-6) ": "; }
        .dup-table tbody td:nth-child(7)::before { content: var(--label-7) ": "; }

        .dup-table tbody td:nth-child(1) {
            background: #f8fafc;
            border-bottom: 2px solid #000;
            text-align: left;
        }

        .dup-table tbody td:nth-child(6) {
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
        }

        .dup-table tbody td:nth-child(7) {
            justify-content: flex-end;
            background: #f8fafc;
        }
    }

    @media (pointer: coarse) {
        .dup-touch-target {
            min-block-size: 44px;
            min-inline-size: 44px;
        }
    }

    dialog#resolveConflictDialog:modal {
        overscroll-behavior: contain;
    }

    dialog#resolveConflictDialog::backdrop {
        overflow: hidden;
        overscroll-behavior: contain;
        background-color: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(2px);
    }
</style>

<div class="space-y-5">
    <!-- Tab Navigasi Master Siswa -->
    @include('admin.students.partials._tabs')

    @if($errors->has('nis') || $errors->has('notes'))
        <div class="bg-[#FFE3E3] border-2 border-black p-4 shadow-[4px_4px_0px_#000] text-xs font-bold text-red-900 space-y-1" role="alert">
            <div class="font-black uppercase">Gagal Menyimpan NIS:</div>
            @foreach($errors->all() as $error)
                <div>• {{ $error }}</div>
            @endforeach
        </div>
    @endif

    <!-- Header & Panduan Ringkas -->
    <div class="bg-white neo-box p-5 border-2 border-black shadow-[4px_4px_0px_#000] space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="p-2.5 bg-[#FF6B6B] text-white border-2 border-black shadow-[2px_2px_0px_#000] text-lg shrink-0" aria-hidden="true">⚠️</span>
                <div>
                    <h2 class="dup-heading font-heading font-black text-lg sm:text-xl text-black">
                        Verifikasi Manual & Resolusi Duplikasi NIS
                    </h2>
                    <p class="dup-prose text-xs font-semibold text-slate-600 mt-0.5">
                        Deteksi dan selesaikan nomor induk lokal (NIS) kembar antara API SIS-EMIS dengan buku induk madrasah.
                    </p>
                </div>
            </div>

            <!-- Tombol Aksi Pindai & Navigasi -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <form action="{{ route('admin.students.cek-duplikat.scan') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="dup-touch-target neo-btn bg-[#A5D8FF] hover:bg-[#74c0fc] text-black px-3.5 py-2 text-xs font-heading font-black flex items-center justify-center gap-2 cursor-pointer shadow-[2px_2px_0px_#000]">
                        <svg class="w-4 h-4 text-black shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Pindai Ulang Konflik NIS</span>
                    </button>
                </form>

                <a href="{{ route('admin.students.index') }}"
                   class="dup-touch-target neo-btn bg-white hover:bg-slate-100 text-black px-3.5 py-2 text-xs font-heading font-black flex items-center justify-center gap-2 cursor-pointer shadow-[2px_2px_0px_#000]">
                    <svg class="w-4 h-4 text-black shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Data Siswa</span>
                </a>
            </div>
        </div>

        <!-- Panduan Verifikasi Manual (Collapsed by default to keep content first) -->
        <details class="bg-[#FFF9DB] border-2 border-black shadow-[2px_2px_0px_#000] text-xs group">
            <summary class="px-4 py-2.5 font-black text-black cursor-pointer select-none flex items-center justify-between gap-2 list-none">
                <span class="flex items-center gap-2">
                    <span aria-hidden="true">💡</span>
                    <span>Panduan Verifikasi Manual &amp; Cara Kerja Resolusi NIS</span>
                </span>
                <span class="text-[11px] font-bold text-slate-600 group-open:hidden">Lihat petunjuk ▾</span>
                <span class="text-[11px] font-bold text-slate-600 hidden group-open:inline">Tutup ▴</span>
            </summary>
            <div class="px-4 pb-3.5 pt-2 border-t-2 border-black">
                <ul class="dup-prose list-disc list-inside space-y-1 text-slate-700 font-medium leading-relaxed">
                    <li>
                        <strong class="text-black">Akar Masalah:</strong> Beberapa siswa di SIS-EMIS memiliki <span class="font-bold underline">NIS lokal kembar</span>, padahal <span class="font-bold text-blue-700">NISN</span> dan <span class="font-bold text-slate-900">NIK</span> mereka unik.
                    </li>
                    <li>
                        <strong class="text-black">Perlakuan Sistem:</strong> Siswa kedua/ketiga diberi <span class="bg-amber-200 px-1 border border-black font-bold">NIS Sementara</span> (berupa NISN) agar seluruh profil tetap tersimpan tanpa tertimpa.
                    </li>
                    <li>
                        <strong class="text-black">Langkah Admin:</strong> Cek nomor NIS resmi di <strong>Buku Induk Madrasah</strong> atau <strong>VervalPD / EMIS</strong> memakai <span class="font-black text-blue-700">NISN</span>, lalu klik <strong class="bg-[#20C997] px-1.5 py-0.5 border border-black text-black font-black">Verifikasi &amp; Ganti NIS</strong>.
                    </li>
                </ul>
            </div>
        </details>

        <!-- Kartu Statistik -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-[#FFF9DB] border-2 border-black p-4 shadow-[3px_3px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-700 tracking-wider">Kelompok Nomor Kembar</div>
                <div class="text-2xl font-black font-heading text-black mt-1">{{ $stats['total_cases'] }}</div>
                <div class="text-[10px] text-slate-500 font-semibold mt-0.5">Nomor NIS yang terduplikasi</div>
            </div>

            <div class="bg-white border-2 border-black p-4 shadow-[3px_3px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-slate-700 tracking-wider">Siswa Terdampak</div>
                <div class="text-2xl font-black font-heading text-black mt-1">{{ $stats['total_students'] }}</div>
                <div class="text-[10px] text-slate-500 font-semibold mt-0.5">Total profil siswa dalam log</div>
            </div>

            <div class="bg-[#FFE3E3] border-2 border-black p-4 shadow-[3px_3px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-red-900 tracking-wider">Perlu Verifikasi Manual</div>
                <div class="text-2xl font-black font-heading text-red-600 mt-1 flex items-center gap-2">
                    <span>{{ $stats['pending'] }}</span>
                    @if($stats['pending'] > 0)
                        <span class="text-xs bg-red-600 text-white px-2 py-0.5 rounded-full font-bold animate-pulse">Pending</span>
                    @endif
                </div>
                <div class="text-[10px] text-red-700 font-semibold mt-0.5">Menunggu penetapan NIS resmi</div>
            </div>

            <div class="bg-[#D3F9D8] border-2 border-black p-4 shadow-[3px_3px_0px_#000]">
                <div class="text-[10px] font-black uppercase text-green-900 tracking-wider">Telah Diselesaikan</div>
                <div class="text-2xl font-black font-heading text-green-700 mt-1">{{ $stats['resolved'] }}</div>
                <div class="text-[10px] text-green-700 font-semibold mt-0.5">NIS valid & terverifikasi</div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white neo-box p-4 border-2 border-black shadow-[4px_4px_0px_#000] flex flex-col md:flex-row items-center justify-between gap-4">
        <!-- Status Tab Filter -->
        <div class="flex items-center gap-1.5 w-full md:w-auto overflow-x-auto pb-1 md:pb-0">
            <a href="{{ route('admin.students.cek-duplikat.index', ['status' => 'all', 'search' => $search]) }}"
               class="px-3.5 py-1.5 text-xs font-heading font-black border-2 border-black shadow-[2px_2px_0px_#000] transition-all
               {{ $status === 'all' ? 'bg-[#FFD43B] text-black' : 'bg-white text-slate-700 hover:bg-slate-100' }}">
                Semua ({{ $stats['total_cases'] }})
            </a>
            <a href="{{ route('admin.students.cek-duplikat.index', ['status' => 'pending', 'search' => $search]) }}"
               class="px-3.5 py-1.5 text-xs font-heading font-black border-2 border-black shadow-[2px_2px_0px_#000] transition-all
               {{ $status === 'pending' ? 'bg-[#FF6B6B] text-white' : 'bg-white text-slate-700 hover:bg-slate-100' }}">
                Perlu Verifikasi ({{ $stats['pending'] }})
            </a>
            <a href="{{ route('admin.students.cek-duplikat.index', ['status' => 'resolved', 'search' => $search]) }}"
               class="px-3.5 py-1.5 text-xs font-heading font-black border-2 border-black shadow-[2px_2px_0px_#000] transition-all
               {{ $status === 'resolved' ? 'bg-[#20C997] text-black' : 'bg-white text-slate-700 hover:bg-slate-100' }}">
                Selesai ({{ $stats['resolved'] }})
            </a>
        </div>

        <!-- Form Pencarian -->
        <form action="{{ route('admin.students.cek-duplikat.index') }}" method="GET" class="w-full md:w-auto flex items-center gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="relative w-full md:w-72">
                <input type="text" 
                       name="search" 
                       value="{{ $search }}" 
                       placeholder="Cari nama, NIS, NISN, NIK..." 
                       class="w-full pl-8 pr-3 py-1.5 text-xs neo-input border-2 border-black font-semibold shadow-[2px_2px_0px_#000]" />
                <svg class="w-4 h-4 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
            @if($search)
                <a href="{{ route('admin.students.cek-duplikat.index', ['status' => $status]) }}" 
                   class="p-2 neo-btn bg-slate-200 text-black border-2 border-black text-xs font-black shadow-[2px_2px_0px_#000]" 
                   title="Reset Pencarian">
                    ✕
                </a>
            @endif
            <button type="submit" class="px-3 py-1.5 neo-btn bg-[#FFD43B] text-black border-2 border-black text-xs font-heading font-black shadow-[2px_2px_0px_#000]">
                Cari
            </button>
        </form>
    </div>

    <!-- Daftar Kelompok Duplikat -->
    @if($groupedConflicts->isEmpty())
        <div class="bg-white neo-box p-12 border-2 border-black shadow-[4px_4px_0px_#000] text-center space-y-4">
            <div class="inline-block p-4 bg-[#D3F9D8] border-2 border-black shadow-[3px_3px_0px_#000] rounded-full text-4xl">
                ✅
            </div>
            <div class="space-y-1">
                <h3 class="font-heading font-black text-lg text-black">
                    Tidak Ditemukan Kasus Duplikasi NIS
                </h3>
                <p class="text-xs text-slate-600 max-w-md mx-auto">
                    Seluruh siswa di database memiliki nomor NIS yang unik atau semua konflik duplikasi telah selesai diverifikasi.
                </p>
            </div>
            <div class="pt-2">
                <a href="{{ route('admin.students.index') }}" class="neo-btn bg-[#FFD43B] text-black px-4 py-2 text-xs font-heading font-black border-2 border-black shadow-[2px_2px_0px_#000]">
                    Buka Data Siswa & Kartu QR
                </a>
            </div>
        </div>
    @else
        <div class="space-y-6">
            @foreach($groupedConflicts as $dupNis => $groupItems)
                @php
                    $isGroupPending = $groupItems->contains('status', 'pending');
                @endphp
                <div class="bg-white neo-box border-2 border-black shadow-[4px_4px_0px_#000] overflow-hidden">
                    <!-- Header Kelompok Konflik -->
                    <div class="p-4 border-b-2 border-black flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $isGroupPending ? 'bg-[#FFF9DB]' : 'bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 text-xs font-black uppercase border-2 border-black shadow-[2px_2px_0px_#000] {{ $isGroupPending ? 'bg-[#FF6B6B] text-white' : 'bg-[#20C997] text-black' }}">
                                {{ $isGroupPending ? '⚠️ Perlu Verifikasi' : '✓ Selesai' }}
                            </span>
                            <div>
                                <div class="font-heading font-black text-sm text-black flex items-center gap-2">
                                    <span>Nomor NIS Kembar di SIS-EMIS:</span>
                                    <span class="font-mono bg-white px-2 py-0.5 border border-black shadow-[1px_1px_0px_#000] text-blue-900 font-bold tracking-wider">
                                        {{ $dupNis }}
                                    </span>
                                </div>
                                <div class="text-[11px] font-semibold text-slate-600 mt-0.5">
                                    Melibatkan {{ $groupItems->count() }} profil siswa di madrasah.
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="text-[11px] font-bold text-slate-500">
                                Kasus tercatat: {{ $groupItems->first()->created_at->format('d M Y, H:i') }}
                            </span>
                        </div>
                    </div>

                    <!-- Tabel Perbandingan Siswa dalam Kelompok -->
                    <div class="dup-table-wrapper" tabindex="0" role="region" aria-label="Daftar siswa konflik NIS {{ $dupNis }}">
                        <table class="dup-table text-left text-xs">
                            <thead>
                                <tr class="bg-slate-100 font-heading font-black uppercase text-[10px] tracking-wider text-black">
                                    <th class="p-3">Profil Siswa</th>
                                    <th class="p-3">Kelas / Rombel</th>
                                    <th class="p-3">NIS Saat Ini di Absensi</th>
                                    <th class="p-3">NISN (Unik Nasional)</th>
                                    <th class="p-3">NIK</th>
                                    <th class="p-3">Status & Catatan</th>
                                    <th class="p-3 text-center">Aksi Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupItems as $conflict)
                                    @php
                                        $st = $conflict->student;
                                        $isTempNis = $st && $st->nis !== $conflict->duplicate_nis;
                                        $isResolved = $conflict->status === 'resolved';
                                    @endphp
                                    <tr class="hover:bg-amber-50/50 transition-colors {{ $isResolved ? 'bg-green-50/20' : '' }}">
                                        <!-- Profil Siswa -->
                                        <td class="p-3 font-semibold">
                                            @if($st)
                                                <div class="flex items-center gap-2.5">
                                                    <div class="w-8 h-8 rounded-full border border-black bg-white flex items-center justify-center font-heading font-black text-xs shrink-0 shadow-[1px_1px_0px_#000]">
                                                        {{ strtoupper(substr($st->user->name ?? 'S', 0, 1)) }}
                                                    </div>
                                                    <div>
                                                        <div class="font-black text-black text-xs">
                                                            {{ $st->user->name ?? '-' }}
                                                        </div>
                                                        <div class="text-[10px] text-slate-500 font-semibold flex items-center gap-1 mt-0.5">
                                                            <span>{{ $st->gender == 'L' ? 'Laki-laki' : 'Perempuan' }}</span>
                                                            @if($st->birth_date)
                                                                <span>• {{ \Carbon\Carbon::parse($st->birth_date)->format('d/m/Y') }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-slate-400 italic">Data Siswa Terhapus</span>
                                            @endif
                                        </td>

                                        <!-- Kelas / Rombel -->
                                        <td class="p-3 font-bold">
                                            <span class="px-2 py-0.5 bg-[#FFF9DB] border border-black shadow-[1px_1px_0px_#000] text-[11px]">
                                                {{ $st->schoolClass->name ?? '-' }}
                                            </span>
                                        </td>

                                        <!-- NIS Saat Ini di Database -->
                                        <td class="p-3 font-mono">
                                            @if($st)
                                                <div class="font-black text-black">
                                                    {{ $st->nis }}
                                                </div>
                                                @if($isTempNis)
                                                    <span class="inline-block mt-1 px-1.5 py-0.5 bg-amber-100 text-amber-900 border border-amber-800 text-[9px] font-bold rounded">
                                                        NIS Sementara (dari NISN)
                                                    </span>
                                                @else
                                                    <span class="inline-block mt-1 px-1.5 py-0.5 bg-blue-100 text-blue-900 border border-blue-800 text-[9px] font-bold rounded">
                                                        NIS Asli SIS-EMIS
                                                    </span>
                                                @endif
                                            @else
                                                -
                                            @endif
                                        </td>

                                        <!-- NISN (Unik) -->
                                        <td class="p-3 font-mono font-bold text-blue-800">
                                            <div class="flex items-center justify-end sm:justify-start gap-1.5">
                                                <span>{{ $st->nisn ?? ($conflict->nisn ?? '-') }}</span>
                                                @if($st && filled($st->nisn))
                                                    <button type="button"
                                                            data-copy-text="{{ $st->nisn }}"
                                                            data-copy-label="NISN"
                                                            onclick="copyFromButton(this)"
                                                            aria-label="Salin NISN {{ $st->nisn }}"
                                                            class="dup-touch-target inline-flex items-center justify-center p-1.5 text-slate-500 hover:text-black hover:bg-slate-100 rounded border border-transparent hover:border-black cursor-pointer"
                                                            title="Salin NISN untuk dicek di VervalPD">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                            <div class="text-[9px] text-green-700 font-sans font-semibold mt-0.5">
                                                ✓ Terverifikasi Unik
                                            </div>
                                        </td>

                                        <!-- NIK -->
                                        <td class="p-3 font-mono text-slate-700">
                                            {{ $st->nik ?? ($conflict->nik ?? '-') }}
                                        </td>

                                        <!-- Status & Catatan -->
                                        <td class="p-3">
                                            @if($isResolved)
                                                <span class="inline-block px-2 py-0.5 bg-[#D3F9D8] text-green-900 border border-black font-black text-[10px] shadow-[1px_1px_0px_#000]">
                                                    ✓ Terverifikasi
                                                </span>
                                                <p class="text-[10px] text-slate-600 mt-1 font-medium leading-snug">
                                                    {{ $conflict->resolution_notes }}
                                                </p>
                                                @if($conflict->resolvedBy)
                                                    <div class="text-[9px] text-slate-400 mt-0.5">
                                                        Oleh: {{ $conflict->resolvedBy->name }} ({{ $conflict->resolved_at?->format('d/m/y H:i') }})
                                                    </div>
                                                @endif
                                            @else
                                                <span class="inline-block px-2 py-0.5 bg-[#FFE3E3] text-red-900 border border-black font-black text-[10px] shadow-[1px_1px_0px_#000]">
                                                    ⏳ Menunggu Tindakan
                                                </span>
                                                <p class="text-[10px] text-slate-600 mt-1 font-medium leading-snug">
                                                    {{ Str::limit($conflict->resolution_notes, 90) }}
                                                </p>
                                            @endif
                                        </td>

                                        <!-- Aksi -->
                                        <td class="p-3 text-center">
                                            @if($st)
                                                <button type="button"
                                                        data-resolve-url="{{ route('admin.students.cek-duplikat.resolve', $conflict) }}"
                                                        data-student-name="{{ $st->user->name ?? '-' }}"
                                                        data-nisn="{{ $st->nisn ?? ($conflict->nisn ?? '-') }}"
                                                        data-current-nis="{{ $st->nis }}"
                                                        data-duplicate-nis="{{ $conflict->duplicate_nis }}"
                                                        data-notes="{{ $isResolved ? ($conflict->resolution_notes ?? '') : '' }}"
                                                        onclick="openResolveModalFromButton(this)"
                                                        class="dup-touch-target neo-btn bg-[#20C997] hover:bg-[#12b886] text-black px-3 py-2 text-xs font-heading font-black shadow-[2px_2px_0px_#000] cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    <span>{{ $isResolved ? 'Ubah NIS' : 'Verifikasi & Ganti NIS' }}</span>
                                                </button>
                                            @else
                                                <form action="{{ route('admin.students.cek-duplikat.destroy', $conflict->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat konflik ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dup-touch-target text-red-600 hover:underline text-xs font-bold px-2 py-1 cursor-pointer">
                                                        Hapus Log
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-4">
            {{ $conflicts->links() }}
        </div>
    @endif
</div>

<!-- Modal Native Dialog: Verifikasi & Ganti NIS -->
<dialog id="resolveConflictDialog" closedby="any" aria-labelledby="resolveDialogTitle" class="m-auto bg-white neo-box border-4 border-black shadow-[8px_8px_0px_#000] w-[92vw] max-w-lg p-0 overflow-hidden">
    <div class="bg-[#FFD43B] p-4 border-b-2 border-black flex items-center justify-between">
        <h3 id="resolveDialogTitle" class="font-heading font-black text-base text-black flex items-center gap-2">
            <span aria-hidden="true">📝</span> Verifikasi &amp; Tetapkan NIS Siswa
        </h3>
        <button type="button" onclick="closeResolveModal()" aria-label="Tutup dialog" class="dup-touch-target text-black hover:bg-black hover:text-white px-2 py-1 font-black text-base border border-black shadow-[1px_1px_0px_#000] leading-none cursor-pointer">
            ✕
        </button>
    </div>

    <form id="resolveForm" method="POST" action="">
        @csrf
        @method('PUT')

        <div class="p-5 space-y-4 text-xs">
            <div class="bg-[#FFF9DB] border-2 border-black p-3 space-y-1.5 shadow-[2px_2px_0px_#000]">
                <div class="flex justify-between items-center gap-2">
                    <span class="text-slate-600 font-bold">Nama Siswa:</span>
                    <span id="modalStudentName" class="font-black text-black text-sm text-right">-</span>
                </div>
                <div class="flex justify-between items-center gap-2">
                    <span class="text-slate-600 font-bold">NISN Siswa:</span>
                    <span id="modalStudentNisn" class="font-mono font-bold text-blue-900 bg-blue-50 px-1.5 py-0.5 border border-blue-800">-</span>
                </div>
                <div class="flex justify-between items-center gap-2">
                    <span class="text-slate-600 font-bold">Nomor Duplikat Asal:</span>
                    <span id="modalDuplicateNis" class="font-mono text-red-900 font-bold">-</span>
                </div>
                <div class="flex justify-between items-center gap-2">
                    <span class="text-slate-600 font-bold">NIS Saat Ini:</span>
                    <span id="modalCurrentNis" class="font-mono text-slate-800 font-bold">-</span>
                </div>
            </div>

            <div class="space-y-1">
                <label for="inputNis" class="block font-heading font-black text-black uppercase tracking-wider text-[11px]">
                    Nomor NIS Resmi Baru <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="inputNis"
                       name="nis"
                       required
                       class="w-full neo-input border-2 border-black p-2.5 font-mono font-black text-sm text-black shadow-[2px_2px_0px_#000] focus:bg-[#FFF9DB]"
                       placeholder="Contoh: 111118060002240072" />
                <p class="text-[10px] text-slate-500 font-medium">
                    Nomor NIS resmi madrasah dari buku induk atau penetapan kepala madrasah. Wajib unik di database.
                </p>
            </div>

            <div class="space-y-1">
                <label for="inputNotes" class="block font-heading font-black text-black uppercase tracking-wider text-[11px]">
                    Catatan Verifikasi / Referensi Dokumen <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                </label>
                <textarea id="inputNotes"
                          name="notes"
                          rows="3"
                          class="w-full neo-input border-2 border-black p-2.5 text-xs text-black shadow-[2px_2px_0px_#000]"
                          placeholder="Contoh: Sesuai Buku Induk Siswa Reg. No 072/MIN2/2024 setelah verifikasi NISN di VervalPD."></textarea>
            </div>
        </div>

        <div class="bg-slate-100 p-4 border-t-2 border-black flex items-center justify-end gap-2">
            <button type="button"
                    onclick="closeResolveModal()"
                    class="dup-touch-target neo-btn bg-white hover:bg-slate-200 text-black px-4 py-2 text-xs font-heading font-black border-2 border-black shadow-[2px_2px_0px_#000] cursor-pointer">
                Batal
            </button>
            <button type="submit"
                    class="dup-touch-target neo-btn bg-[#20C997] hover:bg-[#12b886] text-black px-5 py-2 text-xs font-heading font-black border-2 border-black shadow-[2px_2px_0px_#000] cursor-pointer">
                ✓ Simpan &amp; Selesaikan Konflik
            </button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    function openResolveModalFromButton(btn) {
        const d = btn.dataset;
        document.getElementById('modalStudentName').textContent = d.studentName || '-';
        document.getElementById('modalStudentNisn').textContent = d.nisn || '-';
        document.getElementById('modalDuplicateNis').textContent = d.duplicateNis || '-';
        document.getElementById('modalCurrentNis').textContent = d.currentNis || '-';

        const inputNis = document.getElementById('inputNis');
        inputNis.value = d.currentNis || d.duplicateNis || '';

        const inputNotes = document.getElementById('inputNotes');
        if (inputNotes) {
            inputNotes.value = d.notes || '';
        }

        const form = document.getElementById('resolveForm');
        form.action = d.resolveUrl || '';

        const dialog = document.getElementById('resolveConflictDialog');
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
        setTimeout(() => inputNis.focus(), 60);
    }

    function closeResolveModal() {
        const dialog = document.getElementById('resolveConflictDialog');
        if (dialog && dialog.open) {
            dialog.close();
        }
    }

    function copyFromButton(btn) {
        copyText(btn.dataset.copyText || '', btn.dataset.copyLabel || 'Teks');
    }

    function copyText(text, label) {
        if (!text) return;
        navigator.clipboard.writeText(text).then(() => {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `${label} disalin ke clipboard!`,
                    showConfirmButton: false,
                    timer: 2000
                });
            }
        });
    }

    (function () {
        const dialog = document.getElementById('resolveConflictDialog');
        if (dialog && !('closedBy' in HTMLDialogElement.prototype)) {
            dialog.addEventListener('click', (event) => {
                if (event.target !== dialog) return;
                const rect = dialog.getBoundingClientRect();
                const isInside = (
                    rect.top <= event.clientY &&
                    event.clientY <= rect.top + rect.height &&
                    rect.left <= event.clientX &&
                    event.clientX <= rect.left + rect.width
                );
                if (!isInside) {
                    dialog.close();
                }
            });
        }
    })();
</script>
@endpush
@endsection
