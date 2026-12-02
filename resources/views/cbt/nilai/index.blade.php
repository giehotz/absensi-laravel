@extends('layouts.cbt')
@section('title', 'Nilai & Katrol CBT')
@section('heading', 'Nilai & Katrol CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Rekap Nilai, Katrol &amp; Koreksi</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Lihat hasil nilai peserta per jadwal CBT, hitung ulang, terapkan katrol nilai, atau koreksi jawaban isian/esai.</p>
        </div>

        @if($selectedSchedule)
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('cbt.manage.nilai.export', $selectedSchedule) }}" class="neo-btn bg-emerald-300 text-black text-xs px-3 py-2">
                    Ekspor Excel
                </a>
                <a href="{{ route('cbt.manage.cetak.nilai', ['schedule' => $selectedSchedule->id, 'school_class_id' => $selectedClassId]) }}" target="_blank" class="neo-btn bg-[#FFD43B] text-black text-xs px-3 py-2">
                    Cetak Daftar Nilai
                </a>
                <a href="{{ route('cbt.manage.cetak.berita-acara', $selectedSchedule) }}" target="_blank" class="neo-btn bg-white text-black text-xs px-3 py-2">
                    Berita Acara
                </a>
            </div>
        @endif
    </div>

    <form method="GET" action="{{ route('cbt.manage.nilai.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="lg:col-span-2">
            <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Jadwal CBT</label>
            <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                @forelse($schedules as $sch)
                    <option value="{{ $sch->id }}" @selected($selectedSchedule && (int) $selectedSchedule->id === (int) $sch->id)>
                        {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                    </option>
                @empty
                    <option value="">Belum ada jadwal CBT</option>
                @endforelse
            </select>
        </div>

        <div>
            <label for="school_class_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Filter Kelas</label>
            <select id="school_class_id" name="school_class_id" onchange="this.form.submit()" class="neo-input w-full text-xs bg-white">
                <option value="">Semua Kelas</option>
                @foreach($classList as $cls)
                    <option value="{{ $cls->id }}" @selected((int) $selectedClassId === (int) $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="search" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Cari Siswa / NISN</label>
            <div class="flex gap-2">
                <input id="search" type="text" name="search" value="{{ $search }}" placeholder="Nama atau NISN..." class="neo-input w-full text-xs bg-white">
                <button type="submit" class="neo-btn bg-slate-900 text-white text-xs px-3 py-1.5 shrink-0">Cari</button>
            </div>
        </div>
    </form>

    @if($selectedSchedule)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Jumlah Nilai</div>
                <div class="text-2xl font-black mt-1">{{ $katrolSummary['count'] }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Nilai Terendah</div>
                <div class="text-2xl font-black mt-1 text-rose-600">{{ number_format($katrolSummary['actual_min'], 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Nilai Tertinggi</div>
                <div class="text-2xl font-black mt-1 text-emerald-600">{{ number_format($katrolSummary['actual_max'], 2) }}</div>
            </div>
            <div class="bg-white border-2 border-black rounded-lg p-4 shadow-[4px_4px_0px_0px_#000]">
                <div class="text-[11px] font-black uppercase text-slate-500">Rata-Rata</div>
                <div class="text-2xl font-black mt-1 text-indigo-600">{{ number_format($katrolSummary['avg'], 2) }}</div>
            </div>
        </div>

        @if($canWrite)
            <div class="bg-amber-50 border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <form method="POST" action="{{ route('cbt.manage.nilai.katrol', $selectedSchedule) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <label for="target_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Katrol Min Baru</label>
                        <input id="target_min" type="number" step="0.01" min="0" max="100" name="target_min" value="{{ old('target_min', 75) }}" required class="neo-input w-28 text-xs bg-white">
                    </div>
                    <div>
                        <label for="target_max" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Katrol Max Baru</label>
                        <input id="target_max" type="number" step="0.01" min="0" max="100" name="target_max" value="{{ old('target_max', 95) }}" required class="neo-input w-28 text-xs bg-white">
                    </div>
                    <button type="submit" class="neo-btn bg-[#FFD43B] text-black text-xs px-4 py-2">
                        Terapkan Katrol Linear
                    </button>
                </form>

                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('cbt.manage.nilai.recalculate', $selectedSchedule) }}">
                        @csrf
                        <button type="submit" class="neo-btn bg-white text-black text-xs px-4 py-2">
                            Hitung Ulang Semua Nilai
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cbt.manage.rekap.store') }}">
                        @csrf
                        <input type="hidden" name="cbt_schedule_id" value="{{ $selectedSchedule->id }}">
                        <button type="submit" class="neo-btn bg-indigo-600 text-white text-xs px-4 py-2">
                            Simpan Snapshot Rekap
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                        <th class="px-3 py-3 border-r border-slate-700">No</th>
                        <th class="px-3 py-3 border-r border-slate-700">Nama Siswa</th>
                        <th class="px-3 py-3 border-r border-slate-700">Kelas</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-center">PG Benar</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">PG</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Kompleks</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Jodoh</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Isian</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Esai</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Total</th>
                        <th class="px-3 py-3 border-r border-slate-700 text-right">Katrol</th>
                        <th class="px-3 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-medium">
                    @forelse($scores as $idx => $row)
                        <tr class="hover:bg-amber-50/60">
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200">
                                <div class="font-bold text-slate-900">{{ $row->student?->user?->name ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">NISN: {{ $row->student?->nisn ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 border-r border-slate-200">{{ $row->student?->schoolClass?->name ?? '-' }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-center font-bold">{{ $row->pg_correct }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->pg_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->kompleks_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->jodohkan_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->isian_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->esai_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black text-slate-900">{{ number_format((float) $row->total_score, 2) }}</td>
                            <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black text-indigo-700">
                                {{ $row->katrol_score !== null ? number_format((float) $row->katrol_score, 2) : '-' }}
                            </td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                @if($row->student)
                                    <a href="{{ route('cbt.manage.koreksi.show', ['schedule' => $selectedSchedule->id, 'student' => $row->student->id]) }}"
                                       class="inline-block px-2.5 py-1 bg-[#FFD43B] border border-black rounded font-bold text-[11px] hover:bg-amber-300">
                                        Koreksi
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-4 py-8 text-center text-slate-500 font-bold">
                                Belum ada data nilai untuk jadwal ini. Klik "Hitung Ulang Semua Nilai" jika ujian sudah diselesaikan peserta.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-500 font-bold">
            Belum ada jadwal CBT yang tersedia.
        </div>
    @endif
</div>
@endsection
