@extends('layouts.supervisi')
@section('title', 'Program Pengawasan Pembelajaran')
@section('page_title', 'Program Pengawasan & Supervisi Pembelajaran')

@section('content')
<div class="bg-white border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000] flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <select name="academic_year_id" aria-label="Filter Tahun Ajaran" class="px-3 py-2 text-xs border-2 border-black rounded-lg bg-white font-bold">
            <option value="all" {{ $selectedYearId === 'all' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
            @foreach($academicYears as $yr)
                <option value="{{ $yr->id }}" {{ (string) $selectedYearId === (string) $yr->id ? 'selected' : '' }}>{{ $yr->name }} ({{ ucfirst($yr->semester) }})</option>
            @endforeach
        </select>
        <button type="submit" class="px-3 py-2 bg-slate-900 text-white text-xs font-black rounded-lg border-2 border-black cursor-pointer">Filter</button>
    </form>

    @if($canManage)
        <a href="{{ route('supervisi.program.create') }}"
            class="px-4 py-2 bg-[#FFD43B] hover:bg-[#fcc419] text-black text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000]">
            + Buat Program Pengawasan
        </a>
    @endif
</div>

<div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
    <div>
        <h2 class="font-heading font-black text-sm">Daftar Dokumen Program Pengawasan ({{ $programs->count() }})</h2>
        <p class="text-[11px] font-semibold text-slate-600">Mengacu pada KMA Nomor 624 Tahun 2021 dan SK Dirjen Pendis Nomor 6334 Tahun 2021.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs border-collapse border-2 border-black">
            <thead class="bg-slate-900 text-white">
                <tr>
                    <th class="p-2 border border-black text-left">Nomor</th>
                    <th class="p-2 border border-black text-left">Judul Program</th>
                    <th class="p-2 border border-black text-left">Tahun Ajaran</th>
                    <th class="p-2 border border-black text-left">Tgl Penetapan</th>
                    <th class="p-2 border border-black text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($programs as $p)
                    <tr class="odd:bg-white even:bg-slate-50">
                        <td class="p-2 border border-black font-mono text-[11px]">{{ $p->nomor_dokumen ?: '-' }}</td>
                        <td class="p-2 border border-black font-black text-slate-900">{{ $p->judul }}</td>
                        <td class="p-2 border border-black">{{ $p->academicYear?->name ?? '-' }} ({{ ucfirst((string) $p->academicYear?->semester) }})</td>
                        <td class="p-2 border border-black">{{ $p->tanggal_penetapan?->format('d/m/Y') ?? '-' }}</td>
                        <td class="p-2 border border-black text-center">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <a href="{{ route('supervisi.program.print', $p) }}" target="_blank"
                                    class="px-2.5 py-1 bg-[#20C997] text-black text-[11px] font-black rounded border border-black">
                                    🖨️ Cetak A4
                                </a>
                                @if($canManage)
                                    <a href="{{ route('supervisi.program.edit', $p) }}"
                                        class="px-2.5 py-1 bg-[#FFD43B] text-black text-[11px] font-black rounded border border-black">
                                        ✏️ Edit
                                    </a>
                                    <form method="POST" action="{{ route('supervisi.program.destroy', $p) }}" onsubmit="return confirm('Hapus dokumen program ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 bg-rose-200 text-rose-950 text-[11px] font-black rounded border border-black cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-500">
                            Belum ada Program Pengawasan Pembelajaran.
                            @if($canManage)
                                Klik <strong>+ Buat Program Pengawasan</strong> untuk memuat template standar Kemenag.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
