@extends('layouts.guru')

@section('title', 'Penilaian Sumatif Siswa')
@section('page-title', 'Penilaian Sumatif Siswa')

@section('content')
<div class="space-y-6 pb-12">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white border-2 border-black p-5 rounded-lg shadow-[4px_4px_0px_0px_#000]">
        <div>
            <div class="flex items-center gap-2 text-xs font-bold text-slate-500 uppercase tracking-wider mb-1">
                <span>Akademik</span>
                <span>/</span>
                <span class="text-black">Penilaian Sumatif</span>
                <span>/</span>
                <span class="text-black font-black">
                    @if($activeType === 'sts')
                        Sumatif Tengah Semester (STS)
                    @elseif($activeType === 'sas')
                        Sumatif Akhir Semester (SAS)
                    @else
                        Sumatif Lingkup Materi
                    @endif
                </span>
            </div>
            <h2 class="font-heading font-black text-2xl text-black">Penilaian Sumatif Siswa</h2>
            <p class="text-xs text-slate-600 mt-0.5">
                Pengelolaan paket nilai sumatif (SUM 1 s.d. SUM 15), template Excel multi-sheet, kalkulasi ketuntasan, dan rekap resmi.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Tombol Sinkron Nilai CBT Otomatis -->
            <button type="button"
                    onclick="openSyncCbtModal()"
                    class="neo-btn min-h-[42px] px-4 py-2 text-xs font-black inline-flex items-center gap-2 cursor-pointer shadow-[3px_3px_0px_0px_#000] border-2 border-black rounded-lg {{ $cbtSyncSources->isNotEmpty() ? 'bg-[#2563EB] hover:bg-blue-700 text-white' : 'bg-white hover:bg-slate-100 text-slate-800' }}"
                    title="Tarik nilai ujian CBT dan otomatis arahkan ke tab SAS / STS / Lingkup Materi">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Sinkron Nilai CBT</span>
                @if($cbtSyncSources->isNotEmpty())
                    <span class="px-1.5 py-0.5 rounded bg-white text-blue-950 border border-black text-[10px] font-black tabular-nums">
                        {{ $cbtSyncSources->count() }}
                    </span>
                @endif
            </button>

            <!-- CTA Buat Paket Baru Sesuai Tab Aktif -->
            <a href="{{ route('guru.penilaian.create', ['type' => $activeType]) }}" 
               class="neo-btn min-h-[42px] bg-[#FFD43B] hover:bg-[#fcc419] text-black px-4 py-2 text-xs font-black flex items-center gap-2 cursor-pointer shadow-[3px_3px_0px_0px_#000] border-2 border-black rounded-lg">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>
                    @if($activeType === 'sts')
                        + Buat Asesmen STS
                    @elseif($activeType === 'sas')
                        + Buat Asesmen SAS
                    @else
                        + Buat Paket Penilaian
                    @endif
                </span>
            </a>
        </div>
    </div>

    <!-- Assessment Category Tabs (Neo-brutalism) -->
    <div class="bg-white border-2 border-black p-2 rounded-lg shadow-[4px_4px_0px_0px_#000]">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            <!-- Tab 1: Sumatif Lingkup Materi -->
            <a href="{{ route('guru.penilaian.index', array_merge(request()->except('page'), ['type' => 'materi'])) }}" 
               class="flex items-center justify-between p-3 rounded-lg border-2 border-black font-heading transition-all duration-150 {{ $activeType === 'materi' ? 'bg-[#FFD43B] text-black shadow-[3px_3px_0px_0px_#000] font-black' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold' }}">
                <div class="flex items-center gap-2.5">
                    <div class="p-1.5 rounded border border-black {{ $activeType === 'materi' ? 'bg-black text-yellow-300' : 'bg-[#D3F9D8] text-emerald-950' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wider">Lingkup Materi</div>
                        <div class="text-[10px] text-slate-600 font-normal">SUM 1 s.d. SUM 15</div>
                    </div>
                </div>
                <span class="text-xs font-black px-2 py-0.5 rounded border border-black {{ $activeType === 'materi' ? 'bg-black text-yellow-300' : 'bg-white text-black' }}">
                    {{ $countMateri }}
                </span>
            </a>

            <!-- Tab 2: Asesmen Sumatif Tengah Semester (STS) -->
            <a href="{{ route('guru.penilaian.index', array_merge(request()->except('page'), ['type' => 'sts'])) }}" 
               class="flex items-center justify-between p-3 rounded-lg border-2 border-black font-heading transition-all duration-150 {{ $activeType === 'sts' ? 'bg-[#FFD43B] text-black shadow-[3px_3px_0px_0px_#000] font-black' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold' }}">
                <div class="flex items-center gap-2.5">
                    <div class="p-1.5 rounded border border-black {{ $activeType === 'sts' ? 'bg-black text-yellow-300' : 'bg-[#FFF3BF] text-amber-950' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wider">Asesmen STS</div>
                        <div class="text-[10px] text-slate-600 font-normal">Tengah Semester (PTS)</div>
                    </div>
                </div>
                <span class="text-xs font-black px-2 py-0.5 rounded border border-black {{ $activeType === 'sts' ? 'bg-black text-yellow-300' : 'bg-white text-black' }}">
                    {{ $countSts }}
                </span>
            </a>

            <!-- Tab 3: Asesmen Sumatif Akhir Semester (SAS) -->
            <a href="{{ route('guru.penilaian.index', array_merge(request()->except('page'), ['type' => 'sas'])) }}" 
               class="flex items-center justify-between p-3 rounded-lg border-2 border-black font-heading transition-all duration-150 {{ $activeType === 'sas' ? 'bg-[#FFD43B] text-black shadow-[3px_3px_0px_0px_#000] font-black' : 'bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold' }}">
                <div class="flex items-center gap-2.5">
                    <div class="p-1.5 rounded border border-black {{ $activeType === 'sas' ? 'bg-black text-yellow-300' : 'bg-[#FFE3E3] text-rose-950' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="text-xs uppercase tracking-wider">Asesmen SAS</div>
                        <div class="text-[10px] text-slate-600 font-normal">Akhir Semester (PAS)</div>
                    </div>
                </div>
                <span class="text-xs font-black px-2 py-0.5 rounded border border-black {{ $activeType === 'sas' ? 'bg-black text-yellow-300' : 'bg-white text-black' }}">
                    {{ $countSas }}
                </span>
            </a>
        </div>
    </div>

    <!-- Detail Info Banner Sesuai Jenis Penilaian -->
    @if($activeType === 'sts')
        @include('guru.assessments.sts._info_banner')
    @elseif($activeType === 'sas')
        @include('guru.assessments.sas._info_banner')
    @else
        @include('guru.assessments.materi._info_banner')
    @endif

    <!-- KPI Metric Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Paket</div>
            <div class="font-heading font-black text-2xl text-black mt-1">{{ $totalPackages }}</div>
            <div class="text-[10px] text-slate-600 mt-0.5">Seluruh paket dibuat</div>
        </div>
        <div class="bg-[#FFF9DB] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-amber-700 uppercase tracking-wider">Status Draft</div>
            <div class="font-heading font-black text-2xl text-black mt-1">{{ $draftPackages }}</div>
            <div class="text-[10px] text-amber-800 mt-0.5">Bebas diisi & diimpor</div>
        </div>
        <div class="bg-[#D3F9D8] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-emerald-800 uppercase tracking-wider">Terkunci (Final)</div>
            <div class="font-heading font-black text-2xl text-black mt-1">{{ $lockedPackages }}</div>
            <div class="text-[10px] text-emerald-900 mt-0.5">Tampil di portal siswa</div>
        </div>
        <div class="bg-[#E7F5FF] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-blue-700 uppercase tracking-wider">Kelas Binaan</div>
            <div class="font-heading font-black text-2xl text-black mt-1">{{ $homeroomCount }}</div>
            <div class="text-[10px] text-blue-900 mt-0.5">Sebagai Wali Kelas</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
        <form action="{{ route('guru.penilaian.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <input type="hidden" name="type" value="{{ $activeType }}">
            <div>
                <label class="block text-[11px] font-black text-black uppercase tracking-wider mb-1">Kelas / Rombel</label>
                <select name="school_class_id" class="w-full text-xs font-bold border-2 border-black p-2 rounded bg-slate-50 focus:bg-white focus:outline-none">
                    <option value="">-- Semua Kelas --</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ request('school_class_id') == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} (Tk. {{ $c->level }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-black text-black uppercase tracking-wider mb-1">Mata Pelajaran</label>
                <select name="subject_id" class="w-full text-xs font-bold border-2 border-black p-2 rounded bg-slate-50 focus:bg-white focus:outline-none">
                    <option value="">-- Semua Mapel --</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s->id }}" {{ request('subject_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-black text-black uppercase tracking-wider mb-1">Status Nilai</label>
                <select name="status" class="w-full text-xs font-bold border-2 border-black p-2 rounded bg-slate-50 focus:bg-white focus:outline-none">
                    <option value="">-- Semua Status --</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft (Aktif Diisi)</option>
                    <option value="locked" {{ request('status') === 'locked' ? 'selected' : '' }}>Terkunci (Final)</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="w-full bg-black hover:bg-slate-800 text-white font-black text-xs py-2.5 rounded border-2 border-black shadow-[2px_2px_0px_0px_#FFD43B] cursor-pointer">
                    Filter Data
                </button>
                @if(request()->hasAny(['school_class_id', 'subject_id', 'status']))
                    <a href="{{ route('guru.penilaian.index', ['type' => $activeType]) }}" class="bg-slate-200 hover:bg-slate-300 text-black font-bold text-xs p-2.5 rounded border-2 border-black">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Package List Sesuai Tab Aktif -->
    @if($activeType === 'sts')
        @include('guru.assessments.sts._packages_list')
    @elseif($activeType === 'sas')
        @include('guru.assessments.sas._packages_list')
    @else
        @include('guru.assessments.materi._packages_list')
    @endif
</div>

<!-- Modal Sinkron Nilai CBT Otomatis -->
<div id="syncCbtModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-2 border-black rounded-xl max-w-lg w-full shadow-[6px_6px_0px_0px_#000] overflow-hidden">
        <div class="bg-[#2563EB] border-b-2 border-black p-4 flex items-center justify-between text-white">
            <div>
                <h3 class="font-heading font-black text-base">Sinkron Nilai CBT ke Penilaian</h3>
                <p class="text-[11px] font-medium text-blue-100">Jenis asesmen (SAS / STS / Materi) dikenali otomatis dari jadwal CBT.</p>
            </div>
            <button type="button" onclick="closeSyncCbtModal()" class="min-w-[40px] min-h-[40px] inline-flex items-center justify-center text-white hover:bg-black/15 rounded-lg font-black text-xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        @if($cbtSyncSources->isEmpty())
            <div class="p-6 text-center space-y-3">
                <div class="w-12 h-12 mx-auto rounded-xl border-2 border-black bg-slate-100 flex items-center justify-center text-slate-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <p class="text-sm font-black text-slate-900">Belum Ada Nilai CBT Siap Sinkron</p>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Pastikan sudah ada peserta yang menyelesaikan ujian CBT untuk mata pelajaran &amp; rombel yang Anda ampu.
                </p>
                <div class="pt-2">
                    <button type="button" onclick="closeSyncCbtModal()" class="min-h-[42px] px-5 py-2 rounded-lg border-2 border-black bg-slate-900 text-white text-xs font-black cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        @else
            <form action="{{ route('guru.penilaian.sync-cbt') }}" method="POST" class="p-5 space-y-4">
                @csrf

                <div>
                    <label for="syncCbtSourceSelect" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                        Pilih Ujian CBT Sumber
                    </label>
                    <select id="syncCbtSourceSelect" name="source_key" onchange="updateSyncCbtPreview()" required
                            class="w-full min-h-[42px] text-xs font-bold border-2 border-black p-2.5 rounded-lg bg-white cursor-pointer">
                        @foreach($cbtSyncSources as $src)
                            <option value="{{ $src['source_key'] }}">
                                [{{ $src['ujian_jenis_kode'] }}] {{ $src['subject_name'] }} · {{ $src['exam_date'] }} ({{ $src['total_scores'] }} nilai)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Auto-Detected Target Info -->
                <div class="p-3.5 bg-[#FFF9DB] border-2 border-black rounded-lg space-y-2 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-black uppercase text-slate-700">Tujuan Otomatis</span>
                        <span id="syncCbtTargetBadge" class="px-2.5 py-0.5 rounded border border-black bg-[#FFD43B] text-black text-[11px] font-black uppercase">
                            Asesmen SAS
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-[11px] pt-1 border-t border-black/15">
                        <div>
                            <span class="text-slate-600 block">Mata Pelajaran</span>
                            <strong id="syncCbtSubjectText" class="text-slate-900">-</strong>
                        </div>
                        <div>
                            <span class="text-slate-600 block">Sumber &amp; Total Nilai</span>
                            <strong id="syncCbtOriginText" class="text-slate-900">-</strong>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="syncCbtClassSelect" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                        Target Kelas / Rombel
                    </label>
                    <select id="syncCbtClassSelect" name="school_class_id"
                            class="w-full min-h-[42px] text-xs font-bold border-2 border-black p-2.5 rounded-lg bg-white cursor-pointer">
                        <option value="">Semua Kelas Terkait</option>
                    </select>
                    <p class="text-[11px] text-slate-600 mt-1">
                        Jika paket untuk kelas &amp; kategori tujuan belum ada, sistem akan membuatnya otomatis. Paket yang sudah dikunci tidak akan tertimpa.
                    </p>
                </div>

                <div id="syncCbtSheetWrapper" class="hidden">
                    <label for="syncCbtSheetSelect" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                        Target Kolom Sumatif (Lingkup Materi)
                    </label>
                    <select id="syncCbtSheetSelect" name="sheet_number"
                            class="w-full min-h-[42px] text-xs font-bold border-2 border-black p-2.5 rounded-lg bg-white cursor-pointer">
                        @for($i = 1; $i <= 15; $i++)
                            <option value="{{ $i }}">SUM {{ $i }}</option>
                        @endfor
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" onclick="closeSyncCbtModal()" class="min-h-[42px] px-4 py-2 text-xs font-bold text-slate-700 hover:text-black border border-slate-300 rounded-lg cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="neo-btn min-h-[42px] bg-[#20C997] hover:bg-[#1bb386] text-black px-5 py-2 text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        Sinkronkan Sekarang
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

<!-- Modal Dialog Info Paket Terkunci (Neo-brutalism) -->
<div id="lockedModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-3 border-black rounded-xl max-w-md w-full p-6 shadow-[6px_6px_0px_0px_#000] space-y-4 animate-in fade-in zoom-in duration-150">
        <div class="flex items-start gap-3">
            <div class="w-12 h-12 rounded-lg bg-[#FFF9DB] border-2 border-black flex items-center justify-center shrink-0 shadow-[2px_2px_0px_0px_#000]">
                <svg class="w-6 h-6 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <div>
                <span class="text-[10px] font-black uppercase tracking-wider text-amber-900 bg-[#FFF9DB] px-2 py-0.5 rounded border border-black">
                    Status: Terkunci (Final)
                </span>
                <h3 class="font-heading font-black text-lg text-black mt-1">Paket Nilai Telah Dikunci</h3>
                <p id="lockedModalPackageTitle" class="text-xs font-bold text-slate-700"></p>
            </div>
        </div>

        <div class="bg-slate-50 border-2 border-slate-200 p-3.5 rounded-lg text-xs text-slate-700 space-y-2">
            <p>
                Paket ini telah disahkan dan berstatus <strong>Final</strong>. Nilai sudah tampil di portal Siswa dan Orang Tua sehingga tidak dapat dihapus sembarangan demi integritas data akademik.
            </p>
            <div class="flex items-center gap-2 p-2 bg-[#FFF3BF] border border-amber-300 rounded text-amber-950 font-bold">
                <svg class="w-4 h-4 shrink-0 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Untuk membatalkan kunci atau menghapus paket ini, silakan hubungi <strong>Administrator Kurikulum</strong>.</span>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2">
            <button type="button" onclick="closeLockedModal()" class="w-full sm:w-auto bg-black hover:bg-slate-800 text-white font-black text-xs px-5 py-2.5 rounded border-2 border-black shadow-[2px_2px_0px_0px_#FFD43B] cursor-pointer">
                Mengerti
            </button>
        </div>
    </div>
</div>

<script>
    const CBT_SYNC_SOURCES = @json($cbtSyncSources->keyBy('source_key'));

    function openSyncCbtModal() {
        updateSyncCbtPreview();
        document.getElementById('syncCbtModal')?.classList.remove('hidden');
    }

    function closeSyncCbtModal() {
        document.getElementById('syncCbtModal')?.classList.add('hidden');
    }

    function updateSyncCbtPreview() {
        const select = document.getElementById('syncCbtSourceSelect');
        if (!select) return;
        const src = CBT_SYNC_SOURCES[select.value];
        if (!src) return;

        const badge = document.getElementById('syncCbtTargetBadge');
        if (badge) {
            badge.textContent = src.detected_type_label;
            const toneMap = {
                sas: 'bg-[#FFE3E3] text-rose-950',
                sts: 'bg-[#FFF3BF] text-amber-950',
                materi: 'bg-[#D3F9D8] text-emerald-950',
            };
            badge.className = `px-2.5 py-0.5 rounded border border-black text-[11px] font-black uppercase ${toneMap[src.detected_type] || 'bg-[#FFD43B] text-black'}`;
        }

        const subjectEl = document.getElementById('syncCbtSubjectText');
        if (subjectEl) subjectEl.textContent = src.subject_name;

        const originEl = document.getElementById('syncCbtOriginText');
        if (originEl) originEl.textContent = `${src.source_origin} (${src.total_scores} siswa)`;

        const classSelect = document.getElementById('syncCbtClassSelect');
        if (classSelect) {
            const totalClasses = Array.isArray(src.classes) ? src.classes.length : 0;
            const options = [`<option value="">Semua Kelas Terkait (${totalClasses} Rombel)</option>`];
            (src.classes || []).forEach((cls) => {
                options.push(`<option value="${cls.id}">${cls.name} (${cls.score_count} siswa)</option>`);
            });
            classSelect.innerHTML = options.join('');
        }

        const sheetWrap = document.getElementById('syncCbtSheetWrapper');
        if (sheetWrap) {
            sheetWrap.classList.toggle('hidden', src.detected_type !== 'materi');
        }
    }

    function showLockedModal(title) {
        document.getElementById('lockedModalPackageTitle').textContent = title;
        document.getElementById('lockedModal').classList.remove('hidden');
    }

    function closeLockedModal() {
        document.getElementById('lockedModal').classList.add('hidden');
    }

    document.getElementById('syncCbtModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeSyncCbtModal();
        }
    });

    document.getElementById('lockedModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeLockedModal();
        }
    });
</script>
@endsection
