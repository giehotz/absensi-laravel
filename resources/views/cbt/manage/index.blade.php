@extends('layouts.cbt')
@section('title', 'Beranda Manajemen CBT')
@section('heading', 'Beranda Manajemen CBT')

@section('content')
<div class="space-y-6">
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="font-heading text-2xl sm:text-3xl font-black tracking-tight text-slate-900">Beranda Manajemen CBT</h1>
            <p class="text-sm font-medium text-slate-700 mt-1">Pusat kendali operasional bank soal, jadwal aktif, token ujian, monitoring peserta, dan penilaian.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($isKepala)
                <span class="neo-badge bg-amber-200 text-slate-900 px-3 py-1.5">Mode Monitoring (Read-Only)</span>
            @elseif($isGuruOnly)
                <span class="neo-badge bg-sky-200 text-slate-900 px-3 py-1.5">Cakupan Guru Pengampu</span>
            @else
                <span class="neo-badge bg-emerald-200 text-slate-900 px-3 py-1.5">Akses Penuh Pengelola</span>
            @endif
        </div>
    </header>

    <section aria-labelledby="kpi-heading">
        <h2 id="kpi-heading" class="sr-only">Ringkasan Statistik CBT</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <article class="bg-[#E7F5FF] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-wide text-slate-700">Bank Soal</div>
                    <div class="mt-2 text-3xl font-black text-slate-900">{{ $totalBanks }}</div>
                    <p class="mt-1 text-xs font-semibold text-slate-700">{{ $readyBanks }} siap diujikan</p>
                </div>
                <a href="{{ route('cbt.manage.bank-soal.index') }}" class="cbt-focusable inline-flex items-center min-h-[44px] mt-2 text-xs font-black text-blue-950 underline hover:text-blue-700">
                    Kelola Bank Soal &rarr;
                </a>
            </article>

            <article class="bg-[#D3F9D8] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-wide text-slate-700">Jadwal CBT Aktif</div>
                    <div class="mt-2 text-3xl font-black text-slate-900">{{ $activeSchedules }}</div>
                    <p class="mt-1 text-xs font-semibold text-slate-700">Sesi aktif terjadwal</p>
                </div>
                <a href="{{ route('cbt.manage.jadwal.index') }}" class="cbt-focusable inline-flex items-center min-h-[44px] mt-2 text-xs font-black text-emerald-950 underline hover:text-emerald-700">
                    Atur Jadwal CBT &rarr;
                </a>
            </article>

            <article class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-wide text-slate-700">Progres Peserta Live</div>
                    <div class="mt-2 flex items-baseline gap-3">
                        <span class="text-3xl font-black text-indigo-700">{{ $inProgressCount }}</span>
                        <span class="text-xs font-bold text-slate-700">mengerjakan</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-700">
                        {{ $finishedCount }} selesai &middot; <span class="text-rose-700 font-bold">{{ $violationCount }} pelanggaran</span>
                    </p>
                </div>
                <a href="{{ route('cbt.manage.monitoring.index') }}" class="cbt-focusable inline-flex items-center min-h-[44px] mt-2 text-xs font-black text-slate-900 underline hover:text-indigo-700">
                    Buka Monitoring Live &rarr;
                </a>
            </article>

            <article class="bg-[#FFF9DB] border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-5 flex flex-col justify-between">
                <div>
                    <div class="text-xs font-black uppercase tracking-wide text-slate-700">Token Ujian Aktif</div>
                    <div class="mt-2 text-3xl font-mono font-black tracking-widest text-slate-900">{{ $activeToken->token }}</div>
                    <p class="mt-1 text-xs font-semibold text-slate-700">
                        Berlaku s.d. {{ $activeToken->expires_at?->format('H:i') ?? '-' }}
                    </p>
                </div>
                <a href="{{ route('cbt.manage.token.index') }}" class="cbt-focusable inline-flex items-center min-h-[44px] mt-2 text-xs font-black text-amber-950 underline hover:text-amber-700">
                    Kelola Token Ujian &rarr;
                </a>
            </article>
        </div>
    </section>

    @include('ujian.partials._preflight_panel', ['preflight' => $preflight ?? []])

    <section aria-labelledby="quick-actions-heading" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] p-4 sm:p-5">
        <h2 id="quick-actions-heading" class="text-xs font-black uppercase tracking-wider text-slate-700 mb-3">Pintasan Modul CBT</h2>
        <nav aria-label="Pintasan modul manajemen CBT" class="flex flex-wrap gap-2.5">
            <a href="{{ route('cbt.manage.bank-soal.index') }}" class="neo-btn bg-slate-900 text-white px-4 min-h-[44px] text-xs">Bank Soal</a>
            <a href="{{ route('cbt.manage.jadwal.index') }}" class="neo-btn bg-[#5294FF] text-white px-4 min-h-[44px] text-xs">Jadwal CBT</a>
            <a href="{{ route('cbt.manage.token.index') }}" class="neo-btn bg-[#FFD43B] text-black px-4 min-h-[44px] text-xs">Token Ujian</a>
            <a href="{{ route('cbt.manage.monitoring.index') }}" class="neo-btn bg-[#20C997] text-black px-4 min-h-[44px] text-xs">Monitoring Peserta</a>
            <a href="{{ route('cbt.manage.nilai.index') }}" class="neo-btn bg-amber-200 text-black px-4 min-h-[44px] text-xs">Nilai &amp; Koreksi</a>
            <a href="{{ route('cbt.manage.analisis.index') }}" class="neo-btn bg-purple-200 text-black px-4 min-h-[44px] text-xs">Analisis Butir</a>
            <a href="{{ route('cbt.manage.rekap.index') }}" class="neo-btn bg-emerald-200 text-black px-4 min-h-[44px] text-xs">Arsip Rekap</a>
        </nav>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <section aria-labelledby="schedules-heading" class="xl:col-span-2 bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
            <div class="px-5 py-4 border-b-2 border-black bg-slate-50 flex items-center justify-between gap-3">
                <h2 id="schedules-heading" class="font-heading text-base font-black text-slate-900">Jadwal CBT Aktif</h2>
                <a href="{{ route('cbt.manage.jadwal.index') }}" class="cbt-focusable text-xs font-black text-blue-900 underline">Semua Jadwal</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs" aria-label="Daftar jadwal CBT aktif">
                    <thead>
                        <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                            <th class="px-4 py-3 border-r border-slate-700">Mata Pelajaran</th>
                            <th class="px-4 py-3 border-r border-slate-700">Jenis / Waktu</th>
                            <th class="px-4 py-3 border-r border-slate-700 text-center">Progres Peserta</th>
                            <th class="px-4 py-3 text-center">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-medium">
                        @forelse($activeScheduleRows as $sch)
                            <tr class="hover:bg-amber-50/60">
                                <td class="px-4 py-3 border-r border-slate-200">
                                    <div class="font-bold text-slate-900">{{ $sch->questionBank?->subject?->name ?? 'Mapel' }}</div>
                                    <div class="text-[11px] font-mono text-slate-600">{{ $sch->questionBank?->bank_code ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 border-r border-slate-200">
                                    <div class="font-bold text-slate-800">{{ $sch->ujianJenis?->kode_jenis ?? '-' }}</div>
                                    <div class="text-[11px] text-slate-600">{{ $sch->start_date?->format('d/m/Y H:i') ?? '-' }} ({{ $sch->duration_minutes }} mnt)</div>
                                </td>
                                <td class="px-4 py-3 border-r border-slate-200 text-center whitespace-nowrap">
                                    <span class="inline-block px-2 py-0.5 bg-indigo-100 border border-indigo-700 text-indigo-950 rounded font-bold text-[11px]">
                                        {{ $sch->in_progress_count }} Aktif
                                    </span>
                                    <span class="inline-block px-2 py-0.5 bg-emerald-100 border border-emerald-700 text-emerald-950 rounded font-bold text-[11px]">
                                        {{ $sch->finished_count }} Selesai
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <div class="inline-flex flex-wrap justify-center gap-1.5">
                                        <a href="{{ route('cbt.manage.monitoring.index', ['cbt_schedule_id' => $sch->id]) }}" class="cbt-focusable px-2.5 py-1.5 bg-[#20C997] border border-black rounded font-bold text-[11px] text-black">Monitoring</a>
                                        <a href="{{ route('cbt.manage.nilai.index', ['cbt_schedule_id' => $sch->id]) }}" class="cbt-focusable px-2.5 py-1.5 bg-[#FFD43B] border border-black rounded font-bold text-[11px] text-black">Nilai</a>
                                        <a href="{{ route('cbt.manage.analisis.index', ['cbt_schedule_id' => $sch->id]) }}" class="cbt-focusable px-2.5 py-1.5 bg-purple-200 border border-black rounded font-bold text-[11px] text-black">Analisis</a>
                                        <a href="{{ route('cbt.manage.cetak.berita-acara', $sch) }}" target="_blank" class="cbt-focusable px-2.5 py-1.5 bg-white border border-black rounded font-bold text-[11px] text-black">Berita Acara</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-8 text-center text-slate-600 font-bold">
                                    Belum ada jadwal CBT aktif saat ini.
                                    @if($canMutate)
                                        <a href="{{ route('cbt.manage.jadwal.create') }}" class="cbt-focusable ml-1 text-blue-900 underline">Buat Jadwal CBT</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section aria-labelledby="logs-heading" class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b-2 border-black bg-slate-50 flex items-center justify-between gap-3">
                <h2 id="logs-heading" class="font-heading text-base font-black text-slate-900">Aktivitas &amp; Pelanggaran Terbaru</h2>
                <a href="{{ route('cbt.manage.monitoring.index') }}" class="cbt-focusable text-xs font-black text-blue-900 underline">Pantau</a>
            </div>

            <div class="p-4 flex-1 divide-y divide-slate-200">
                @forelse($recentViolations as $log)
                    <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">{{ $log->student?->user?->name ?? 'Siswa' }}</div>
                            <div class="text-[11px] text-slate-600">
                                {{ $log->student?->schoolClass?->name ?? '-' }} &middot; {{ $log->schedule?->questionBank?->subject?->name ?? 'Mapel' }}
                            </div>
                            <div class="mt-1">
                                @if($log->is_reset)
                                    <span class="inline-block px-2 py-0.5 bg-sky-100 border border-sky-700 text-sky-950 rounded font-bold text-[10px]">Reset Sesi</span>
                                @else
                                    <span class="inline-block px-2 py-0.5 bg-rose-100 border border-rose-700 text-rose-950 rounded font-bold text-[10px]">{{ $log->violation_reason }}</span>
                                @endif
                            </div>
                        </div>
                        <time class="text-[11px] font-semibold text-slate-500 shrink-0">
                            {{ $log->logged_at?->diffForHumans() ?? '-' }}
                        </time>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs font-bold text-slate-600">
                        Belum ada catatan pelanggaran atau reset sesi terbaru.
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
