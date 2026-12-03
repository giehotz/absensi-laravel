@extends('layouts.supervisi')
@section('title', 'Catatan & Rekomendasi Hasil Supervisi')
@section('page_title', 'Rekap Catatan & Rekomendasi Hasil Supervisi')

@section('content')
<div class="bg-white border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000] flex flex-wrap items-center justify-between gap-3">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <select name="academic_year_id" aria-label="Filter Tahun Ajaran" class="px-3 py-2 text-xs border-2 border-black rounded-lg bg-white font-bold">
            <option value="all" {{ $selectedYearId === 'all' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
            @foreach($academicYears as $yr)
                <option value="{{ $yr->id }}" {{ (string) $selectedYearId === (string) $yr->id ? 'selected' : '' }}>{{ $yr->name }} ({{ ucfirst($yr->semester) }})</option>
            @endforeach
        </select>
        <select name="ketercapaian" aria-label="Filter Predikat" class="px-3 py-2 text-xs border-2 border-black rounded-lg bg-white font-bold">
            <option value="">Semua Kriteria</option>
            @foreach(['Amat Baik', 'Baik', 'Cukup', 'Kurang'] as $pred)
                <option value="{{ $pred }}" {{ $ketercapaian === $pred ? 'selected' : '' }}>{{ $pred }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari guru / mapel / kelas..."
            class="px-3 py-2 text-xs border-2 border-black rounded-lg bg-white">
        <button type="submit" class="px-3 py-2 bg-slate-900 text-white text-xs font-black rounded-lg border-2 border-black cursor-pointer">Filter</button>
    </form>

    <a href="{{ route('supervisi.rekomendasi.print', ['academic_year_id' => $selectedYearId, 'ketercapaian' => $ketercapaian, 'q' => $search]) }}"
        target="_blank"
        class="px-4 py-2 bg-[#20C997] text-black text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000]">
        🖨️ Cetak Catatan &amp; Rekomendasi (A4)
    </a>
</div>

<div class="bg-white border-2 border-black rounded-xl p-5 shadow-[4px_4px_0px_0px_#000] space-y-3">
    <div>
        <h2 class="font-heading font-black text-sm">Daftar Catatan Khusus, Rekomendasi &amp; Tindak Lanjut ({{ $rows->count() }})</h2>
        <p class="text-[11px] font-semibold text-slate-600">
            {{ $isSupervisorScoped ? 'Menampilkan guru binaan Anda.' : 'Rekapitulasi temuan observasi, saran perbaikan, dan rencana tindak lanjut seluruh guru.' }}
        </p>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-xs border-collapse border-2 border-black">
            <thead class="bg-slate-900 text-white">
                <tr>
                    <th class="p-2 border border-black w-10 text-center">No</th>
                    <th class="p-2 border border-black text-left">Guru &amp; Mapel / Kelas</th>
                    <th class="p-2 border border-black text-center">Nilai &amp; Kriteria</th>
                    <th class="p-2 border border-black text-left">Catatan Khusus / Temuan</th>
                    <th class="p-2 border border-black text-left">Rekomendasi Perbaikan</th>
                    <th class="p-2 border border-black text-left">Rencana Tindak Lanjut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $idx => $row)
                    @php $j = $row['jadwal']; @endphp
                    <tr class="odd:bg-white even:bg-slate-50 align-top">
                        <td class="p-2 border border-black text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="p-2 border border-black">
                            <div class="font-black text-slate-900">{{ $j->teacher?->user?->name ?? '-' }}</div>
                            <div class="text-[11px] text-slate-600">{{ $j->subject?->name ?? '-' }} / {{ $j->schoolClass?->name ?? '-' }}</div>
                            <div class="text-[10px] text-slate-500 mt-0.5">Supervisor: {{ $j->supervisor_display_name }}</div>
                        </td>
                        <td class="p-2 border border-black text-center">
                            <div class="font-black text-sm">{{ $row['nilai_akhir'] !== null ? number_format((float) $row['nilai_akhir'], 2) : '-' }}</div>
                            <span class="inline-block px-2 py-0.5 mt-1 rounded border border-black bg-[#FFF9DB] text-[10px] font-black">{{ $row['ketercapaian'] }}</span>
                        </td>
                        <td class="p-2 border border-black">
                            @if(!empty($row['catatan_items']))
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach($row['catatan_items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="p-2 border border-black">
                            @if(!empty($row['rekomendasi_items']))
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach($row['rekomendasi_items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="p-2 border border-black">
                            @if(!empty($row['rtl_items']))
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach($row['rtl_items'] as $item)
                                        <li>{{ $item }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-slate-400">Belum diisi</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-6 text-center text-slate-500">Belum ada catatan &amp; rekomendasi hasil supervisi pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
