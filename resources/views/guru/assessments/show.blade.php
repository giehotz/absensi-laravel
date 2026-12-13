@extends('layouts.guru')

@section('title', $package->title . ' - Matriks Nilai')
@section('page-title', 'Matriks Nilai Sumatif')

@section('content')
<div class="space-y-6 pb-16">
    <!-- Breadcrumb & Back -->
    <div class="flex items-center justify-between">
        <a href="{{ route('guru.penilaian.index', ['type' => $package->type ?? 'materi']) }}" class="text-xs font-bold text-slate-600 hover:text-black flex items-center gap-1.5 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Kembali ke Daftar Paket ({{ $package->type_label }})</span>
        </a>

        <div class="flex items-center gap-2">
            <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded border-2 border-black {{ $package->type_badge_bg }} shadow-[2px_2px_0px_0px_#000]">
                {{ $package->type_label }}
            </span>
            <span class="text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded border-2 border-black {{ $package->isLocked() ? 'bg-[#D3F9D8] text-emerald-950 shadow-[2px_2px_0px_0px_#000]' : 'bg-[#FFF9DB] text-amber-950 shadow-[2px_2px_0px_0px_#000]' }}">
                Status: {{ $package->isLocked() ? 'TERKUNCI (FINAL)' : 'DRAFT (AKTIF)' }}
            </span>
        </div>
    </div>

    <!-- Header Card -->
    <div class="bg-white border-2 border-black rounded-xl shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="p-5">
            <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">
                <span>{{ $package->schoolClass->name }}</span>
                <span aria-hidden="true">•</span>
                <span class="text-black">{{ $package->subject->name }}</span>
                <span aria-hidden="true">•</span>
                <span>Tahun Ajaran {{ $package->academicYear->name }} ({{ ucfirst($package->academicYear->semester) }})</span>
            </div>
            <h2 class="font-heading font-black text-xl sm:text-2xl text-black leading-snug">{{ $package->title }}</h2>
            <p class="text-xs text-slate-600 mt-1">
                Guru Pengampu: <strong class="text-black">{{ $package->teacher->user?->name ?? '-' }}</strong>
                <span class="mx-1.5 text-slate-300">|</span>
                Standar KKTP: <strong class="text-black tabular-nums">{{ $package->kktp_default }}</strong>
            </p>
        </div>

        @php
            $isOwner = $package->teacher_id === auth()->user()->teacher?->id;
            $canManagePackage = ! $package->isLocked() && ($isOwner || auth()->user()->isAdmin());
        @endphp

        <!-- Action Bar 2 Kelompok -->
        <div class="border-t-2 border-black bg-slate-50 px-5 py-3.5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <!-- Kelompok Kiri: Input & Pengolahan -->
            <div class="flex flex-wrap items-center gap-2">
                @if(! $package->isLocked())
                    <button type="button" onclick="openUploadModal()"
                            class="neo-btn min-h-[42px] bg-[#2563EB] hover:bg-blue-700 text-white px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Upload Excel</span>
                    </button>

                    @if($availableCbtRecaps->isNotEmpty())
                        <button type="button" onclick="openImportCbtModal()"
                                class="neo-btn min-h-[42px] bg-white hover:bg-amber-50 text-black px-3.5 py-2 text-xs font-extrabold inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer">
                            <svg class="w-4 h-4 shrink-0 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>Tarik Nilai CBT</span>
                        </button>
                    @endif
                @endif

                @if($canManagePackage)
                    <button type="button"
                            id="headerKatrolBtn"
                            onclick="openKatrolModal()"
                            @disabled(! $hasAnyRawScore)
                            class="neo-btn min-h-[42px] px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 border-2 rounded-lg {{ $hasAnyRawScore ? 'bg-[#A5D8FF] hover:bg-[#74C0FC] text-black border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer' : 'bg-slate-200 text-slate-500 border-slate-400 cursor-not-allowed' }}"
                            title="{{ $hasAnyRawScore ? 'Katrol Nilai Siswa dengan tetap menyimpan Nilai Asli' : 'Isi atau unggah minimal 1 nilai siswa terlebih dahulu sebelum katrol' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                        <span>Katrol Nilai</span>
                    </button>

                    <div id="headerResetKatrolWrap" class="{{ $hasAnyKatrol ? '' : 'hidden' }}">
                        @if($katrolledAssessments->count() > 1)
                            <button type="button"
                                    onclick="openResetKatrolModal()"
                                    class="neo-btn min-h-[42px] bg-rose-100 hover:bg-rose-200 text-rose-950 px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer"
                                    title="Kembalikan nilai hasil katrol ke nilai asli">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                </svg>
                                <span>Reset Katrol</span>
                            </button>
                        @elseif($katrolledAssessments->count() === 1)
                            @php $singleKatrolledAsm = $katrolledAssessments->first(); @endphp
                            <form action="{{ route('guru.penilaian.katrol.reset', $package) }}" method="POST"
                                  onsubmit="return confirm('Kembalikan seluruh nilai terkatrol pada {{ addslashes($singleKatrolledAsm->sheet_name ?: 'SUM ' . $singleKatrolledAsm->sheet_number) }} ke nilai asli?');">
                                @csrf
                                <input type="hidden" name="assessment_id" value="{{ $singleKatrolledAsm->id }}">
                                <button type="submit"
                                        class="neo-btn min-h-[42px] bg-rose-100 hover:bg-rose-200 text-rose-950 px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer"
                                        title="Kembalikan nilai hasil katrol ke nilai asli">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                                    </svg>
                                    <span>Reset Katrol</span>
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kelompok Kanan: Laporan & Finalisasi -->
            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                <a href="{{ route('guru.penilaian.export', $package) }}"
                   class="neo-btn min-h-[42px] bg-white hover:bg-slate-100 text-black px-3.5 py-2 text-xs font-bold inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer"
                   title="Ekspor Rekapitulasi Nilai Seluruh Sumatif">
                    <svg class="w-4 h-4 shrink-0 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Export Rekap</span>
                </a>

                <a href="{{ route('guru.penilaian.print', $package) }}" target="_blank" rel="noopener"
                   class="neo-btn min-h-[42px] bg-white hover:bg-slate-100 text-black px-3.5 py-2 text-xs font-bold inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer"
                   title="Cetak Laporan Rekap Nilai Resmi Ber-Kop Surat">
                    <svg class="w-4 h-4 shrink-0 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                    </svg>
                    <span>Cetak PDF</span>
                </a>

                @if($isOwner)
                    @if(! $package->isLocked())
                        <form action="{{ route('guru.penilaian.lock', $package) }}" method="POST"
                              onsubmit="return confirm('Kunci paket nilai ini? Setelah dikunci, data nilai menjadi final, tidak dapat diubah lagi oleh guru, dan langsung tampil pada portal Siswa & Orang Tua.');">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="neo-btn min-h-[42px] bg-[#FFD43B] hover:bg-[#fcc419] text-black px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>Finalisasi &amp; Kunci</span>
                            </button>
                        </form>

                        <form action="{{ route('guru.penilaian.destroy', $package) }}" method="POST"
                              onsubmit="return confirm('Hapus paket penilaian \'{{ addslashes($package->title) }}\'?\n\nSeluruh data nilai sumatif (SUM 1 s.d. SUM 15) di dalamnya akan ikut terhapus. Tindakan ini tidak dapat dibatalkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="neo-btn min-h-[42px] bg-rose-50 hover:bg-rose-600 text-rose-800 hover:text-white px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-rose-700 rounded-lg cursor-pointer transition-colors"
                                    title="Hapus Paket Penilaian">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                                <span>Hapus Paket</span>
                            </button>
                        </form>
                    @else
                        <button type="button"
                                onclick="showLockedModal('{{ addslashes($package->title) }}')"
                                class="neo-btn min-h-[42px] bg-slate-200 hover:bg-slate-300 text-slate-700 px-3.5 py-2 text-xs font-bold inline-flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#94a3b8] border-2 border-slate-400 rounded-lg cursor-pointer transition-colors"
                                title="Paket Terkunci (Klik untuk info membuka kunci)">
                            <svg class="w-4 h-4 shrink-0 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <span>Hapus (Terkunci)</span>
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="bg-white border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-slate-500 uppercase tracking-wider">Total Siswa</div>
            <div class="font-heading font-black text-2xl text-black mt-1 tabular-nums">{{ $totalStudents }}</div>
            <div class="text-[10px] text-slate-600 mt-0.5">Siswa terdaftar di rombel</div>
        </div>
        <div class="bg-[#D3F9D8] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-emerald-900 uppercase tracking-wider">Tuntas (&ge; {{ $package->kktp_default }})</div>
            <div id="kpiTuntasCount" class="font-heading font-black text-2xl text-black mt-1 tabular-nums">{{ $tuntasCount }}</div>
            <div class="text-[10px] text-emerald-950 mt-0.5">Mencapai target KKTP</div>
        </div>
        <div class="bg-[#FFE3E3] border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-rose-900 uppercase tracking-wider">Remedial (&lt; {{ $package->kktp_default }})</div>
            <div id="kpiRemedialCount" class="font-heading font-black text-2xl text-black mt-1 tabular-nums">{{ $remedialCount }}</div>
            <div class="text-[10px] text-rose-950 mt-0.5">Perlu bimbingan remedial</div>
        </div>
        <div class="bg-slate-50 border-2 border-black p-4 rounded-lg shadow-[3px_3px_0px_0px_#000]">
            <div class="text-[11px] font-bold text-slate-600 uppercase tracking-wider">Belum Dinilai</div>
            <div id="kpiBelumDinilaiCount" class="font-heading font-black text-2xl text-black mt-1 tabular-nums">{{ $belumDinilaiCount }}</div>
            <div class="text-[10px] text-slate-600 mt-0.5">Belum ada sumatif terisi</div>
        </div>
    </div>

    <div id="inlineSaveNotice" role="status" aria-live="polite" class="hidden px-4 py-2.5 rounded-lg border-2 border-black text-xs font-bold"></div>

    <!-- Matriks Rekap Nilai Siswa Table -->
    <div class="bg-white border-2 border-black rounded-lg shadow-[4px_4px_0px_0px_#000] overflow-hidden">
        <div class="p-4 bg-slate-100 border-b-2 border-black flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-heading font-black text-base text-black flex items-center gap-2">
                    <span>
                        @if($package->isSts())
                            Matriks Asesmen Sumatif Tengah Semester (STS)
                        @elseif($package->isSas())
                            Matriks Asesmen Sumatif Akhir Semester (SAS)
                        @else
                            Matriks Capaian Sumatif Aktif ({{ $activeAssessments->count() }} Penilaian)
                        @endif
                    </span>
                    @if($package->isMateri())
                        <span class="text-[11px] font-bold px-2 py-0.5 bg-white border border-black rounded shadow-[1px_1px_0px_0px_#000]">
                            S1 @if($activeAssessments->count() > 1) s.d. S{{ $activeAssessments->max('sheet_number') }} @endif
                        </span>
                    @else
                        <span class="text-[11px] font-bold px-2 py-0.5 bg-white border border-black rounded shadow-[1px_1px_0px_0px_#000]">
                            {{ $package->type_short_label }}
                        </span>
                    @endif
                </h3>
                <p class="text-xs text-slate-600">
                    Menampilkan kolom penilaian aktif. Nilai baru dari upload atau input web akan tersimpan secara bertahap tanpa menimpa nilai lama.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div role="tablist" aria-label="Tampilan Nilai Asli dan Nilai Katrol" class="inline-flex rounded-lg border-2 border-black bg-white p-1 gap-1">
                    <button type="button"
                            id="tabBtnAsli"
                            role="tab"
                            aria-selected="{{ $initialTab === 'asli' ? 'true' : 'false' }}"
                            aria-controls="panelNilaiAsli"
                            onclick="switchGradeTab('asli')"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-md text-xs font-black transition-colors cursor-pointer {{ $initialTab === 'asli' ? 'bg-[#FFD43B] text-black border border-black shadow-[1.5px_1.5px_0px_0px_#000]' : 'text-slate-700 hover:bg-slate-100 border border-transparent' }}">
                        Nilai Asli
                    </button>
                    <button type="button"
                            id="tabBtnKatrol"
                            role="tab"
                            aria-selected="{{ $initialTab === 'katrol' ? 'true' : 'false' }}"
                            aria-controls="panelNilaiKatrol"
                            onclick="switchGradeTab('katrol')"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-md text-xs font-black inline-flex items-center gap-1.5 transition-colors cursor-pointer {{ $initialTab === 'katrol' ? 'bg-[#A5D8FF] text-black border border-black shadow-[1.5px_1.5px_0px_0px_#000]' : 'text-slate-700 hover:bg-slate-100 border border-transparent' }}">
                        <span>Nilai Katrol</span>
                        <span id="tabKatrolActivePill" class="px-1.5 py-0.2 rounded border border-black bg-white text-blue-950 text-[10px] font-black {{ $hasAnyKatrol ? '' : 'hidden' }}">Aktif</span>
                    </button>
                </div>

                @if(! $package->isLocked() && $nextSheetNum !== null)
                    <button type="button" onclick="openAddSumatifModal()"
                            class="neo-btn min-h-[42px] bg-[#FF922B] hover:bg-[#f76707] text-black px-3 py-1.5 text-xs font-black flex items-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>+ Tambah S{{ $nextSheetNum }}</span>
                    </button>
                @endif
                <span class="text-[10px] font-bold bg-white text-slate-700 border border-slate-300 px-2 py-1 rounded">
                    Keterangan: Hijau (&ge; KKTP) | Merah (&lt; KKTP)
                </span>
            </div>
        </div>

        {{-- TAB PANEL 1: NILAI ASLI (Input & Arsip Murni) --}}
        <div id="panelNilaiAsli" role="tabpanel" aria-labelledby="tabBtnAsli" class="{{ $initialTab === 'asli' ? '' : 'hidden' }}">
            <div class="hidden md:block overflow-x-auto">
                <table class="no-responsive-table w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b-2 border-black text-[11px] font-black uppercase text-black tracking-wider">
                            <th class="py-3 px-3 border-r-2 border-black w-10 text-center">No</th>
                            <th class="py-3 px-3 border-r-2 border-black w-24">NIS</th>
                            <th class="py-3 px-3 border-r-2 border-black min-w-[160px]">Nama Siswa</th>
                            @foreach($activeAssessments as $asm)
                                @php
                                    $i = $asm->sheet_number;
                                    $hasScore = ($sheetRawAverages[$i] ?? null) !== null;
                                @endphp
                                <th class="py-2 px-2 border-r border-slate-300 text-center min-w-[96px] {{ $hasScore ? 'bg-amber-50/60' : '' }}" title="{{ $asm->materi ? 'Materi: ' . $asm->materi : ($asm->sheet_name ?: 'SUM ' . $i) }}">
                                    <div class="font-black text-black">{{ $asm->sheet_name ?: 'S' . $i }}</div>
                                    <div class="text-[9px] font-normal text-slate-600">Nilai Asli · KKTP {{ $asm->kktp ?? $package->kktp_default }}</div>
                                </th>
                            @endforeach
                            <th class="py-3 px-3 border-l-2 border-black text-center w-24 bg-slate-100">Rata Asli</th>
                            <th class="py-3 px-3 border-l border-slate-300 text-center w-24 bg-slate-100">Status Asli</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-medium tabular-nums">
                        @forelse($students as $idx => $student)
                            @php
                                $rawAvg = $studentRawAverages[$student->id] ?? null;
                                $rawStatus = $rawAvg !== null ? ($rawAvg >= $package->kktp_default ? 'Tuntas' : 'Remedial') : 'Belum Dinilai';
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors" data-desktop-student-row="{{ $student->id }}">
                                <td class="py-2.5 px-3 border-r-2 border-black text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 border-r-2 border-black font-mono text-slate-600">{{ $student->nis ?? '-' }}</td>
                                <td class="py-2.5 px-3 border-r-2 border-black font-bold text-black whitespace-nowrap">{{ $student->user?->name ?? '-' }}</td>

                                @foreach($activeAssessments as $asm)
                                    @php
                                        $i = $asm->sheet_number;
                                        $scoreObj = $asm->scores->firstWhere('student_id', $student->id);
                                        $sc = $scoreObj?->score;
                                        $rawSc = $scoreObj?->nilai_asli ?? $sc;
                                        $isKatrol = (bool) ($scoreObj?->is_katrol) && $scoreObj?->nilai_asli !== null;
                                        $sheetKktp = $asm->kktp ?? $package->kktp_default;
                                        $isRawRemed = $rawSc !== null && $rawSc < $sheetKktp;
                                    @endphp
                                    <td data-score-cell="{{ $asm->id }}-{{ $student->id }}"
                                        class="py-1.5 px-1.5 border-r border-slate-200 text-center font-bold align-middle {{ $rawSc !== null ? ($isRawRemed ? 'bg-red-50 text-red-900' : 'bg-emerald-50 text-emerald-950') : 'text-slate-400' }}">
                                        @if(! $package->isLocked())
                                            <input type="number"
                                                   inputmode="decimal"
                                                   step="0.01"
                                                   min="0"
                                                   max="100"
                                                   value="{{ $rawSc !== null ? (float) $rawSc : '' }}"
                                                   placeholder="—"
                                                   aria-label="Nilai Asli {{ $asm->sheet_name ?: 'SUM ' . $i }} untuk {{ $student->user?->name ?? 'Siswa' }}"
                                                   data-score-input="1"
                                                   data-view="desktop"
                                                   data-assessment-id="{{ $asm->id }}"
                                                   data-student-id="{{ $student->id }}"
                                                   data-row-index="{{ $idx }}"
                                                   data-sheet-number="{{ $i }}"
                                                   data-kktp="{{ $sheetKktp }}"
                                                   data-saved-value="{{ $rawSc !== null ? (float) $rawSc : '' }}"
                                                   data-final-score="{{ $sc !== null ? (float) $sc : '' }}"
                                                   data-is-katrol="{{ $isKatrol ? '1' : '0' }}"
                                                   class="w-20 min-h-[38px] px-1.5 py-1 text-center font-mono text-xs font-extrabold text-slate-900 bg-white border border-slate-300 rounded focus:outline-none focus:border-black focus:ring-2 focus:ring-[#FFD43B] tabular-nums">
                                        @else
                                            <span class="font-mono text-xs font-bold">{{ $rawSc !== null ? (float) $rawSc : '-' }}</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td data-student-raw-avg="{{ $student->id }}" class="py-2.5 px-3 border-l-2 border-black text-center font-mono font-black text-xs {{ $rawAvg !== null ? ($rawAvg >= $package->kktp_default ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400' }}">
                                    {{ $rawAvg !== null ? $rawAvg : '-' }}
                                </td>

                                <td data-student-raw-status="{{ $student->id }}" class="py-2.5 px-3 border-l border-slate-300 text-center">
                                    @if($rawAvg !== null)
                                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded border {{ $rawAvg >= $package->kktp_default ? 'bg-emerald-100 text-emerald-950 border-emerald-400' : 'bg-rose-100 text-rose-950 border-rose-400' }}">
                                            {{ $rawStatus }}
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $activeAssessments->count() + 5 }}" class="py-8 text-center text-slate-500 font-bold">
                                    Tidak ada siswa yang terdaftar di kelas rombel ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-100 border-t-2 border-black font-black text-[11px] text-black">
                            <td colspan="3" class="py-3 px-3 border-r-2 border-black text-right uppercase">Rata-Rata Nilai Asli:</td>
                            @foreach($activeAssessments as $asm)
                                <td data-sheet-raw-avg="{{ $asm->id }}" class="py-3 px-1 border-r border-slate-300 text-center font-mono text-xs tabular-nums">
                                    {{ ($sheetRawAverages[$asm->sheet_number] ?? null) !== null ? $sheetRawAverages[$asm->sheet_number] : '-' }}
                                </td>
                            @endforeach
                            <td colspan="2" class="border-l-2 border-black bg-slate-200"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Mobile Card-Stack: Nilai Asli --}}
            <div class="md:hidden p-3 space-y-3 bg-slate-50" id="assessmentRawMobileList">
                @forelse($students as $idx => $student)
                    @php
                        $studentName = $student->user?->name ?? '-';
                        $rawAvg = $studentRawAverages[$student->id] ?? null;
                        $rawStatus = $rawAvg !== null ? ($rawAvg >= $package->kktp_default ? 'Tuntas' : 'Remedial') : 'Belum Dinilai';
                    @endphp

                    <x-ui.mobile-card>
                        <x-slot:header>
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-lg border-2 border-black bg-slate-100 inline-flex items-center justify-center font-extrabold text-sm shrink-0 shadow-[1.5px_1.5px_0px_#000] text-slate-800">
                                        {{ strtoupper(substr($studentName, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-extrabold text-sm text-slate-900 leading-tight truncate">{{ $studentName }}</div>
                                        <div class="text-xs text-slate-600 font-mono tabular-nums truncate mt-0.5">NIS: {{ $student->nis ?? '-' }}</div>
                                    </div>
                                </div>

                                <div data-mobile-student-raw-status="{{ $student->id }}" class="shrink-0">
                                    @if($rawAvg !== null)
                                        <span class="px-2 py-0.5 rounded border text-[10px] font-black uppercase {{ $rawAvg >= $package->kktp_default ? 'bg-emerald-100 text-emerald-950 border-emerald-400' : 'bg-rose-100 text-rose-950 border-rose-400' }}">
                                            {{ $rawStatus }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded border border-slate-300 bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">
                                            Belum Dinilai
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </x-slot:header>

                        <x-slot:meta>
                            <div class="min-w-0 col-span-2 flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Rata-Rata Nilai Asli</span>
                                <span data-mobile-student-raw-avg="{{ $student->id }}" class="font-mono text-base font-black tabular-nums {{ $rawAvg !== null ? ($rawAvg >= $package->kktp_default ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400' }}">
                                    {{ $rawAvg !== null ? $rawAvg : '-' }}
                                </span>
                            </div>
                        </x-slot:meta>

                        <div class="space-y-1.5">
                            @foreach($activeAssessments as $asm)
                                @php
                                    $i = $asm->sheet_number;
                                    $scoreObj = $asm->scores->firstWhere('student_id', $student->id);
                                    $sc = $scoreObj?->score;
                                    $rawSc = $scoreObj?->nilai_asli ?? $sc;
                                    $isKatrol = (bool) ($scoreObj?->is_katrol) && $scoreObj?->nilai_asli !== null;
                                    $sheetKktp = $asm->kktp ?? $package->kktp_default;
                                @endphp
                                <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-extrabold text-slate-900">{{ $asm->sheet_name ?: 'SUM ' . $i }}</span>
                                        <div class="text-[11px] text-slate-500">KKTP {{ $sheetKktp }}</div>
                                    </div>

                                    @if(! $package->isLocked())
                                        <input type="number"
                                               inputmode="decimal"
                                               step="0.01"
                                               min="0"
                                               max="100"
                                               value="{{ $rawSc !== null ? (float) $rawSc : '' }}"
                                               placeholder="Nilai"
                                               aria-label="Nilai Asli {{ $asm->sheet_name ?: 'SUM ' . $i }} untuk {{ $studentName }}"
                                               data-score-input="1"
                                               data-view="mobile"
                                               data-assessment-id="{{ $asm->id }}"
                                               data-student-id="{{ $student->id }}"
                                               data-row-index="{{ $idx }}"
                                               data-sheet-number="{{ $i }}"
                                               data-kktp="{{ $sheetKktp }}"
                                               data-saved-value="{{ $rawSc !== null ? (float) $rawSc : '' }}"
                                               data-final-score="{{ $sc !== null ? (float) $sc : '' }}"
                                               data-is-katrol="{{ $isKatrol ? '1' : '0' }}"
                                               class="w-24 min-h-[44px] px-2 py-1.5 text-center font-mono text-sm font-extrabold text-slate-900 bg-white border-2 border-slate-300 rounded-lg focus:outline-none focus:border-black focus:ring-2 focus:ring-[#FFD43B] tabular-nums shrink-0">
                                    @else
                                        <span class="font-mono text-sm font-black text-slate-900 tabular-nums">{{ $rawSc !== null ? (float) $rawSc : '-' }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-ui.mobile-card>
                @empty
                    <div class="p-6 text-center text-slate-600 font-bold text-xs bg-white border-2 border-dashed border-slate-300 rounded-xl">
                        Tidak ada siswa yang terdaftar di kelas rombel ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- TAB PANEL 2: NILAI KATROL (Hasil Akhir & Perbandingan) --}}
        <div id="panelNilaiKatrol" role="tabpanel" aria-labelledby="tabBtnKatrol" class="{{ $initialTab === 'katrol' ? '' : 'hidden' }}">
            <div id="katrolEmptyNotice" class="{{ $hasAnyKatrol ? 'hidden' : '' }} px-4 py-2.5 bg-[#E7F5FF] border-b-2 border-black flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-blue-950">
                <span>Katrol belum dijalankan — nilai akhir di bawah masih sama dengan nilai asli.</span>
                @if(($canManagePackage ?? false) && $hasAnyRawScore)
                    <button type="button" onclick="openKatrolModal()" class="px-3 py-1 bg-white border border-black rounded font-black text-black hover:bg-[#FFD43B] cursor-pointer">
                        Katrol Sekarang &rarr;
                    </button>
                @endif
            </div>

            <div class="hidden md:block overflow-x-auto">
                <table class="no-responsive-table w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b-2 border-black text-[11px] font-black uppercase text-black tracking-wider">
                            <th class="py-3 px-3 border-r-2 border-black w-10 text-center">No</th>
                            <th class="py-3 px-3 border-r-2 border-black w-24">NIS</th>
                            <th class="py-3 px-3 border-r-2 border-black min-w-[160px]">Nama Siswa</th>
                            @foreach($activeAssessments as $asm)
                                @php
                                    $i = $asm->sheet_number;
                                    $hasScore = ($sheetAverages[$i] ?? null) !== null;
                                    $sheetHasKatrol = $asm->scores->contains(fn ($s) => (bool) $s->is_katrol && $s->nilai_asli !== null);
                                @endphp
                                <th class="py-2 px-2 border-r border-slate-300 text-center min-w-[105px] {{ $hasScore ? 'bg-blue-50/70' : '' }}" title="{{ $asm->materi ? 'Materi: ' . $asm->materi : ($asm->sheet_name ?: 'SUM ' . $i) }}">
                                    <div class="font-black text-black flex items-center justify-center gap-1">
                                        <span>{{ $asm->sheet_name ?: 'S' . $i }}</span>
                                        @if($sheetHasKatrol)
                                            <span class="px-1.5 py-0.2 rounded border border-black bg-[#D0EBFF] text-blue-950 text-[9px] font-black uppercase">Terkatrol</span>
                                        @endif
                                    </div>
                                    <div class="text-[9px] font-normal text-slate-600">Nilai Akhir · KKTP {{ $asm->kktp ?? $package->kktp_default }}</div>
                                </th>
                            @endforeach
                            <th class="py-3 px-3 border-l-2 border-black text-center w-24 bg-slate-100">Rata Akhir</th>
                            <th class="py-3 px-3 border-l border-slate-300 text-center w-24 bg-slate-100">Status Akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 font-medium tabular-nums">
                        @forelse($students as $idx => $student)
                            @php
                                $avg = $studentAverages[$student->id];
                                $status = $avg !== null ? ($avg >= $package->kktp_default ? 'Tuntas' : 'Remedial') : 'Belum Dinilai';
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-2.5 px-3 border-r-2 border-black text-center font-bold text-slate-500">{{ $idx + 1 }}</td>
                                <td class="py-2.5 px-3 border-r-2 border-black font-mono text-slate-600">{{ $student->nis ?? '-' }}</td>
                                <td class="py-2.5 px-3 border-r-2 border-black font-bold text-black whitespace-nowrap">{{ $student->user?->name ?? '-' }}</td>

                                @foreach($activeAssessments as $asm)
                                    @php
                                        $i = $asm->sheet_number;
                                        $scoreObj = $asm->scores->firstWhere('student_id', $student->id);
                                        $sc = $scoreObj?->score;
                                        $rawSc = $scoreObj?->nilai_asli ?? $sc;
                                        $isKatrol = (bool) ($scoreObj?->is_katrol) && $scoreObj?->nilai_asli !== null;
                                        $sheetKktp = $asm->kktp ?? $package->kktp_default;
                                        $isRemed = $sc !== null && $sc < $sheetKktp;
                                    @endphp
                                    <td data-katrol-view-cell="{{ $asm->id }}-{{ $student->id }}"
                                        class="py-2 px-2 border-r border-slate-200 text-center font-bold {{ $sc !== null ? ($isRemed ? 'bg-red-50 text-red-900' : 'bg-emerald-50 text-emerald-950') : 'text-slate-400' }}">
                                        @if($sc !== null)
                                            <div class="font-mono text-xs font-black">{{ (float) $sc }}</div>
                                            @if($isKatrol)
                                                <div class="mt-0.5 flex items-center justify-center gap-1">
                                                    <span class="text-[10px] font-mono font-semibold text-slate-600">(asli: {{ (float) $rawSc }})</span>
                                                </div>
                                            @endif
                                        @else
                                            <span class="font-mono text-xs">-</span>
                                        @endif
                                    </td>
                                @endforeach

                                <td data-student-final-avg="{{ $student->id }}" class="py-2.5 px-3 border-l-2 border-black text-center font-mono font-black text-xs {{ $avg !== null ? ($avg >= $package->kktp_default ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400' }}">
                                    {{ $avg !== null ? $avg : '-' }}
                                </td>

                                <td data-student-status="{{ $student->id }}" class="py-2.5 px-3 border-l border-slate-300 text-center">
                                    @if($avg !== null)
                                        <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded border {{ $avg >= $package->kktp_default ? 'bg-emerald-100 text-emerald-950 border-emerald-400' : 'bg-rose-100 text-rose-950 border-rose-400' }}">
                                            {{ $status }}
                                        </span>
                                    @else
                                        <span class="text-[10px] font-bold text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $activeAssessments->count() + 5 }}" class="py-8 text-center text-slate-500 font-bold">
                                    Tidak ada siswa yang terdaftar di kelas rombel ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="bg-slate-100 border-t-2 border-black font-black text-[11px] text-black">
                            <td colspan="3" class="py-3 px-3 border-r-2 border-black text-right uppercase">Rata-Rata Nilai Akhir:</td>
                            @foreach($activeAssessments as $asm)
                                <td data-sheet-avg="{{ $asm->id }}" class="py-3 px-1 border-r border-slate-300 text-center font-mono text-xs tabular-nums">
                                    {{ ($sheetAverages[$asm->sheet_number] ?? null) !== null ? $sheetAverages[$asm->sheet_number] : '-' }}
                                </td>
                            @endforeach
                            <td colspan="2" class="border-l-2 border-black bg-slate-200"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Mobile Card-Stack: Nilai Katrol --}}
            <div class="md:hidden p-3 space-y-3 bg-slate-50" id="assessmentKatrolMobileList">
                @forelse($students as $idx => $student)
                    @php
                        $studentName = $student->user?->name ?? '-';
                        $rawAvg = $studentRawAverages[$student->id] ?? null;
                        $avg = $studentAverages[$student->id];
                        $status = $avg !== null ? ($avg >= $package->kktp_default ? 'Tuntas' : 'Remedial') : 'Belum Dinilai';
                        $studentHasKatrol = $activeAssessments->contains(function ($asm) use ($student) {
                            $s = $asm->scores->firstWhere('student_id', $student->id);

                            return (bool) ($s?->is_katrol) && $s?->nilai_asli !== null;
                        });
                    @endphp

                    <x-ui.mobile-card>
                        <x-slot:header>
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div class="w-10 h-10 rounded-lg border-2 border-black bg-slate-100 inline-flex items-center justify-center font-extrabold text-sm shrink-0 shadow-[1.5px_1.5px_0px_#000] text-slate-800">
                                        {{ strtoupper(substr($studentName, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-extrabold text-sm text-slate-900 leading-tight truncate">{{ $studentName }}</div>
                                        <div class="text-xs text-slate-600 font-mono tabular-nums truncate mt-0.5">NIS: {{ $student->nis ?? '-' }}</div>
                                    </div>
                                </div>

                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <div data-mobile-student-status="{{ $student->id }}">
                                        @if($avg !== null)
                                            <span class="px-2 py-0.5 rounded border text-[10px] font-black uppercase {{ $avg >= $package->kktp_default ? 'bg-emerald-100 text-emerald-950 border-emerald-400' : 'bg-rose-100 text-rose-950 border-rose-400' }}">
                                                {{ $status }}
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded border border-slate-300 bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">
                                                Belum Dinilai
                                            </span>
                                        @endif
                                    </div>

                                    <span data-mobile-student-katrol="{{ $student->id }}" class="px-1.5 py-0.5 rounded border border-black bg-[#D0EBFF] text-blue-950 text-[10px] font-black uppercase {{ $studentHasKatrol ? '' : 'hidden' }}">
                                        Terkatrol
                                    </span>
                                </div>
                            </div>
                        </x-slot:header>

                        <x-slot:meta>
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Rata-Rata Asli</div>
                                <div data-mobile-katrol-raw-avg="{{ $student->id }}" class="font-mono text-base font-bold text-slate-800 tabular-nums mt-0.5">
                                    {{ $rawAvg !== null ? $rawAvg : '-' }}
                                </div>
                            </div>

                            <div class="min-w-0">
                                <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Rata-Rata Akhir</div>
                                <div data-mobile-student-final-avg="{{ $student->id }}" class="font-mono text-base font-black tabular-nums mt-0.5 {{ $avg !== null ? ($avg >= $package->kktp_default ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400' }}">
                                    {{ $avg !== null ? $avg : '-' }}
                                </div>
                            </div>
                        </x-slot:meta>

                        <div class="space-y-1.5">
                            @foreach($activeAssessments as $asm)
                                @php
                                    $i = $asm->sheet_number;
                                    $scoreObj = $asm->scores->firstWhere('student_id', $student->id);
                                    $sc = $scoreObj?->score;
                                    $rawSc = $scoreObj?->nilai_asli ?? $sc;
                                    $isKatrol = (bool) ($scoreObj?->is_katrol) && $scoreObj?->nilai_asli !== null;
                                @endphp
                                <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs">
                                    <div class="min-w-0">
                                        <span class="font-extrabold text-slate-900">{{ $asm->sheet_name ?: 'SUM ' . $i }}</span>
                                        <span data-mobile-katrol-badge="{{ $asm->id }}-{{ $student->id }}" class="ml-1 px-1.5 py-0.5 rounded border border-black bg-[#D0EBFF] text-blue-950 text-[9px] font-black uppercase {{ $isKatrol ? '' : 'hidden' }}">Terkatrol</span>
                                        <div class="text-[11px] text-slate-600 font-mono tabular-nums mt-0.5">
                                            Asli: <strong data-mobile-katrol-raw-text="{{ $asm->id }}-{{ $student->id }}">{{ $rawSc !== null ? (float) $rawSc : '-' }}</strong>
                                        </div>
                                    </div>
                                    <div data-mobile-final-text="{{ $asm->id }}-{{ $student->id }}" class="font-mono text-sm font-black text-slate-950 tabular-nums shrink-0">
                                        {{ $sc !== null ? (float) $sc : '-' }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.mobile-card>
                @empty
                    <div class="p-6 text-center text-slate-600 font-bold text-xs bg-white border-2 border-dashed border-slate-300 rounded-xl">
                        Tidak ada siswa yang terdaftar di kelas rombel ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload Excel -->
<div id="uploadModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-2 border-black rounded-xl shadow-[6px_6px_0px_0px_#000] max-w-md w-full overflow-hidden">
        <div class="bg-[#2563EB] border-b-2 border-black p-4 flex items-center justify-between text-white">
            <h3 class="font-heading font-black text-base">Import &amp; Template Excel Nilai</h3>
            <button type="button" onclick="closeUploadModal()" class="min-w-[40px] min-h-[40px] inline-flex items-center justify-center text-white hover:bg-black/15 rounded-lg font-black text-xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <div class="p-5 space-y-4">
            <!-- Langkah 1: Unduh Template -->
            <div class="p-3.5 bg-emerald-50 border-2 border-black rounded-lg space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-black uppercase tracking-wide text-emerald-950">1. Unduh Template Resmi</span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded border border-black bg-white text-slate-700">.xlsx</span>
                </div>
                <p class="text-[11px] text-emerald-950 font-medium leading-relaxed">
                    Gunakan template resmi agar daftar siswa, NIS/NISN, dan struktur kolom {{ $package->isMateri() ? 'SUM 1 s.d. SUM 15' : $package->type_short_label }} terbaca akurat.
                </p>
                <a href="{{ route('guru.penilaian.template', $package) }}"
                   class="neo-btn min-h-[42px] w-full bg-[#20C997] hover:bg-[#1bb386] text-black px-3.5 py-2 text-xs font-black inline-flex items-center justify-center gap-1.5 shadow-[2px_2px_0px_0px_#000] border-2 border-black rounded-lg cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Download Template Excel</span>
                </a>
            </div>

            <!-- Langkah 2: Unggah File Excel -->
            <form action="{{ route('guru.penilaian.upload', $package) }}" method="POST" enctype="multipart/form-data" class="space-y-4 pt-1 border-t border-slate-200">
                @csrf
                <div>
                    <label class="block text-xs font-black text-black uppercase tracking-wider mb-1.5">
                        2. Unggah File Excel yang Sudah Diisi
                    </label>
                    <input type="file" name="file" required accept=".xlsx,.xls"
                           class="w-full text-xs font-bold border-2 border-black p-2 rounded-lg bg-slate-50 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-2 file:border-black file:text-xs file:font-black file:bg-[#FFD43B] file:text-black hover:file:bg-[#fcc419] cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">
                        Format yang didukung: .xlsx / .xls (maksimal 5 MB). Data akan dipratinjau sebelum disimpan.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                    <button type="button" onclick="closeUploadModal()" class="min-h-[42px] px-4 py-2 text-xs font-bold text-slate-700 hover:text-black border border-slate-300 rounded-lg cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="neo-btn min-h-[42px] bg-[#2563EB] hover:bg-blue-700 text-white px-4 py-2 text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                        Unggah &amp; Periksa
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const INLINE_UPDATE_URL = @json(route('guru.penilaian.quick-update', $package));
const INLINE_CSRF_TOKEN = @json(csrf_token());
const PACKAGE_KKTP_DEFAULT = {{ (float) $package->kktp_default }};

function openUploadModal() {
    document.getElementById('uploadModal').classList.remove('hidden');
}

function closeUploadModal() {
    document.getElementById('uploadModal').classList.add('hidden');
}

function normalizeInlineScore(rawValue) {
    const trimmed = String(rawValue ?? '').trim();
    if (trimmed === '') {
        return { valid: true, value: null, key: '' };
    }
    const num = Number(trimmed);
    if (Number.isNaN(num) || num < 0 || num > 100) {
        return { valid: false, value: null, key: trimmed };
    }
    const rounded = Math.round(num * 100) / 100;
    return { valid: true, value: rounded, key: String(rounded) };
}

function areInlineScoresEqual(aRaw, bRaw) {
    const a = normalizeInlineScore(aRaw);
    const b = normalizeInlineScore(bRaw);
    if (!a.valid || !b.valid) return false;
    return a.value === b.value;
}

function showInlineNotice(message, type = 'error') {
    const box = document.getElementById('inlineSaveNotice');
    if (!box) return;
    box.textContent = message;
    box.className = type === 'error'
        ? 'px-4 py-2.5 rounded-lg border-2 border-rose-700 bg-rose-50 text-rose-900 text-xs font-bold'
        : 'px-4 py-2.5 rounded-lg border-2 border-emerald-700 bg-emerald-50 text-emerald-950 text-xs font-bold';
    if (type !== 'error') {
        clearTimeout(box._hideTimer);
        box._hideTimer = setTimeout(() => box.classList.add('hidden'), 2500);
    }
}

function hideInlineNotice() {
    const box = document.getElementById('inlineSaveNotice');
    if (box) box.classList.add('hidden');
}

function switchGradeTab(tab) {
    const isAsli = tab === 'asli';
    document.getElementById('panelNilaiAsli')?.classList.toggle('hidden', !isAsli);
    document.getElementById('panelNilaiKatrol')?.classList.toggle('hidden', isAsli);

    const btnAsli = document.getElementById('tabBtnAsli');
    const btnKatrol = document.getElementById('tabBtnKatrol');
    if (btnAsli) {
        btnAsli.setAttribute('aria-selected', isAsli ? 'true' : 'false');
        btnAsli.className = `min-h-[40px] px-3.5 py-1.5 rounded-md text-xs font-black transition-colors cursor-pointer ${isAsli ? 'bg-[#FFD43B] text-black border border-black shadow-[1.5px_1.5px_0px_0px_#000]' : 'text-slate-700 hover:bg-slate-100 border border-transparent'}`;
    }
    if (btnKatrol) {
        btnKatrol.setAttribute('aria-selected', !isAsli ? 'true' : 'false');
        btnKatrol.className = `min-h-[40px] px-3.5 py-1.5 rounded-md text-xs font-black inline-flex items-center gap-1.5 transition-colors cursor-pointer ${!isAsli ? 'bg-[#A5D8FF] text-black border border-black shadow-[1.5px_1.5px_0px_0px_#000]' : 'text-slate-700 hover:bg-slate-100 border border-transparent'}`;
    }
}

function applyCellAppearance(assessmentId, studentId, scoreVal, isKatrol, kktp) {
    const desktopCell = document.querySelector(`[data-score-cell="${assessmentId}-${studentId}"]`);
    if (desktopCell) {
        desktopCell.classList.remove('bg-red-50', 'text-red-900', 'bg-emerald-50', 'text-emerald-950', 'text-slate-400');
        if (scoreVal === null) {
            desktopCell.classList.add('text-slate-400');
        } else if (scoreVal < kktp) {
            desktopCell.classList.add('bg-red-50', 'text-red-900');
        } else {
            desktopCell.classList.add('bg-emerald-50', 'text-emerald-950');
        }
    }

    const katrolCell = document.querySelector(`[data-katrol-view-cell="${assessmentId}-${studentId}"]`);
    if (katrolCell) {
        katrolCell.classList.remove('bg-red-50', 'text-red-900', 'bg-emerald-50', 'text-emerald-950', 'text-slate-400');
        if (scoreVal === null) {
            katrolCell.classList.add('text-slate-400');
            katrolCell.innerHTML = '<span class="font-mono text-xs">-</span>';
        } else {
            katrolCell.classList.add(...(scoreVal < kktp ? ['bg-red-50', 'text-red-900'] : ['bg-emerald-50', 'text-emerald-950']));
            katrolCell.innerHTML = `<div class="font-mono text-xs font-black">${scoreVal}</div>`;
        }
    }

    const mobileBadge = document.querySelector(`[data-mobile-katrol-badge="${assessmentId}-${studentId}"]`);
    if (mobileBadge) {
        mobileBadge.classList.toggle('hidden', !isKatrol);
    }
    const mobileRawText = document.querySelector(`[data-mobile-katrol-raw-text="${assessmentId}-${studentId}"]`);
    if (mobileRawText) {
        mobileRawText.textContent = scoreVal !== null ? String(scoreVal) : '-';
    }
    const mobileFinal = document.querySelector(`[data-mobile-final-text="${assessmentId}-${studentId}"]`);
    if (mobileFinal) {
        mobileFinal.textContent = scoreVal !== null ? String(scoreVal) : '-';
    }
}

function refreshAggregatesFromInputs() {
    const desktopInputs = Array.from(document.querySelectorAll('input[data-score-input="1"][data-view="desktop"]'));
    const byStudent = new Map();
    const byAssessmentFinal = new Map();
    const byAssessmentRaw = new Map();
    let anyRawScore = false;
    let anyKatrol = false;

    desktopInputs.forEach((inp) => {
        const studentId = inp.dataset.studentId;
        const assessmentId = inp.dataset.assessmentId;
        const rawNorm = normalizeInlineScore(inp.dataset.savedValue ?? '');
        const finalNorm = normalizeInlineScore(inp.dataset.finalScore ?? '');
        const isKatrol = inp.dataset.isKatrol === '1';

        if (!byStudent.has(studentId)) {
            byStudent.set(studentId, { raw: [], final: [], hasKatrol: false });
        }
        if (!byAssessmentFinal.has(assessmentId)) {
            byAssessmentFinal.set(assessmentId, []);
            byAssessmentRaw.set(assessmentId, []);
        }

        if (rawNorm.valid && rawNorm.value !== null) {
            anyRawScore = true;
            byStudent.get(studentId).raw.push(rawNorm.value);
            byAssessmentRaw.get(assessmentId).push(rawNorm.value);
        }
        if (finalNorm.valid && finalNorm.value !== null) {
            byStudent.get(studentId).final.push(finalNorm.value);
            byAssessmentFinal.get(assessmentId).push(finalNorm.value);
        }
        if (isKatrol) {
            anyKatrol = true;
            byStudent.get(studentId).hasKatrol = true;
        }
    });

    let tuntasCount = 0;
    let remedialCount = 0;
    let belumCount = 0;

    byStudent.forEach((bucket, studentId) => {
        const rawAvg = bucket.raw.length > 0
            ? Math.round((bucket.raw.reduce((a, b) => a + b, 0) / bucket.raw.length) * 100) / 100
            : null;
        const finalAvg = bucket.final.length > 0
            ? Math.round((bucket.final.reduce((a, b) => a + b, 0) / bucket.final.length) * 100) / 100
            : null;

        const buildBadge = (avg) => {
            if (avg === null) {
                return { desktop: '<span class="text-[10px] font-bold text-slate-400">-</span>', mobile: '<span class="px-2 py-0.5 rounded border border-slate-300 bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">Belum Dinilai</span>' };
            }
            const ok = avg >= PACKAGE_KKTP_DEFAULT;
            const label = ok ? 'Tuntas' : 'Remedial';
            const cls = ok ? 'bg-emerald-100 text-emerald-950 border-emerald-400' : 'bg-rose-100 text-rose-950 border-rose-400';
            return {
                desktop: `<span class="text-[10px] font-black uppercase px-2 py-0.5 rounded border ${cls}">${label}</span>`,
                mobile: `<span class="px-2 py-0.5 rounded border text-[10px] font-black uppercase ${cls}">${label}</span>`,
            };
        };

        if (finalAvg === null) {
            belumCount++;
        } else if (finalAvg >= PACKAGE_KKTP_DEFAULT) {
            tuntasCount++;
        } else {
            remedialCount++;
        }

        const rawBadge = buildBadge(rawAvg);
        const finalBadge = buildBadge(finalAvg);

        const rawAvgEl = document.querySelector(`[data-student-raw-avg="${studentId}"]`);
        if (rawAvgEl) {
            rawAvgEl.textContent = rawAvg !== null ? String(rawAvg) : '-';
            rawAvgEl.className = `py-2.5 px-3 border-l-2 border-black text-center font-mono font-black text-xs ${rawAvg !== null ? (rawAvg >= PACKAGE_KKTP_DEFAULT ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400'}`;
        }
        const rawStatusEl = document.querySelector(`[data-student-raw-status="${studentId}"]`);
        if (rawStatusEl) rawStatusEl.innerHTML = rawBadge.desktop;

        const finalAvgEl = document.querySelector(`[data-student-final-avg="${studentId}"]`);
        if (finalAvgEl) {
            finalAvgEl.textContent = finalAvg !== null ? String(finalAvg) : '-';
            finalAvgEl.className = `py-2.5 px-3 border-l-2 border-black text-center font-mono font-black text-xs ${finalAvg !== null ? (finalAvg >= PACKAGE_KKTP_DEFAULT ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400'}`;
        }
        const statusEl = document.querySelector(`[data-student-status="${studentId}"]`);
        if (statusEl) statusEl.innerHTML = finalBadge.desktop;

        const mobRawEl = document.querySelector(`[data-mobile-student-raw-avg="${studentId}"]`);
        if (mobRawEl) mobRawEl.textContent = rawAvg !== null ? String(rawAvg) : '-';
        const mobRawStatusEl = document.querySelector(`[data-mobile-student-raw-status="${studentId}"]`);
        if (mobRawStatusEl) mobRawStatusEl.innerHTML = rawBadge.mobile;

        const mobKatrolRawEl = document.querySelector(`[data-mobile-katrol-raw-avg="${studentId}"]`);
        if (mobKatrolRawEl) mobKatrolRawEl.textContent = rawAvg !== null ? String(rawAvg) : '-';

        const mobFinalEl = document.querySelector(`[data-mobile-student-final-avg="${studentId}"]`);
        if (mobFinalEl) {
            mobFinalEl.textContent = finalAvg !== null ? String(finalAvg) : '-';
            mobFinalEl.className = `font-mono text-base font-black tabular-nums mt-0.5 ${finalAvg !== null ? (finalAvg >= PACKAGE_KKTP_DEFAULT ? 'text-emerald-800' : 'text-rose-700') : 'text-slate-400'}`;
        }
        const mobStatusEl = document.querySelector(`[data-mobile-student-status="${studentId}"]`);
        if (mobStatusEl) mobStatusEl.innerHTML = finalBadge.mobile;

        const mobKatrolEl = document.querySelector(`[data-mobile-student-katrol="${studentId}"]`);
        if (mobKatrolEl) mobKatrolEl.classList.toggle('hidden', !bucket.hasKatrol);
    });

    byAssessmentFinal.forEach((vals, assessmentId) => {
        const avgEl = document.querySelector(`[data-sheet-avg="${assessmentId}"]`);
        if (avgEl) {
            avgEl.textContent = vals.length > 0
                ? String(Math.round((vals.reduce((a, b) => a + b, 0) / vals.length) * 10) / 10)
                : '-';
        }
    });

    byAssessmentRaw.forEach((vals, assessmentId) => {
        const avgEl = document.querySelector(`[data-sheet-raw-avg="${assessmentId}"]`);
        if (avgEl) {
            avgEl.textContent = vals.length > 0
                ? String(Math.round((vals.reduce((a, b) => a + b, 0) / vals.length) * 10) / 10)
                : '-';
        }
    });

    const tuntasEl = document.getElementById('kpiTuntasCount');
    const remedialEl = document.getElementById('kpiRemedialCount');
    const belumEl = document.getElementById('kpiBelumDinilaiCount');
    if (tuntasEl) tuntasEl.textContent = String(tuntasCount);
    if (remedialEl) remedialEl.textContent = String(remedialCount);
    if (belumEl) belumEl.textContent = String(belumCount);

    const katrolBtn = document.getElementById('headerKatrolBtn');
    if (katrolBtn) {
        katrolBtn.disabled = !anyRawScore;
        katrolBtn.className = `neo-btn min-h-[42px] px-3.5 py-2 text-xs font-black inline-flex items-center gap-1.5 border-2 rounded-lg ${anyRawScore ? 'bg-[#A5D8FF] hover:bg-[#74C0FC] text-black border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer' : 'bg-slate-200 text-slate-500 border-slate-400 cursor-not-allowed'}`;
    }

    const resetWrap = document.getElementById('headerResetKatrolWrap');
    if (resetWrap) resetWrap.classList.toggle('hidden', !anyKatrol);

    document.getElementById('tabKatrolActivePill')?.classList.toggle('hidden', !anyKatrol);
    document.getElementById('katrolEmptyNotice')?.classList.toggle('hidden', anyKatrol);
}

async function saveInlineScore(input) {
    const parsed = normalizeInlineScore(input.value);
    if (!parsed.valid) {
        input.classList.remove('border-slate-300', 'ring-blue-500');
        input.classList.add('border-rose-600', 'bg-rose-50');
        showInlineNotice('Nilai harus berupa angka 0 sampai 100 (atau kosongkan untuk hapus nilai).', 'error');
        return;
    }

    // Bandingkan secara numerik agar klik tanpa mengubah nilai (mis. 70 vs 70.00) tidak memicu PUT / reset katrol.
    if (areInlineScoresEqual(input.value, input.dataset.savedValue ?? '')) {
        input.classList.remove('border-rose-600', 'bg-rose-50');
        input.classList.add('border-slate-300');
        return;
    }

    // In-flight guard anti double-save saat Enter + blur berjalan berurutan.
    if (input.dataset.pendingValue === parsed.key) {
        return;
    }

    input.dataset.pendingValue = parsed.key;
    input.classList.remove('border-rose-600', 'bg-rose-50', 'border-emerald-600');
    input.classList.add('ring-2', 'ring-blue-500');
    hideInlineNotice();

    const assessmentId = input.dataset.assessmentId;
    const studentId = input.dataset.studentId;
    const kktp = Number(input.dataset.kktp || PACKAGE_KKTP_DEFAULT);

    try {
        const response = await fetch(INLINE_UPDATE_URL, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': INLINE_CSRF_TOKEN,
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                assessment_id: assessmentId,
                student_id: studentId,
                score: parsed.value,
            }),
        });

        const res = await response.json().catch(() => ({}));
        if (!response.ok || !res.success) {
            throw new Error(res.message || 'Gagal menyimpan nilai.');
        }

        const savedNorm = normalizeInlineScore(res.nilai_asli ?? res.score ?? '');
        const finalNorm = normalizeInlineScore(res.score ?? '');
        const isKatrol = Boolean(res.is_katrol);

        document.querySelectorAll(`input[data-score-input="1"][data-assessment-id="${assessmentId}"][data-student-id="${studentId}"]`).forEach((twin) => {
            twin.value = savedNorm.key;
            twin.dataset.savedValue = savedNorm.key;
            twin.dataset.finalScore = finalNorm.key;
            twin.dataset.isKatrol = isKatrol ? '1' : '0';
            twin.classList.remove('ring-2', 'ring-blue-500', 'border-rose-600', 'bg-rose-50');
            twin.classList.add('border-emerald-600');
            setTimeout(() => twin.classList.remove('border-emerald-600'), 900);
        });

        applyCellAppearance(assessmentId, studentId, finalNorm.value, isKatrol, kktp);
        refreshAggregatesFromInputs();
    } catch (err) {
        input.classList.remove('ring-2', 'ring-blue-500');
        input.classList.add('border-rose-600', 'bg-rose-50');
        showInlineNotice(err?.message || 'Gagal menyimpan nilai. Cek koneksi server lalu coba lagi.', 'error');
    } finally {
        delete input.dataset.pendingValue;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[data-score-input="1"]').forEach((input) => {
        input.addEventListener('wheel', (e) => {
            if (document.activeElement === input) {
                e.preventDefault();
            }
        }, { passive: false });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                e.preventDefault();
                input.value = input.dataset.savedValue ?? '';
                input.classList.remove('border-rose-600', 'bg-rose-50');
                input.classList.add('border-slate-300');
                hideInlineNotice();
                input.blur();
                return;
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                saveInlineScore(input);

                const rowIdx = Number(input.dataset.rowIndex ?? -1);
                const assessmentId = input.dataset.assessmentId;
                const view = input.dataset.view || 'desktop';
                const nextInput = document.querySelector(
                    `input[data-score-input="1"][data-view="${view}"][data-assessment-id="${assessmentId}"][data-row-index="${rowIdx + 1}"]`
                );
                if (nextInput) {
                    nextInput.focus();
                    nextInput.select();
                } else {
                    input.blur();
                }
            }
        });

        input.addEventListener('blur', () => {
            saveInlineScore(input);
        });
    });
});

function showLockedModal(title) {
    document.getElementById('lockedModalPackageTitle').textContent = title;
    document.getElementById('lockedModal').classList.remove('hidden');
}

function closeLockedModal() {
    document.getElementById('lockedModal').classList.add('hidden');
}

function openAddSumatifModal() {
    document.getElementById('addSumatifModal')?.classList.remove('hidden');
}

function closeAddSumatifModal() {
    document.getElementById('addSumatifModal')?.classList.add('hidden');
}

function openImportCbtModal() {
    document.getElementById('importCbtModal')?.classList.remove('hidden');
}

function closeImportCbtModal() {
    document.getElementById('importCbtModal')?.classList.add('hidden');
}

// Close on background click
document.getElementById('lockedModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeLockedModal();
    }
});

document.getElementById('importCbtModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeImportCbtModal();
    }
});

document.getElementById('addSumatifModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddSumatifModal();
    }
});

function openKatrolModal() {
    toggleGuruKatrolFields();
    invalidateKatrolPreview();
    document.getElementById('katrolModal')?.classList.remove('hidden');
}

function closeKatrolModal() {
    document.getElementById('katrolModal')?.classList.add('hidden');
}

function openResetKatrolModal() {
    document.getElementById('resetKatrolModal')?.classList.remove('hidden');
}

function closeResetKatrolModal() {
    document.getElementById('resetKatrolModal')?.classList.add('hidden');
}

function toggleGuruKatrolFields() {
    const method = document.getElementById('katrol_method')?.value || 'linear';
    document.querySelectorAll('#formGuruKatrol [data-katrol-field]').forEach((el) => {
        el.classList.toggle('hidden', el.dataset.katrolField !== method);
    });
    invalidateKatrolPreview();
}

function invalidateKatrolPreview() {
    const applyBtn = document.getElementById('katrolApplyBtn');
    if (applyBtn) {
        applyBtn.disabled = true;
    }
    const previewBox = document.getElementById('guruKatrolPreviewBox');
    if (previewBox) {
        previewBox.classList.add('hidden');
    }
}

async function runGuruKatrolPreview() {
    const form = document.getElementById('formGuruKatrol');
    const errorEl = document.getElementById('guruKatrolPreviewError');
    const previewBtn = document.getElementById('katrolPreviewBtn');
    const applyBtn = document.getElementById('katrolApplyBtn');
    if (!form) return;

    if (errorEl) {
        errorEl.classList.add('hidden');
        errorEl.textContent = '';
    }
    if (previewBtn) {
        previewBtn.disabled = true;
    }

    try {
        const formData = new FormData(form);
        const res = await fetch(@json(route('guru.penilaian.katrol.preview', $package)), {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': formData.get('_token'),
                'Accept': 'application/json',
            },
            body: formData,
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
            const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Gagal menghitung preview katrol.');
            if (errorEl) {
                errorEl.textContent = msg;
                errorEl.classList.remove('hidden');
            }
            if (applyBtn) applyBtn.disabled = true;
            return;
        }

        const p = data.preview;
        document.getElementById('guruKatrolPreviewMeta').textContent =
            `${data.assessment_name}: ${p.processed_count} siswa akan dikatrol · ${p.skipped_count} dilewati (nilai kosong)`;
        document.getElementById('guruKatrolPreviewStats').textContent =
            `Rata-rata: ${Number(p.before_avg).toFixed(2)} → ${Number(p.after_avg).toFixed(2)} · Tuntas KKTP (${p.kkm}): ${p.before_pass_pct}% → ${p.after_pass_pct}%`;

        const tbody = document.getElementById('guruKatrolPreviewBody');
        tbody.innerHTML = p.rows.map((r) => `
            <tr>
                <td class="px-2.5 py-1.5 font-bold text-slate-900">${r.student_name}</td>
                <td class="px-2.5 py-1.5 text-right font-mono">${Number(r.raw_score).toFixed(2)}</td>
                <td class="px-2.5 py-1.5 text-right font-mono font-black text-blue-800">${Number(r.after_score).toFixed(2)}</td>
                <td class="px-2.5 py-1.5 text-right font-mono font-bold ${r.delta >= 0 ? 'text-emerald-700' : 'text-rose-700'}">${r.delta >= 0 ? '+' : ''}${Number(r.delta).toFixed(2)}</td>
            </tr>
        `).join('');

        document.getElementById('guruKatrolPreviewBox')?.classList.remove('hidden');
        if (applyBtn) {
            applyBtn.disabled = p.processed_count === 0;
        }
    } catch (err) {
        if (errorEl) {
            errorEl.textContent = 'Terjadi kesalahan koneksi saat menghitung preview katrol.';
            errorEl.classList.remove('hidden');
        }
        if (applyBtn) applyBtn.disabled = true;
    } finally {
        if (previewBtn) {
            previewBtn.disabled = false;
        }
    }
}

document.getElementById('katrolModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeKatrolModal();
});
document.getElementById('resetKatrolModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeResetKatrolModal();
});
</script>

@if(! $package->isLocked() && $nextSheetNum !== null)
<!-- Modal Tambah Sumatif Baru -->
<div id="addSumatifModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-2 border-black rounded-lg shadow-[6px_6px_0px_0px_#000] max-w-md w-full overflow-hidden animate-in fade-in zoom-in duration-150">
        <div class="bg-[#FF922B] border-b-2 border-black p-4 flex items-center justify-between text-black">
            <h3 class="font-heading font-black text-base">+ Aktifkan Lembar Penilaian Sumatif {{ $nextSheetNum }} (SUM {{ $nextSheetNum }})</h3>
            <button type="button" onclick="closeAddSumatifModal()" class="text-black hover:text-slate-800 font-black text-xl leading-none">&times;</button>
        </div>
        <form action="{{ route('guru.penilaian.add-assessment', $package) }}" method="POST" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="sheet_number" value="{{ $nextSheetNum }}">

            <div>
                <label class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                    Nomor Lembar Sumatif
                </label>
                <div class="p-2.5 bg-slate-100 border-2 border-black rounded font-mono font-bold text-sm text-black flex items-center justify-between">
                    <span>SUM {{ $nextSheetNum }} (S{{ $nextSheetNum }})</span>
                    <span class="text-[11px] px-2 py-0.5 bg-white border border-black rounded font-sans">Kolom Ke-{{ $activeAssessments->count() + 1 }}</span>
                </div>
            </div>

            <div>
                <label class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                    Nama Materi / Lingkup Materi <span class="text-slate-400 font-normal normal-case">(Opsional)</span>
                </label>
                <input type="text" name="materi" placeholder="Contoh: Bab 2 - Operasi Aljabar"
                       class="w-full text-xs font-bold border-2 border-black p-2.5 rounded bg-white focus:outline-none focus:ring-2 focus:ring-[#FF922B]">
            </div>

            <div>
                <label class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                    Standar KKTP
                </label>
                <input type="number" name="kktp" min="0" max="100" value="{{ $package->kktp_default }}" required
                       class="w-full text-xs font-bold border-2 border-black p-2.5 rounded bg-white focus:outline-none focus:ring-2 focus:ring-[#FF922B]">
                <p class="text-[10px] text-slate-500 mt-1">
                    Default mengikuti standar paket penilaian: {{ $package->kktp_default }}.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                <button type="button" onclick="closeAddSumatifModal()" class="px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-black">
                    Batal
                </button>
                <button type="submit" class="neo-btn bg-[#FF922B] hover:bg-[#f76707] text-black px-4 py-2 text-xs font-black rounded border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                    Aktifkan Kolom S{{ $nextSheetNum }}
                </button>
            </div>
        </form>
    </div>
</div>
@endif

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

        <div class="bg-slate-50 border-2 border-black rounded-lg p-3 text-xs text-slate-700 space-y-2.5 leading-relaxed">
            <p>
                Paket penilaian ini telah <strong>dikunci (final)</strong> dan nilai siswa telah resmi ditampilkan pada portal Siswa & Orang Tua.
            </p>
            <div class="p-2.5 bg-[#FFF0F6] border border-rose-300 rounded font-medium text-rose-950 flex items-start gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    Untuk menjaga integritas data rapor, paket nilai yang telah dikunci <strong>tidak dapat dihapus atau diubah</strong> langsung oleh Guru.
                </span>
            </div>
            <div class="p-2.5 bg-[#E7F5FF] border border-blue-300 rounded text-blue-950 flex items-start gap-2">
                <svg class="w-4 h-4 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>
                    <strong>Cara Menghapus / Merevisi:</strong> Silakan hubungi <strong>Administrator Sekolah</strong> untuk meminta pembukaan kunci (<em>Unlock</em>). Setelah kunci dibuka, tombol hapus dan tombol edit akan aktif kembali.
                </span>
            </div>
        </div>

        <div class="pt-2 flex justify-end">
            <button type="button" onclick="closeLockedModal()"
                    class="neo-btn bg-[#FFD43B] hover:bg-[#fcc419] text-black px-5 py-2.5 text-xs font-black rounded-lg border-2 border-black shadow-[3px_3px_0px_0px_#000] cursor-pointer">
                Mengerti & Tutup
            </button>
        </div>
    </div>
</div>

@if(! $package->isLocked() && $availableCbtRecaps->isNotEmpty())
<!-- Modal Tarik Nilai CBT -->
<div id="importCbtModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-2 border-black rounded-lg shadow-[6px_6px_0px_0px_#000] max-w-md w-full overflow-hidden">
        <div class="bg-[#FFD43B] border-b-2 border-black p-4 flex items-center justify-between text-black">
            <h3 class="font-heading font-black text-base">🖥️ Tarik Nilai dari Rekap CBT</h3>
            <button type="button" onclick="closeImportCbtModal()" class="text-black hover:text-slate-800 font-black text-xl leading-none">&times;</button>
        </div>
        <form action="{{ route('guru.penilaian.import-cbt', $package) }}" method="POST" class="p-5 space-y-4">
            @csrf
            <div>
                <label for="cbtRecapSelect" class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                    Sumber Arsip Rekap CBT
                </label>
                <select id="cbtRecapSelect" name="cbt_recap_id" required
                        class="w-full text-xs font-bold border-2 border-black p-2.5 rounded bg-white">
                    @foreach($availableCbtRecaps as $recap)
                        <option value="{{ $recap->id }}">
                            {{ $recap->exam_title }} ({{ $recap->ujianJenis?->kode_jenis ?? 'CBT' }} · {{ $recap->exam_date?->format('d/m/Y') ?? '-' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="targetAssessmentSelect" class="block text-xs font-black text-black uppercase tracking-wider mb-1">
                    Target Kolom Penilaian
                </label>
                <select id="targetAssessmentSelect" name="assessment_id" required
                        class="w-full text-xs font-bold border-2 border-black p-2.5 rounded bg-white">
                    @foreach($activeAssessments as $asm)
                        <option value="{{ $asm->id }}">
                            {{ $asm->sheet_name }}{{ $asm->materi ? ' — '.$asm->materi : '' }} (KKTP {{ $asm->kktp }})
                        </option>
                    @endforeach
                </select>
                <p class="text-[10px] text-slate-600 font-semibold mt-1">
                    Menarik nilai akhir CBT (nilai katrol jika ada, atau skor asli) khusus siswa pada kelas ini.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                <button type="button" onclick="closeImportCbtModal()" class="px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-black">
                    Batal
                </button>
                <button type="submit" class="neo-btn bg-[#20C997] hover:bg-emerald-400 text-black px-4 py-2 text-xs font-black rounded border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                    Terapkan Nilai CBT
                </button>
            </div>
        </form>
    </div>
</div>
@endif

@if($canManagePackage ?? false)
<!-- Modal Katrol Nilai -->
<div id="katrolModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-2 border-black rounded-xl shadow-[6px_6px_0px_0px_#000] max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="bg-[#A5D8FF] border-b-2 border-black p-4 flex items-center justify-between text-black sticky top-0 z-10">
            <div>
                <h3 class="font-heading font-black text-base">Katrol Nilai (Arsip Nilai Asli Tetap Tersimpan)</h3>
                <p class="text-[11px] font-semibold text-slate-800">Hitung preview terlebih dahulu sebelum menerapkan katrol ke Nilai Akhir.</p>
            </div>
            <button type="button" onclick="closeKatrolModal()" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-black hover:bg-black/10 rounded-lg font-black text-xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <form id="formGuruKatrol" action="{{ route('guru.penilaian.katrol.apply', $package) }}" method="POST" class="p-5 space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="katrolAssessmentId" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                        Lembar Penilaian Target
                    </label>
                    @if($activeAssessments->count() === 1)
                        @php $onlyAsm = $activeAssessments->first(); @endphp
                        <input type="hidden" id="katrolAssessmentId" name="assessment_id" value="{{ $onlyAsm->id }}">
                        <div class="min-h-[42px] px-3 py-2 border-2 border-black rounded-lg bg-slate-50 text-xs font-extrabold text-slate-900 flex items-center">
                            {{ $onlyAsm->sheet_name ?: 'SUM ' . $onlyAsm->sheet_number }} (KKTP {{ $onlyAsm->kktp }})
                        </div>
                    @else
                        <select id="katrolAssessmentId" name="assessment_id" onchange="invalidateKatrolPreview()" class="w-full min-h-[42px] text-xs font-bold border-2 border-black p-2 rounded-lg bg-white cursor-pointer">
                            <option value="all" selected>Semua Lembar Aktif ({{ $activeAssessments->count() }} Sumatif)</option>
                            @foreach($activeAssessments as $asm)
                                <option value="{{ $asm->id }}">
                                    {{ $asm->sheet_name ?: 'SUM ' . $asm->sheet_number }}{{ $asm->materi ? ' — ' . $asm->materi : '' }} (KKTP {{ $asm->kktp }})
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label for="katrol_method" class="block text-[11px] font-black uppercase tracking-wider text-slate-700 mb-1">
                        Metode Katrol
                    </label>
                    <select id="katrol_method" name="method" onchange="toggleGuruKatrolFields()" class="w-full min-h-[42px] text-xs font-bold border-2 border-black p-2 rounded-lg bg-white cursor-pointer">
                        <option value="linear">Linear (Min–Max)</option>
                        <option value="add">Tambah Poin (+N)</option>
                        <option value="sqrt">Akar Kuadrat (10×√nilai)</option>
                        <option value="floor">Flooring KKTP Proporsional</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-end gap-3 bg-slate-50 border border-slate-200 rounded-lg p-3">
                <div data-katrol-field="linear" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="target_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Min Baru</label>
                        <input id="target_min" type="number" step="0.01" min="0" max="100" name="target_min" value="75" oninput="invalidateKatrolPreview()" class="w-28 min-h-[42px] text-xs font-bold border-2 border-black px-2.5 rounded-lg bg-white tabular-nums">
                    </div>
                    <div>
                        <label for="target_max" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Max Baru</label>
                        <input id="target_max" type="number" step="0.01" min="0" max="100" name="target_max" value="95" oninput="invalidateKatrolPreview()" class="w-28 min-h-[42px] text-xs font-bold border-2 border-black px-2.5 rounded-lg bg-white tabular-nums">
                    </div>
                </div>

                <div data-katrol-field="add" class="hidden">
                    <label for="katrol_points" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Tambah (+N)</label>
                    <input id="katrol_points" type="number" step="0.01" min="-100" max="100" name="points" value="10" oninput="invalidateKatrolPreview()" class="w-28 min-h-[42px] text-xs font-bold border-2 border-black px-2.5 rounded-lg bg-white tabular-nums">
                </div>

                <div data-katrol-field="floor" class="hidden">
                    <label for="katrol_floor_min" class="block text-[11px] font-black uppercase text-slate-700 mb-1">Batas Minimal</label>
                    <input id="katrol_floor_min" type="number" step="0.01" min="0" max="100" name="floor_min" value="{{ $package->kktp_default }}" oninput="invalidateKatrolPreview()" class="w-28 min-h-[42px] text-xs font-bold border-2 border-black px-2.5 rounded-lg bg-white tabular-nums">
                </div>

                <button type="button"
                        id="katrolPreviewBtn"
                        onclick="runGuruKatrolPreview()"
                        class="neo-btn min-h-[44px] bg-white hover:bg-slate-100 text-black px-4 py-2 text-xs font-black border-2 border-black rounded-lg shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                    Hitung Preview
                </button>
            </div>

            @include('cbt.partials._katrol_guide', [
                'mode' => 'full',
                'kkm' => $package->kktp_default,
            ])

            <div id="guruKatrolPreviewError" class="hidden p-3 bg-rose-50 border-2 border-rose-400 rounded-lg text-xs font-bold text-rose-800"></div>

            <div id="guruKatrolPreviewBox" class="hidden bg-slate-50 border-2 border-black rounded-lg p-3 space-y-2.5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 text-xs">
                    <span id="guruKatrolPreviewMeta" class="font-black text-slate-900"></span>
                    <span id="guruKatrolPreviewStats" class="font-bold text-blue-900 tabular-nums"></span>
                </div>
                <div class="max-h-56 overflow-y-auto border border-black rounded bg-white">
                    <table class="no-responsive-table w-full text-xs text-left border-collapse">
                        <thead class="bg-slate-100 border-b border-black font-black sticky top-0">
                            <tr>
                                <th class="px-2.5 py-2">Nama Siswa</th>
                                <th class="px-2.5 py-2 text-right">Nilai Asli</th>
                                <th class="px-2.5 py-2 text-right">Nilai Akhir</th>
                                <th class="px-2.5 py-2 text-right">Selisih</th>
                            </tr>
                        </thead>
                        <tbody id="guruKatrolPreviewBody" class="divide-y divide-slate-200"></tbody>
                    </table>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeKatrolModal()" class="min-h-[44px] px-4 py-2 text-xs font-bold text-slate-700 hover:text-black border border-slate-300 rounded-lg cursor-pointer">
                    Batal
                </button>
                <button type="submit"
                        id="katrolApplyBtn"
                        disabled
                        class="neo-btn min-h-[44px] bg-[#FFD43B] hover:bg-[#fcc419] disabled:bg-slate-200 disabled:text-slate-500 disabled:border-slate-400 disabled:shadow-none disabled:cursor-not-allowed text-black px-5 py-2 text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                    Terapkan Katrol
                </button>
            </div>
        </form>
    </div>
</div>

@if($katrolledAssessments->count() > 1)
<!-- Modal Pilih Lembar Reset Katrol -->
<div id="resetKatrolModal" class="fixed inset-0 z-50 hidden bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white border-2 border-black rounded-xl shadow-[6px_6px_0px_0px_#000] max-w-md w-full overflow-hidden">
        <div class="bg-rose-100 border-b-2 border-black p-4 flex items-center justify-between text-rose-950">
            <h3 class="font-heading font-black text-base">Reset Katrol ke Nilai Asli</h3>
            <button type="button" onclick="closeResetKatrolModal()" class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-rose-950 hover:bg-black/10 rounded-lg font-black text-xl leading-none cursor-pointer" aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ route('guru.penilaian.katrol.reset', $package) }}" method="POST"
              onsubmit="return confirm('Kembalikan seluruh nilai pada lembar penilaian yang dipilih ke Nilai Asli?');"
              class="p-5 space-y-4">
            @csrf
            <div>
                <label for="resetAssessmentId" class="block text-xs font-black uppercase tracking-wider text-slate-800 mb-1">
                    Pilih Lembar Penilaian Terkatrol
                </label>
                <select id="resetAssessmentId" name="assessment_id" required class="w-full min-h-[44px] text-xs font-bold border-2 border-black p-2.5 rounded-lg bg-white cursor-pointer">
                    <option value="all" selected>Semua Lembar Terkatrol ({{ $katrolledAssessments->count() }} Lembar)</option>
                    @foreach($katrolledAssessments as $kAsm)
                        <option value="{{ $kAsm->id }}">
                            {{ $kAsm->sheet_name ?: 'SUM ' . $kAsm->sheet_number }}{{ $kAsm->materi ? ' — ' . $kAsm->materi : '' }}
                        </option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-600 mt-1.5">
                    Nilai Akhir pada lembar terpilih akan dikembalikan sama persis dengan Nilai Asli.
                </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200">
                <button type="button" onclick="closeResetKatrolModal()" class="min-h-[44px] px-4 py-2 text-xs font-bold text-slate-700 hover:text-black border border-slate-300 rounded-lg cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="neo-btn min-h-[44px] bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 text-xs font-black rounded-lg border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                    Ya, Reset Katrol
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endif
@endsection
