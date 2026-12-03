@extends('layouts.supervisi')
@section('title', 'Dokumen Pertemuan Supervisi')
@section('page_title', 'Dokumen Pertemuan Supervisi (Undangan, Daftar Hadir, Notulen, Berita Acara)')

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

    <a href="{{ route('supervisi.pertemuan.create') }}"
        class="px-4 py-2 bg-[#FFD43B] hover:bg-[#fcc419] text-black text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000]">
        + Buat Dokumen Pertemuan
    </a>
</div>

<div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
    <div>
        <h2 class="font-heading font-black text-sm">Daftar Dokumen Pertemuan ({{ $pertemuans->count() }})</h2>
        <p class="text-[11px] font-semibold text-slate-600">Setiap pertemuan menghasilkan 4 dokumen cetak A4 ber-Kop Surat: Undangan, Daftar Hadir, Notulen, dan Berita Acara.</p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs border-collapse border-2 border-black">
            <thead class="bg-slate-900 text-white">
                <tr>
                    <th class="p-2 border border-black text-left">Tanggal</th>
                    <th class="p-2 border border-black text-left">Jenis &amp; Perihal</th>
                    <th class="p-2 border border-black text-left">Guru Terkait</th>
                    <th class="p-2 border border-black text-left">Tempat</th>
                    <th class="p-2 border border-black text-center">Cetak &amp; Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pertemuans as $pt)
                    <tr class="odd:bg-white even:bg-slate-50">
                        <td class="p-2 border border-black whitespace-nowrap">
                            <div class="font-black">{{ $pt->tanggal?->format('d/m/Y') }}</div>
                            <div class="text-[11px] text-slate-600">{{ $pt->waktu_mulai ?: '-' }} – {{ $pt->waktu_selesai ?: '-' }}</div>
                        </td>
                        <td class="p-2 border border-black">
                            <span class="inline-block px-2 py-0.5 rounded border border-black bg-[#E5DBFF] text-[10px] font-black mb-1">{{ $pt->jenisLabel() }}</span>
                            <div class="font-black text-slate-900">{{ $pt->perihal }}</div>
                            <div class="text-[11px] font-mono text-slate-600">No: {{ $pt->nomor_surat ?: '-' }}</div>
                        </td>
                        <td class="p-2 border border-black">{{ $pt->jadwal?->teacher?->user?->name ?? 'Kolektif / Dewan Guru' }}</td>
                        <td class="p-2 border border-black">{{ $pt->tempat ?: '-' }}</td>
                        <td class="p-2 border border-black text-center">
                            <div class="flex flex-wrap items-center justify-center gap-1.5">
                                <a href="{{ route('supervisi.pertemuan.print', [$pt, 'bagian' => 'semua']) }}" target="_blank"
                                    class="px-2.5 py-1 bg-[#20C997] text-black text-[11px] font-black rounded border border-black">
                                    🖨️ Cetak Paket (4 Dok)
                                </a>
                                <a href="{{ route('supervisi.pertemuan.edit', $pt) }}"
                                    class="px-2.5 py-1 bg-[#FFD43B] text-black text-[11px] font-black rounded border border-black">
                                    ✏️ Edit
                                </a>
                                <form method="POST" action="{{ route('supervisi.pertemuan.destroy', $pt) }}" onsubmit="return confirm('Hapus dokumen pertemuan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-200 text-rose-950 text-[11px] font-black rounded border border-black cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-500">Belum ada dokumen pertemuan supervisi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
