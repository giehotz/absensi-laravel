@extends('layouts.cbt')
@section('title', 'Jadwal CBT')
@section('heading', 'Jadwal CBT')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight">Jadwal Ujian CBT</h1>
            <p class="text-sm font-medium text-slate-600 mt-1">Atur Bank Soal dan opsi teknis CBT. Jadwal reguler otomatis tersinkron dari Jadwal Ujian Master.</p>
        </div>
        @if($canCreateManual)
            <a href="{{ route('cbt.manage.jadwal.create') }}" class="neo-btn bg-[#20C997] text-black px-4 py-2.5 text-sm font-black shrink-0">
                + Tambah Jadwal Susulan
            </a>
        @endif
    </div>

    <div class="p-3.5 bg-[#E7F5FF] border-2 border-black rounded-lg shadow-[3px_3px_0px_0px_#000] flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-800">
        <span>
            Jadwal ujian reguler bermetode <strong>CBT / Digital</strong> otomatis muncul di sini dari
            @if($isAdminOrPanitia)
                <a href="{{ route('ujian.jadwal.index') }}" class="underline font-black text-blue-900">/ujian/jadwal-ujian</a>.
            @else
                <strong>Jadwal Ujian Master</strong>.
            @endif
            Pilih Bank Soal lalu aktifkan agar tampil ke siswa.
        </span>
    </div>

    <form method="GET" action="{{ route('cbt.manage.jadwal.index') }}" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 md:grid-cols-5 gap-3">
        <div>
            <label for="academic_year_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Tahun Pelajaran</label>
            <select id="academic_year_id" name="academic_year_id" class="neo-input w-full text-sm bg-white">
                <option value="">Semua Tahun</option>
                @foreach($academicYears as $yr)
                    <option value="{{ $yr->id }}" @selected((string) $selectedYearId === (string) $yr->id)>
                        {{ $yr->name }} — {{ ucfirst($yr->semester) }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ujian_periode_id" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Periode Ujian</label>
            <select id="ujian_periode_id" name="ujian_periode_id" class="neo-input w-full text-sm bg-white">
                <option value="">Semua Periode</option>
                @foreach($periodes as $p)
                    <option value="{{ $p->id }}" @selected((int) request('ujian_periode_id') === (int) $p->id)>{{ $p->nama_periode }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="config_status" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Status Kesiapan</label>
            <select id="config_status" name="config_status" class="neo-input w-full text-sm bg-white">
                <option value="">Semua Status</option>
                <option value="waiting_bank" @selected($configStatus === 'waiting_bank')>Menunggu Bank Soal</option>
                <option value="ready_inactive" @selected($configStatus === 'ready_inactive')>Siap (Nonaktif)</option>
                <option value="active" @selected($configStatus === 'active')>Aktif</option>
            </select>
        </div>
        <div>
            <label for="source" class="block text-[11px] font-black uppercase text-slate-600 mb-1">Sumber Jadwal</label>
            <select id="source" name="source" class="neo-input w-full text-sm bg-white">
                <option value="">Semua Sumber</option>
                <option value="master" @selected($source === 'master')>Sinkron Master</option>
                <option value="manual" @selected($source === 'manual')>Susulan Mandiri</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="neo-btn bg-[#5294FF] text-white px-4 py-2 text-sm flex-1">Filter</button>
            <a href="{{ route('cbt.manage.jadwal.index') }}" class="neo-btn bg-white px-3 py-2 text-sm">Reset</a>
        </div>
    </form>

    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-[#0F172A] text-white uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3 text-left">Mapel, Kelas &amp; Bank Soal</th>
                        <th class="px-4 py-3 text-left">Sumber / Periode</th>
                        <th class="px-4 py-3 text-left">Waktu Pelaksanaan</th>
                        <th class="px-4 py-3 text-center">Durasi / Sesi</th>
                        <th class="px-4 py-3 text-center">Opsi Teknis</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        @if($canConfigure)
                            <th class="px-4 py-3 text-center">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-black/10">
                    @forelse($schedules as $sch)
                        @php
                            $master = $sch->ujianJadwal;
                            $mapelLabel = $master?->nama_mapel ?? $sch->questionBank?->subject?->name ?? '-';
                            $kelasLabel = $master?->target_kelas ?? ($sch->questionBank ? 'Sesuai Bank Soal' : '-');
                            $hasBank = $sch->cbt_question_bank_id !== null;
                        @endphp
                        <tr class="hover:bg-[#FFF9DB]/50">
                            <td class="px-4 py-3">
                                <div class="font-black text-black text-sm">{{ $mapelLabel }} <span class="text-xs font-bold text-slate-600">({{ $kelasLabel }})</span></div>
                                @if($hasBank)
                                    <div class="font-mono text-[11px] text-slate-700 mt-0.5">
                                        Bank: <strong>{{ $sch->questionBank?->bank_code ?? '-' }}</strong> · {{ $sch->questionBank?->teacher?->user?->name ?? '-' }}
                                    </div>
                                @else
                                    <div class="text-[11px] font-bold text-amber-800 mt-0.5">Bank Soal belum dipilih</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 space-y-1">
                                @if($sch->ujian_jadwal_id)
                                    <span class="neo-badge bg-[#E7F5FF] text-blue-950">Sinkron Master</span>
                                @else
                                    <span class="neo-badge bg-[#F3D9FA] text-purple-950">Susulan Mandiri</span>
                                @endif
                                <div class="font-bold text-black">{{ $sch->ujianJenis?->nama_jenis ?? '-' }}</div>
                                <div class="text-[11px] text-slate-500">{{ $sch->ujianPeriode?->nama_periode ?? 'Tanpa Periode' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div>Mulai: {{ $sch->start_date?->format('d/m/Y H:i') }}</div>
                                <div>Akhir: {{ $sch->end_date?->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-bold">
                                <div>{{ $sch->duration_minutes }} Menit</div>
                                <div class="text-[10px] text-slate-500">Min {{ $sch->min_finish_minutes }}m · Sesi {{ $sch->jam_ke }}</div>
                            </td>
                            <td class="px-4 py-3 text-center space-x-1">
                                @if($sch->require_token) <span class="neo-badge bg-[#FFF3BF] text-black">Token</span> @endif
                                @if($sch->reset_login_lock) <span class="neo-badge bg-[#FFE3E3] text-rose-900">Lock</span> @endif
                                @if($sch->shuffle_questions) <span class="neo-badge bg-[#E7F5FF] text-blue-900">Acak</span> @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if(! $hasBank)
                                    <span class="neo-badge bg-[#FFD43B] text-black">Menunggu Bank Soal</span>
                                @elseif($sch->is_active)
                                    <span class="neo-badge bg-[#20C997] text-black">Aktif</span>
                                @else
                                    <span class="neo-badge bg-slate-200 text-slate-700">Siap (Nonaktif)</span>
                                @endif
                            </td>
                            @if($canConfigure)
                                <td class="px-4 py-3 text-center">
                                    <div class="flex flex-wrap items-center justify-center gap-1.5">
                                        <form method="POST" action="{{ route('cbt.manage.jadwal.toggle', $sch) }}">
                                            @csrf
                                            <button type="submit"
                                                    @disabled(! $hasBank && ! $sch->is_active)
                                                    title="{{ ! $hasBank && ! $sch->is_active ? 'Pilih Bank Soal terlebih dahulu sebelum mengaktifkan' : '' }}"
                                                    class="px-2 py-1 border border-black rounded bg-slate-100 hover:bg-slate-200 font-bold cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                                {{ $sch->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        <a href="{{ route('cbt.manage.jadwal.edit', $sch) }}" class="px-2 py-1 border border-black rounded bg-[#FFD43B] font-bold">
                                            {{ $hasBank ? 'Edit' : 'Pilih Bank Soal' }}
                                        </a>
                                        @if($canCreateManual)
                                            <form method="POST" action="{{ route('cbt.manage.jadwal.destroy', $sch) }}" data-confirm="Hapus jadwal CBT ini?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2 py-1 border border-black rounded bg-[#FF6B6B] text-white font-bold cursor-pointer">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canConfigure ? 7 : 6 }}" class="px-4 py-8 text-center text-slate-500 font-bold">Belum ada jadwal CBT.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($schedules->hasPages())
            <div class="p-4 border-t-2 border-black">{{ $schedules->links() }}</div>
        @endif
    </div>
</div>
@endsection
