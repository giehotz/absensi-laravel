@extends('layouts.cbt')
@section('title', 'Nilai & Katrol CBT')
@section('heading', 'Nilai & Katrol CBT')

@section('content')
<div class="space-y-5">
    {{-- Page Header & Primary Action Bar --}}
    <header class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="font-heading text-xl sm:text-2xl font-black tracking-tight text-slate-900">
                    Rekap Nilai, Katrol &amp; Koreksi
                </h1>
                @if($selectedSchedule)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md border border-black bg-[#E7F5FF] text-blue-950 text-[11px] font-black uppercase tracking-wide">
                        KKTP {{ number_format($kkm, 0) }}
                    </span>
                @endif
            </div>
            <p class="text-xs sm:text-sm font-medium text-slate-600 mt-1">
                Pantau hasil peserta per jadwal CBT, koreksi isian/esai, simulasikan katrol nilai, dan ekspor laporan.
            </p>
        </div>

        @if($selectedSchedule)
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($manualTotalCount > 0)
                    <a href="{{ route('cbt.manage.koreksi.by-question', $selectedSchedule) }}"
                       class="neo-btn bg-[#74C0FC] hover:bg-[#4dabf7] text-black text-xs font-extrabold px-3 py-2 min-h-[40px] inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>Koreksi Soal ({{ $manualTotalCount - $manualPendingCount }}/{{ $manualTotalCount }})</span>
                    </a>
                @endif

                <a href="{{ route('cbt.manage.nilai.export', $selectedSchedule) }}"
                   class="neo-btn bg-emerald-300 hover:bg-emerald-400 text-black text-xs font-extrabold px-3 py-2 min-h-[40px] inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Excel</span>
                </a>

                <a href="{{ route('cbt.manage.nilai.export-remedial', $selectedSchedule) }}"
                   class="neo-btn bg-rose-200 hover:bg-rose-300 text-black text-xs font-extrabold px-3 py-2 min-h-[40px] inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
                    </svg>
                    <span>Remedial</span>
                </a>

                <a href="{{ route('cbt.manage.cetak.nilai', ['schedule' => $selectedSchedule->id, 'school_class_id' => $selectedClassId]) }}"
                   target="_blank" rel="noopener"
                   class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black text-xs font-extrabold px-3 py-2 min-h-[40px] inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak Nilai</span>
                </a>

                <a href="{{ route('cbt.manage.cetak.berita-acara', $selectedSchedule) }}"
                   target="_blank" rel="noopener"
                   class="neo-btn bg-white hover:bg-slate-100 text-black text-xs font-extrabold px-3 py-2 min-h-[40px] inline-flex items-center gap-1.5 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Berita Acara</span>
                </a>
            </div>
        @endif
    </header>

    {{-- Filter Toolbar --}}
    <form method="GET" action="{{ route('cbt.manage.nilai.index') }}"
          class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <input type="hidden" name="status_filter" value="{{ $statusFilter }}">

        <div class="sm:col-span-2 lg:col-span-5">
            <label for="cbt_schedule_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Jadwal CBT</label>
            <select id="cbt_schedule_id" name="cbt_schedule_id" onchange="this.form.submit()" class="neo-input w-full min-h-[42px] text-xs font-semibold bg-white cursor-pointer">
                @forelse($schedules as $sch)
                    <option value="{{ $sch->id }}" @selected($selectedSchedule && (int) $selectedSchedule->id === (int) $sch->id)>
                        {{ $sch->questionBank?->subject?->name ?? 'Mapel' }} ({{ $sch->ujianJenis?->kode_jenis ?? '-' }}) — {{ $sch->start_date?->format('d/m/Y H:i') }}
                    </option>
                @empty
                    <option value="">Belum ada jadwal CBT</option>
                @endforelse
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="school_class_id" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Filter Kelas</label>
            <select id="school_class_id" name="school_class_id" onchange="this.form.submit()" class="neo-input w-full min-h-[42px] text-xs font-semibold bg-white cursor-pointer">
                <option value="">Semua Kelas</option>
                @foreach($classList as $cls)
                    <option value="{{ $cls->id }}" @selected((int) $selectedClassId === (int) $cls->id)>{{ $cls->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="sort" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Urutkan</label>
            <select id="sort" name="sort" onchange="this.form.submit()" class="neo-input w-full min-h-[42px] text-xs font-semibold bg-white cursor-pointer">
                <option value="class_name_asc" @selected($sort === 'class_name_asc')>Kelas A–Z, Nama A–Z</option>
                <option value="name_asc" @selected($sort === 'name_asc')>Nama A–Z</option>
                <option value="score_desc" @selected($sort === 'score_desc')>Nilai Tertinggi → Terendah</option>
            </select>
        </div>

        <div class="sm:col-span-2 lg:col-span-3">
            <label for="search" class="block text-[11px] font-black uppercase tracking-wider text-slate-600 mb-1">Cari Siswa / NISN</label>
            <div class="flex gap-2">
                <input id="search" type="text" name="search" value="{{ $search }}" placeholder="Nama atau NISN..." class="neo-input w-full min-h-[42px] text-xs bg-white">
                <button type="submit" class="neo-btn bg-slate-900 hover:bg-slate-800 text-white text-xs font-extrabold px-4 min-h-[42px] shrink-0 cursor-pointer">
                    Cari
                </button>
            </div>
        </div>
    </form>

    @if($selectedSchedule)
        {{-- KPI Summary Strip --}}
        <section aria-label="Ringkasan Statistik Nilai" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="bg-white border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000] border-l-[6px] border-l-slate-900">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Jumlah Nilai</span>
                    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-slate-900 mt-1.5 tabular-nums">{{ $katrolSummary['count'] }}</div>
                <div class="text-[11px] font-semibold text-slate-600 mt-0.5 tabular-nums">
                    {{ $notStartedCount }} belum selesai
                </div>
            </div>

            <div class="bg-white border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000] border-l-[6px] border-l-rose-500">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Nilai Terendah</span>
                    <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                    </svg>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-rose-700 mt-1.5 tabular-nums">{{ number_format($katrolSummary['actual_min'], 2) }}</div>
                <div class="text-[11px] font-semibold text-slate-600 mt-0.5 tabular-nums">
                    {{ $remedialCount }} siswa &lt; KKTP {{ number_format($kkm, 0) }}
                </div>
            </div>

            <div class="bg-white border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000] border-l-[6px] border-l-emerald-500">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Nilai Tertinggi</span>
                    <svg class="w-4 h-4 text-emerald-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-emerald-700 mt-1.5 tabular-nums">{{ number_format($katrolSummary['actual_max'], 2) }}</div>
                <div class="text-[11px] font-semibold text-slate-600 mt-0.5">Skala maksimum 100.00</div>
            </div>

            <div class="bg-white border-2 border-black rounded-xl p-4 shadow-[4px_4px_0px_0px_#000] border-l-[6px] border-l-blue-600">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-600">Rata-Rata</span>
                    <svg class="w-4 h-4 text-blue-700 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                </div>
                <div class="text-2xl sm:text-3xl font-black text-blue-800 mt-1.5 tabular-nums">{{ number_format($katrolSummary['avg'], 2) }}</div>
                <div class="text-[11px] font-semibold text-slate-600 mt-0.5">
                    @if($katrolSummary['count'] > 0)
                        @php
                            $passPct = round((($katrolSummary['count'] - $remedialCount) / $katrolSummary['count']) * 100, 1);
                        @endphp
                        <span class="tabular-nums">{{ $passPct }}% tuntas KKTP</span>
                    @else
                        Belum ada nilai
                    @endif
                </div>
            </div>
        </section>

        {{-- Pending Manual Grading Alert --}}
        @if($manualPendingCount > 0)
            <div role="status" class="p-3.5 bg-[#FFF3BF] border-2 border-black rounded-xl shadow-[3px_3px_0px_0px_#000] flex flex-wrap items-center justify-between gap-3 text-xs font-bold text-amber-950">
                <div class="flex items-center gap-2.5">
                    <svg class="w-5 h-5 text-amber-800 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z"/>
                    </svg>
                    <span>Masih ada <strong class="tabular-nums underline">{{ $manualPendingCount }}</strong> jawaban isian/esai yang perlu dikoreksi manual sebelum rekap final.</span>
                </div>
                <a href="{{ route('cbt.manage.koreksi.by-question', ['schedule' => $selectedSchedule->id, 'ungraded_only' => 1]) }}"
                   class="px-3.5 py-2 bg-white border-2 border-black rounded-lg font-black text-black hover:bg-slate-100 inline-flex items-center gap-1 min-h-[38px] cursor-pointer">
                    <span>Koreksi Sekarang</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        @endif

        @include('cbt.partials._recap_lock_banner', [
            'schedule' => $selectedSchedule,
            'lockContext' => $lockContext ?? [],
        ])

        {{-- Katrol & Rekap Control Panel --}}
        @if($canWrite)
            <section aria-label="Panel Katrol dan Pengolahan Nilai" class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden">
                <div class="bg-[#FFF9DB] border-b-2 border-black px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-xs sm:text-sm font-black uppercase tracking-wide text-slate-900">Katrol Nilai &amp; Pengolahan Rekap</h2>
                        <p class="text-[11px] font-medium text-slate-600">Simulasikan penyesuaian nilai sebelum menyimpan atau mengunci rekap resmi.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('cbt.manage.nilai.katrol.reset', $selectedSchedule) }}" data-confirm="Kembalikan semua nilai katrol ke nilai asli?">
                            @csrf
                            <button type="submit" class="neo-btn bg-rose-100 hover:bg-rose-200 text-rose-950 text-xs font-bold px-3 py-2 min-h-[38px] cursor-pointer">
                                Reset Nilai Asli
                            </button>
                        </form>
                        <form method="POST" action="{{ route('cbt.manage.nilai.recalculate', $selectedSchedule) }}">
                            @csrf
                            <button type="submit" class="neo-btn bg-white hover:bg-slate-100 text-black text-xs font-bold px-3 py-2 min-h-[38px] cursor-pointer">
                                Hitung Ulang
                            </button>
                        </form>
                        <form method="POST" action="{{ route('cbt.manage.rekap.store') }}">
                            @csrf
                            <input type="hidden" name="cbt_schedule_id" value="{{ $selectedSchedule->id }}">
                            <button type="submit" class="neo-btn bg-blue-700 hover:bg-blue-800 text-white text-xs font-extrabold px-3.5 py-2 min-h-[38px] cursor-pointer">
                                Simpan Snapshot Rekap
                            </button>
                        </form>
                    </div>
                </div>

                <div class="p-4 space-y-4">
                    <form id="formKatrol" method="POST" action="{{ route('cbt.manage.nilai.katrol', $selectedSchedule) }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <div>
                            <label for="katrol_method" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Metode Katrol</label>
                            <select id="katrol_method" name="method" onchange="toggleKatrolFields()" class="neo-input min-h-[40px] text-xs font-semibold bg-white cursor-pointer">
                                <option value="floor" @selected(old('method', 'floor') === 'floor')>Flooring KKTP Proporsional (Default)</option>
                                <option value="linear" @selected(old('method', 'floor') === 'linear')>Linear (Min–Max)</option>
                                <option value="add" @selected(old('method', 'floor') === 'add')>Tambah Poin (+N)</option>
                                <option value="sqrt" @selected(old('method', 'floor') === 'sqrt')>Akar Kuadrat (10×√nilai)</option>
                            </select>
                        </div>

                        <div data-katrol-field="linear" class="hidden flex items-end gap-2">
                            <div>
                                <label for="target_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Min Baru</label>
                                <input id="target_min" type="number" step="0.01" min="0" max="100" name="target_min" value="{{ old('target_min', 75) }}" class="neo-input w-24 min-h-[40px] text-xs tabular-nums bg-white">
                            </div>
                            <div>
                                <label for="target_max" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Max Baru</label>
                                <input id="target_max" type="number" step="0.01" min="0" max="100" name="target_max" value="{{ old('target_max', 95) }}" class="neo-input w-24 min-h-[40px] text-xs tabular-nums bg-white">
                            </div>
                        </div>

                        <div data-katrol-field="add" class="hidden">
                            <label for="katrol_points" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Tambah (+N)</label>
                            <input id="katrol_points" type="number" step="0.01" min="-100" max="100" name="points" value="{{ old('points', 10) }}" class="neo-input w-24 min-h-[40px] text-xs tabular-nums bg-white">
                        </div>

                        <div data-katrol-field="floor">
                            <label for="katrol_floor_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Batas Minimal</label>
                            <input id="katrol_floor_min" type="number" step="0.01" min="0" max="100" name="floor_min" value="{{ old('floor_min', $kkm) }}" class="neo-input w-24 min-h-[40px] text-xs tabular-nums bg-white">
                        </div>

                        <button type="button" onclick="previewKatrol()" class="neo-btn bg-white hover:bg-slate-100 text-black text-xs font-bold px-3.5 min-h-[40px] cursor-pointer">
                            Simulasikan
                        </button>
                        <button type="submit" class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black text-xs font-extrabold px-4 min-h-[40px] cursor-pointer">
                            Terapkan Katrol
                        </button>
                    </form>

                    @include('cbt.partials._katrol_guide', [
                        'mode' => 'full',
                        'kkm' => $kkm,
                    ])

                    <div id="katrolPreviewBox" class="hidden bg-slate-50 border-2 border-black rounded-lg p-3 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-black">
                            <span>Pratinjau Simulasi Katrol (Belum Disimpan)</span>
                            <span id="katrolPreviewSummary" class="text-blue-800 tabular-nums"></span>
                        </div>
                        <div class="max-h-56 overflow-y-auto border border-black rounded bg-white">
                            <table class="no-responsive-table w-full text-[11px] text-left border-collapse">
                                <thead class="bg-slate-100 border-b border-black font-black sticky top-0">
                                    <tr>
                                        <th class="px-2.5 py-1.5">Siswa</th>
                                        <th class="px-2.5 py-1.5">Kelas</th>
                                        <th class="px-2.5 py-1.5 text-right">Asli</th>
                                        <th class="px-2.5 py-1.5 text-right">Simulasi</th>
                                        <th class="px-2.5 py-1.5 text-right">+Δ</th>
                                    </tr>
                                </thead>
                                <tbody id="katrolPreviewBody" class="divide-y divide-slate-200 tabular-nums"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Status Filter Segmented Tabs --}}
        @php
            $baseFilterParams = ['cbt_schedule_id' => $selectedSchedule->id, 'school_class_id' => $selectedClassId, 'search' => $search, 'sort' => $sort];
        @endphp
        <nav aria-label="Filter Status Peserta" class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cbt.manage.nilai.index', array_merge($baseFilterParams, ['status_filter' => 'all'])) }}"
               @if($statusFilter === 'all') aria-current="page" @endif
               class="inline-flex items-center gap-2 px-3.5 py-2 min-h-[42px] text-xs font-black border-2 border-black rounded-lg transition-colors cursor-pointer {{ $statusFilter === 'all' ? 'bg-[#FFD43B] text-black shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                <span>Semua Peserta</span>
                <span class="px-1.5 py-0.5 rounded border border-black bg-white/80 text-[11px] tabular-nums">{{ $katrolSummary['count'] }}</span>
            </a>
            <a href="{{ route('cbt.manage.nilai.index', array_merge($baseFilterParams, ['status_filter' => 'remedial'])) }}"
               @if($statusFilter === 'remedial') aria-current="page" @endif
               class="inline-flex items-center gap-2 px-3.5 py-2 min-h-[42px] text-xs font-black border-2 border-black rounded-lg transition-colors cursor-pointer {{ $statusFilter === 'remedial' ? 'bg-[#FFE3E3] text-rose-950 shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                <span>Remedial &lt; KKTP {{ number_format($kkm, 0) }}</span>
                <span class="px-1.5 py-0.5 rounded border border-black bg-white/80 text-[11px] tabular-nums">{{ $remedialCount }}</span>
            </a>
            <a href="{{ route('cbt.manage.nilai.index', array_merge($baseFilterParams, ['status_filter' => 'not_started'])) }}"
               @if($statusFilter === 'not_started') aria-current="page" @endif
               class="inline-flex items-center gap-2 px-3.5 py-2 min-h-[42px] text-xs font-black border-2 border-black rounded-lg transition-colors cursor-pointer {{ $statusFilter === 'not_started' ? 'bg-[#FFF3BF] text-amber-950 shadow-[2px_2px_0px_0px_#000]' : 'bg-white text-slate-700 hover:bg-slate-50' }}">
                <span>Belum Mengerjakan / Susulan</span>
                <span class="px-1.5 py-0.5 rounded border border-black bg-white/80 text-[11px] tabular-nums">{{ $notStartedCount }}</span>
            </a>
        </nav>

        {{-- Main Data Table / Mobile Card-Stack --}}
        @if($statusFilter === 'not_started')
            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden">
                <div class="hidden md:block max-h-[70vh] overflow-auto" tabindex="0" role="region" aria-label="Daftar siswa belum mengerjakan CBT">
                    <table class="no-responsive-table w-full text-left border-collapse text-xs">
                        <caption class="sr-only">Daftar siswa belum mengerjakan atau susulan CBT</caption>
                        <thead class="sticky top-0 z-10">
                            <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                                <th class="px-3.5 py-3 border-r border-slate-700 w-12 text-center">No</th>
                                <th class="px-3.5 py-3 border-r border-slate-700">Nama Siswa</th>
                                <th class="px-3.5 py-3 border-r border-slate-700">NISN</th>
                                <th class="px-3.5 py-3 border-r border-slate-700">Kelas</th>
                                <th class="px-3.5 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 font-medium">
                            @forelse($notStartedStudents as $idx => $st)
                                <tr class="hover:bg-amber-50/60 transition-colors">
                                    <td class="px-3.5 py-2.5 border-r border-slate-200 text-center tabular-nums">{{ $idx + 1 }}</td>
                                    <td class="px-3.5 py-2.5 border-r border-slate-200 font-bold text-slate-900">{{ $st->user?->name ?? '-' }}</td>
                                    <td class="px-3.5 py-2.5 border-r border-slate-200 font-mono tabular-nums text-slate-700">{{ $st->nisn ?? '-' }}</td>
                                    <td class="px-3.5 py-2.5 border-r border-slate-200">{{ $st->schoolClass?->name ?? '-' }}</td>
                                    <td class="px-3.5 py-2.5 text-center">
                                        <span class="inline-block px-2 py-0.5 bg-[#FFF3BF] border border-black rounded text-[10px] font-black text-amber-950">Susulan / Belum Selesai</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-emerald-700 font-bold">
                                        Seluruh siswa target pada jadwal ini sudah menyelesaikan ujian.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards: Not Started --}}
                <div class="md:hidden p-3 space-y-3">
                    @forelse($notStartedStudents as $idx => $st)
                        <x-ui.mobile-card>
                            <x-slot:header>
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="min-w-0 flex-1">
                                        <div class="font-extrabold text-sm text-slate-900 leading-tight truncate">
                                            {{ $st->user?->name ?? '-' }}
                                        </div>
                                        <div class="text-xs text-slate-600 font-mono tabular-nums mt-0.5 truncate">
                                            NISN: {{ $st->nisn ?? '-' }}
                                        </div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded border border-black bg-[#E7F5FF] text-blue-950 font-extrabold text-[11px] shrink-0">
                                        {{ $st->schoolClass?->name ?? '-' }}
                                    </span>
                                </div>
                            </x-slot:header>
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-slate-500 font-semibold">Status Ujian</span>
                                <span class="px-2 py-0.5 bg-[#FFF3BF] border border-black rounded text-[11px] font-black text-amber-950">
                                    Susulan / Belum Selesai
                                </span>
                            </div>
                        </x-ui.mobile-card>
                    @empty
                        <div class="p-6 text-center text-emerald-700 font-bold text-xs bg-emerald-50 border-2 border-dashed border-emerald-300 rounded-xl">
                            Seluruh siswa target pada jadwal ini sudah menyelesaikan ujian.
                        </div>
                    @endforelse
                </div>
            </div>
        @else
            <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden">
                <div class="hidden md:block max-h-[70vh] overflow-auto" tabindex="0" role="region" aria-label="Tabel rekap nilai peserta CBT">
                    <table class="no-responsive-table w-full text-left border-collapse text-xs">
                        <caption class="sr-only">Rekap nilai peserta ujian CBT</caption>
                        <thead class="sticky top-0 z-10">
                            <tr class="bg-slate-900 text-white uppercase text-[11px] font-black">
                                <th class="px-3 py-3 border-r border-slate-700 w-12 text-center">No</th>
                                <th class="px-3 py-3 border-r border-slate-700 min-w-[180px]">Nama Siswa</th>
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
                        <tbody class="divide-y divide-slate-200 font-medium tabular-nums">
                            @forelse($scores as $idx => $row)
                                @php
                                    $effectiveScore = $row->katrol_score !== null ? (float) $row->katrol_score : (float) $row->total_score;
                                    $isRemedial = $effectiveScore < $kkm;
                                @endphp
                                <tr class="hover:bg-amber-50/60 transition-colors">
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-center text-slate-600 font-bold">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200">
                                        <div class="font-bold text-slate-900">{{ $row->student?->user?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-slate-500 font-mono">NISN: {{ $row->student?->nisn ?? '-' }}</div>
                                    </td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded border border-black bg-[#E7F5FF] text-blue-950 font-bold text-[11px]">
                                            {{ $row->student?->schoolClass?->name ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-center font-bold">{{ $row->pg_correct }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->pg_score, 2) }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->kompleks_score, 2) }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->jodohkan_score, 2) }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->isian_score, 2) }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right">{{ number_format((float) $row->esai_score, 2) }}</td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black {{ $isRemedial && $row->katrol_score === null ? 'text-rose-700' : 'text-slate-900' }}">
                                        {{ number_format((float) $row->total_score, 2) }}
                                    </td>
                                    <td class="px-3 py-2.5 border-r border-slate-200 text-right font-black {{ $row->katrol_score !== null ? ($isRemedial ? 'text-rose-700' : 'text-blue-800') : 'text-slate-400' }}">
                                        {{ $row->katrol_score !== null ? number_format((float) $row->katrol_score, 2) : '—' }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                        @if($row->student)
                                            <a href="{{ route('cbt.manage.koreksi.show', ['schedule' => $selectedSchedule->id, 'student' => $row->student->id]) }}"
                                               class="inline-flex items-center justify-center px-2.5 py-1.5 bg-[#FFD43B] border border-black rounded-md font-bold text-[11px] text-black hover:bg-amber-300 cursor-pointer">
                                                Koreksi
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="px-4 py-10 text-center text-slate-600 font-bold">
                                        Belum ada data nilai untuk jadwal ini. Klik "Hitung Ulang" jika ujian sudah diselesaikan peserta.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Compact Card-Stack (< md) --}}
                <div class="md:hidden p-3 space-y-3" id="nilaiMobileList">
                    @forelse($scores as $idx => $row)
                        @php
                            $studentName = $row->student?->user?->name ?? '-';
                            $effectiveScore = $row->katrol_score !== null ? (float) $row->katrol_score : (float) $row->total_score;
                            $isRemedial = $effectiveScore < $kkm;
                        @endphp

                        <x-ui.mobile-card>
                            <x-slot:header>
                                <div class="flex items-start justify-between gap-2.5">
                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                        <div class="w-10 h-10 rounded-lg border-2 border-black bg-slate-100 inline-flex items-center justify-center font-extrabold text-sm shrink-0 shadow-[1.5px_1.5px_0px_#000] text-slate-800">
                                            {{ strtoupper(substr($studentName, 0, 2)) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="font-extrabold text-sm text-slate-900 leading-tight truncate">
                                                {{ $studentName }}
                                            </div>
                                            <div class="text-xs text-slate-600 font-mono tabular-nums truncate mt-0.5">
                                                NISN: {{ $row->student?->nisn ?? '-' }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <span class="px-2 py-0.5 rounded border border-black bg-[#E7F5FF] text-blue-950 font-extrabold text-[11px] leading-tight">
                                            {{ $row->student?->schoolClass?->name ?? '-' }}
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded border border-black font-extrabold text-[10px] leading-tight {{ $isRemedial ? 'bg-[#FFE3E3] text-rose-950' : 'bg-[#D3F9D8] text-emerald-950' }}">
                                            {{ $isRemedial ? 'Remedial' : 'Tuntas' }}
                                        </span>
                                    </div>
                                </div>
                            </x-slot:header>

                            <x-slot:meta>
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Nilai Asli</div>
                                    <div class="font-mono text-base font-black text-slate-900 tabular-nums mt-0.5">
                                        {{ number_format((float) $row->total_score, 2) }}
                                    </div>
                                    <div class="text-[11px] text-slate-600 tabular-nums">PG Benar: {{ $row->pg_correct }}</div>
                                </div>

                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Nilai Katrol</div>
                                    <div class="font-mono text-base font-black tabular-nums mt-0.5 {{ $row->katrol_score !== null ? 'text-blue-800' : 'text-slate-400' }}">
                                        {{ $row->katrol_score !== null ? number_format((float) $row->katrol_score, 2) : '—' }}
                                    </div>
                                    <div class="text-[11px] text-slate-600 tabular-nums">KKTP: {{ number_format($kkm, 0) }}</div>
                                </div>
                            </x-slot:meta>

                            <div class="grid grid-cols-5 gap-1 text-center bg-white border border-slate-200 rounded-lg p-2 text-[10px] tabular-nums">
                                <div>
                                    <div class="font-bold text-slate-500 uppercase">PG</div>
                                    <div class="font-mono font-bold text-slate-900">{{ number_format((float) $row->pg_score, 1) }}</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-500 uppercase">Kmp</div>
                                    <div class="font-mono font-bold text-slate-900">{{ number_format((float) $row->kompleks_score, 1) }}</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-500 uppercase">Jdh</div>
                                    <div class="font-mono font-bold text-slate-900">{{ number_format((float) $row->jodohkan_score, 1) }}</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-500 uppercase">Isn</div>
                                    <div class="font-mono font-bold text-slate-900">{{ number_format((float) $row->isian_score, 1) }}</div>
                                </div>
                                <div>
                                    <div class="font-bold text-slate-500 uppercase">Esai</div>
                                    <div class="font-mono font-bold text-slate-900">{{ number_format((float) $row->esai_score, 1) }}</div>
                                </div>
                            </div>

                            @if($row->student)
                                <x-slot:actions>
                                    <a href="{{ route('cbt.manage.koreksi.show', ['schedule' => $selectedSchedule->id, 'student' => $row->student->id]) }}"
                                       class="w-full min-h-[44px] px-3 py-2 rounded-lg bg-[#FFD43B] hover:bg-[#fcc419] border border-black text-black font-extrabold text-xs inline-flex items-center justify-center gap-1.5 cursor-pointer">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Koreksi Jawaban</span>
                                    </a>
                                </x-slot:actions>
                            @endif
                        </x-ui.mobile-card>
                    @empty
                        <div class="p-6 text-center text-slate-600 font-bold text-xs bg-slate-50 border-2 border-dashed border-slate-300 rounded-xl">
                            Belum ada data nilai untuk jadwal ini. Klik "Hitung Ulang" jika ujian sudah diselesaikan peserta.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- Grade Audit Trail --}}
        @if($gradeAudits->isNotEmpty())
            <section aria-label="Riwayat Audit Katrol dan Koreksi" class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-4 space-y-2.5">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-700">Riwayat Audit Katrol &amp; Koreksi Terbaru</h2>
                <ul class="divide-y divide-slate-200 text-xs">
                    @foreach($gradeAudits as $audit)
                        <li class="py-2 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-800">{{ $audit->summary }}</span>
                            <span class="text-[11px] font-mono text-slate-500 tabular-nums">{{ $audit->actor?->name ?? 'Sistem' }} · {{ $audit->created_at?->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    @else
        <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] p-8 text-center text-slate-600 font-bold">
            Belum ada jadwal CBT yang tersedia.
        </div>
    @endif
</div>

@if($selectedSchedule)
<script>
    function toggleKatrolFields() {
        const method = document.getElementById('katrol_method')?.value || 'floor';
        document.querySelectorAll('[data-katrol-field]').forEach((el) => {
            el.classList.toggle('hidden', el.dataset.katrolField !== method);
        });
    }

    async function previewKatrol() {
        const form = document.getElementById('formKatrol');
        if (!form) return;
        const formData = new FormData(form);
        const res = await fetch(@json(route('cbt.manage.nilai.katrol.preview', $selectedSchedule)), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': formData.get('_token'),
                'Accept': 'application/json',
            },
            body: formData,
        });
        const data = await res.json();
        if (!data.ok) return;

        const p = data.preview;
        document.getElementById('katrolPreviewSummary').textContent =
            `Rata-rata: ${p.before_avg} → ${p.after_avg} · Ketuntasan KKTP (${p.kkm}): ${p.before_pass_pct}% → ${p.after_pass_pct}%`;
        const tbody = document.getElementById('katrolPreviewBody');
        tbody.innerHTML = p.rows.map((r) => `
            <tr>
                <td class="px-2.5 py-1.5 font-bold">${r.student_name}</td>
                <td class="px-2.5 py-1.5">${r.class_name}</td>
                <td class="px-2.5 py-1.5 text-right">${Number(r.raw_score).toFixed(2)}</td>
                <td class="px-2.5 py-1.5 text-right font-black text-blue-800">${Number(r.after_score).toFixed(2)}</td>
                <td class="px-2.5 py-1.5 text-right font-bold ${r.delta >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${r.delta >= 0 ? '+' : ''}${Number(r.delta).toFixed(2)}</td>
            </tr>
        `).join('');
        document.getElementById('katrolPreviewBox').classList.remove('hidden');
    }

    document.addEventListener('DOMContentLoaded', toggleKatrolFields);
</script>
@endif
@endsection
