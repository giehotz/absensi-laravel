@extends('layouts.cbt')
@section('title', 'Arsip Rekap Nilai CBT')
@section('heading', 'Arsip Rekap Nilai CBT')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Arsip Rekap Nilai CBT</h1>
        <p class="text-sm font-medium text-slate-600 mt-1">Simpan snapshot permanen hasil ujian agar tetap aman meskipun bank soal atau jadwal diubah/dihapus.</p>
    </div>

    @if($canCreate)
        <form method="POST" action="{{ route('cbt.manage.rekap.store') }}" class="bg-amber-50 border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-col sm:flex-row sm:items-end gap-3">
            @csrf
            <div class="flex-1">
                <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Buat Snapshot dari Jadwal CBT</label>
                <select id="cbt_schedule_id" name="cbt_schedule_id" required class="neo-input w-full text-xs bg-white">
                    <option value="">-- Pilih Jadwal CBT --</option>
                    @foreach($schedules as $sch)
                        <option value="{{ $sch->id }}">
                            {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-xs px-5 py-2.5 font-black shrink-0">
                + Buat Snapshot Rekap
            </button>
        </form>
    @endif

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                    <th class="px-3 py-3 border-r border-slate-700">Kode Bank</th>
                    <th class="px-3 py-3 border-r border-slate-700">Mata Pelajaran</th>
                    <th class="px-3 py-3 border-r border-slate-700">Jenis Ujian</th>
                    <th class="px-3 py-3 border-r border-slate-700">Tanggal Ujian</th>
                    <th class="px-3 py-3 border-r border-slate-700 text-center">Peserta</th>
                    <th class="px-3 py-3 border-r border-slate-700">Direkap Oleh</th>
                    <th class="px-3 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 font-medium">
                @forelse($recaps as $recap)
                    <tr class="hover:bg-amber-50/60">
                        <td class="px-3 py-2.5 border-r border-slate-200 font-mono font-bold">{{ $recap->bank_code }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 font-bold">{{ $recap->subject?->name ?? '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $recap->ujianJenis?->kode_jenis ?? '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $recap->exam_date?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200 text-center font-black">{{ $recap->scores_count }}</td>
                        <td class="px-3 py-2.5 border-r border-slate-200">{{ $recap->recappedBy?->name ?? '-' }}</td>
                        <td class="px-3 py-2.5 text-center whitespace-nowrap space-x-1">
                            <a href="{{ route('cbt.manage.rekap.show', $recap) }}" class="inline-block px-2.5 py-1 bg-[#FFD43B] border border-black rounded font-bold text-[11px]">
                                Detail
                            </a>
                            <a href="{{ route('cbt.manage.rekap.export', $recap) }}" class="inline-block px-2.5 py-1 bg-emerald-300 border border-black rounded font-bold text-[11px]">
                                Excel
                            </a>
                            @if($canCreate)
                                <form method="POST" action="{{ route('cbt.manage.rekap.destroy', $recap) }}" class="inline" onsubmit="return confirm('Hapus arsip rekap nilai ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 bg-rose-200 border border-black rounded font-bold text-[11px]">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500 font-bold">
                            Belum ada arsip rekap nilai yang tersimpan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $recaps->links() }}
</div>
@endsection
