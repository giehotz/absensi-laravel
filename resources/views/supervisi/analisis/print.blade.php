@php
    $kpi = $analysis['kpi'];
    $headmasterName = $setting?->headmasterTeacher?->user?->name ?? $setting?->headmaster_name ?? 'Kepala Madrasah';
    $headmasterNip = $setting?->headmasterTeacher?->nip ?? $setting?->headmaster_nip ?? '-';
    $firstSupervisor = $analysis['supervisors']->first();
    $coordinatorName = $firstSupervisor?->teacher?->user?->name ?? 'Koordinator Tim Supervisi';
    $coordinatorNip = $firstSupervisor?->teacher?->nip ?? '-';
    $cityName = $setting?->region_district ?: 'Tanggamus';
    $initialDateText = now()->translatedFormat('d F Y');
    $switchOrientation = $orientation === 'landscape' ? 'portrait' : 'landscape';
    $switchUrl = route('supervisi.analisis.print', [
        'academic_year_id' => $selectedYearId,
        'scope' => $scope,
        'kategori' => $kategori,
        'supervisor_teacher_id' => $selectedSupervisorId,
        'orientation' => $switchOrientation,
        'catatan_kepala' => $catatanKepala,
    ]);
    $backUrl = route('supervisi.analisis.index', [
        'academic_year_id' => $selectedYearId,
        'scope' => $scope,
        'kategori' => $kategori,
        'supervisor_teacher_id' => $selectedSupervisorId,
    ]);
@endphp

<x-print-preview-layout
    title="Laporan Analisis Hasil Supervisi Pembelajaran"
    paperSize="A4"
    :orientation="$orientation"
    :backUrl="$backUrl">

    <style>
        .doc-body { font-family: 'Times New Roman', Times, serif; color: #000; font-size: 9.5pt; line-height: 1.45; }
        .doc-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        .doc-table th, .doc-table td { border: 1px solid #000; padding: 4px 6px; }
        .doc-table thead { display: table-header-group; }
        .doc-table tr { page-break-inside: avoid; }
        .doc-section-title { font-size: 10pt; font-weight: bold; border-bottom: 1px solid #000; padding-bottom: 2px; margin: 12px 0 6px 0; text-transform: uppercase; }
        @media print {
            .no-print-switcher { display: none !important; }
            .page-break-before { page-break-before: always; }
        }
    </style>

    <!-- Switcher Orientasi A4 -->
    <div class="no-print-switcher" style="margin-bottom: 10px; padding: 6px 10px; background: #FFF9DB; border: 1px solid #000; display: flex; justify-content: space-between; align-items: center; font-family: sans-serif; font-size: 11px;">
        <span>Mode Kertas Aktif: <strong>A4 {{ strtoupper($orientation) }}</strong></span>
        <a href="{{ $switchUrl }}" style="padding: 4px 10px; background: #FFD43B; color: #000; font-weight: bold; border: 1px solid #000; text-decoration: none;">
            🔄 Ubah ke A4 {{ ucfirst($switchOrientation) }}
        </a>
    </div>

    <div class="doc-body">
        <!-- HALAMAN 1: KOP SURAT & RINGKASAN EKSEKUTIF -->
        <x-kop-surat :useBase64="true" />

        <div style="text-align: center; margin-bottom: 12px;">
            <h1 style="font-size: 12pt; font-weight: bold; text-transform: uppercase; margin: 0;">
                LAPORAN ANALISIS HASIL SUPERVISI PEMBELAJARAN
            </h1>
            <p style="font-size: 9.5pt; margin: 2px 0 0 0;">
                {{ $analysis['period_label'] }}
            </p>
            <p style="font-size: 8.5pt; margin: 2px 0 0 0; color: #333;">
                Mengacu SK Dirjen Pendis No. 6334 Tahun 2021 Bab III C.2 (Pelaporan &amp; Tindak Lanjut Supervisi Pembelajaran)
            </p>
        </div>

        <h2 class="doc-section-title">A. Pendahuluan &amp; Cakupan Pelaksanaan</h2>
        <table class="doc-table" style="margin-bottom: 8px;">
            <tbody>
                <tr>
                    <td style="width: 28%; font-weight: bold;">Jumlah Guru Sasaran</td>
                    <td style="width: 22%;">{{ $kpi['total_teachers'] }} Guru</td>
                    <td style="width: 28%; font-weight: bold;">Rentang Pelaksanaan</td>
                    <td style="width: 22%;">{{ $kpi['date_range_label'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Guru Sudah Disupervisi</td>
                    <td>{{ $kpi['supervised_teachers'] }} Guru ({{ $kpi['completion_rate'] }}%)</td>
                    <td style="font-weight: bold;">Teknik Supervisi Dominan</td>
                    <td>{{ $kpi['dominant_teknik'] }}</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Rata-Rata Nilai Madrasah</td>
                    <td><strong>{{ number_format($kpi['avg_score'], 2) }}</strong> ({{ $kpi['avg_predikat'] }})</td>
                    <td style="font-weight: bold;">Coaching TIRTA / TTD Lengkap</td>
                    <td>{{ $kpi['coaching_done_count'] }} TIRTA / {{ $kpi['signature_complete_count'] }} TTD</td>
                </tr>
                <tr>
                    <td style="font-weight: bold;">Nomor SK Tim Supervisor</td>
                    <td colspan="3">
                        @if($analysis['supervisors']->isNotEmpty())
                            {{ $analysis['supervisors']->map(fn ($s) => ($s->teacher?->user?->name ?? 'Supervisor').' (SK: '.($s->nomor_sk ?: '-').')')->implode('; ') }}
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        <h2 class="doc-section-title">B. Distribusi Capaian Mutu Guru</h2>
        <table class="doc-table" style="margin-bottom: 8px;">
            <thead>
                <tr style="background: #EAEAEA;">
                    <th style="text-align: left;">Kategori Predikat</th>
                    <th style="text-align: center; width: 120px;">Rentang Nilai</th>
                    <th style="text-align: center; width: 100px;">Jumlah Guru</th>
                    <th style="text-align: center; width: 100px;">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $ranges = [
                        'Baik Sekali' => '86 – 100',
                        'Baik' => '70 – 85,99',
                        'Cukup' => '55 – 69,99',
                        'Kurang' => '< 55',
                        'Belum Dinilai' => '-',
                    ];
                @endphp
                @foreach($analysis['distribution'] as $dist)
                    <tr>
                        <td><strong>{{ $dist['label'] }}</strong></td>
                        <td style="text-align: center;">{{ $ranges[$dist['label']] ?? '-' }}</td>
                        <td style="text-align: center;">{{ $dist['count'] }}</td>
                        <td style="text-align: center;">{{ $dist['percent'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h2 class="doc-section-title">C. Analisis Kekuatan &amp; Kelemahan Pembelajaran</h2>
        <table class="doc-table" style="margin-bottom: 8px;">
            <thead>
                <tr style="background: #EAEAEA;">
                    <th style="text-align: left;">Komponen Instrumen</th>
                    <th style="text-align: center; width: 120px;">Jumlah Aspek Dinilai</th>
                    <th style="text-align: center; width: 120px;">Rata-Rata Capaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach($analysis['aspect_analysis']['component_averages'] as $comp)
                    <tr>
                        <td>{{ $comp['label'] }}</td>
                        <td style="text-align: center;">{{ $comp['aspects_count'] }}</td>
                        <td style="text-align: center;"><strong>{{ $comp['percent'] }}%</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div>
                <div style="font-weight: bold; font-size: 8.8pt; margin-bottom: 3px;">Top 5 Aspek Terkuat</div>
                <table class="doc-table">
                    <thead>
                        <tr style="background: #EAEAEA;">
                            <th style="width: 24px;">No</th>
                            <th style="text-align: left;">Aspek</th>
                            <th style="width: 55px; text-align: center;">Capaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($analysis['aspect_analysis']['top_strongest'] as $i => $asp)
                            <tr>
                                <td style="text-align: center;">{{ $i + 1 }}</td>
                                <td>{{ $asp['nama_aspek'] }}</td>
                                <td style="text-align: center;"><strong>{{ $asp['percent'] }}%</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align: center;">Belum ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                <div style="font-weight: bold; font-size: 8.8pt; margin-bottom: 3px;">Top 5 Aspek Memerlukan Pembinaan</div>
                <table class="doc-table">
                    <thead>
                        <tr style="background: #EAEAEA;">
                            <th style="width: 24px;">No</th>
                            <th style="text-align: left;">Aspek</th>
                            <th style="width: 55px; text-align: center;">Capaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($analysis['aspect_analysis']['top_weakest'] as $i => $asp)
                            <tr>
                                <td style="text-align: center;">{{ $i + 1 }}</td>
                                <td>{{ $asp['nama_aspek'] }}</td>
                                <td style="text-align: center;"><strong>{{ $asp['percent'] }}%</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align: center;">Belum ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- HALAMAN 2+: MATRIKS REKAPITULASI NILAI SELURUH GURU -->
        <div class="page-break-before">
            <h2 class="doc-section-title">Matriks Rekapitulasi Nilai Supervisi Seluruh Guru</h2>
            <table class="doc-table">
                <thead>
                    <tr style="background: #EAEAEA;">
                        <th style="width: 26px;">No</th>
                        <th style="text-align: left;">Nama Guru &amp; NIP</th>
                        <th style="text-align: left;">Kelas / Mapel</th>
                        <th style="text-align: left;">Supervisor</th>
                        <th style="width: 52px; text-align: center;">Renc.</th>
                        <th style="width: 52px; text-align: center;">Pelaks.</th>
                        <th style="width: 52px; text-align: center;">Nilai</th>
                        <th style="width: 58px; text-align: center;">Akhir</th>
                        <th style="width: 72px; text-align: center;">Predikat</th>
                        <th style="width: 75px; text-align: center;">TIRTA / TTD</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($analysis['teacher_matrix'] as $idx => $row)
                        <tr>
                            <td style="text-align: center;">{{ $idx + 1 }}</td>
                            <td>
                                <strong>{{ $row['name'] }}</strong><br>
                                <span style="font-size: 7.5pt;">NIP: {{ $row['nip'] }}</span>
                            </td>
                            <td>{{ $row['class_subject'] }}</td>
                            <td>{{ $row['supervisor_name'] }}</td>
                            <td style="text-align: center;">{{ $row['perencanaan'] !== null ? number_format($row['perencanaan'], 1) : '-' }}</td>
                            <td style="text-align: center;">{{ $row['pelaksanaan'] !== null ? number_format($row['pelaksanaan'], 1) : '-' }}</td>
                            <td style="text-align: center;">{{ $row['penilaian'] !== null ? number_format($row['penilaian'], 1) : '-' }}</td>
                            <td style="text-align: center;"><strong>{{ $row['nilai_akhir'] !== null ? number_format($row['nilai_akhir'], 2) : '-' }}</strong></td>
                            <td style="text-align: center;">{{ $row['predikat'] }}</td>
                            <td style="text-align: center; font-size: 7.5pt;">
                                {{ $row['coaching_done'] ? 'Sudah' : 'Belum' }} / {{ $row['signature_complete'] ? 'Lengkap' : 'Proses' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #F5F5F5; font-weight: bold;">
                        <td colspan="7" style="text-align: right;">Rata-Rata Global / Nilai Tertinggi / Nilai Terendah:</td>
                        <td colspan="3" style="text-align: center;">
                            Avg: {{ number_format($analysis['matrix_summary']['avg'], 2) }} ·
                            Max: {{ number_format($analysis['matrix_summary']['max'], 2) }} ·
                            Min: {{ number_format($analysis['matrix_summary']['min'], 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- HALAMAN AKHIR: TINDAK LANJUT & PENGESAHAN -->
        <div class="page-break-before">
            <h2 class="doc-section-title">D. Peta Rekomendasi Pembinaan Lanjutan</h2>
            <table class="doc-table" style="margin-bottom: 10px;">
                <thead>
                    <tr style="background: #EAEAEA;">
                        <th style="width: 180px; text-align: left;">Klaster Pembinaan</th>
                        <th style="text-align: left;">Daftar Guru</th>
                        <th style="width: 210px; text-align: left;">Fokus Program Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>1. Pengayaan / Guru Model (≥ 86)</strong></td>
                        <td>{{ ! empty($analysis['clusters']['pengayaan']) ? collect($analysis['clusters']['pengayaan'])->pluck('name')->implode(', ') : '-' }}</td>
                        <td>Berbagi praktik baik pada forum KKG Madrasah &amp; mentor sejawat.</td>
                    </tr>
                    <tr>
                        <td><strong>2. Pendampingan Terarah (70 – 85,99)</strong></td>
                        <td>{{ ! empty($analysis['clusters']['pendampingan']) ? collect($analysis['clusters']['pendampingan'])->pluck('name')->implode(', ') : '-' }}</td>
                        <td>Coaching TIRTA &amp; penguatan pada aspek terlemah madrasah.</td>
                    </tr>
                    <tr>
                        <td><strong>3. Pembinaan Khusus (&lt; 70)</strong></td>
                        <td>{{ ! empty($analysis['clusters']['pembinaan_khusus']) ? collect($analysis['clusters']['pembinaan_khusus'])->pluck('name')->implode(', ') : '-' }}</td>
                        <td>Pendampingan intensif individu &amp; penjadwalan supervisi ulang.</td>
                    </tr>
                </tbody>
            </table>

            <h2 class="doc-section-title">E. Kesimpulan &amp; Catatan Kepala Madrasah</h2>
            <div style="border: 1px solid #000; padding: 8px 10px; min-height: 55px; margin-bottom: 20px;">
                {{ $catatanKepala }}
            </div>

            <!-- Blok Tanda Tangan Resmi -->
            <table style="width: 100%; border-collapse: collapse; font-size: 9.5pt; margin-top: 16px;">
                <tr>
                    <td style="width: 50%; text-align: center; vertical-align: top;">
                        <p style="margin: 0;">&nbsp;</p>
                        <p style="margin: 2px 0 55px 0;">Koordinator Tim Supervisi,</p>
                        <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $coordinatorName }}</p>
                        <p style="margin: 2px 0 0 0;">NIP. {{ $coordinatorNip }}</p>
                    </td>
                    <td style="width: 50%; text-align: center; vertical-align: top;">
                        <p style="margin: 0;">{{ $cityName }}, <span class="js-print-date">{{ $initialDateText }}</span></p>
                        <p style="margin: 2px 0 55px 0;">Mengetahui, Kepala Madrasah</p>
                        <p style="margin: 0; font-weight: bold; text-decoration: underline;">{{ $headmasterName }}</p>
                        <p style="margin: 2px 0 0 0;">NIP. {{ $headmasterNip }}</p>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</x-print-preview-layout>
